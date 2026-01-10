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
        Schema::table('rooms', function (Blueprint $table) {
            // Делаем user_id и client_address_id nullable для общих помещений
            $table->foreignId('client_address_id')->nullable()->change();
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Удаляем помещения с NULL значениями перед откатом
        \App\Models\Room::whereNull('user_id')->orWhereNull('client_address_id')->delete();
        
        Schema::table('rooms', function (Blueprint $table) {
            $table->foreignId('client_address_id')->nullable(false)->change();
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};

