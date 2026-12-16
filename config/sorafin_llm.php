<?php

return [
    'base_url' => env('SORAFIN_LLM_BASE_URL', 'https://api.groq.com/openai/v1'),
    'api_key' => env('SORAFIN_LLM_API_KEY'),
    'model' => env('SORAFIN_LLM_MODEL', 'llama-3.1-8b-instant'),
    'timeout_seconds' => (int) env('SORAFIN_LLM_TIMEOUT', 20),
];
