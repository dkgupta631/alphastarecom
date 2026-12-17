<?php

namespace Botble\Marketplace\Services;

use Botble\Marketplace\Models\ExternalOrder;
use App\Models\AcledaPaymentSession;
use App\Services\Acleda\PaymentService;
use App\Services\Acleda\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class ExternalOrderPayment
{
    public function authorize(ExternalOrder $external): void
    {
        $external->loadMissing('apiKey', 'store.customer', 'order.payment');
        $key = $external->apiKey;
        abort_unless($key && ! $key->revoked_at && (! $key->expires_at || $key->expires_at->isFuture()), 403, 'Payment link is unavailable.');
        abort_unless((string) $external->store?->status === 'published'
            && $external->store->customer?->is_vendor && (string) $external->store->customer->status === 'activated'
            && (! \Botble\Marketplace\Facades\MarketplaceHelper::getSetting('verify_vendor', true) || $external->store->customer->vendor_verified_at)
            && VendorUrl::sameOrigin($key->vendor_url, $external->store->customer->vendor_website_url)
            && VendorUrl::sameOrigin($key->vendor_url, $external->return_url), 403, 'Vendor URL binding is unavailable.');
    }

    public function link(ExternalOrder $external, string $action = 'show', int $minutes = 30): string
    {
        return URL::temporarySignedRoute('marketplace.external-payment.' . $action, now()->addMinutes($minutes), ['reference' => $external->reference]);
    }

    public function latest(ExternalOrder $external): ?AcledaPaymentSession
    {
        return AcledaPaymentSession::query()->where('checkout_token', $external->order->token)
            ->where('mode', PaymentService::MODE)->latest('id')->first();
    }

    public function start(ExternalOrder $external, int $expires): AcledaPaymentSession
    {
        $this->authorize($external);
        $profile = Settings::payLinkProfile();
        abort_unless($profile !== null, 503, 'AlphaStarEcom payment links are unavailable.');
        Settings::useProfile($profile);
        app(Settings::class)->assertAvailable();
        abort_unless($external->currency === cms_currency()->getDefaultCurrency()->title, 422, 'Order currency has changed.');

        return DB::transaction(function () use ($external, $expires) {
            $order = $external->order()->lockForUpdate()->firstOrFail();
            abort_if($order->is_finished || (string) $order->status === 'canceled', 409, 'This order is no longer available for payment.');
            // Signed vendor payment links authorize guest checkout. Preserve
            // historical ownership, but never claim an order from browser login.
            $customerId = $order->user_id;

            $session = AcledaPaymentSession::query()->where('checkout_token', $order->token)
                ->where('mode', PaymentService::MODE)->latest('id')->first();
            if ($session && $session->status === 'PENDING') {
                abort_unless(($session->context['external_reference'] ?? null) === $external->reference, 409, 'Another payment is already in progress.');
                abort_if((int) ($session->context['customer_id'] ?? 0) !== (int) $customerId, 409, 'Another customer started this payment.');
                if ($session->expires_at->isFuture()) {
                    return $session;
                }
                $session = app(PaymentService::class)->reconcile($session);
                abort_if(in_array($session->status, ['PENDING', 'PAID'], true), 409, 'Payment confirmation is pending. Check its status before retrying.');
            }
            $payment = $order->fresh()->payment;
            abort_if($payment && (string) $payment->status === 'completed', 409, 'This order has already been paid.');
            $session = app(PaymentService::class)->create([
                'amount' => (float) $order->amount, 'currency' => $external->currency,
                'order_id' => [$order->id], 'customer_id' => $order->user_id,
                'checkout_token' => $order->token,
                'external_checkout' => true,
            ], Settings::channel((string) config('acleda_api.channel', 'card')));
            $session->update(['context' => array_replace((array) $session->context, [
                'external_reference' => $external->reference, 'external_return' => true,
                'external_link_expires' => $expires,
            ])]);
            $external->update(['payment_actor' => ['type' => 'payment_link',
                'id' => null, 'started_at' => now()->toIso8601String()]]);
            return $session;
        });
    }

    public function refresh(ExternalOrder $external): void
    {
        $session = $this->latest($external);
        if ($session && $session->status === 'PENDING' && Cache::add('external-payment-refresh:' . $session->reference, true, 15)) {
            try {
                app(PaymentService::class)->reconcile($session);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        $external->unsetRelation('order');
    }

    public function status(ExternalOrder $external): string
    {
        if ($external->order->payment?->exists) {
            // Native lifecycle (including refunds) is authoritative once money is recorded.
            return $external->paymentStatus();
        }
        return match ($this->latest($external)?->status) {
            'PENDING' => 'pending', 'FAILED' => 'failed', 'CANCELLED' => 'cancelled', 'EXPIRED' => 'expired',
            default => 'awaiting_payment',
        };
    }

    public function returnUrl(ExternalOrder $external, ?int $expires = null): string
    {
        $this->authorize($external);
        $parts = parse_url($external->return_url);
        parse_str($parts['query'] ?? '', $query);
        // Replace any reserved parameters configured in the return URL; never forward secrets.
        $query = array_replace($query, ['reference' => $external->reference, 'external_order_id' => $external->external_order_id,
            'payment_reference' => $external->order->payment?->charge_id ?? '', 'payment_status' => $this->status($external),
            'status_url' => URL::temporarySignedRoute('marketplace.external-payment.status',
                \Carbon\CarbonImmutable::createFromTimestamp($expires ?? now()->addDay()->timestamp), ['reference' => $external->reference])]);
        return explode('?', $external->return_url, 2)[0] . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}
