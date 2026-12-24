<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiClient
{
    public function generate(string $prompt): ?string
    {
        $response = $this->request($prompt, trim((string) config('services.gemini.model')));
        if ($response === null) {
            return null;
        }

        if (! $response->successful()) {
            return $this->unavailable('http_response', $response->status());
        }

        $parts = $response->json('candidates.0.content.parts');
        $text = [];
        foreach (is_array($parts) ? $parts : [] as $part) {
            if (is_string($part['text'] ?? null) && empty($part['thought'])) {
                $text[] = $part['text'];
            }
        }

        $analysis = trim(implode('', $text));

        return $analysis === '' ? $this->unavailable('response_parsing', $response->status()) : $analysis;
    }

    private function request(string $prompt, string $model): ?Response
    {
        $key = trim((string) config('services.gemini.key'));

        if ($key === '' || ! preg_match('/\A[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*\z/', $model)) {
            return $this->unavailable('configuration');
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['x-goog-api-key' => $key])
                ->withoutRedirecting()
                ->connectTimeout(5)
                ->timeout(20)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [['text' => $prompt]],
                    ]],
                ]);
        } catch (ConnectionException) {
            return $this->unavailable('connection');
        }

        return $response;
    }

    private function unavailable(string $category, ?int $status = null): ?string
    {
        $context = ['category' => $category];
        if ($status !== null) {
            $context['status'] = $status;
        }

        Log::warning('Gemini analysis unavailable', $context);

        return null;
    }
}
