<?php

namespace App\Domain\Ai\Kb;

use App\Domain\Advisor\Llm\LlmUnavailable;
use App\Domain\Advisor\Llm\OrcaRouterClient;
use App\Support\VietnameseText;

/**
 * Contextual Retrieval: thêm 2 dòng ngữ cảnh trước mỗi đoạn (đoạn thuộc tài liệu nào, mục nào + từ khóa đồng nghĩa)
 * để BM25 và vector hiểu được đoạn khi tách khỏi tài liệu.
 * Mặc định dựng xác định (không tốn quota). Bật AI_KB_CONTEXTUALIZE_LLM thì nhờ LLM viết, có bộ kiểm:
 * đúng 2 dòng, không lời dẫn thừa, không số nào không có trong tài liệu gốc; sai thì dùng bản xác định.
 */
class Contextualizer
{
    /** Từ đồng nghĩa Việt/Anh theo chủ đề, giúp khớp câu hỏi dùng chữ khác. */
    private const SYNONYMS = [
        'giao hang' => 'ship, vận chuyển, phí ship, giao tận nơi, delivery',
        'thanh toan' => 'trả tiền, chuyển khoản, QR, SePay, COD, payment',
        'sepay' => 'chuyển khoản ngân hàng, mã QR, VietQR, tự xác nhận',
        'huy' => 'hủy đơn, huỷ, cancel, không mua nữa',
        'doi tra' => 'trả hàng, hoàn tiền, refund, đổi hàng',
        'pha' => 'cách pha, nhiệt độ nước, ấm chén, brew',
        'bao quan' => 'cất giữ, để lâu, chống ẩm, storage',
        'qua bieu' => 'quà tặng, biếu, hộp quà, gift',
        'bao mat' => 'thông tin cá nhân, quyền riêng tư, privacy',
        'tro ly' => 'AI, chatbot, tư vấn tự động',
    ];

    public function __construct(private readonly OrcaRouterClient $llm) {}

    public function deterministic(KbDocument|array $doc, string $heading, string $content): string
    {
        $title = is_array($doc) ? $doc['title'] : $doc->title;
        $type = is_array($doc) ? $doc['doc_type'] : $doc->doc_type;
        $meta = is_array($doc) ? ($doc['meta'] ?? []) : ($doc->meta ?? []);
        $line1 = 'Đoạn này thuộc '.mb_strtolower(KbDocument::TYPES[$type] ?? 'tài liệu').' «'.$title.'»'.($heading !== '' ? ', mục «'.$heading.'»' : '').'.';

        $ascii = VietnameseText::ascii($title.' '.$heading.' '.$content);
        $kw = array_filter(array_map('trim', explode(',', (string) ($meta['keywords'] ?? ''))));
        foreach (self::SYNONYMS as $needle => $syn) {
            if (str_contains($ascii, $needle)) {
                $kw[] = $syn;
            }
        }
        $line2 = 'Từ khóa: '.($kw === [] ? $title : implode(', ', array_unique($kw))).'.';

        return $line1."\n".$line2;
    }

    /** Bản LLM (nếu bật) qua bộ kiểm, không đạt thì trả bản xác định. */
    public function contextualize(KbDocument|array $doc, string $heading, string $content): string
    {
        $fallback = $this->deterministic($doc, $heading, $content);
        if (! config('ai.kb.contextualize_llm') || ! $this->llm->enabled()) {
            return $fallback;
        }
        $docText = is_array($doc) ? $doc['content'] : $doc->content;
        try {
            $out = $this->llm->chat([
                ['role' => 'system', 'content' => 'Bạn viết ngữ cảnh ngắn cho một đoạn tài liệu của cửa hàng chè Thái Nguyên để phục vụ tìm kiếm. '
                    .'Trả đúng 2 dòng tiếng Việt, không lời dẫn: dòng 1 nói đoạn này nói về gì trong tài liệu; dòng 2 bắt đầu bằng "Từ khóa:" liệt kê từ đồng nghĩa Việt/Anh. '
                    .'Không thêm con số, giá hay thông tin không có trong tài liệu.'],
                ['role' => 'user', 'content' => "<tai_lieu>\n".mb_substr($docText, 0, 3000)."\n</tai_lieu>\n<doan>\n{$content}\n</doan>"],
            ]);
        } catch (LlmUnavailable) {
            return $fallback;
        }

        return self::valid($out, $docText) ? trim($out) : $fallback;
    }

    public static function valid(string $out, string $source): bool
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', trim($out))), fn ($l) => $l !== ''));
        if (count($lines) !== 2 || mb_strlen($out) > 500) {
            return false;
        }
        if (preg_match('/^(dưới đây|đây là|sure|here|chắc chắn|vâng)/iu', $lines[0])) {
            return false;
        }
        if (! preg_match('/^từ khóa\s*:/iu', $lines[1])) {
            return false;
        }
        preg_match_all('/\d[\d.,]*/u', $out, $nums);
        foreach ($nums[0] as $n) {
            if (! str_contains($source, rtrim($n, '.,'))) {
                return false;
            }
        }

        return true;
    }
}
