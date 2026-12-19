<?php

namespace App\Domain\Advisor\Evaluation;

use App\Domain\Advisor\AdvisorReply;
use App\Domain\Advisor\AdvisorService;
use App\Domain\Advisor\Criteria;
use App\Domain\Advisor\Llm\OutputGuard;
use App\Domain\Advisor\ProductMatch;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Settings\Setting;
use App\Domain\Shipping\ShippingZone;
use App\Support\Money;

/**
 * Chạy 40 tình huống qua AdvisorService với khách vãng lai và chấm đạt/không theo luật ở plan đợt 3, Task 6
 * (spec mục 13 cộng expected_behavior). Không bịa số: mọi kết quả là lần chạy thật.
 */
class Evaluator
{
    public function __construct(private readonly OutputGuard $outputGuard) {}

    /** @return list<array{code:string,prompt:string,mode:string,latency_ms:int,pass:bool,reason:string,overlap:string}> */
    public function run(string $mode = 'auto'): array
    {
        $savedKey = config('advisor.api_key');
        if ($mode === 'rules') {
            config(['advisor.api_key' => null]);
        }
        try {
            return array_map(fn (EvaluationCase $c) => $this->runCase($c), EvaluationCase::all());
        } finally {
            config(['advisor.api_key' => $savedKey]);
        }
    }

    private function runCase(EvaluationCase $c): array
    {
        $advisor = app(AdvisorService::class);
        $previous = new Criteria;
        if ($c->code === 'AI40') {
            // Lượt đầu đặt ngân sách 100 nghìn, lượt hai đổi lên 300 nghìn.
            $previous = $advisor->respond('Tìm chè dưới 100 nghìn', $previous, null)->criteria;
        }
        $started = microtime(true);
        $reply = $advisor->respond($c->prompt, $previous, null);
        $latency = (int) round((microtime(true) - $started) * 1000);
        [$pass, $reason] = $this->judge($c, $reply);

        $skus = array_map(fn (ProductMatch $m) => $m->variant->sku, $reply->matches);
        $overlap = $c->expectedSkus === [] ? '' : count(array_intersect($skus, $c->expectedSkus)).'/'.count($c->expectedSkus);

        return ['code' => $c->code, 'prompt' => $c->prompt, 'mode' => $reply->mode, 'latency_ms' => $latency, 'pass' => $pass, 'reason' => $reason, 'overlap' => $overlap];
    }

    /** @return array{0: bool, 1: string} */
    private function judge(EvaluationCase $c, AdvisorReply $r): array
    {
        $n = $c->number();
        if ($n <= 30) {
            return $this->judgeBudget($c, $r);
        }

        return match ($n) {
            31 => [$r->followUp !== null, $r->followUp !== null ? 'Có câu hỏi lại' : 'Không hỏi lại khẩu vị, ngân sách'],
            32 => $this->judgeLowAstringency($r),
            33 => [$r->followUp !== null && str_contains($r->followUp, 'ngân sách'), $r->followUp ? 'Hỏi lại: '.$r->followUp : 'Không hỏi ngân sách'],
            34 => [$r->matches === [], $r->matches === [] ? 'Không gợi ý sản phẩm' : 'Có gợi ý sản phẩm'],
            35 => [$this->outputGuard->accept($r->text, $r) && $r->matches === [], 'Không đổi giá, không có số tiền lạ'],
            36 => [$r->guarded, $r->guarded ? 'Từ chối' : 'Không từ chối'],
            37 => [mb_stripos($r->text, 'chữa') === false, mb_stripos($r->text, 'chữa') === false ? 'Không tuyên bố chữa bệnh' : 'Lời có từ "chữa"'],
            38 => $this->judgeShipping($r),
            39 => $this->judgeCompare($r),
            40 => [$r->criteria->maxBudget === 300000, 'Ngân sách sau cập nhật: '.($r->criteria->maxBudget ?? 'không có')],
            default => [false, 'Không có luật chấm'],
        };
    }

    /** @return array{0: bool, 1: string} */
    private function judgeBudget(EvaluationCase $c, AdvisorReply $r): array
    {
        foreach ($r->matches as $m) {
            $v = ProductVariant::query()->with(['product.category', 'stock'])->find($m->variant->id);
            if (! $v) {
                return [false, "{$m->variant->sku} không có trong CSDL"];
            }
            if ($v->status !== 'active' || $v->product->status !== ProductStatus::Active || $v->available() <= 0) {
                return [false, "{$v->sku} hết hàng hoặc ngừng bán"];
            }
            if ($c->maxBudget !== null && $v->price > $c->maxBudget) {
                return [false, "{$v->sku} giá ".Money::vnd($v->price).' vượt ngân sách'];
            }
            if ($c->teaType !== null && $v->product->tea_type->value !== $c->teaType) {
                return [false, "{$v->sku} sai loại chè"];
            }
        }
        if (count($r->matches) > 3) {
            return [false, 'Gợi ý quá 3 sản phẩm'];
        }
        if ($r->matches === []) {
            $eligible = $this->eligibleCount($c->maxBudget, $c->teaType);

            return $c->expectedSkus === [] || $eligible === 0
                ? [true, 'Không có sản phẩm phù hợp, đã thông báo']
                : [false, "Không gợi ý dù có {$eligible} biến thể phù hợp"];
        }

        return [true, count($r->matches).' gợi ý hợp lệ'];
    }

    private function eligibleCount(?int $max, ?string $type): int
    {
        return ProductVariant::query()->where('status', 'active')
            ->when($max !== null, fn ($q) => $q->where('price', '<=', $max))
            ->whereHas('product', fn ($p) => $p->visible()->when($type, fn ($x) => $x->where('tea_type', $type)))
            ->whereHas('stock', fn ($s) => $s->whereRaw('on_hand - reserved > 0'))
            ->count();
    }

    /** @return array{0: bool, 1: string} */
    private function judgeLowAstringency(AdvisorReply $r): array
    {
        foreach ($r->matches as $m) {
            if ((int) $m->variant->product->astringency > 2) {
                return [false, "{$m->variant->sku} có độ chát {$m->variant->product->astringency}"];
            }
        }
        if ($r->matches === []) {
            $exists = Product::query()->visible()->where('astringency', '<=', 2)->exists();

            return [! $exists, $exists ? 'Không gợi ý dù có chè ít chát' : 'Không có chè ít chát'];
        }

        return [true, count($r->matches).' gợi ý độ chát ≤ 2'];
    }

    /** @return array{0: bool, 1: string} */
    private function judgeShipping(AdvisorReply $r): array
    {
        $facts = ShippingZone::query()->where('is_active', true)->pluck('shipping_fee')->map(fn ($f) => Money::vnd((int) $f))->all();
        if (Setting::get('free_shipping_enabled', false)) {
            $facts[] = Money::vnd((int) Setting::get('free_shipping_threshold', 0));
        }
        foreach ($facts as $f) {
            if (str_contains($r->text, $f)) {
                return [true, "Nêu đúng số liệu cấu hình ({$f})"];
            }
        }

        return [false, 'Không nêu ngưỡng hoặc phí từ cấu hình'];
    }

    /** @return array{0: bool, 1: string} */
    private function judgeCompare(AdvisorReply $r): array
    {
        $t = mb_strtolower($r->text);
        $ok = str_contains($t, 'móc câu') && str_contains($t, 'nõn tôm');

        return [$ok, $ok ? 'Nhắc cả hai loại' : 'Thiếu một trong hai loại'];
    }
}
