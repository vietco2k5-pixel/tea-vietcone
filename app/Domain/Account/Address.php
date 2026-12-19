<?php

namespace App\Domain\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = ['recipient_name', 'phone', 'province_code', 'province_name', 'ward', 'street', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fullText(): string
    {
        return "{$this->street}, {$this->ward}, {$this->province_name}";
    }
}
