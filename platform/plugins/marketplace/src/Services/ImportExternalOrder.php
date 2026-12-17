<?php

namespace Botble\Marketplace\Services;

use Botble\Ecommerce\Models\Order;
use Botble\Ecommerce\Models\OrderProduct;
use Botble\Marketplace\Models\ExternalOrder;
use Botble\Marketplace\Models\Store;
use Botble\Marketplace\Models\VendorApiKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportExternalOrder
{
    public function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public function execute(VendorApiKey $key, string $idempotencyKey, array $data): array
    {
        abort_unless(preg_match('/^[A-Za-z0-9._:-]{1,100}$/D', $idempotencyKey), 422, 'A valid Idempotency-Key header is required.');
        abort_unless(VendorUrl::sameHost($key->vendor_url, $data['vendor_url'] ?? null), 403,
            'Order vendor_url must match the API key hostname exactly. Subdomains are not allowed.');
        // Canonicalize validated values before hashing, so JSON property order cannot change a retry.
        $items = array_map(fn ($item) => ['external_item_id' => $item['external_item_id'] ?? null,
            'name' => $item['name'], 'quantity' => (int) $item['quantity'],
            'unit_price' => $this->cents($item['unit_price'])], $data['items']);
        $customer = array_replace(['name' => null, 'email' => null, 'phone' => null], $data['customer'] ?? []);
        $canonical = ['source' => $data['source'], 'external_order_id' => $data['external_order_id'],
            'currency' => $data['currency'], 'vendor_url' => $data['vendor_url'], 'customer' => $customer, 'items' => $items,
            'shipping_amount' => $this->cents($data['shipping_amount']), 'tax_amount' => $this->cents($data['tax_amount']),
            'notes' => $data['notes'] ?? null];
        // Preserve fingerprints of existing imports when the new option is absent/false.
        if (!empty($data['require_customer_login'])) {
            $canonical['require_customer_login'] = true;
        }
        $hash = hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($key, $idempotencyKey, $data, $items, $customer, $canonical, $hash) {
            // Serialize imports per vendor; unique constraints are the additional database guard.
            $store = Store::query()->lockForUpdate()->findOrFail($key->store_id);
            abort_unless((string) $store->status === 'published', 403);
            $freshKey = VendorApiKey::query()->lockForUpdate()->findOrFail($key->id);
            abort_if($freshKey->revoked_at || ($freshKey->expires_at && $freshKey->expires_at->isPast()), 401);
            abort_unless(VendorUrl::sameOrigin($freshKey->vendor_url, $store->customer()->value('vendor_website_url'))
                && VendorUrl::sameOrigin($freshKey->vendor_url, $freshKey->return_url), 403, 'Vendor URL binding is unavailable.');
            $existing = ExternalOrder::query()->where('store_id', $store->id)->where(function ($q) use ($data, $idempotencyKey) {
                $q->where('idempotency_key', $idempotencyKey)->orWhere(fn ($q) => $q->where('source', $data['source'])
                    ->where('external_order_id', $data['external_order_id']));
            })->get();
            if ($existing->isNotEmpty()) {
                abort_unless($existing->count() === 1 && hash_equals($existing->first()->payload_hash, $hash), 409,
                    'This reference or idempotency key already has a different order.');
                return [$existing->first(), false];
            }
            $subtotal = array_sum(array_map(fn ($item) => $item['unit_price'] * $item['quantity'], $items));
            $total = $subtotal + $canonical['shipping_amount'] + $canonical['tax_amount'];
            abort_unless($total > 0 && $total <= 999999999, 422, 'Order amount is out of range.');
            abort_if($data['currency'] === 'KHR' && $total % 100 !== 0, 422, 'KHR order total must be a whole-riel amount.');
            $order = Order::query()->create(['user_id' => null, 'status' => 'pending', 'is_finished' => false,
                'is_confirmed' => false, 'token' => (string) Str::uuid(), 'sub_total' => $subtotal / 100,
                'amount' => $total / 100, 'tax_amount' => $canonical['tax_amount'] / 100,
                'shipping_amount' => $canonical['shipping_amount'] / 100, 'shipping_method' => 'default',
                'shipping_option' => null, 'discount_amount' => 0, 'payment_fee' => 0,
                'description' => $data['notes'] ?? null]);
            $order->forceFill(['store_id' => $store->id])->save();
            foreach ($items as $item) {
                OrderProduct::query()->create(['order_id' => $order->id, 'product_id' => null,
                    'product_name' => $item['name'], 'qty' => $item['quantity'], 'price' => $item['unit_price'] / 100,
                    'tax_amount' => 0, 'weight' => 0, 'product_type' => 'physical',
                    'options' => ['external_item_id' => $item['external_item_id'], 'external_order' => true]]);
            }
            // Contact details are retained in import metadata, never linked to a AlphaStarEcom customer account.
            $order->address()->create(['name' => $customer['name'] ?: 'External order', 'type' => \Botble\Ecommerce\Enums\OrderAddressTypeEnum::SHIPPING]);
            $external = ExternalOrder::query()->create(['reference' => (string) Str::uuid(), 'store_id' => $store->id,
                'order_id' => $order->id, 'api_key_id' => $key->id, 'source' => $data['source'],
                'external_order_id' => $data['external_order_id'], 'idempotency_key' => $idempotencyKey,
                'payload_hash' => $hash, 'currency' => $data['currency'], 'external_customer' => $customer,
                'source_url' => $data['vendor_url'], 'return_url' => $freshKey->return_url,
                'require_customer_login' => false]);
            return [$external, true];
        });
    }
}

