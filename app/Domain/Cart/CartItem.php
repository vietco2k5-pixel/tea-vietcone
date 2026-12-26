<?php

namespace App\Domain\Cart;

use App\Domain\Catalog\ProductVariant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['user_id', 'variant_id', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'reminded_at' => 'datetime'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
