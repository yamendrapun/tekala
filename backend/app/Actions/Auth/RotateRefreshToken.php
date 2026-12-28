<?php

namespace App\Actions\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RotateRefreshToken
{
    public function __construct(private readonly IssueRefreshToken $issue) {}

    /**
     * Exchange a refresh token for a new one.
     *
     * @return array{User, string}|null Null when the customer has to log in again
     */
    public function handle(string $token): ?array
    {
        return DB::transaction(function () use ($token): ?array {
            // Locked, so that two requests can't both be the first to use it
            $current = RefreshToken::query()
                ->with('user')
                ->where('token_hash', RefreshToken::hash($token))
                ->lockForUpdate()
                ->first();

            if ($current === null || $current->expires_at->isPast()) {
                return null;
            }

            $graceSeconds = config()->integer('jwt.refresh_grace');

            if ($current->used_at?->addSeconds($graceSeconds)->isPast()) {
                // Used before: either the customer or a thief has an old copy. Nobody
                // can tell which one this is, so the whole login ends.
                RefreshToken::query()->where('family', $current->family)->delete();

                return null;
            }

            $current->used_at ??= now()->toImmutable();
            $current->save();

            return [$current->user, $this->issue->handle($current->user, $current->family)];
        });
    }
}
