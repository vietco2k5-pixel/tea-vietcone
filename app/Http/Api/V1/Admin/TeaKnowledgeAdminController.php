<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Catalog\Enums\TeaType;
use App\Domain\TeaGuide\TeaKnowledge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Quản lý kiến thức chè mà trợ lý được phép dùng (AI-09). */
class TeaKnowledgeAdminController
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => TeaKnowledge::query()->orderBy('topic')->orderBy('tea_type')->orderBy('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $k = TeaKnowledge::query()->create($this->validated($request, true));
        Audit::record('tea_knowledge.created', $k, ['title' => $k->title]);

        return response()->json(['data' => $k], 201);
    }

    public function update(Request $request, TeaKnowledge $teaKnowledge): JsonResponse
    {
        $teaKnowledge->update($this->validated($request, false));
        Audit::record('tea_knowledge.updated', $teaKnowledge, ['title' => $teaKnowledge->title]);

        return response()->json(['data' => $teaKnowledge->fresh()]);
    }

    public function destroy(TeaKnowledge $teaKnowledge): Response
    {
        Audit::record('tea_knowledge.deleted', $teaKnowledge, ['title' => $teaKnowledge->title]);
        $teaKnowledge->delete();

        return response()->noContent();
    }

    /** @return array<string,mixed> */
    private function validated(Request $r, bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        $data = $r->validate([
            'topic' => [$req, Rule::in(array_keys(TeaKnowledge::TOPICS))],
            'tea_type' => ['sometimes', 'nullable', Rule::enum(TeaType::class)],
            'title' => [$req, 'string', 'max:150'],
            'content' => [$req, 'string', 'max:5000'],
            'keywords' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ], [], ['topic' => 'chủ đề', 'tea_type' => 'loại chè', 'title' => 'tiêu đề', 'content' => 'nội dung', 'keywords' => 'từ khóa']);
        if (array_key_exists('keywords', $data) || $creating) {
            $data['keywords'] = (string) ($data['keywords'] ?? '');
        }

        return $data;
    }
}
