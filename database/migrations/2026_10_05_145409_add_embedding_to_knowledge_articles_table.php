<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('knowledge_articles', function (Blueprint $table) {
            // Simpan vector sebagai JSON
            // Format: [0.123, -0.456, 0.789, ...]
            $table->json('embedding')->nullable()->after('content');

            // Hash dari content untuk deteksi perubahan
            $table->string('content_hash', 64)->nullable()->after('embedding');

            // Kapan embedding terakhir digenerate
            $table->timestamp('embedded_at')->nullable()->after('content_hash');

            // Index untuk cari cepat
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('knowledge_articles', function (Blueprint $table) {
            $table->dropColumn(['embedding', 'content_hash', 'embedded_at']);
        });
    }
};