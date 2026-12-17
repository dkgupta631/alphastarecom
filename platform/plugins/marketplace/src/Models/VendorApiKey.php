<?php

namespace Botble\Marketplace\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class VendorApiKey extends BaseModel
{
    protected $table = 'mp_vendor_api_keys';
    protected $guarded = [];
    protected $hidden = ['key_hash'];
    protected $casts = ['expires_at' => 'datetime', 'revoked_at' => 'datetime', 'last_used_at' => 'datetime'];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public static function issue(Store $store, string $name, ?string $expires = null, ?string $returnUrl = null): array
    {
        $website = $store->customer()->value('vendor_website_url');
        \Botble\Marketplace\Services\VendorUrl::validateWebsite($website);
        \Botble\Marketplace\Services\VendorUrl::validateReturn($website, $returnUrl);
        $plain = 'khv_' . Str::random(64);
        $key = static::query()->create(['store_id' => $store->id, 'name' => $name,
            'key_hash' => hash('sha256', $plain), 'key_prefix' => substr($plain, 0, 12), 'expires_at' => $expires,
            'vendor_url' => $website, 'return_url' => $returnUrl]);
        return [$key, $plain];
    }
}
