<?php

namespace App\Domain\Advisor\Llm;

use App\Domain\Advisor\AdvisorReply;
use App\Support\Money;

/** Nhờ LLM viết lời tư vấn, chỉ từ danh sách sản phẩm hoặc đoạn kiến thức backend đưa vào. */
class ReplyWriter
{
    public function __construct(private readonly LlmClient $llm) {}

    /** @throws LlmUnavailable */
    public function write(string $question, AdvisorReply $draft): string
    {
        return $this->llm->chat([
            ['role' => 'system', 'content' => 'Bạn là nhân viên tư vấn của cửa hàng chè Thái Nguyên. Trả lời bằng tiếng Việt, thân thiện, tối đa 120 từ, không dùng markdown. '
                .'Chỉ dùng thông tin trong phần DỮ LIỆU; không nêu sản phẩm, mã, giá hay chính sách nào khác; không nói chè chữa được bệnh. '
                .'Nếu DỮ LIỆU ghi không có sản phẩm phù hợp thì nói rõ là không có và gợi ý khách đổi ngân sách hoặc loại chè.'],
            ['role' => 'user', 'content' => 'Câu hỏi: '.PiiScrubber::scrub($question)."\n\nDỮ LIỆU:\n".$this->context($draft)],
        ]);
    }

    private function context(AdvisorReply $draft): string
    {
        $lines = [];
        foreach ($draft->matches as $m) {
            $v = $m->variant;
            $lines[] = "- {$v->product->name} ({$v->label()}), mã {$v->sku}, giá ".Money::vnd($v->price).'. Lý do: '.implode('; ', $m->reasons);
        }
        foreach ($draft->knowledge as $k) {
            $lines[] = "- {$k->title}: {$k->content}";
        }
        if ($lines === []) {
            $lines[] = 'Không có sản phẩm phù hợp. Gợi ý dựng sẵn: '.$draft->text;
        }
        if ($draft->followUp) {
            $lines[] = 'Hỏi thêm khách: '.$draft->followUp;
        }

        return implode("\n", $lines);
    }
}
