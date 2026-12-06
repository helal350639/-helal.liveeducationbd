<?php

return [
    /*
     * Provider endpoints are fixed server-side. Admins cannot enter arbitrary
     * URLs, preventing the connection tester from becoming an SSRF proxy.
     */
    'providers' => [
        'gemini' => [
            'name' => 'Google Gemini',
            'default_model' => 'gemini-2.0-flash',
            'test_url' => 'https://generativelanguage.googleapis.com/v1beta/models',
            'auth' => 'query',
            'free_tier' => true,
        ],
        'groq' => [
            'name' => 'Groq',
            'default_model' => 'llama-3.3-70b-versatile',
            'test_url' => 'https://api.groq.com/openai/v1/models',
            'auth' => 'bearer',
            'free_tier' => true,
        ],
        'openai' => [
            'name' => 'OpenAI',
            'default_model' => 'gpt-4o-mini',
            'test_url' => 'https://api.openai.com/v1/models',
            'auth' => 'bearer',
            'free_tier' => false,
        ],
    ],
];
