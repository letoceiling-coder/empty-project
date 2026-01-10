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
        Schema::create('types_of_work', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // NULL = общий, NOT NULL = личный (свои работы и цены)
            $table->string('name');
            $table->foreignId('group_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('kind_id')->constrained()->onDelete('restrict');
            $table->foreignId('unit_id')->constrained()->onDelete('restrict');
            $table->decimal('price', 10, 2)->default(0); // Цена для клиента (для этого пользователя)
            $table->decimal('price_dealer', 10, 2)->nullable(); // Цена для дилера (для этого пользователя)
            $table->decimal('price_montage', 10, 2)->nullable(); // Цена для монтажника (для этого пользователя)
            $table->text('description')->nullable();
            $table->integer('order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            // Индекс для поиска работ пользователя (свои + общие)
            $table->index(['user_id', 'kind_id', 'group_id', 'active']);
            // Уникальность названия в рамках пользователя и группы
            $table->unique(['user_id', 'group_id', 'name'], 'unique_work_name_per_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('types_of_work');
    }
};
