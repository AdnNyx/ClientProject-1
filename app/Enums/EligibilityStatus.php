<?php

declare(strict_types=1);

namespace App\Enums;

enum EligibilityStatus: string
{
    case LAYAK = 'LAYAK';
    case PERLU_PERHATIAN = 'PERLU_PERHATIAN';
    case TIDAK_LAYAK = 'TIDAK_LAYAK';

    public function label(): string
    {
        return match ($this) {
            self::LAYAK => 'Layak Jalan',
            self::PERLU_PERHATIAN => 'Perlu Perhatian',
            self::TIDAK_LAYAK => 'Tidak Layak Jalan',
        };
    }

    public function severityWeight(): int
    {
        return match ($this) {
            self::LAYAK => 1,
            self::PERLU_PERHATIAN => 2,
            self::TIDAK_LAYAK => 3,
        };
    }

    public static function worstOf(self ...$statuses): self
    {
        $worst = self::LAYAK;

        foreach ($statuses as $status) {
            if ($status->severityWeight() > $worst->severityWeight()) {
                $worst = $status;
            }
        }

        return $worst;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
