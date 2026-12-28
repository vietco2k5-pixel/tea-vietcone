<?php

namespace App\Domain\Catalog;

use App\Domain\Audit\Audit;
use App\Support\StaticImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Kho ảnh sản phẩm: ảnh trong repo (public/images/products, mã là đường dẫn) và ảnh tải lên (bảng media_images, mã "media:<id>").
 */
class ImageLibrary
{
    /** @return list<array{ref: string, name: string, url: string, used: int, deletable: bool}> */
    public function all(): array
    {
        $used = ProductImage::query()->selectRaw('disk, path, count(*) as n')->groupBy('disk', 'path')->get()
            ->mapWithKeys(fn (ProductImage $i) => [$i->disk.'|'.$i->path => (int) $i->getAttribute('n')]);
        $traced = Product::query()->whereNotNull('traceability')->get(['id', 'traceability'])
            ->flatMap(fn (Product $p) => array_unique(Traceability::imageRefs($p->traceability)))->countBy();

        $rows = [];
        foreach (MediaImage::query()->info()->orderByDesc('id')->get() as $m) {
            $n = ($used[$m->disk.'|'.$m->path] ?? 0) + ($traced[$m->ref()] ?? 0);
            $rows[] = ['ref' => $m->ref(), 'name' => $m->name, 'url' => $m->url(), 'used' => $n, 'deletable' => $n === 0];
        }
        foreach (StaticImage::productLibrary() as $path) {
            $rows[] = ['ref' => $path, 'name' => mb_substr($path, mb_strlen('products/')), 'url' => StaticImage::url($path),
                'used' => ($used['static|'.$path] ?? 0) + ($traced[$path] ?? 0), 'deletable' => false];
        }

        return $rows;
    }

    /** Lưu ảnh tải lên; ảnh giống hệt đã có trong kho thì dùng lại. */
    public function store(UploadedFile $file): MediaImage
    {
        $disk = $this->disk();
        $path = 'products/'.hash_file('sha256', $file->getRealPath()).'.'.$file->guessExtension();
        $existing = MediaImage::query()->info()->where('path', $path)->first();
        if ($existing) {
            return $existing;
        }
        $data = null;
        if ($disk === MediaImage::DATABASE) {
            $data = $file->getContent();
        } elseif (! Storage::disk($disk)->putFileAs('', $file, $path)) {
            throw ValidationException::withMessages(['image' => 'Kho ảnh không nhận được file. Vui lòng thử lại.']);
        }
        $name = Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 180, '') ?: 'anh';
        $image = MediaImage::query()->create([
            'disk' => $disk, 'path' => $path, 'name' => $name, 'mime' => $file->getMimeType(), 'size' => $file->getSize(), 'data' => $data,
        ]);
        Audit::record('media_image.created', $image, ['name' => $name, 'size' => $image->size]);

        return $image;
    }

    /** @return array{disk: string, path: string}|null */
    public function resolve(string $ref): ?array
    {
        if (preg_match('/^media:(\d+)$/', $ref, $m)) {
            $image = MediaImage::query()->info()->find((int) $m[1]);

            return $image ? ['disk' => $image->disk, 'path' => $image->path] : null;
        }

        return in_array($ref, StaticImage::productLibrary(), true) ? ['disk' => 'static', 'path' => $ref] : null;
    }

    /**
     * @param  list<string>  $refs
     * @return array<string, string> mã ảnh => địa chỉ, bỏ ảnh không còn
     */
    public function urls(array $refs): array
    {
        $ids = array_filter(array_map(fn ($r) => str_starts_with($r, 'media:') ? (int) substr($r, 6) : 0, $refs));
        $media = $ids ? MediaImage::query()->info()->whereKey($ids)->get()->keyBy(fn (MediaImage $m) => $m->ref()) : collect();
        $urls = [];
        foreach ($refs as $ref) {
            if ($m = $media->get($ref)) {
                $urls[$ref] = $m->url();
            } elseif (! str_starts_with($ref, 'media:') && is_file(public_path('images/'.$ref))) {
                $urls[$ref] = StaticImage::url($ref);
            }
        }

        return $urls;
    }

    public function delete(MediaImage $image): void
    {
        $inUse = ProductImage::query()->where(['disk' => $image->disk, 'path' => $image->path])->exists()
            || Product::query()->where('traceability', 'like', '%"'.$image->ref().'"%')->exists();
        if ($inUse) {
            throw ValidationException::withMessages(['image' => 'Ảnh đang được sản phẩm sử dụng. Gỡ ảnh khỏi sản phẩm trước khi xóa.']);
        }
        if ($image->disk !== MediaImage::DATABASE) {
            Storage::disk($image->disk)->delete($image->path);
        }
        Audit::record('media_image.deleted', $image, ['name' => $image->name]);
        $image->delete();
    }

    /** Ổ đĩa cấu hình; ổ cục bộ trên production là tạm thời nên lưu vào cơ sở dữ liệu. */
    private function disk(): string
    {
        $disk = (string) config('filesystems.product_images', MediaImage::DATABASE);
        if ($disk === MediaImage::DATABASE) {
            return $disk;
        }
        $local = in_array(config("filesystems.disks.{$disk}.driver"), ['local', null], true);

        return $local && ! config('filesystems.allow_local_product_images') ? MediaImage::DATABASE : $disk;
    }
}
