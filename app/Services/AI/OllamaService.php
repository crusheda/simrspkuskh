<?php

namespace App\Services\AI;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OllamaService
{
    protected function client(): PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->connectTimeout(config('ai.ollama.connect_timeout', 10))
            ->timeout(config('ai.ollama.timeout', 180));
    }

    protected function baseUrl(): string
    {
        return rtrim(config('ai.ollama.base_url'), '/');
    }

    public function health(): array
    {
        $response = $this->client()->get(
            $this->baseUrl() . '/api/tags'
        );

        $response->throw();

        return $response->json() ?? [];
    }

    public function models(): array
    {
        return $this->health()['models'] ?? [];
    }

    /**
     * Mengirim percakapan ke Ollama.
     *
     * $format:
     * - null  : respons normal
     * - json  : respons JSON
     * - array : JSON schema jika diperlukan
     */
    public function chat(
        array $messages,
        array $options = [],
        string|array|null $format = null
    ): array {
        $payload = [
            'model' => config('ai.ollama.model'),
            'messages' => $messages,
            'stream' => false,
            'keep_alive' => config('ai.ollama.keep_alive', '5m'),
            'options' => array_merge(
                config('ai.ollama.options', []),
                $options
            ),
        ];

        if ($format !== null) {
            $payload['format'] = $format;
        }

        $response = $this->client()->post(
            $this->baseUrl() . '/api/chat',
            $payload
        );

        $response->throw();

        $result = $response->json();

        if (
            !is_array($result) ||
            !isset($result['message']['content']) ||
            !is_string($result['message']['content'])
        ) {
            throw new RuntimeException(
                'Ollama tidak memberikan respons yang valid.'
            );
        }

        return $result;
    }
}
