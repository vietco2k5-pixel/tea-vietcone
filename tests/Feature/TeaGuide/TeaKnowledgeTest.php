<?php

namespace Tests\Feature\TeaGuide;

use App\Domain\TeaGuide\KnowledgeBase;
use App\Domain\TeaGuide\TeaKnowledge;
use App\Models\User;
use Database\Seeders\TeaKnowledgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-12, AI-09: tư vấn pha và bảo quản chỉ dựa trên kho kiến thức được quản lý. */
#[Group('FR-12')]
class TeaKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_builds_entries_from_catalog_guides(): void
    {
        $this->seed(TeaKnowledgeSeeder::class);
        $this->seed(TeaKnowledgeSeeder::class);

        $catalog = json_decode(file_get_contents(database_path('data/catalog.json')), true)['products'];
        $types = array_values(array_unique(array_column($catalog, 'tea_type')));
        $this->assertSame(count($types) * 2, TeaKnowledge::count());
        foreach ($types as $t) {
            $first = collect($catalog)->firstWhere('tea_type', $t);
            $this->assertSame($first['brewing_guide'], TeaKnowledge::where(['tea_type' => $t, 'topic' => 'brewing'])->sole()->content);
            $this->assertSame($first['storage_guide'], TeaKnowledge::where(['tea_type' => $t, 'topic' => 'storage'])->sole()->content);
        }
    }

    public function test_search_without_accents_prefers_tea_type(): void
    {
        $this->seed(TeaKnowledgeSeeder::class);
        $kb = app(KnowledgeBase::class);

        $hit = $kb->search('pha che moc cau the nao', 'moc_cau', 'brewing')->first();
        $this->assertSame('moc_cau', $hit->tea_type);
        $this->assertSame('brewing', $hit->topic);

        $hits = $kb->search('Bảo quản chè đinh ra sao?', null, null);
        $this->assertNotEmpty($hits);
        $this->assertSame('dinh', $hits->first()->tea_type);
        $this->assertSame('storage', $hits->first()->topic);
    }

    public function test_inactive_entry_is_hidden_from_public_and_search(): void
    {
        $this->seed(TeaKnowledgeSeeder::class);
        $e = TeaKnowledge::where(['tea_type' => 'non_tom', 'topic' => 'brewing'])->sole();
        $e->update(['is_active' => false]);

        $this->getJson('/api/v1/tea-guide')->assertOk()->assertJsonMissing(['id' => $e->id]);
        $this->assertFalse(app(KnowledgeBase::class)->search('pha nõn tôm', 'non_tom', 'brewing')->contains('id', $e->id));
    }

    public function test_admin_crud_and_customer_forbidden(): void
    {
        $admin = User::factory()->admin()->create();
        $id = $this->actingAs($admin)->postJson('/api/v1/admin/tea-knowledge', [
            'topic' => 'general', 'tea_type' => null, 'title' => 'Chọn nước pha chè', 'content' => 'Nên dùng nước sạch, đun sôi rồi để nguội bớt.', 'keywords' => 'nuoc pha', 'is_active' => true,
        ])->assertCreated()->json('data.id');
        $this->actingAs($admin)->patchJson("/api/v1/admin/tea-knowledge/{$id}", ['title' => 'Nước pha chè'])->assertOk()->assertJsonPath('data.title', 'Nước pha chè');
        $this->actingAs($admin)->postJson('/api/v1/admin/tea-knowledge', ['topic' => 'khac', 'title' => '', 'content' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors(['topic', 'title', 'content']);
        $this->actingAs($admin)->getJson('/api/v1/admin/tea-knowledge')->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs(User::factory()->create())->postJson('/api/v1/admin/tea-knowledge', [])->assertForbidden();
        $this->actingAs($admin)->deleteJson("/api/v1/admin/tea-knowledge/{$id}")->assertNoContent();
        $this->assertSame(0, TeaKnowledge::count());
    }
}
