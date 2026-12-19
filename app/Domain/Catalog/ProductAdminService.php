<?php

namespace App\Domain\Catalog;

use App\Domain\Audit\Audit;
use App\Support\VietnameseText;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductAdminService
{
    public static function uniqueSlug(string $modelClass, string $source, ?int $ignoreId = null): string
    {
        $base = VietnameseText::slug($source) ?: 'muc';
        $slug = $base;
        $i = 2;
        while ($modelClass::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function createCategory(array $data): Category
    {
        $data['slug'] = self::uniqueSlug(Category::class, $data['slug'] ?? $data['name']);
        $category = Category::create($data);
        Audit::record('category.created', $category, $data);

        return $category;
    }

    public function updateCategory(Category $category, array $data): Category
    {
        unset($data['slug']);
        $category->update($data);
        Audit::record('category.updated', $category, $category->getChanges());

        return $category;
    }

    public function deleteCategory(Category $category): void
    {
        if ($category->products()->exists()) {
            throw ValidationException::withMessages(['category' => 'Danh mục đang có sản phẩm, chỉ có thể tắt hiển thị.']);
        }
        Audit::record('category.deleted', $category, ['name' => $category->name]);
        $category->delete();
    }

    public function createProduct(array $data): Product
    {
        $data['slug'] = self::uniqueSlug(Product::class, $data['slug'] ?? $data['name']);
        $product = Product::create($data);
        Audit::record('product.created', $product, $data);

        return $product;
    }

    public function updateProduct(Product $product, array $data): Product
    {
        unset($data['slug']);
        $product->update($data);
        Audit::record('product.updated', $product, $product->getChanges());

        return $product;
    }

    public function createVariant(Product $product, array $data): ProductVariant
    {
        $variant = $product->variants()->create($data);
        Audit::record('variant.created', $variant, $data);

        return $variant;
    }

    public function updateVariant(ProductVariant $variant, array $data): ProductVariant
    {
        $variant->update($data);
        Audit::record('variant.updated', $variant, $variant->getChanges());

        return $variant;
    }

    public function addImage(Product $product, UploadedFile $file, ?string $alt = null): ProductImage
    {
        $disk = config('filesystems.product_images', 'public');
        $localDisk = in_array(config("filesystems.disks.{$disk}.driver"), ['local', null], true);
        if ($localDisk && ! config('filesystems.allow_local_product_images')) {
            throw ValidationException::withMessages([
                'image' => 'Chưa cấu hình kho lưu ảnh lâu dài (PRODUCT_IMAGE_DISK=s3). Ảnh lưu trên máy chủ tạm sẽ mất khi máy chủ khởi động lại.',
            ]);
        }
        $path = $file->store('products', $disk);

        return DB::transaction(function () use ($product, $disk, $path, $alt) {
            $isFirst = ! $product->images()->exists();
            $image = $product->images()->create([
                'disk' => $disk, 'path' => $path, 'alt' => $alt, 'is_primary' => $isFirst,
                'sort_order' => (int) $product->images()->max('sort_order') + 1,
            ]);
            Audit::record('product_image.created', $image, ['product_id' => $product->id, 'path' => $path]);

            return $image;
        });
    }

    public function setPrimaryImage(ProductImage $image): void
    {
        DB::transaction(function () use ($image) {
            ProductImage::where('product_id', $image->product_id)->update(['is_primary' => false]);
            $image->forceFill(['is_primary' => true])->save();
        });
        Audit::record('product_image.primary', $image);
    }

    public function deleteImage(ProductImage $image): void
    {
        if ($image->disk !== 'static') {
            Storage::disk($image->disk)->delete($image->path);
        }
        Audit::record('product_image.deleted', $image, ['path' => $image->path]);
        $image->delete();
        if ($image->is_primary) {
            ProductImage::where('product_id', $image->product_id)->orderBy('sort_order')->first()?->forceFill(['is_primary' => true])->save();
        }
    }
}
