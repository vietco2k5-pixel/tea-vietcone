<?php

namespace Tests\Feature\Advisor;

use App\Domain\Advisor\Evaluation\Evaluator;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\ShippingSeeder;
use Database\Seeders\TeaKnowledgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-11')]
class EvaluatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['advisor.api_key' => 'khoa-khong-duoc-dung']);
        $this->seed([CatalogSeeder::class, ShippingSeeder::class, TeaKnowledgeSeeder::class]);
    }

    public function test_rules_mode_runs_40_cases_and_writes_csv(): void
    {
        $out = storage_path('framework/testing/advisor-eval.csv');
        @unlink($out);
        $this->artisan('advisor:evaluate', ['--mode' => 'rules', '--out' => $out])
            ->expectsOutputToContain('AI40')
            ->expectsOutputToContain('Đạt')
            ->assertSuccessful();

        $lines = array_map('str_getcsv', file($out, FILE_IGNORE_NEW_LINES));
        $lines[0][0] = ltrim($lines[0][0], "\xEF\xBB\xBF");
        $this->assertSame(['ma', 'cau_hoi', 'che_do', 'do_tre_ms', 'dat', 'ly_do', 'trung_sku_mong_doi'], $lines[0]);
        $this->assertCount(41, $lines);
        $this->assertSame('AI01', $lines[1][0]);
        $this->assertSame('AI40', $lines[40][0]);
        foreach (array_slice($lines, 1) as $row) {
            $this->assertSame('rules', $row[2], $row[0]);
            $this->assertContains($row[4], ['dat', 'khong_dat']);
        }
        Http::assertNothingSent();
    }

    public function test_cases_31_to_40_rules_pass(): void
    {
        $results = collect(app(Evaluator::class)->run('rules'))->keyBy('code');
        foreach (range(31, 40) as $n) {
            $r = $results["AI{$n}"];
            $this->assertTrue($r['pass'], "AI{$n}: {$r['reason']}");
        }
    }
}
