<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreignId('driver_id')->references('id')->on('drivers')->onDelete('cascade');
            $table->foreignId('vehicle_id')->references('id')->on('vehicles')->onDelete('cascade');

            // Trip Details
            $table->string('origin');
            $table->string('destination');
            $table->datetime('start_time');
            $table->datetime('end_time');

            // Duration & Distance
            $table->integer('estimated_duration')->nullable(); // in minutes
            $table->integer('actual_duration')->nullable(); // in minutes
            $table->decimal('distance', 8, 2)->nullable(); // in kilometers

            // Status
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])
                  ->default('scheduled');

            $table->text('notes')->nullable();
            $table->timestamps();

            // Performance Indexes - مهمة جداً للـ Overlap Detection
            $table->index(['driver_id', 'start_time', 'end_time']);
            $table->index(['vehicle_id', 'start_time', 'end_time']);
            $table->index(['company_id', 'status']);
            $table->index(['status', 'start_time']);
            $table->index(['start_time', 'end_time']);

            // Composite index للـ overlap queries (الأهم)
            $table->index(['driver_id', 'status', 'start_time', 'end_time'], 'driver_overlap_idx');
            $table->index(['vehicle_id', 'status', 'start_time', 'end_time'], 'vehicle_overlap_idx');

            // Monthly reporting index
            $table->index(['company_id', 'start_time', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
