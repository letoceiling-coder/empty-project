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
        Schema::create('sketches', function (Blueprint $table) {
            $table->id();
            
            // Связи
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->foreignId('client_address_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('room_id')->nullable()->constrained()->onDelete('set null');
            
            // Материалы
            $table->foreignId('texture_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('manufacturer_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('color_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('material_id')->nullable()->constrained()->onDelete('set null');
            
            // Основная информация
            $table->string('title')->nullable();
            $table->string('calc_id')->nullable(); // Внешний ID расчета
            $table->enum('status', ['draft', 'completed', 'archived'])->default('draft');
            
            // Параметры комнаты
            $table->decimal('room_area', 10, 2)->default(0); // Площадь комнаты (м²)
            $table->decimal('perimeter', 10, 2)->default(0); // Периметр комнаты (м)
            $table->decimal('perimeter_shrink', 10, 2)->default(0); // Периметр с учетом усадки (м)
            $table->integer('angles_count')->default(0); // Количество углов
            
            // Параметры материала
            $table->integer('width_final')->nullable(); // Финальная ширина материала (см)
            
            // Параметры полотна
            $table->decimal('sq_polotna', 10, 2)->default(0); // Площадь полотна (м²)
            $table->decimal('square_obrezkov', 10, 2)->default(0); // Площадь обрезков (м²)
            $table->decimal('p_usadki_final', 5, 3)->default(1); // Процент усадки (коэффициент)
            $table->decimal('angle_final', 5, 2)->default(0); // Финальный угол поворота (градусы)
            
            // Дополнительные параметры
            $table->decimal('curvilinear_length', 10, 2)->default(0); // Длина криволинейных участков (м)
            $table->decimal('inner_cutout_length', 10, 2)->default(0); // Длина внутренних вырезов (м)
            $table->boolean('seam')->default(false); // Флаг наличия шва
            $table->decimal('seam_length', 10, 2)->nullable(); // Длина шва (м)
            $table->decimal('seam_length_shrunk', 10, 2)->nullable(); // Длина шва с учетом усадки (м)
            
            // Геометрические данные (JSON)
            $table->json('drawing_data')->nullable(); // Основные данные чертежа (walls, diags, vertices, etc.)
            $table->json('polotna_data')->nullable(); // Данные о полотнах
            $table->json('cuts_json')->nullable(); // Данные о разрезах
            $table->json('lines_length')->nullable(); // Массив длин линий
            $table->json('optimized_data')->nullable(); // Оптимизированные данные для расчетов
            
            // Метаданные
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Индексы
            $table->index(['user_id', 'client_id']);
            $table->index(['status', 'created_at']);
            $table->index('room_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sketches');
    }
};
