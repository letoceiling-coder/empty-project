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
        Schema::table('media', function (Blueprint $table) {
            $table->foreignId('sketch_id')->nullable()->after('folder_id')->constrained()->onDelete('cascade');
            $table->string('image_type', 20)->nullable()->after('type'); // calc, cut, png, svg, preview
            $table->index('sketch_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropForeign(['sketch_id']);
            $table->dropIndex(['sketch_id']);
            $table->dropColumn(['sketch_id', 'image_type']);
        });
    }
};
