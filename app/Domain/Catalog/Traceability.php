<?php

namespace App\Domain\Catalog;

/**
 * Truy xuất nguồn gốc của sản phẩm. Danh sách mục và trường nằm ở resources/data/traceability.json,
 * dùng chung cho form quản trị (Vue) và phần kiểm tra, hiển thị ở đây.
 *
 * Dữ liệu lưu: {certificates: [..], material: {<trường>: "..", steps: [..], note: "..", images: [<mã ảnh>]}, ...}
 */
class Traceability
{
    /** @var list<array{key: string, title: string, icon: string, steps: ?string, fields: list<array{key: string, label: string, hint?: string, map?: bool}>}>|null */
    private static ?array $schema = null;

    /** @return list<array{key: string, title: string, icon: string, steps: ?string, fields: list<array{key: string, label: string, hint?: string, map?: bool}>}> */
    public static function schema(): array
    {
        return self::$schema ??= json_decode((string) file_get_contents(resource_path('data/traceability.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        $rules = [
            'traceability' => ['sometimes', 'nullable', 'array'],
            'traceability.certificates' => ['sometimes', 'nullable', 'array', 'max:12'],
            'traceability.certificates.*' => ['nullable', 'string', 'max:100'],
        ];
        foreach (self::schema() as $s) {
            $p = "traceability.{$s['key']}";
            $rules[$p] = ['sometimes', 'nullable', 'array'];
            foreach ($s['fields'] as $f) {
                $rules["{$p}.{$f['key']}"] = ['nullable', 'string', 'max:300'];
            }
            $rules["{$p}.steps"] = ['nullable', 'array', 'max:20'];
            $rules["{$p}.steps.*"] = ['nullable', 'string', 'max:500'];
            $rules["{$p}.note"] = ['nullable', 'string', 'max:2000'];
            $rules["{$p}.images"] = ['nullable', 'array', 'max:8'];
            $rules["{$p}.images.*"] = ['string', 'max:191'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        $names = ['traceability.certificates' => 'chứng nhận', 'traceability.certificates.*' => 'tên chứng nhận'];
        foreach (self::schema() as $s) {
            $p = "traceability.{$s['key']}";
            $in = ' ('.mb_strtolower($s['title']).')';
            foreach ($s['fields'] as $f) {
                $names["{$p}.{$f['key']}"] = mb_strtolower($f['label']).$in;
            }
            $names += ["{$p}.steps" => 'các bước'.$in, "{$p}.steps.*" => 'mỗi bước'.$in, "{$p}.note" => 'mô tả thêm'.$in, "{$p}.images" => 'ảnh'.$in];
        }

        return $names;
    }

    /**
     * Bỏ ô trống và ảnh không có trong kho; không còn gì thì trả null.
     *
     * @param  array<string, mixed>|null  $data
     * @return array<string, mixed>|null
     */
    public static function clean(?array $data): ?array
    {
        $list = fn ($v) => array_values(array_filter(array_map(fn ($x) => trim((string) $x), (array) $v), fn ($x) => $x !== ''));
        $out = [];
        if ($certs = $list($data['certificates'] ?? [])) {
            $out['certificates'] = $certs;
        }
        $known = app(ImageLibrary::class)->urls(self::imageRefs($data));
        foreach (self::schema() as $s) {
            $in = $data[$s['key']] ?? [];
            $row = [];
            foreach ([...array_column($s['fields'], 'key'), 'note'] as $k) {
                if (($v = trim((string) ($in[$k] ?? ''))) !== '') {
                    $row[$k] = $v;
                }
            }
            if ($s['steps'] && ($steps = $list($in['steps'] ?? []))) {
                $row['steps'] = $steps;
            }
            if ($images = array_values(array_unique(array_filter((array) ($in['images'] ?? []), fn ($r) => isset($known[$r]))))) {
                $row['images'] = $images;
            }
            if ($row) {
                $out[$s['key']] = $row;
            }
        }

        return $out ?: null;
    }

    /**
     * @param  array<string, mixed>|null  $data
     * @return list<string>
     */
    public static function imageRefs(?array $data): array
    {
        return array_values(array_merge([], ...array_map(fn ($s) => array_filter((array) ($data[$s['key']]['images'] ?? []), 'is_string'), self::schema())));
    }

    /**
     * Dữ liệu cho trang sản phẩm: chỉ gồm mục đã có nội dung.
     *
     * @param  array<string, mixed>|null  $data
     * @return array{certificates: list<string>, sections: list<array<string, mixed>>}|null
     */
    public static function present(?array $data): ?array
    {
        if (! $data) {
            return null;
        }
        $urls = app(ImageLibrary::class)->urls(self::imageRefs($data));
        $sections = [];
        foreach (self::schema() as $s) {
            $row = $data[$s['key']] ?? null;
            if (! $row) {
                continue;
            }
            $sections[] = [
                'key' => $s['key'], 'title' => $s['title'], 'icon' => $s['icon'],
                'rows' => array_values(array_map(fn ($f) => ['key' => $f['key'], 'label' => $f['label'], 'value' => $row[$f['key']], 'map' => $f['map'] ?? false],
                    array_filter($s['fields'], fn ($f) => isset($row[$f['key']])))),
                'steps_title' => $s['steps'], 'steps' => $row['steps'] ?? [], 'note' => $row['note'] ?? null,
                'images' => array_values(array_intersect_key($urls, array_flip($row['images'] ?? []))),
            ];
        }

        return ['certificates' => $data['certificates'] ?? [], 'sections' => $sections];
    }

    /**
     * Dạng chữ cho công cụ tìm kiếm và trợ lý AI: tiêu đề mục => các dòng.
     *
     * @param  array<string, mixed>|null  $data
     * @return array<string, list<string>>
     */
    public static function text(?array $data): array
    {
        $out = [];
        foreach (self::schema() as $s) {
            $row = $data[$s['key']] ?? [];
            $lines = [];
            foreach ($s['fields'] as $f) {
                if (isset($row[$f['key']])) {
                    $lines[] = "{$f['label']}: {$row[$f['key']]}";
                }
            }
            if (! empty($row['steps'])) {
                $lines[] = $s['steps'].': '.implode('; ', array_map(fn ($t, $i) => ($i + 1).'. '.rtrim($t, '.;'), $row['steps'], array_keys($row['steps'])));
            }
            if (isset($row['note'])) {
                $lines[] = $row['note'];
            }
            if ($lines) {
                $out[$s['title']] = $lines;
            }
        }
        if (! empty($data['certificates'])) {
            $out['Chứng nhận'] = [implode(', ', $data['certificates'])];
        }

        return $out;
    }
}
