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
        Schema::create('estimate_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estimate_id')->constrained()->onDelete('cascade');
            $table->foreignId('type_of_work_id')->nullable()->constrained('types_of_work')->onDelete('set null');
            $table->foreignId('material_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('kind_id')->constrained()->onDelete('restrict');
            $table->foreignId('unit_id')->constrained()->onDelete('restrict');
            
            // Данные позиции
            $table->string('name'); // Наименование
            $table->decimal('quantity', 10, 3)->default(0); // Количество
            $table->decimal('price_client', 10, 2)->default(0); // Цена для клиента
            $table->decimal('price_dealer', 10, 2)->nullable(); // Цена для дилера
            $table->decimal('price_montage', 10, 2)->nullable(); // Цена для монтажника
            
            // Итоги (можно вычислять или хранить)
            $table->decimal('total_client', 12, 2)->default(0); // quantity * price_client
            $table->decimal('total_dealer', 12, 2)->nullable();
            $table->decimal('total_montage', 12, 2)->nullable();
            
            $table->integer('order')->default(0); // Порядок в смете
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            $table->index(['estimate_id', 'order']);
            $table->index('kind_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('estimate_items');
    }
};
