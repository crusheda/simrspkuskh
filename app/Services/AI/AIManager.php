<?php

namespace App\Services\AI;

use InvalidArgumentException;

class AIManager
{
    public function __construct(
        protected OllamaService $ollama
    ) {}

    public function health(): array
    {
        return $this->ollama->health();
    }

    public function models(): array
    {
        return $this->ollama->models();
    }

    public function chat(
        array $messages,
        array $options = [],
        string|array|null $format = null
    ): array {
        if (config('ai.driver') !== 'ollama') {
            throw new InvalidArgumentException(
                'AI driver tidak didukung.'
            );
        }

        return $this->ollama->chat(
            $messages,
            $options,
            $format
        );
    }

    public function ask(
        string $prompt,
        ?string $systemPrompt = null
    ): string {
        $messages = [];

        if ($systemPrompt) {
            $messages[] = [
                'role' => 'system',
                'content' => $systemPrompt,
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $prompt,
        ];

        $result = $this->chat($messages);

        return $result['message']['content'];
    }
}
