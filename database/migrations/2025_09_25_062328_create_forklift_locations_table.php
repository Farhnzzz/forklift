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
        Schema::create('forklift_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forklift_id')->constrained()->cascadeOnDelete();
            $table->double('latitude');
            $table->double('longitude');
            $table->double('speed')->default(0);
            $table->integer('heading')->nullable();
            $table->boolean('is_stopped')->default(false);
            $table->foreignId('area_id')->nullable()->constrained('warehouse_areas')->nullOnDelete();
            $table->timestamps();
            
            $table->index(['forklift_id', 'created_at']);
            $table->index('area_id');
            $table->index(['is_stopped', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forklift_locations');
    }
};
