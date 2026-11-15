<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// BACKEND-PLAN 5.1: the five staff roles (slug = spatie role name).
enum UserRole: string implements HasColor, HasLabel
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case ContentEditor = 'content_editor';
    case Sales = 'sales';
    case Viewer = 'viewer';

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            self::Admin => 'Admin',
            self::ContentEditor => 'Content editor',
            self::Sales => 'Sales',
            self::Viewer => 'Viewer',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::SuperAdmin => 'danger',
            self::Admin => 'warning',
            self::ContentEditor => 'info',
            self::Sales => 'success',
            self::Viewer => 'gray',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $r): string => $r->value, self::cases());
    }
}
