<?php

namespace App\Domain\Catalog;

use App\Support\StaticImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    protected $fillable = ['disk', 'path', 'alt', 'is_primary', 'sort_order'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    /** Ảnh dữ liệu mẫu nằm sẵn trong public/images (disk "static"); ảnh tải lên nằm trên disk cấu hình. */
    public function url(): string
    {
        return $this->disk === 'static'
            ? StaticImage::url($this->path)
            : Storage::disk($this->disk)->url($this->path);
    }
}
