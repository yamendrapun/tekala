<?php

namespace App\Actions\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Support\Str;

class IssueRefreshToken
{
    /**
     * @param  string|null  $family  Empty for a new login
     * @return string The token itself. It can't be read again later.
     */
    public function handle(User $user, ?string $family = null): string
    {
        $token = Str::random(64);

        $user->refreshTokens()->create([
            'family' => $family ?? (string) Str::uuid(),
            'token_hash' => RefreshToken::hash($token),
            'expires_at' => now()->addDays(config()->integer('jwt.refresh_days')),
        ]);

        return $token;
    }
}
