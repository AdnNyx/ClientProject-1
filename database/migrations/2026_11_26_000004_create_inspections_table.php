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
        Schema::create('inspections', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('inspection_code', 32)->unique();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('inspected_at')->index();
            $table->enum('overall_status', EligibilityStatus::values())->index();
            $table->text('summary_notes')->nullable();
            $table->json('standard_snapshot_json');
            $table->timestamps();

            $table->index(['vehicle_id', 'inspected_at'], 'idx_inspections_vehicle_date');
            $table->index(['overall_status', 'inspected_at'], 'idx_inspections_status_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
