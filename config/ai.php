<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Provider AI
    |--------------------------------------------------------------------------
    |
    | Pilih provider AI yang akan digunakan: 'gemini' atau 'openai'
    |
    */

    'provider' => env('AI_PROVIDER', 'gemini'),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Gemini (Google AI Studio)
    |--------------------------------------------------------------------------
    */

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'chat_model' => env('GEMINI_CHAT_MODEL', 'gemini-1.5-flash'),
        'embedding_model' => env('GEMINI_EMBEDDING_MODEL', 'text-embedding-004'),
        'endpoint' => 'https://generativelanguage.googleapis.com/v1beta',
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi OpenAI
    |--------------------------------------------------------------------------
    */

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'chat_model' => env('OPENAI_CHAT_MODEL', 'gpt-4o-mini'),
        'embedding_model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),
        'endpoint' => 'https://api.openai.com/v1',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pengaturan RAG (Retrieval Augmented Generation)
    |--------------------------------------------------------------------------
    */

    'rag' => [
        // Jumlah artikel yang dikirim ke LLM sebagai konteks
        'max_articles' => env('AI_MAX_ARTICLES', 5),

        // Batas minimal similarity (0-1). Artikel di bawah ini diabaikan
        'min_similarity' => env('AI_MIN_SIMILARITY', 0.6),

        // Panjang potongan konten artikel yang dikirim ke LLM
        'content_chunk_length' => 800,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pengaturan LLM
    |--------------------------------------------------------------------------
    */

    'llm' => [
        'max_tokens' => env('AI_MAX_TOKENS', 1000),
        'temperature' => 0.3, // 0 = deterministik, 1 = kreatif
        'timeout' => 30,      // detik
    ],

];