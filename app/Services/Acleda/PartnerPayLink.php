<?php

namespace App\Services\Acleda;

use Botble\Marketplace\Facades\MarketplaceHelper;
use Botble\Marketplace\Models\VendorApiKey;
use Botble\Marketplace\Services\VendorUrl;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class PartnerPayLink
{
    public function issue(Request $request)
    {
        $data = $request->validate([
            'vendor_url' => ['required', 'string', 'max:2048'],
            'order_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,64}$/D'],
            'amount' => ['required', 'string', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/D', 'numeric', 'gt:0'],
            'currency' => ['required', 'in:USD,KHR'],
            'channel' => ['required', 'in:card,khqr'],
            'language' => ['nullable', 'string', 'max:20'],
        ]);

        $key = $request->attributes->get('vendor_api_key');
        abort_unless($key instanceof VendorApiKey && self::available($key), 403, 'The vendor return URL must be registered and use HTTPS.');
        abort_unless(VendorUrl::sameOrigin($key->vendor_url, $data['vendor_url']), 403, 'The vendor website does not match this API key.');
        unset($data['vendor_url']);

        $callback = PartnerPaymentCallback::forOrder($key->return_url, $data['order_id']);
        abort_unless($callback, 422, 'The registered return URL contains reserved payment fields.');

        $idempotencyKey = (string) $request->header('Idempotency-Key');
        abort_unless(preg_match('/^[A-Za-z0-9._:-]{1,100}$/D', $idempotencyKey), 422, 'A valid Idempotency-Key header is required.');
        $keyHash = hash('sha256', $idempotencyKey);
        $fingerprint = hash('sha256', json_encode([$data, $key->return_url], JSON_THROW_ON_ERROR));
        $expires = now()->addMinutes(30);
        $token = Crypt::encryptString(json_encode([
            ...$data,
            'key_id' => $key->getKey(),
            'return_url' => $key->return_url,
            'expires_at' => $expires->timestamp,
            'payment_key' => hash('sha256', 'partner:'.$key->store_id.':'.$keyHash),
            'result_key' => hash_hmac('sha256', 'khbiz-paylink-result-v1|'.$data['order_id'], $request->bearerToken()),
        ], JSON_THROW_ON_ERROR));

        DB::table('acleda_partner_pay_links')->insertOrIgnore([
            'store_id' => $key->store_id,
            'vendor_key_id' => $key->getKey(),
            'order_id' => $data['order_id'],
            'idempotency_hash' => $keyHash,
            'request_hash' => $fingerprint,
            'token' => $token,
            'expires_at' => $expires,
        ]);
        $link = DB::table('acleda_partner_pay_links')->where('store_id', $key->store_id)->where('idempotency_hash', $keyHash)->first();
        abort_unless($link && hash_equals($link->request_hash, $fingerprint), 409, 'This Idempotency-Key or order ID already belongs to a different request.');
        abort_unless((int) $link->vendor_key_id === (int) $key->getKey(), 409, 'This payment link was issued with a different vendor key.');
        abort_if(now()->gte($link->expires_at), 410, 'This payment link expired. Create a new order and Idempotency-Key.');

        return response()->json(['data' => ['payment_url' => route('payment.page.partner', ['intent' => $link->token])]], $link->token === $token ? 201 : 200)
            ->header('Cache-Control', 'no-store');
    }

    public function verifiedIntent(Request $request): array
    {
        $input = $request->validate(['intent' => ['required', 'string', 'max:12000']]);
        try {
            $intent = json_decode(Crypt::decryptString($input['intent']), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            abort(403, 'Invalid partner payment link.');
        }
        abort_unless(is_array($intent) && isset($intent['expires_at'], $intent['key_id'], $intent['result_key']), 403, 'Invalid partner payment link.');
        abort_if($intent['expires_at'] <= now()->timestamp, 410, 'This payment link expired. Start again on the partner website.');

        $key = self::activeKeys()->find($intent['key_id']);
        abort_unless($key && self::available($key) && $key->return_url === $intent['return_url'], 403, 'The vendor payment link is unavailable.');

        return $intent;
    }

    public static function activeKeys(): Builder
    {
        return VendorApiKey::query()->with('store.customer')->whereNull('revoked_at')
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public static function available(VendorApiKey $key): bool
    {
        $vendor = $key->store?->customer;

        return $key->store && (string) $key->store->status === 'published'
            && $vendor?->is_vendor && (string) $vendor->status === 'activated'
            && (! MarketplaceHelper::getSetting('verify_vendor', true) || $vendor->vendor_verified_at)
            && VendorUrl::sameOrigin($key->vendor_url, $vendor->vendor_website_url)
            && VendorUrl::sameOrigin($key->vendor_url, $key->return_url)
            && (VendorUrl::parts($key->return_url)['scheme'] ?? null) === 'https';
    }

    public static function resultSignature(string $orderId, array $fields, string $resultKey): string
    {
        return hash_hmac('sha256', json_encode(['result', $orderId, ...array_values($fields)], JSON_THROW_ON_ERROR), $resultKey);
    }
}
