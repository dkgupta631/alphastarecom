<?php

namespace Botble\Marketplace\Http\Controllers\API;

use Botble\Marketplace\Http\Requests\ImportExternalOrderRequest;
use Botble\Marketplace\Models\ExternalOrder;
use Botble\Marketplace\Services\ImportExternalOrder;
use Illuminate\Http\Request;

class ExternalOrderController
{
    public function store(ImportExternalOrderRequest $request, ImportExternalOrder $service)
    {
        [$external, $created] = $service->execute($request->attributes->get('vendor_api_key'),
            (string) $request->header('Idempotency-Key'), $request->validated());
        return response()->json(['data' => $this->resource($external)], $created ? 201 : 200)->header('Cache-Control', 'no-store');
    }

    public function show(string $reference, Request $request)
    {
        $external = ExternalOrder::query()->where('store_id', $request->attributes->get('vendor_api_key')->store_id)
            ->where('reference', $reference)->firstOrFail();
        return response()->json(['data' => $this->resource($external)])->header('Cache-Control', 'no-store');
    }

    private function resource(ExternalOrder $external): array
    {
        $external->loadMissing('order.payment', 'order.products', 'store');
        $payments = app(\Botble\Marketplace\Services\ExternalOrderPayment::class);
        $status = $payments->status($external);
        $canPay = !$external->order->is_finished && !$external->order->payment_id && (string)$external->order->status !== 'canceled';
        $payment = $external->order->payment;
        return ['reference' => $external->reference, 'source' => $external->source,
            'external_order_id' => $external->external_order_id, 'order_number' => $external->order->code,
            'order_status' => (string) $external->order->status, 'payment_status' => $status,
            'reconciliation_required' => $external->reconciliationRequired(),
            'currency' => $external->currency, 'amount' => (string) $external->order->amount,
            'vendor_name' => $external->store->name, 'order_id' => $external->order_id,
            'require_customer_login' => false,
            'sub_total' => (string) $external->order->sub_total,
            'tax_amount' => (string) $external->order->tax_amount,
            'shipping_amount' => (string) $external->order->shipping_amount,
            'items' => $external->order->products->map(fn ($item) => [
                'external_item_id' => $item->options['external_item_id'] ?? null,
                'name' => $item->product_name, 'quantity' => $item->qty, 'unit_price' => (string) $item->price,
            ])->values()->all(),
            'vendor_url' => $external->source_url,
            'dashboard_url' => route('marketplace.vendor.external-orders.show', $external->reference),
            'payment_url' => $canPay ? $payments->link($external) : null,
            'payment_url_expires_at' => $canPay ? now()->addMinutes(30)->toIso8601String() : null,
            'status_url' => $payments->link($external, 'status', 1440),
            'payment_status_api_url' => url('api/v1/marketplace/external-orders/' . $external->reference . '/payment-status'),
            'payment' => $payment?->exists ? ['reference' => $payment->charge_id, 'amount' => (string)$payment->amount,
                'bank_reference' => $payment->metadata['bank_reference'] ?? null,
                'currency' => $payment->currency, 'status' => (string)$payment->status, 'method' => (string)$payment->payment_channel,
                'recorded_at' => $payment->created_at?->toIso8601String()] : null];
    }

    public function paymentStatus(string $reference, Request $request)
    {
        $external = ExternalOrder::query()->where('store_id', $request->attributes->get('vendor_api_key')->store_id)
            ->where('reference', $reference)->firstOrFail();
        app(\Botble\Marketplace\Services\ExternalOrderPayment::class)->refresh($external);
        return response()->json(['data' => $this->resource($external)])->header('Cache-Control', 'no-store');
    }
}
