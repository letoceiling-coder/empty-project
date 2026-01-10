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
        Schema::create('estimates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sketch_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            
            // Итоговые суммы
            $table->decimal('total_client', 12, 2)->default(0); // Итого для клиента
            $table->decimal('total_dealer', 12, 2)->nullable(); // Итого для дилера
            $table->decimal('total_montage', 12, 2)->nullable(); // Итого для монтажника
            
            $table->enum('status', ['draft', 'approved', 'sent', 'paid', 'cancelled'])->default('draft');
            $table->date('date')->nullable(); // Дата сметы
            $table->date('valid_until')->nullable(); // Смета действительна до
            $table->text('notes')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['user_id', 'client_id']);
            $table->index(['status', 'created_at']);
            $table->index('sketch_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('estimates');
    }
};
