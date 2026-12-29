<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

// is_admin is left out on purpose, so that no form can ever set it
#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password'])]
class User extends Authenticatable implements HasLocalePreference, JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_admin' => false,
        'locale' => 'en',
    ];

    /** @return HasMany<RefreshToken, $this> */
    public function refreshTokens(): HasMany
    {
        return $this->hasMany(RefreshToken::class);
    }

    /** @return HasMany<Address, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Such as "H. S." for Hana Sato. */
    public function initials(): string
    {
        return collect(preg_split('/\s+/u', $this->name, flags: PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)).'.')
            ->implode(' ');
    }

    /** An account that all visitors of the live demo share. */
    public function isDemo(): bool
    {
        return config()->boolean('shop.demo') && in_array($this->email, config()->array('shop.demo_accounts'), true);
    }

    /** The language of the emails. */
    public function preferredLocale(): string
    {
        return $this->locale;
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * Nothing extra. Everybody can read what is inside a JWT, and an admin who
     * loses that right would keep it until the token expires.
     *
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }
}
