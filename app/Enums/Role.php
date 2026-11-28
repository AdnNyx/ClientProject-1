<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'admin';
    case PETUGAS = 'petugas';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin / Supervisor PKB',
            self::PETUGAS => 'Petugas Penguji',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
