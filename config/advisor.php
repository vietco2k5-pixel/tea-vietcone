<?php

// Trợ lý chọn chè. Nhà cung cấp LLM tương thích OpenAI: DeepSeek, OpenRouter hoặc OrcaRouter. Thiếu khóa thì chạy theo luật.
// LLM_PROVIDER bỏ trống: ưu tiên DeepSeek (có DEEPSEEK_API_KEY), rồi OpenRouter (có OPENROUTER_API_KEY), cuối cùng OrcaRouter.
$provider = (string) env('LLM_PROVIDER', '') ?: match (true) {
    (string) env('DEEPSEEK_API_KEY', '') !== '' => 'deepseek',
    (string) env('OPENROUTER_API_KEY', '') !== '' => 'openrouter',
    default => 'orcarouter',
};

$providers = [
    'deepseek' => [
        'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com'),
        'api_key' => env('DEEPSEEK_API_KEY'),
        // deepseek-flash: rẻ và nhanh, hỗ trợ gọi công cụ + JSON (bảng giá api-docs.deepseek.com/quick_start/pricing)
        'model' => env('DEEPSEEK_MODEL', 'deepseek-flash'),
        'fallback_models' => env('DEEPSEEK_FALLBACK_MODELS', ''),
        // Tắt chế độ suy nghĩ để trả lời nhanh và không phải gửi lại reasoning_content giữa các bước gọi công cụ.
        'extra' => (bool) env('DEEPSEEK_THINKING', false) ? [] : ['thinking' => ['type' => 'disabled']],
    ],
    'openrouter' => [
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'api_key' => env('OPENROUTER_API_KEY'),
        'model' => env('OPENROUTER_MODEL', 'meta/muse-ember-1.1:free'),
        'fallback_models' => env('OPENROUTER_FALLBACK_MODELS', ''),
        'extra' => [],
    ],
    'orcarouter' => [
        'base_url' => env('ORCAROUTER_BASE_URL', 'https://api.orcarouter.ai/v1'),
        'api_key' => env('ORCAROUTER_API_KEY'),
        'model' => env('ORCAROUTER_MODEL', 'orcarouter/free'),
        'fallback_models' => env('ORCAROUTER_FALLBACK_MODELS', 'orcarouter/free'),
        'extra' => [],
    ],
];
$p = $providers[$provider] ?? $providers['orcarouter'];

return [
    'provider' => $provider,
    'base_url' => rtrim((string) $p['base_url'], '/'),
    'api_key' => $p['api_key'],
    'model' => $p['model'],
    // Danh sách model thử tiếp khi model chính trả 429 (giới hạn tốc độ), ngăn cách bằng dấu phẩy.
    'fallback_models' => $p['fallback_models'],
    // Tham số thêm vào mọi request chat/completions của nhà cung cấp này.
    'extra' => $p['extra'],
    // OpenRouter dùng hai header này để ghi nhận ứng dụng gọi (không bắt buộc).
    'app_url' => env('APP_URL'),
    'app_name' => env('APP_NAME', 'Che Viet Tan Cuong'),
    'timeout' => (int) env('ADVISOR_LLM_TIMEOUT', 8),
];
