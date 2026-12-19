<?php

namespace App\Domain\Catalog;

use App\Domain\Catalog\Enums\Packaging;
use App\Domain\Inventory\StockLevel;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UseFactory(ProductVariantFactory::class)]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    protected $fillable = ['sku', 'weight_g', 'packaging', 'price', 'compare_at_price', 'status', 'sort_order'];

    protected function casts(): array
    {
        return [
            'packaging' => Packaging::class,
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'weight_g' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stock(): HasOne
    {
        return $this->hasOne(StockLevel::class, 'variant_id');
    }

    public function available(): int
    {
        return $this->stock ? max(0, $this->stock->on_hand - $this->stock->reserved) : 0;
    }

    public function label(): string
    {
        return $this->packaging->label().' '.$this->weight_g.'g';
    }
}
