<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcledaApiTransaction extends Model
{
    protected $table = 'acleda_api_transactions';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'order_ids' => 'array',
            'items' => 'array',
            'customer_payload' => 'array',
            'amount' => 'decimal:2',
            'callback_sent_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
        ];
    }
}
