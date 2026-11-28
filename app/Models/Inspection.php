<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EligibilityStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inspection extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'inspection_code',
        'vehicle_id',
        'inspector_id',
        'inspected_at',
        'overall_status',
        'summary_notes',
        'standard_snapshot_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
            'overall_status' => EligibilityStatus::class,
            'standard_snapshot_json' => 'array',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id')->withTrashed();
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id')->withTrashed();
    }

    public function tireItems(): HasMany
    {
        return $this->hasMany(InspectionTireItem::class, 'inspection_id');
    }
}
