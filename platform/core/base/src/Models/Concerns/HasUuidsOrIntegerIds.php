<?php

namespace Botble\Base\Models\Concerns;

use Illuminate\Support\Str;

trait HasUuidsOrIntegerIds
{
    public static function bootHasUuidsOrIntegerIds(): void
    {
        static::creating(static function (self $model): void {
            if (static::isUsingIntegerId()) {
                return;
            }

            $model->{$model->getKeyName()} = $model->newUniqueId();
        });
    }

    public function newUniqueId(): ?string
    {
        return match (static::getTypeOfId()) {
            'ULID' => (string) Str::ulid(),
            'BIGINT' => null,
            default => (string) Str::orderedUuid(),
        };
    }

    public function getKeyType(): string
    {
        if (static::isUsingStringId()) {
            return 'string';
        }

        return $this->keyType;
    }

    public function getIncrementing(): bool
    {
        if (static::isUsingStringId()) {
            return false;
        }

        return $this->incrementing;
    }

    public static function determineIfUsingUuidsForId(): bool
    {
        return static::getTypeOfId() === 'UUID';
    }

    public static function determineIfUsingUlidsForId(): bool
    {
        return static::getTypeOfId() === 'ULID';
    }

    public static function getTypeOfId(): string
    {
        // Resolved once: getKeyType()/getIncrementing() call this for every model, thousands of
        // times per page, and the three config() lookups were ~45% of a product listing's render time.
        static $type = null;

        if ($type !== null) {
            return $type;
        }

        if (config('core.base.general.using_uuids_for_id', false)) {
            return $type = 'UUID';
        }

        if (config('core.base.general.using_ulids_for_id', false)) {
            return $type = 'ULID';
        }

        return $type = strtoupper(config('core.base.general.type_id', 'BIGINT'));
    }

    public function ensureIdCanBeCreated(): void
    {
        if (static::getTypeOfId() !== 'BIGINT') {
            $this->{$this->getKeyName()} = $this->newUniqueId();
        }
    }

    public static function isUsingIntegerId(): bool
    {
        return static::getTypeOfId() === 'BIGINT';
    }

    public static function isUsingStringId(): bool
    {
        return ! static::isUsingIntegerId();
    }
}
