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
        Schema::create('sketch_walls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
            $table->json('geometry_data'); // JSON с координатами из paper.js exportJSON
            $table->decimal('length', 10, 2)->default(0); // Длина стены (м)
            $table->integer('order')->default(0); // Порядок в чертеже
            $table->string('name')->nullable(); // Название стены (AB, BC, и т.д.)
            $table->timestamps();
            
            $table->index(['sketch_id', 'order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sketch_walls');
    }
};
