<?php

namespace App\Domain\Catalog;

use App\Support\StaticImage;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    protected $fillable = ['disk', 'path', 'alt', 'is_primary', 'sort_order'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    /** Ảnh trong repo nằm ở public/images (disk "static"); ảnh tải lên xem MediaImage. File trong repo đã bị gỡ thì trả null. */
    public function url(): ?string
    {
        if ($this->disk !== 'static') {
            return MediaImage::urlFor($this->disk, $this->path);
        }

        return $this->isMissing() ? null : StaticImage::url($this->path);
    }

    public function isMissing(): bool
    {
        return $this->disk === 'static' && ! StaticImage::exists($this->path);
    }
}
