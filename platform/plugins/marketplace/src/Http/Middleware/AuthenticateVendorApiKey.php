<?php

namespace Botble\Marketplace\Http\Middleware;

use Botble\Marketplace\Models\VendorApiKey;
use Closure;
use Illuminate\Http\Request;

class AuthenticateVendorApiKey
{
    public function handle(Request $request, Closure $next)
    {
        abort_if(strlen($request->getContent()) > 65536, 413, 'Order payload exceeds 64 KB.');
        $plain = $request->bearerToken();
        abort_unless(is_string($plain) && strlen($plain) === 68 && str_starts_with($plain, 'khv_'), 401, 'Invalid vendor API key.');
        $key = VendorApiKey::query()->with('store.customer')->where('key_hash', hash('sha256', $plain))->first();
        abort_unless($key && ! $key->revoked_at && (! $key->expires_at || $key->expires_at->isFuture()), 401, 'Invalid vendor API key.');
        abort_unless($key->store && (string) $key->store->status === 'published'
            && $key->store->customer?->is_vendor && (string) $key->store->customer->status === 'activated'
            && (! \Botble\Marketplace\Facades\MarketplaceHelper::getSetting('verify_vendor', true)
                || $key->store->customer->vendor_verified_at), 403, 'Vendor store is unavailable.');
        $request->attributes->set('vendor_api_key', $key);
        abort_unless(\Botble\Marketplace\Services\VendorUrl::sameOrigin($key->vendor_url, $key->store->customer->vendor_website_url)
            && \Botble\Marketplace\Services\VendorUrl::sameOrigin($key->vendor_url, $key->return_url), 403,
            'This key has no valid vendor URL binding, or the vendor website has changed. Configure the vendor URL and issue a new key.');
        $key->update(['last_used_at' => now()]);
        return $next($request);
    }
}
