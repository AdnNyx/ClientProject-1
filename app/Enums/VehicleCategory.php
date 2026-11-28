<?php

declare(strict_types=1);

namespace App\Enums;

enum VehicleCategory: string
{
    case MOBIL_PENUMPANG = 'mobil_penumpang';
    case BUS = 'bus';
    case MOBIL_BARANG = 'mobil_barang';
    case KERETA_GANDENGAN = 'kereta_gandengan';

    public function label(): string
    {
        return match ($this) {
            self::MOBIL_PENUMPANG => 'Mobil Penumpang',
            self::BUS => 'Bus',
            self::MOBIL_BARANG => 'Mobil Barang',
            self::KERETA_GANDENGAN => 'Kereta Gandengan / Tempelan',
        };
    }

    /**
     * Preset default konfigurasi sumbu dan ban sesuai kategori kendaraan.
     *
     * @return array{axle_count: int, tire_count: int}
     */
    public function defaultConfiguration(): array
    {
        return match ($this) {
            self::MOBIL_PENUMPANG => ['axle_count' => 2, 'tire_count' => 4],
            self::BUS, self::MOBIL_BARANG, self::KERETA_GANDENGAN => ['axle_count' => 2, 'tire_count' => 6],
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
