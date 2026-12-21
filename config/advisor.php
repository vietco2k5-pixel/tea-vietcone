<?php

// Trợ lý chọn chè. Nhà cung cấp LLM tương thích OpenAI: OpenRouter hoặc OrcaRouter. Thiếu khóa thì chạy theo luật.
// LLM_PROVIDER bỏ trống: dùng OpenRouter nếu có OPENROUTER_API_KEY, không thì OrcaRouter.
$provider = (string) env('LLM_PROVIDER', '') ?: ((string) env('OPENROUTER_API_KEY', '') !== '' ? 'openrouter' : 'orcarouter');
$openrouter = $provider === 'openrouter';

return [
    'provider' => $provider,
    'base_url' => rtrim((string) ($openrouter
        ? env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1')
        : env('ORCAROUTER_BASE_URL', 'https://api.orcarouter.ai/v1')), '/'),
    'api_key' => $openrouter ? env('OPENROUTER_API_KEY') : env('ORCAROUTER_API_KEY'),
    'model' => $openrouter ? env('OPENROUTER_MODEL', 'meta/muse-ember-1.1:free') : env('ORCAROUTER_MODEL', 'orcarouter/free'),
    // Danh sách model thử tiếp khi model chính trả 429 (giới hạn tốc độ), ngăn cách bằng dấu phẩy.
    'fallback_models' => $openrouter ? env('OPENROUTER_FALLBACK_MODELS', '') : env('ORCAROUTER_FALLBACK_MODELS', 'orcarouter/free'),
    // OpenRouter dùng hai header này để ghi nhận ứng dụng gọi (không bắt buộc).
    'app_url' => env('APP_URL'),
    'app_name' => env('APP_NAME', 'Che Viet Tan Cuong'),
    'timeout' => (int) env('ADVISOR_LLM_TIMEOUT', 8),
];
