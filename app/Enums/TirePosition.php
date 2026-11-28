<?php

declare(strict_types=1);

namespace App\Enums;

enum TirePosition: string
{
    case FL = 'FL';
    case FR = 'FR';
    case RL = 'RL';
    case RR = 'RR';
    case RL_IN = 'RL_IN';
    case RL_OUT = 'RL_OUT';
    case RR_IN = 'RR_IN';
    case RR_OUT = 'RR_OUT';
    case SPARE = 'SPARE';

    public function label(): string
    {
        return match ($this) {
            self::FL => 'Depan Kiri (FL)',
            self::FR => 'Depan Kanan (FR)',
            self::RL => 'Belakang Kiri (RL)',
            self::RR => 'Belakang Kanan (RR)',
            self::RL_IN => 'Belakang Kiri Dalam (RL-IN)',
            self::RL_OUT => 'Belakang Kiri Luar (RL-OUT)',
            self::RR_IN => 'Belakang Kanan Dalam (RR-IN)',
            self::RR_OUT => 'Belakang Kanan Luar (RR-OUT)',
            self::SPARE => 'Ban Cadangan (SPARE)',
        };
    }

    public function sortOrder(): int
    {
        return match ($this) {
            self::FL => 1,
            self::FR => 2,
            self::RL => 3,
            self::RR => 4,
            self::RL_IN => 5,
            self::RL_OUT => 6,
            self::RR_IN => 7,
            self::RR_OUT => 8,
            self::SPARE => 9,
        };
    }

    /**
     * @return list<self>
     */
    public static function positionsForTireCount(int $tireCount): array
    {
        return match (true) {
            $tireCount <= 4 => [self::FL, self::FR, self::RL, self::RR],
            $tireCount === 5 => [self::FL, self::FR, self::RL, self::RR, self::SPARE],
            $tireCount === 6 => [self::FL, self::FR, self::RL_IN, self::RL_OUT, self::RR_IN, self::RR_OUT],
            $tireCount === 7 => [self::FL, self::FR, self::RL_IN, self::RL_OUT, self::RR_IN, self::RR_OUT, self::SPARE],
            $tireCount === 8 => [self::FL, self::FR, self::RL, self::RR, self::RL_IN, self::RL_OUT, self::RR_IN, self::RR_OUT],
            default => self::cases(),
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
