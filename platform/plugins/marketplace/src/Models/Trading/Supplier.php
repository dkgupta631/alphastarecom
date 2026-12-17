<?php

namespace Botble\Marketplace\Models\Trading;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $table = 'it_suppliers';

    protected $fillable = [
        'name',
        'email',
        'contact_person',
        'country',
        'phone',
        'status',
        'store_id',
    ];
}
