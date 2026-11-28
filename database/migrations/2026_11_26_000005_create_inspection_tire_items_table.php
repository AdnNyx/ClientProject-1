<?php

declare(strict_types=1);

use App\Enums\EligibilityStatus;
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
        Schema::create('inspection_tire_items', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('inspection_id')->constrained('inspections')->cascadeOnDelete();
            $table->string('tire_position', 20);
            $table->decimal('pressure_psi', 6, 2);
            $table->decimal('pressure_kpa', 6, 2);
            $table->decimal('tread_depth_mm', 4, 2);
            $table->string('sidewall_condition', 30);
            $table->enum('item_status', EligibilityStatus::values());
            $table->string('evaluation_notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['inspection_id', 'tire_position'], 'uq_inspection_tire_pos');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspection_tire_items');
    }
};
