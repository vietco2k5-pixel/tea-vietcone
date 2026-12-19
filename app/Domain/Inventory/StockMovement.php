<?php

namespace App\Domain\Inventory;

use App\Domain\Catalog\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = ['receive', 'issue', 'adjust', 'reserve', 'release', 'commit', 'return'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'on_hand_after' => 'integer', 'reserved_after' => 'integer', 'created_at' => 'datetime'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
