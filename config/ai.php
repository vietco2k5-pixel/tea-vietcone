<?php

// Agentic AI Harness + Contextual Hybrid RAG cho trợ lý chè. LLM và embedding cùng gọi qua OrcaRouter (config/advisor.php).
return [
    'harness' => [
        'enabled' => (bool) env('AI_HARNESS_ENABLED', true),
        // Tổng thời gian một lượt chat (giây), gồm mọi vòng gọi công cụ.
        'timeout' => (int) env('AI_HARNESS_TIMEOUT', 25),
        'max_steps' => (int) env('AI_HARNESS_MAX_STEPS', 4),
        'history_messages' => (int) env('AI_HARNESS_HISTORY', 24),
        'temperature' => (float) env('AI_HARNESS_TEMPERATURE', 0.2),
    ],

    'kb' => [
        // voyage | orcarouter; bỏ trống = voyage nếu có VOYAGE_API_KEY, không thì orcarouter.
        'embedding_provider' => env('AI_EMBEDDING_PROVIDER', ''),
        // Chỉ dùng khi nhà cung cấp là orcarouter; trống thì tắt vector (chỉ BM25). Voyage dùng ai.voyage.model.
        'embedding_model' => env('AI_EMBEDDING_MODEL', ''),
        'embedding_dimensions' => (int) env('AI_EMBEDDING_DIMENSIONS', 512),
        // Token ước tính tối đa mỗi lần gọi embedding (Voyage chưa thêm thanh toán: 10K token/phút, 3 lượt/phút).
        'embedding_batch_tokens' => (int) env('AI_EMBEDDING_BATCH_TOKENS', 8000),
        // Chờ khi bị 429 mà nhà cung cấp không gửi Retry-After; nút đồng bộ ở trang quản trị chờ tối đa embedding_http_wait giây.
        'embedding_retry_seconds' => 21,
        'embedding_http_wait' => (int) env('AI_EMBEDDING_HTTP_WAIT', 40),
        'contextualize_llm' => (bool) env('AI_KB_CONTEXTUALIZE_LLM', false),
        // Tự đồng bộ (delta) khi lần đồng bộ trước cũ hơn số phút này; 0 = chỉ đồng bộ tay.
        'auto_sync_minutes' => (int) env('AI_KB_AUTO_SYNC_MINUTES', 60),
        'chunk_chars' => 900,
        'rrf_k' => 40,
        'bm25_weight' => 1.2,
        'vector_weight' => 1.0,
    ],

    // Voyage AI (embedding). Model đa ngôn ngữ, hỗ trợ tiếng Việt; output_dimension 256/512/1024/2048.
    'voyage' => [
        'api_key' => env('VOYAGE_API_KEY'),
        'base_url' => env('VOYAGE_BASE_URL', 'https://api.voyageai.com/v1'),
        'model' => env('VOYAGE_EMBEDDING_MODEL', 'voyage-4'),
    ],

    'hitl' => [
        'max_total' => (int) env('AI_HITL_MAX_TOTAL', 3_000_000),
        'cod_max_total' => (int) env('AI_HITL_COD_MAX', 1_500_000),
        'line_quantity' => (int) env('AI_HITL_LINE_QTY', 10),
        'total_quantity' => (int) env('AI_HITL_TOTAL_QTY', 20),
    ],

    // Đề xuất chưa xác nhận hết hạn sau số phút này.
    'proposal_ttl_minutes' => (int) env('AI_PROPOSAL_TTL', 30),
];
