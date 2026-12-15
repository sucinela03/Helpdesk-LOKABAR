<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip')->nullable()->unique()->after('name');
            $table->string('jabatan')->nullable()->after('email');
            $table->foreignId('unit_id')
                ->nullable()
                ->after('role_id')
                ->constrained('units')
                ->nullOnDelete();
            $table->string('no_hp')->nullable()->after('unit_id');
            $table->boolean('is_active')->default(true)->after('no_hp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
            $table->dropColumn([
                'nip',
                'jabatan',
                'unit_id',
                'no_hp',
                'is_active',
            ]);
        });
    }
};
