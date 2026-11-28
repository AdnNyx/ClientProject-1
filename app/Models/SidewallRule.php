<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EligibilityStatus;
use App\Enums\SidewallCondition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SidewallRule extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'condition_code',
        'label',
        'resulting_status',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condition_code' => SidewallCondition::class,
            'resulting_status' => EligibilityStatus::class,
        ];
    }
}
