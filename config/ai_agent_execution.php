<?php

return [
    // Hard limits for the admin-only execution console. Student APIs are not part of AI-003.
    'enabled' => env('LEBD_AI_EXECUTION_ENABLED', true),
    'daily_request_limit_per_provider' => (int) env('LEBD_AI_DAILY_LIMIT_PER_PROVIDER', 100),
    'max_prompt_characters' => 6000,
    'max_output_tokens' => 1200,
    'timeout_seconds' => 45,
    'connect_timeout_seconds' => 10,
    'providers' => [
        'gemini' => ['free_eligible' => true, 'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models'],
        'groq' => ['free_eligible' => true, 'endpoint' => 'https://api.groq.com/openai/v1/chat/completions'],
        // Paid provider remains hard-locked until Budget & Usage is released.
        'openai' => ['free_eligible' => false, 'locked' => true],
    ],
];
