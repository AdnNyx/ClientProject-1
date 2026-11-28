<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VehicleCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TireStandard extends Model
{
    /** @use HasFactory<\Database\Factories\TireStandardFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vehicle_category',
        'min_tread_depth_mm',
        'warning_tread_depth_mm',
        'min_pressure_psi',
        'max_pressure_psi',
        'pressure_tolerance_percent',
        'is_active',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vehicle_category' => VehicleCategory::class,
            'min_tread_depth_mm' => 'decimal:2',
            'warning_tread_depth_mm' => 'decimal:2',
            'min_pressure_psi' => 'decimal:2',
            'max_pressure_psi' => 'decimal:2',
            'pressure_tolerance_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
