<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcledaPaymentSession extends Model
{
    protected $guarded = [];

    protected $hidden = ['bank_session', 'bank_token_hash'];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'bank_session' => 'encrypted:array',
            'expires_at' => 'immutable_datetime',
            'partner_callback_due_at' => 'immutable_datetime',
            'settled_at' => 'immutable_datetime',
            'amount' => 'decimal:2',
        ];
    }
}
