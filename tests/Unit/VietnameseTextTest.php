<?php

namespace Tests\Unit;

use App\Support\VietnameseText;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('FR-02')]
class VietnameseTextTest extends TestCase
{
    public function test_ascii_removes_diacritics_and_lowercases(): void
    {
        $this->assertSame('moc cau dac biet', VietnameseText::ascii('Móc câu Đặc biệt'));
        $this->assertSame('tra non tom thuong hang', VietnameseText::ascii('  Trà   Nõn TÔM thượng hạng '));
    }

    public function test_slug(): void
    {
        $this->assertSame('che-viet-moc-cau-200g', VietnameseText::slug('Chè Việt – Móc câu 200g'));
    }
}
