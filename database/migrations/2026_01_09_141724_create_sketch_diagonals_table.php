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
        Schema::create('sketch_diagonals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
            $table->json('geometry_data');
            $table->decimal('length', 10, 2)->default(0);
            $table->integer('order')->default(0);
            $table->boolean('fixed')->default(false); // Зафиксирована ли диагональ
            $table->timestamps();
            
            $table->index(['sketch_id', 'order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sketch_diagonals');
    }
};
