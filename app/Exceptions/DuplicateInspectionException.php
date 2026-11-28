<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class DuplicateInspectionException extends RuntimeException
{
    public function __construct(string $message = 'Pengujian identik untuk kendaraan ini baru saja disimpan dalam 30 detik terakhir. Harap periksa riwayat pengujian.')
    {
        parent::__construct($message);
    }
}
