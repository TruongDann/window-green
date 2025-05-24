<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum UserRoleEnum: string implements HasLabel, HasIcon{

    case SUPER_ADMIN = 'super_admin';
    case ADMIN       = 'admin';
    case STAFF       = 'staff';
    case PANEL_USER  = 'panel_user';


    public function getLabel()
    : string{
        return match ($this) {
            self::SUPER_ADMIN => __('user.enums.user_role.label.super_admin'),
            self::ADMIN       => __('user.enums.user_role.label.admin'),
            self::STAFF       => __('user.enums.user_role.label.staff'),
            self::PANEL_USER  => __('user.enums.user_role.label.panel_user'),

        };
    }

    public function getIcon()
    : ?string{
        return match ($this) {
            self::SUPER_ADMIN => 'heroicon-o-user-circle',
            self::ADMIN       => 'heroicon-o-user-group',
            self::STAFF       => 'heroicon-o-user',
            self::PANEL_USER  => 'heroicon-o-user-add',
        };
    }

    /**
     * Get all user roles.
     * Lấy tất cả các quyền của người dùng
     *
     * @return array<int, UserRoleEnum>
     */
    public static function values()
    : array{
        return array_map(fn(self $case) => $case->value, self::cases());
    }

    /**
     * Get all user roles with labels.
     * Lấy tất cả các quyền của người dùng với nhãn
     *
     * @return array<int, UserRoleEnum>
     */
    public static function valuesAndlabelsExcept(self ...$excluded)
    : array{
        return collect(self::cases())
            ->reject(fn(self $case) => in_array($case, $excluded, strict: TRUE))
            ->mapWithKeys(fn(self $case) => [$case->value => $case->getLabel()])
            ->toArray();
    }


    /**
     * Get all value user roles except excluded roles.
     * Lấy tất cả các giá trị quyền của người dùng ngoại trừ các quyền bị loại trừ
     *
     * @param UserRoleEnum ...$excluded
     *
     * @return array<int, UserRoleEnum>
     */

    public static function valuesExcept(self ...$excluded)
    : array{
        return array_map(
            fn(self $case) => $case->value,
            array_filter(self::cases(), fn(self $case) => !in_array($case, $excluded, strict: true))
        );
    }
}
