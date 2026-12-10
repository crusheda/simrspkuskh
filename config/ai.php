
<?php

return [

    'driver' => env('AI_DRIVER', 'ollama'),

    'ollama' => [
        'base_url' => env(
            'OLLAMA_BASE_URL',
            'http://127.0.0.1:11434'
        ),

        'model' => env('OLLAMA_MODEL', 'qwen3:4b'),

        'timeout' => (int) env('OLLAMA_TIMEOUT', 180),

        'connect_timeout' => (int) env(
            'OLLAMA_CONNECT_TIMEOUT',
            10
        ),

        'keep_alive' => env('OLLAMA_KEEP_ALIVE', '5m'),

        'options' => [
            'temperature' => 0.1,
            'num_ctx' => 8192,
        ],
    ],

];
