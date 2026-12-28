<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\MediaImage;
use Illuminate\Http\Response;

/** Ảnh tải lên lưu trong cơ sở dữ liệu. Tên file là mã nội dung nên lưu đệm vĩnh viễn được. */
class MediaController
{
    public function __invoke(string $path): Response
    {
        $image = MediaImage::query()->where(['disk' => MediaImage::DATABASE, 'path' => $path])->firstOrFail();

        return response($image->getAttribute('data'), 200, [
            'Content-Type' => $image->mime,
            'Cache-Control' => 'public, max-age=31536000, s-maxage=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
