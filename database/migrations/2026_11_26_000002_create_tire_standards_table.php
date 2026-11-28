<?php

declare(strict_types=1);

use App\Enums\VehicleCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tire_standards', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->enum('vehicle_category', VehicleCategory::values())->index();
            $table->decimal('min_tread_depth_mm', 4, 2);
            $table->decimal('warning_tread_depth_mm', 4, 2);
            $table->decimal('min_pressure_psi', 6, 2);
            $table->decimal('max_pressure_psi', 6, 2);
            $table->decimal('pressure_tolerance_percent', 5, 2)->default(10.00);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['vehicle_category', 'is_active'], 'idx_tire_standards_cat_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tire_standards');
    }
};
