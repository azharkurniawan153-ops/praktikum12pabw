<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            // lokasi file sampul di storage
            $table->string('cover_path')->nullable()->after('stok');
            // nama asli file sampul
            $table->string('cover_name')->nullable()->after('cover_path');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['cover_path', 'cover_name']);
        });
    }
};
