<?php

namespace App\Support;

/** Danh mục 34 tỉnh/thành sau sắp xếp đơn vị hành chính 2025. */
class Provinces
{
    /** @var array<string, string>|null */
    private static ?array $map = null;

    /** @return array<string, string> code => name */
    public static function all(): array
    {
        return self::$map ??= collect(json_decode(file_get_contents(database_path('data/provinces.json')), true))
            ->pluck('name', 'code')->all();
    }

    public static function name(string $code): ?string
    {
        return self::all()[$code] ?? null;
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_map('strval', array_keys(self::all()));
    }
}
