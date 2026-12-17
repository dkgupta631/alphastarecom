<?php

namespace Botble\Coops\Enums;

use Botble\Base\Facades\Html;
use Botble\Base\Supports\Enum;

/**
 * @method static CoopStatusEnum PENDING()
 * @method static CoopStatusEnum ACTIVE()
 * @method static CoopStatusEnum INACTIVE()
 */
class CoopStatusEnum extends Enum
{
    public const PENDING = 'pending';

    public const ACTIVE = 'active';

    public const INACTIVE = 'inactive';

    public static $langPath = 'plugins/coops::coops.statuses';

    public function toHtml(): string
    {
        return match ($this->value) {
            self::ACTIVE => Html::tag('span', $this->label(), ['class' => 'badge bg-success text-success-fg']),
            self::INACTIVE => Html::tag('span', $this->label(), ['class' => 'badge bg-warning text-warning-fg']),
            default => Html::tag('span', $this->label(), ['class' => 'badge bg-info text-info-fg']),
        };
    }
}
