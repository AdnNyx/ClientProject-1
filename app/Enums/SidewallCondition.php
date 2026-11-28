<?php

declare(strict_types=1);

namespace App\Enums;

enum SidewallCondition: string
{
    case NORMAL = 'normal';
    case RETAK = 'retak';
    case AUS_TIDAK_MERATA = 'aus_tidak_merata';
    case BENJOL = 'benjol';
    case SOBEK = 'sobek';

    public function label(): string
    {
        return match ($this) {
            self::NORMAL => 'Normal (Tidak Ada Kerusakan)',
            self::RETAK => 'Retak Halus (Ozone Cracking)',
            self::AUS_TIDAK_MERATA => 'Aus Tidak Merata (Uneven Wear)',
            self::BENJOL => 'Benjol (Bulging / Ply Separation)',
            self::SOBEK => 'Sobek / Terbuka Hingga Kawat',
        };
    }

    public function defaultResultingStatus(): EligibilityStatus
    {
        return match ($this) {
            self::NORMAL => EligibilityStatus::LAYAK,
            self::RETAK, self::AUS_TIDAK_MERATA => EligibilityStatus::PERLU_PERHATIAN,
            self::BENJOL, self::SOBEK => EligibilityStatus::TIDAK_LAYAK,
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
