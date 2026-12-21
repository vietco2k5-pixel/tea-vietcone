<?php

// Trợ lý chọn chè. Nhà cung cấp LLM: OrcaRouter (tương thích OpenAI). Thiếu khóa thì chạy theo luật.
return [
    'base_url' => rtrim((string) env('ORCAROUTER_BASE_URL', 'https://api.orcarouter.ai/v1'), '/'),
    'api_key' => env('ORCAROUTER_API_KEY'),
    'model' => env('ORCAROUTER_MODEL', 'orcarouter/free'),
    // Danh sách model thử tiếp khi model chính trả 429 (giới hạn tốc độ), ngăn cách bằng dấu phẩy.
    'fallback_models' => env('ORCAROUTER_FALLBACK_MODELS', 'orcarouter/free'),
    'timeout' => (int) env('ADVISOR_LLM_TIMEOUT', 8),
];
