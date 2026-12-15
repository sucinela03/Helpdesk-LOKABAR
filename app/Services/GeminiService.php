<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    public function ask(string $prompt): string
    {
        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model', 'gemini-3.8-flash');

        if (blank($apiKey)) {
            throw new RuntimeException(
                'GEMINI_API_KEY belum dikonfigurasi.'
            );
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

       $response = Http::connectTimeout(10)
    ->timeout(20)
    ->retry(
        1,
        1000,
        function ($exception, $request) {
            return $exception instanceof \Illuminate\Http\Client\ConnectionException;
        },
        throw: false
    )
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            [
                                'text' => $prompt,
                            ],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'maxOutputTokens' => (int) env('AI_MAX_TOKENS', 1000),
                    'temperature' => 0.2,
                ],
            ]);

        return $this->handleResponse($response);
    }

    private function handleResponse(Response $response): string
    {
        if ($response->successful()) {
            $text = $response->json(
                'candidates.0.content.parts.0.text'
            );

            if (blank($text)) {
                throw new RuntimeException(
                    'Gemini berhasil merespons, tetapi tidak memberikan jawaban.'
                );
            }

            return trim($text);
        }

        $status = $response->status();

        if ($status === 503) {
            throw new RuntimeException(
                'Gemini sedang mengalami beban tinggi. ' .
                'Silakan coba lagi beberapa saat kemudian.'
            );
        }

        if ($status === 401 || $status === 403) {
            throw new RuntimeException(
                'API Key Gemini tidak valid atau tidak memiliki akses.'
            );
        }

        if ($status === 429) {
            throw new RuntimeException(
                'Batas penggunaan Gemini telah tercapai. ' .
                'Silakan coba lagi nanti.'
            );
        }

        throw new RuntimeException(
            'Gagal menghubungi Gemini: ' . $response->body()
        );
    }
}