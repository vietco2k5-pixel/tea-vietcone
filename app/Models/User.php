<?php

namespace App\Models;

use App\Domain\Account\Address;
use App\Domain\Account\Enums\UserRole;
use App\Domain\Account\Enums\UserStatus;
use App\Notifications\ResetPasswordVi;
use App\Notifications\VerifyEmailVi;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'customer', 'status' => 'active'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value) => mb_strtolower(trim($value)));
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isLocked(): bool
    {
        return $this->status === UserStatus::Locked;
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailVi);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordVi($token));
    }
}
