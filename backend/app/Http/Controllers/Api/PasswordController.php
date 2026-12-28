<?php

namespace App\Http\Controllers\Api;

use App\Actions\Account\ResetPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ForgotPasswordRequest;
use App\Http\Requests\Account\ResetPasswordRequest;
use App\Mail\ResetPasswordLink;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    /**
     * The answer is always the same, so that a stranger can't find out who has an account.
     */
    public function forgot(ForgotPasswordRequest $request): Response
    {
        Password::sendResetLink($request->validated(), function (User $user, string $token): void {
            Mail::to($user)->queue(new ResetPasswordLink($user->email, $token));
        });

        return response()->noContent();
    }

    public function reset(ResetPasswordRequest $request, ResetPassword $resetPassword): Response
    {
        if (! $resetPassword->handle($request->credentials())) {
            throw ValidationException::withMessages(['token' => __('shop.reset_failed')]);
        }

        return response()->noContent();
    }
}
