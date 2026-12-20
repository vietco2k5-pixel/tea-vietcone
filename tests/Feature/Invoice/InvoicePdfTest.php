<?php

namespace Tests\Feature\Invoice;

use App\Domain\Catalog\ProductVariant;
use App\Domain\Order\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Smalot\PdfParser\Parser;
use Tests\Feature\Order\OrderTestHelpers;
use Tests\TestCase;

/** FR-12, UC-25; PDF-01..PDF-07 */
#[Group('FR-21')]
class InvoicePdfTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShipping();
        $this->admin = User::factory()->admin()->create();
    }

    private function completed(): Order
    {
        $o = $this->placedOrder('cod', 5, 2);
        foreach (['confirm', 'process', 'ship', 'deliver'] as $a) {
            $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$o->order_code}/{$a}")->assertOk();
        }

        return $o->fresh();
    }

    private function text(string $pdf): string
    {
        return (new Parser)->parseContent($pdf)->getText();
    }

    public function test_pdf03_pdf04_only_completed_and_paid(): void
    {
        $o = $this->placedOrder('cod');
        $this->actingAs($o->user)->get("/api/v1/orders/{$o->order_code}/invoice.pdf")->assertForbidden()->assertJsonPath('code', 'invoice_unavailable');

        $o->update(['status' => 'completed', 'payment_status' => 'unpaid']);
        $this->actingAs($o->user)->get("/api/v1/orders/{$o->order_code}/invoice.pdf")->assertForbidden();
    }

    public function test_guest_opening_pdf_link_gets_401_not_server_error(): void
    {
        $o = Order::factory()->create();
        // Mở link PDF trong tab mới khi phiên đã hết: trình duyệt gửi Accept text/html, không phải JSON.
        $this->get("/api/v1/orders/{$o->order_code}/invoice.pdf", ['Accept' => 'text/html'])->assertUnauthorized();
    }

    public function test_pdf_of_other_customer_is_404(): void
    {
        $o = $this->completed();
        $this->actingAs(User::factory()->create())->get("/api/v1/orders/{$o->order_code}/invoice.pdf")->assertNotFound();
    }

    public function test_pdf_contains_order_code_and_vat_disclaimer(): void
    {
        $o = $this->completed();
        $res = $this->actingAs($o->user)->get("/api/v1/orders/{$o->order_code}/invoice.pdf")->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString("phieu-ban-hang-{$o->order_code}.pdf", $res->headers->get('Content-Disposition'));

        $text = $this->text($res->getContent());
        $this->assertStringContainsString('PHIẾU BÁN HÀNG', $text);
        $this->assertStringContainsString($o->order_code, $text);
        $this->assertStringContainsString('Không phải hóa đơn giá trị gia tăng', $text);
    }

    public function test_pdf_uses_snapshot_price_after_variant_price_change(): void
    {
        $o = $this->completed();
        ProductVariant::query()->whereKey($o->items()->first()->variant_id)->update(['price' => 999000]);
        $text = $this->text($this->actingAs($o->user)->get("/api/v1/orders/{$o->order_code}/invoice.pdf")->getContent());

        $this->assertStringContainsString('100.000', $text);
        $this->assertStringNotContainsString('999.000', $text);
    }

    public function test_order_detail_reports_invoice_ability(): void
    {
        $o = $this->completed();
        $this->actingAs($o->user)->getJson("/api/v1/orders/{$o->order_code}")->assertJsonPath('data.can.invoice', true);
        $p = $this->placedOrder('cod');
        $this->actingAs($p->user)->getJson("/api/v1/orders/{$p->order_code}")->assertJsonPath('data.can.invoice', false);
    }
}
