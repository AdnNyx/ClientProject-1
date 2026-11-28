<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EligibilityStatus;
use App\Enums\SidewallCondition;
use App\Enums\TirePosition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionTireItem extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'inspection_id',
        'tire_position',
        'pressure_psi',
        'pressure_kpa',
        'tread_depth_mm',
        'sidewall_condition',
        'item_status',
        'evaluation_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tire_position' => TirePosition::class,
            'sidewall_condition' => SidewallCondition::class,
            'item_status' => EligibilityStatus::class,
            'pressure_psi' => 'decimal:2',
            'pressure_kpa' => 'decimal:2',
            'tread_depth_mm' => 'decimal:2',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class, 'inspection_id');
    }
}
