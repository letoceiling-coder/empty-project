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
        Schema::create('sketch_inner_cutouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
            $table->json('geometry_data');
            $table->enum('type', ['ellipse', 'rectangle', 'rhomb'])->nullable();
            $table->decimal('length', 10, 2)->default(0); // Длина периметра выреза (м)
            $table->decimal('area', 10, 2)->default(0); // Площадь выреза (м²)
            $table->integer('order')->default(0);
            $table->timestamps();
            
            $table->index(['sketch_id', 'order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sketch_inner_cutouts');
    }
};
