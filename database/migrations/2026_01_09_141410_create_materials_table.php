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
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // NULL = общий, NOT NULL = личный (свои цены)
            $table->foreignId('texture_id')->constrained()->onDelete('cascade');
            $table->foreignId('manufacturer_id')->constrained()->onDelete('cascade');
            $table->foreignId('color_id')->constrained()->onDelete('cascade');
            $table->integer('width'); // Ширина в см
            $table->string('name')->nullable(); // Название материала
            $table->decimal('price', 10, 2)->default(0); // Цена для клиента (для этого пользователя)
            $table->decimal('price_dealer', 10, 2)->nullable(); // Цена для дилера (для этого пользователя)
            $table->decimal('price_montage', 10, 2)->nullable(); // Цена для монтажника (для этого пользователя)
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            // Индекс для поиска материалов пользователя (свои + общие где user_id = NULL)
            $table->index(['user_id', 'texture_id', 'manufacturer_id', 'color_id', 'width', 'active'], 'materials_composite_idx');
            // Уникальность комбинации в рамках пользователя
            $table->unique(['user_id', 'texture_id', 'manufacturer_id', 'color_id', 'width'], 'unique_material_per_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
