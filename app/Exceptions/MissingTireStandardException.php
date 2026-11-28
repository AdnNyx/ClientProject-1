<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\VehicleCategory;
use RuntimeException;

class MissingTireStandardException extends RuntimeException
{
    public function __construct(VehicleCategory $category)
    {
        parent::__construct(
            "Standar kelayakan ban aktif untuk kategori {$category->label()} belum dikonfigurasi. Hubungi Supervisor PKB untuk mengaturnya di menu Standar Ban."
        );
    }
}
