<?php

namespace App\Actions\Account;

use App\Mail\AccountChanged;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class ResetPassword
{
    /**
     * Choose a new password with the link from the email. The link works once.
     *
     * @param  array{email: string, token: string, password: string}  $credentials
     * @return bool False when the link is wrong, too old or used
     */
    public function handle(array $credentials): bool
    {
        $result = Password::reset($credentials, function (User $user, string $password): void {
            DB::transaction(function () use ($user, $password): void {
                $user->update(['password' => $password]);
                // Whoever knew the old password must not stay logged in
                $user->refreshTokens()->delete();
            });

            Mail::to($user)->queue(new AccountChanged('password'));
        });

        return $result === Password::PASSWORD_RESET;
    }
}
