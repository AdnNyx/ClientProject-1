<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class UnitConverter
{
    public const PSI_TO_KPA_FACTOR = 6.89476;
    public const KPA_TO_PSI_FACTOR = 0.145038;

    public static function psiToKpa(float|int|string $psi): float
    {
        return round((float) $psi * self::PSI_TO_KPA_FACTOR, 2);
    }

    public static function kpaToPsi(float|int|string $kpa): float
    {
        return round((float) $kpa * self::KPA_TO_PSI_FACTOR, 2);
    }

    /**
     * Mengonversi input tekanan angin ke pasangan PSI dan kPa dengan presisi 2 desimal.
     *
     * @return array{pressure_psi: float, pressure_kpa: float}
     */
    public static function normalizePressure(float|int|string $value, string $unit): array
    {
        $numericValue = round((float) $value, 2);

        return match ($unit) {
            'PSI' => [
                'pressure_psi' => $numericValue,
                'pressure_kpa' => self::psiToKpa($numericValue),
            ],
            'kPa' => [
                'pressure_psi' => self::kpaToPsi($numericValue),
                'pressure_kpa' => $numericValue,
            ],
            default => throw new InvalidArgumentException("Satuan tekanan '{$unit}' tidak didukung. Gunakan PSI atau kPa."),
        };
    }

    public static function formatDecimal(float|int|string $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
