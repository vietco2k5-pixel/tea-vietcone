<?php

namespace App\Support;

use Symfony\Component\Finder\Finder;

/**
 * Ảnh nằm sẵn trong repo (public/images). Địa chỉ kèm mã nội dung `?v=`: ghi đè ảnh cùng tên thì địa chỉ đổi,
 * trình duyệt tải ảnh mới dù ảnh được lưu đệm dài hạn (docker/Caddyfile).
 */
class StaticImage
{
    /** @var array<string, string> */
    private static array $urls = [];

    public static function url(string $path): string
    {
        $path = ltrim($path, '/');

        return self::$urls[$path] ??= self::build($path);
    }

    public static function exists(string $path): bool
    {
        return is_file(public_path('images/'.ltrim($path, '/')));
    }

    private static function build(string $path): string
    {
        $file = public_path('images/'.$path);

        return asset('images/'.str_replace('%2F', '/', rawurlencode($path))).(is_file($file) ? '?v='.hash_file('crc32b', $file) : '');
    }

    /** Địa chỉ logo cửa hàng: chép file vào public/images/logo.(svg|png|webp|jpg) là web tự dùng. */
    public static function logo(): ?string
    {
        foreach (['svg', 'png', 'webp', 'jpg'] as $ext) {
            if (is_file(public_path("images/logo.{$ext}"))) {
                return self::url("logo.{$ext}");
            }
        }

        return null;
    }

    /**
     * Ảnh có thể chọn cho sản phẩm, đường dẫn tính từ public/images, xếp theo tên.
     *
     * @return list<string>
     */
    public static function productLibrary(): array
    {
        $dir = public_path('images/products');
        if (! is_dir($dir)) {
            return [];
        }
        $files = Finder::create()->files()->in($dir)->name('/\.(jpe?g|png|webp)$/i')->sortByName(true);

        return array_values(array_map(fn ($f) => 'products/'.str_replace('\\', '/', $f->getRelativePathname()), iterator_to_array($files, false)));
    }
}
