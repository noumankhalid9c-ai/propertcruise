<?php

return [
    'provider' => env('AI_PROVIDER', 'auto'), // auto | gemini | openai | parser
    'gemini_api_key' => env('GEMINI_API_KEY'),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
    'openai_api_key' => env('OPENAI_API_KEY'),
    'openai_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    'verify_ssl' => env('AI_VERIFY_SSL', env('GOOGLE_SHEETS_VERIFY_SSL', true)),
];
