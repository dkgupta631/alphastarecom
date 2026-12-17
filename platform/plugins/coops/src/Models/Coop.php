<?php

namespace Botble\Coops\Models;

use Botble\ACL\Models\User;
use Botble\Base\Models\BaseModel;
use Botble\Coops\Enums\CoopStatusEnum;
use Botble\Marketplace\Models\Store;
use Botble\Media\Facades\RvMedia;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Coop extends BaseModel
{
    protected $table = 'coops';

    protected $fillable = [
        'coop_id',
        'name',
        'govt_registration_id',
        'country_registered',
        'address',
        'telephone_number',
        'whatsapp_number',
        'telegram_number',
        'principal_contact_name',
        'email',
        'organization_type',
        'other_organization_type',
        'description',
        'sector',
        'sector_description',
        'logo',
        'banner',
        'status',
        'rejection_reason',
        'approved_at',
        'approved_by',
    ];

    protected $casts = [
        'status' => CoopStatusEnum::class,
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $coop): void {
            if (! $coop->status) {
                $coop->status = CoopStatusEnum::PENDING;
            }
        });

        static::saved(function (self $coop): void {
            if ((string) $coop->status === CoopStatusEnum::ACTIVE && ! $coop->coop_id) {
                $coop->forceFill([
                    'coop_id' => $coop->generateCoopId(),
                ])->saveQuietly();
            }
        });
    }

    public static function organizationTypes(): array
    {
        return [
            'cooperative' => trans('plugins/coops::coops.organization_types.cooperative'),
            'association' => trans('plugins/coops::coops.organization_types.association'),
            'society' => trans('plugins/coops::coops.organization_types.society'),
            'ngo' => trans('plugins/coops::coops.organization_types.ngo'),
            'other' => trans('plugins/coops::coops.organization_types.other'),
        ];
    }

    protected function organizationTypeLabel(): Attribute
    {
        return Attribute::get(fn () => static::organizationTypes()[$this->organization_type] ?? $this->organization_type);
    }

    protected function approver(): Attribute
    {
        return Attribute::get(fn () => $this->approved_by ? User::query()->find($this->approved_by) : null);
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(function (): string {
            if (! $this->logo) {
                return RvMedia::getDefaultImage();
            }

            if (Storage::disk('public')->exists($this->logo)) {
                return asset('storage/'.ltrim($this->logo, '/'));
            }

            return RvMedia::getImageUrl($this->logo, 'thumb', false, RvMedia::getDefaultImage());
        });
    }

    protected function bannerUrl(): Attribute
    {
        return Attribute::get(function (): string {
            if (! $this->banner) {
                return RvMedia::getDefaultImage();
            }

            if (Storage::disk('public')->exists($this->banner)) {
                return asset('storage/'.ltrim($this->banner, '/'));
            }

            return RvMedia::getImageUrl($this->banner, 'thumb', false, RvMedia::getDefaultImage());
        });
    }

    protected function generateCoopId(): string
    {
        return 'COOP-'.str_pad((string) $this->getKey(), 5, '0', STR_PAD_LEFT);
    }

    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class, 'coop_store', 'coop_id', 'store_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CoopMember::class, 'coop_id')->orderBy('sort_order')->orderBy('id');
    }
}
