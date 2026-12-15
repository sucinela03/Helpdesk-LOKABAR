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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();

            // Identitas tiket
            $table->string('ticket_number')->unique();

            // Pelapor
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Informasi tiket
            $table->string('title');
            $table->text('description');

            // Kategori & subkategori
            $table->string('category');
            $table->string('subcategory')->nullable();

            // Prioritas & status
            $table->enum('priority', [
                'rendah',
                'sedang',
                'tinggi',
                'kritis',
            ])->default('sedang');

            $table->enum('status', [
                'baru',
                'diverifikasi',
                'diproses',
                'menunggu',
                'selesai',
                'ditutup',
            ])->default('baru');

            // Lokasi masalah
            $table->string('location')->nullable();

            // Petugas yang menangani
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // SLA
            $table->timestamp('sla_deadline')->nullable();

            // Waktu penyelesaian
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
