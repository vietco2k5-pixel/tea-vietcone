<?php

namespace App\Domain\Settings;

use Illuminate\Database\Eloquent\Model;

/** Cấu hình dạng khóa/giá trị do quản trị viên chỉnh (ví dụ ngưỡng miễn phí vận chuyển). */
class Setting extends Model
{
    public const CREATED_AT = null;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::find($key);

        return $row ? json_decode((string) $row->value, true) : $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
    }
}
