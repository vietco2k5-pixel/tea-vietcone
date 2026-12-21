<?php

namespace App\Console\Commands;

use App\Domain\Ai\Kb\KbSync;
use Illuminate\Console\Command;

/** Đồng bộ kho tri thức RAG từ sản phẩm, kiến thức chè và chính sách. */
class AiKbSync extends Command
{
    protected $signature = 'ai:kb-sync {--contextualize : Nhờ LLM viết ngữ cảnh cho đoạn mới (cần ORCAROUTER_API_KEY)} {--no-embed : Không tạo embedding}';

    protected $description = 'Đồng bộ kho tri thức của trợ lý AI (Contextual Hybrid RAG)';

    public function handle(KbSync $sync): int
    {
        if ($this->option('contextualize')) {
            config(['ai.kb.contextualize_llm' => true]);
        }
        // CLI không giới hạn thời gian: chờ theo Retry-After cho tới khi embed xong.
        $r = $sync->run(embed: ! $this->option('no-embed'), waitSeconds: 3600);
        $this->table(['Tài liệu', 'Đoạn', 'Đổi', 'Xóa', 'Đã embed', 'Model embedding'], [[
            $r['documents'], $r['chunks'], $r['changed'], $r['removed'], $r['embedded'], $r['embedding_model'] ?? '(tắt – chỉ BM25)',
        ]]);

        if ($r['embedding_error']) {
            $this->warn('Embedding dừng giữa chừng: '.$r['embedding_error'].' Còn '.$r['embedding_pending'].' đoạn, chạy lại lệnh để làm tiếp.');
        }

        return self::SUCCESS;
    }
}
