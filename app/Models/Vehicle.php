<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VehicleCategory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    /** @use HasFactory<\Database\Factories\VehicleFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'test_number',
        'plate_number',
        'chassis_number',
        'vehicle_category',
        'brand',
        'model',
        'manufacture_year',
        'axle_count',
        'tire_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vehicle_category' => VehicleCategory::class,
            'manufacture_year' => 'integer',
            'axle_count' => 'integer',
            'tire_count' => 'integer',
        ];
    }

    protected function testNumber(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? strtoupper(trim($value)) : null,
        );
    }

    protected function plateNumber(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? strtoupper((string) preg_replace('/\s+/', ' ', trim($value))) : null,
        );
    }

    protected function chassisNumber(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? strtoupper(trim($value)) : null,
        );
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class, 'vehicle_id');
    }

    public function hasInspections(): bool
    {
        return $this->inspections()->exists();
    }
}
