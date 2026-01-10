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
        Schema::create('colors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // NULL = общий, NOT NULL = личный
            $table->string('name')->nullable();
            $table->string('hex', 7); // HEX код цвета (#FFFFFF)
            $table->string('rgb')->nullable(); // RGB значение
            $table->integer('order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            
            $table->index(['user_id', 'active']); // Для поиска своих + общих
            $table->unique(['user_id', 'hex'], 'unique_color_hex_per_user'); // Уникальность HEX в рамках пользователя
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('colors');
    }
};
