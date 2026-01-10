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
        Schema::create('sketch_lighting', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sketch_id')->constrained()->onDelete('cascade');
            $table->json('geometry_data');
            $table->enum('type', ['light', 'chandelier'])->default('light');
            $table->integer('order')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['sketch_id', 'order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sketch_lighting');
    }
};
