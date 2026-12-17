<?php

namespace Botble\Marketplace\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Marketplace\Models\ExternalOrder;
use Botble\Marketplace\Models\Store;
use Botble\Marketplace\Models\VendorApiKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExternalOrderDashboardController extends BaseController
{
    private function admin(Request $request): bool
    {
        return str_starts_with($request->route()->getName(), 'marketplace.external-orders.');
    }

    private function context(Request $request): array
    {
        $isAdmin = $this->admin($request);
        return ['isAdmin' => $isAdmin, 'prefix' => $isAdmin ? 'marketplace.external-orders.' : 'marketplace.vendor.external-orders.',
            'stores' => $isAdmin ? Store::query()->with('customer')->orderBy('name')->get() : collect(),
            'vendorWebsite' => $isAdmin ? null : auth('customer')->user()->vendor_website_url];
    }

    private function store(Request $request): Store
    {
        $store = $this->admin($request) ? Store::query()->findOrFail($request->integer('store_id')) : auth('customer')->user()->store;
        abort_unless($store?->exists && (string) $store->status === 'published', 403, 'Vendor store is unavailable.');
        return $store;
    }

    private function find(Request $request, string $reference): ExternalOrder
    {
        $query = ExternalOrder::query()->with(['store', 'order.products', 'order.payment']);
        if (! $this->admin($request)) {
            $query->where('store_id', $this->store($request)->id);
        }
        return $query->where('reference', $reference)->firstOrFail();
    }

    public function index(Request $request)
    {
        $this->pageTitle('External orders');
        $query = ExternalOrder::query()->with(['store', 'order.payment']);
        if (! $this->admin($request)) {
            $query->where('store_id', $this->store($request)->id);
        }
        return view('plugins/marketplace::external-orders.index', $this->context($request) + ['orders' => $query->latest()->paginate(20)]);
    }

    public function show(string $reference, Request $request)
    {
        $this->pageTitle('External order');
        $external = $this->find($request, $reference);
        return view('plugins/marketplace::external-orders.show', $this->context($request) + ['external' => $external,
            'gatewayAvailable' => is_plugin_active('payment') && app(Settings::class)->available()]);
    }

    public function keys(Request $request)
    {
        $this->pageTitle('Vendor API keys');
        $query = VendorApiKey::query()->with('store');
        if (! $this->admin($request)) {
            $query->where('store_id', $this->store($request)->id);
        }
        return response()->view('plugins/marketplace::external-orders.keys', $this->context($request) + ['keys' => $query->latest()->paginate(20)])
            ->header('Cache-Control', 'no-store');
    }

    public function issueKey(Request $request)
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:80'],
            'expires_at' => ['nullable', 'date', 'after:today'], 'return_url' => ['required', 'string', 'max:2048']]);
        [$key, $plain] = VendorApiKey::issue($this->store($request), $validated['name'], $validated['expires_at'] ?? null, $validated['return_url']);
        // Return the secret once in this response; never put it in a redirect, URL or session flash.
        return response()->view('plugins/marketplace::external-orders.key-created', $this->context($request) + ['key' => $key, 'plain' => $plain])
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function revokeKey(int $id, Request $request)
    {
        $query = VendorApiKey::query();
        if (! $this->admin($request)) {
            $query->where('store_id', $this->store($request)->id);
        }
        $query->findOrFail($id)->update(['revoked_at' => now()]);
        return redirect()->route($this->context($request)['prefix'] . 'keys')->with('success_msg', 'API key revoked.');
    }

    public function pay(string $reference, Request $request)
    {
        abort(422, 'Online payment is unavailable.');
    }
}
