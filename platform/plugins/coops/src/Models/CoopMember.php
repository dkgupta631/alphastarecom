<?php

namespace Botble\Coops\Models;

use Botble\Base\Models\BaseModel;
use Botble\Media\Facades\RvMedia;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CoopMember extends BaseModel
{
    protected $table = 'coop_members';

    protected $fillable = [
        'coop_id',
        'name',
        'phone',
        'designation',
        'profile_image',
        'sort_order',
    ];

    protected function profileImageUrl(): Attribute
    {
        return Attribute::get(function (): string {
            if (! $this->profile_image) {
                return RvMedia::getDefaultImage();
            }

            if (Storage::disk('public')->exists($this->profile_image)) {
                return asset('storage/'.ltrim($this->profile_image, '/'));
            }

            return RvMedia::getImageUrl($this->profile_image, 'thumb', false, RvMedia::getDefaultImage());
        });
    }

    public function coop(): BelongsTo
    {
        return $this->belongsTo(Coop::class, 'coop_id');
    }
}
