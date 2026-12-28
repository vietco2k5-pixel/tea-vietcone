<?php

namespace App\Domain\Catalog;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Ảnh quản trị viên tải lên, dùng lại được cho nhiều sản phẩm.
 *
 * @property int $id
 * @property string $disk
 * @property string $path
 * @property string $name
 * @property string $mime
 * @property int $size
 */
class MediaImage extends Model
{
    public const DATABASE = 'database';

    protected $fillable = ['disk', 'path', 'name', 'mime', 'size', 'data'];

    protected $hidden = ['data'];

    /** Không kéo nội dung ảnh khi chỉ cần thông tin. */
    public function scopeInfo(Builder $q): Builder
    {
        return $q->select(['id', 'disk', 'path', 'name', 'mime', 'size', 'created_at']);
    }

    public function ref(): string
    {
        return 'media:'.$this->id;
    }

    public function url(): string
    {
        return self::urlFor($this->disk, $this->path);
    }

    public static function urlFor(string $disk, string $path): string
    {
        return $disk === self::DATABASE ? route('media', ['path' => $path]) : Storage::disk($disk)->url($path);
    }
}
