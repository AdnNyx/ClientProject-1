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
        Schema::create('vehicles', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('test_number', 40)->unique();
            $table->string('plate_number', 20)->unique();
            $table->string('chassis_number', 50)->unique();
            $table->enum('vehicle_category', VehicleCategory::values())->index();
            $table->string('brand', 60);
            $table->string('model', 80);
            $table->unsignedSmallInteger('manufacture_year');
            $table->unsignedTinyInteger('axle_count')->default(2);
            $table->unsignedTinyInteger('tire_count')->default(4);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['test_number', 'plate_number'], 'idx_vehicles_test_plate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
