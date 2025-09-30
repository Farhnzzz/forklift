<?php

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
        Schema::create('forklifts', function (Blueprint $table) {
            $table->id();
            $table->string('unit_id')->unique();
            $table->string('operator')->nullable();
            $table->enum('status', ['active', 'idle', 'offline', 'maintenance'])->default('offline');
            $table->double('current_latitude')->nullable();
            $table->double('current_longitude')->nullable();
            $table->double('current_speed')->default(0);
            $table->double('avg_speed')->default(0);
            $table->foreignId('current_area_id')->nullable()->constrained('warehouse_areas')->nullOnDelete();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forklifts');
    }
};
