<?php

namespace App\Domain\Advisor;

use App\Domain\Advisor\Llm\LlmClient;
use App\Domain\Advisor\Llm\LlmExtractor;
use App\Domain\Advisor\Llm\LlmUnavailable;
use App\Domain\Advisor\Llm\OutputGuard;
use App\Domain\Advisor\Llm\ReplyWriter;
use App\Domain\Catalog\Enums\TeaType;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\TeaGuide\KnowledgeBase;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\Log;

/**
 * Trợ lý chọn chè (spec mục 8). Thứ tự: chặn an toàn → trích tiêu chí (LLM, lỗi thì luật) → gộp tiêu chí cũ
 * → lọc/chấm điểm trên CSDL hoặc tra kho kiến thức → lời dựng sẵn → (nếu LLM dùng được) LLM viết lại, qua bộ kiểm đầu ra.
 * Chỉ đọc dữ liệu; không gọi dịch vụ đơn hàng, thanh toán hay tồn kho (AI-11).
 */
class AdvisorService
{
    public function __construct(
        private readonly SafetyGuard $guard,
        private readonly RuleExtractor $rules,
        private readonly LlmClient $llm,
        private readonly ProductMatcher $matcher,
        private readonly KnowledgeBase $knowledge,
        private readonly OutputGuard $outputGuard,
    ) {}

    public function respond(string $text, Criteria $previous, ?User $u): AdvisorReply
    {
        if ($blocked = $this->guard->check($text)) {
            return $blocked->withCriteria($previous);
        }

        $started = microtime(true);
        $mode = 'rules';
        $extracted = null;
        if ($this->llm->enabled()) {
            try {
                $extracted = (new LlmExtractor($this->llm))->extract($text, $previous);
                $mode = 'llm';
            } catch (LlmUnavailable $e) {
                Log::info('advisor.llm_fallback', ['stage' => 'extract', 'reason' => $e->getMessage()]);
            }
        }
        $extracted ??= $this->rules->extract($text);
        $criteria = $previous->merge($extracted['criteria']);
        $draft = $this->draft($text, $extracted['intent'], $criteria, $extracted['criteria'], $u);

        $writable = $draft->matches !== [] || $draft->knowledge !== [] || ($draft->intent === Intent::Buy && $draft->followUp === null);
        $budgetLeft = (float) config('advisor.timeout', 8) - (microtime(true) - $started);
        if ($mode === 'llm' && $writable && $budgetLeft > 2) {
            try {
                $written = (new ReplyWriter($this->llm))->write($text, $draft);

                return $this->outputGuard->accept($written, $draft)
                    ? $draft->with($written, 'llm', false)
                    : $draft->with($draft->text, 'llm', true);
            } catch (LlmUnavailable $e) {
                Log::info('advisor.llm_fallback', ['stage' => 'write', 'reason' => $e->getMessage()]);

                return $draft->with($draft->text, 'rules', false);
            }
        }

        return $draft->with($draft->text, $mode, false);
    }

    /** Dựng câu trả lời theo luật; text là lời dựng sẵn, dùng khi không có LLM hoặc lời LLM bị loại. */
    private function draft(string $text, Intent $intent, Criteria $c, Criteria $said, ?User $u): AdvisorReply
    {
        return match ($intent) {
            Intent::Buy => $this->buy($intent, $c, $u),
            Intent::Brewing, Intent::Storage => $this->guide($text, $intent, $c),
            Intent::Compare => $this->compare($intent, $c, $said),
            Intent::ProductInfo => $c->teaType ? $this->compare($intent, $c, new Criteria(compareTypes: [$c->teaType])) : $this->other($c),
            Intent::Policy => new AdvisorReply('Thông tin đổi trả, thanh toán và giao hàng được ghi đầy đủ ở trang Chính sách của cửa hàng. Phí giao hàng chính xác cho địa chỉ của bạn hiện ở bước thanh toán.', $intent, $c),
            Intent::Other => $this->other($c),
        };
    }

    private function buy(Intent $intent, Criteria $c, ?User $u): AdvisorReply
    {
        $hasNeed = $c->teaType !== null || $c->purpose !== null || $c->taste !== null || $c->maxAstringency !== null;
        if ($c->maxBudget === null && ! $hasNeed) {
            $q = 'Bạn thích chè vị đậm hay dịu, uống hằng ngày hay để biếu, và ngân sách khoảng bao nhiêu? Mình sẽ chọn loại hợp nhất cho bạn.';

            return new AdvisorReply($q, $intent, $c, followUp: $q);
        }

        $matches = $this->matcher->match($c, $u);
        $followUp = $c->maxBudget === null && $c->purpose === 'qua_bieu'
            ? 'Bạn định biếu với ngân sách khoảng bao nhiêu? Mình sẽ ưu tiên chè đóng hộp.'
            : null;

        if ($matches === []) {
            return new AdvisorReply($this->noMatchText($c), $intent, $c, followUp: $followUp);
        }

        $lines = ['Mình gợi ý '.count($matches).' lựa chọn còn hàng phù hợp với bạn:'];
        foreach ($matches as $m) {
            $v = $m->variant;
            $lines[] = "• {$v->product->name}, ".mb_strtolower($v->label()).': '.Money::vnd($v->price);
        }
        if ($c->maxAstringency !== null) {
            $lines[] = 'Độ chát là nhãn tham khảo do cửa hàng đánh giá, cảm nhận thực tế còn tùy cách pha.';
        }
        if ($followUp) {
            $lines[] = $followUp;
        }

        return new AdvisorReply(implode("\n", $lines), $intent, $c, $matches, followUp: $followUp);
    }

    private function noMatchText(Criteria $c): string
    {
        $what = $c->teaType ? mb_strtolower(TeaType::from($c->teaType)->label()) : 'chè';
        $text = "Hiện cửa hàng không có {$what} còn hàng phù hợp".($c->maxBudget !== null ? ' với ngân sách '.Money::vnd($c->maxBudget) : '').'.';
        if ($c->maxBudget !== null) {
            $cheapest = $this->matcher->match(new Criteria(teaType: $c->teaType), null, 50);
            if ($cheapest !== []) {
                $min = min(array_map(fn (ProductMatch $m) => $m->variant->price, $cheapest));
                $text .= ' Loại này hiện có giá từ '.Money::vnd($min).'. Bạn thử tăng ngân sách hoặc chọn loại chè khác nhé.';

                return $text;
            }
        }

        return $text.' Bạn thử đổi loại chè, bao bì hoặc ngân sách nhé.';
    }

    private function guide(string $text, Intent $intent, Criteria $c): AdvisorReply
    {
        $topic = $intent === Intent::Brewing ? 'brewing' : 'storage';
        $found = $this->knowledge->search($text, $c->teaType, $topic)->all();
        $followUp = $c->teaType === null ? 'Mỗi loại chè pha và giữ hơi khác nhau, bạn đang dùng loại nào?' : null;
        if ($found === []) {
            $t = 'Kho kiến thức của cửa hàng chưa có hướng dẫn '.($topic === 'brewing' ? 'pha' : 'bảo quản').' cho câu hỏi này. Bạn xem trang Cách pha chè hoặc liên hệ cửa hàng để được hướng dẫn nhé.';

            return new AdvisorReply($t, $intent, $c, followUp: $followUp);
        }
        $parts = array_map(fn ($k) => "{$k->title}: {$k->content}", $found);
        if ($followUp) {
            $parts[] = $followUp;
        }

        return new AdvisorReply(implode("\n\n", $parts), $intent, $c, knowledge: $found, followUp: $followUp);
    }

    /** So sánh theo thuộc tính có thật trong CSDL (AI39): khẩu vị, độ chát, khoảng giá của hàng còn bán. */
    private function compare(Intent $intent, Criteria $c, Criteria $said): AdvisorReply
    {
        $types = $said->compareTypes ?: $c->compareTypes;
        if ($types === []) {
            $q = 'Bạn muốn so sánh những loại chè nào? Ví dụ: móc câu và nõn tôm.';

            return new AdvisorReply($q, $intent, $c, followUp: $q);
        }
        $lines = [];
        foreach ($types as $type) {
            $label = TeaType::from($type)->label();
            $products = Product::query()->visible()->where('tea_type', $type)->get();
            $prices = ProductVariant::query()->where('status', 'active')
                ->whereIn('product_id', $products->pluck('id'))
                ->whereHas('stock', fn ($s) => $s->whereRaw('on_hand - reserved > 0'))
                ->pluck('price');
            if ($products->isEmpty() || $prices->isEmpty()) {
                $lines[] = "• {$label}: hiện chưa có sản phẩm còn hàng.";

                continue;
            }
            $tastes = $products->map(fn (Product $p) => $p->taste?->label())->filter()->unique()->map(fn ($t) => mb_strtolower($t))->implode(', ');
            $ast = $products->pluck('astringency')->filter();
            $astText = $ast->isEmpty() ? '' : ', độ chát '.($ast->min() === $ast->max() ? $ast->min() : $ast->min().'–'.$ast->max()).'/5';
            $lines[] = "• {$label}: vị {$tastes}{$astText}, giá từ ".Money::vnd($prices->min()).' đến '.Money::vnd($prices->max()).'.';
        }
        $lines[] = 'Độ chát là nhãn tham khảo của cửa hàng. Bạn cho mình biết ngân sách, mình gợi ý sản phẩm cụ thể nhé.';

        return new AdvisorReply(implode("\n", $lines), $intent, $c);
    }

    private function other(Criteria $c): AdvisorReply
    {
        return new AdvisorReply('Mình là trợ lý chọn chè của cửa hàng. Bạn có thể hỏi: gợi ý chè theo ngân sách hoặc khẩu vị, chọn quà biếu, cách pha, cách bảo quản, hay so sánh các loại chè.', Intent::Other, $c);
    }
}
