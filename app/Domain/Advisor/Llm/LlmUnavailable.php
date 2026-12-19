<?php

namespace App\Domain\Advisor\Llm;

use RuntimeException;

/** LLM không dùng được (thiếu khóa, lỗi mạng, HTTP lỗi, quá thời gian chờ, JSON hỏng). Trợ lý chuyển sang luật. */
class LlmUnavailable extends RuntimeException {}
