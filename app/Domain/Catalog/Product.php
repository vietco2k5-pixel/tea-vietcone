<?php

namespace App\Domain\Catalog;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Enums\Taste;
use App\Domain\Catalog\Enums\TeaType;
use App\Support\VietnameseText;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UseFactory(ProductFactory::class)]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    // Cột trong CSDL còn mặc định theo tên vùng cũ.
    protected $attributes = ['origin' => 'Thái Nguyên, Việt Nam'];

    protected $fillable = [
        'category_id', 'name', 'slug', 'tea_type', 'origin', 'short_description', 'description', 'taste',
        'astringency', 'purposes', 'brewing_guide', 'storage_guide', 'traceability', 'status', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'tea_type' => TeaType::class,
            'taste' => Taste::class,
            'status' => ProductStatus::class,
            'purposes' => 'array',
            'traceability' => 'array',
            'is_featured' => 'boolean',
            'astringency' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $p) {
            $p->name_search = VietnameseText::ascii($p->name);
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('weight_g');
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('status', 'active');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany(['is_primary' => 'max', 'id' => 'min']);
    }

    /** Sản phẩm được hiển thị công khai: đang bán, danh mục bật, có ít nhất một biến thể đang bán. */
    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('products.status', ProductStatus::Active->value)
            ->whereHas('category', fn ($c) => $c->where('is_active', true))
            ->whereHas('variants', fn ($v) => $v->where('status', 'active'));
    }
}
