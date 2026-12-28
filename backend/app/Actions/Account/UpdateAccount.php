<?php

namespace App\Actions\Account;

use App\Actions\Auth\IssueRefreshToken;
use App\Mail\AccountChanged;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class UpdateAccount
{
    public function __construct(private readonly IssueRefreshToken $issueRefreshToken) {}

    /**
     * @param  array<string, mixed>  $changes  Already checked by UpdateAccountRequest
     * @return string|null A new refresh token when the password changed
     */
    public function handle(User $user, array $changes): ?string
    {
        $oldEmail = $user->email;
        $emailChanges = isset($changes['email']) && $changes['email'] !== $oldEmail;
        $passwordChanges = isset($changes['password']);

        $refreshToken = DB::transaction(function () use ($user, $changes, $emailChanges, $passwordChanges): ?string {
            if ($emailChanges || $passwordChanges) {
                // An open link to a new password belongs to the old data
                Password::deleteToken($user);
            }

            $user->update($changes);

            if (! $passwordChanges) {
                return null;
            }

            // Ends the login on all devices. This one gets a new token and goes on.
            $user->refreshTokens()->delete();

            return $this->issueRefreshToken->handle($user);
        });

        // Always to the old address. If a stranger did this, the owner finds out.
        foreach (array_keys(array_filter(['email' => $emailChanges, 'password' => $passwordChanges])) as $change) {
            Mail::to($oldEmail)->locale($user->locale)->queue(new AccountChanged($change));
        }

        return $refreshToken;
    }
}
