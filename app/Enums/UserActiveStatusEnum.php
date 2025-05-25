<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum UserActiveStatusEnum: string implements HasLabel, HasIcon{

    case ACTIVE   = '1';
    case INACTIVE = '0';

    public function getLabel()
    : string{
        return match ($this) {
            self::ACTIVE   => __('user.enums.user_status.label.active'),
            self::INACTIVE => __('user.enums.user_status.label.inactive'),
        };
    }

    public function getIcon()
    : ?string{
        return match ($this) {
            self::ACTIVE   => 'heroicon-o-check-circle',
            self::INACTIVE => 'heroicon-o-x-circle',
        };
    }

    /**
     * Get all user statuses.
     * Lấy tất cả các trạng thái của người dùng
     *
     * @return array<int, UserActiveStatusEnum>
     */
    public static function values()
    : array{
        return array_map(fn(self $case) => $case->value, self::cases());
    }
}
