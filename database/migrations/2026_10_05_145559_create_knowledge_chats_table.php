<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_chats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Session ID untuk grouping percakapan
            $table->string('session_id', 64)->index();

            $table->text('question');
            $table->text('answer')->nullable();

            // Artikel yang jadi sumber (JSON array of IDs)
            $table->json('source_article_ids')->nullable();

            // Apakah AI menemukan jawaban?
            $table->boolean('found_answer')->default(false);

            // Berapa lama proses (ms)
            $table->integer('response_time_ms')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_chats');
    }
};