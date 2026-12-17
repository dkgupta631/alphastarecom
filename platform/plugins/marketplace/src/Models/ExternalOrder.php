<?php

namespace Botble\Marketplace\Models;

use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Models\Order;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalOrder extends BaseModel
{
    protected $table = 'mp_external_orders';
    protected $guarded = [];
    protected $casts = ['external_customer' => 'array', 'payment_actor' => 'array', 'require_customer_login' => 'boolean'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function apiKey(): BelongsTo
    {
        return $this->belongsTo(VendorApiKey::class, 'api_key_id');
    }

    public function reconciliationRequired(): bool
    {
        return (string) $this->order?->status === 'canceled'
            && in_array($this->paymentStatus(), ['completed', 'refunding'], true);
    }

    public function paymentStatus(): string
    {
        return $this->order?->payment?->exists ? (string) $this->order->payment->status : 'awaiting_payment';
    }
}
