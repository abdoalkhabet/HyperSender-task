<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone');
            $table->string('license_number')->unique();
            $table->date('license_expiry');
            $table->boolean('is_available')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Performance Indexes - مهمة جداً للـ Business Logic
            $table->index(['company_id', 'is_active']);
            $table->index(['is_available', 'is_active']);
            $table->index('license_expiry');
            $table->index(['company_id', 'is_available', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
