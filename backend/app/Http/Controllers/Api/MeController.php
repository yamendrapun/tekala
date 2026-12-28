<?php

namespace App\Http\Controllers\Api;

use App\Actions\Account\DeleteAccount;
use App\Actions\Account\UpdateAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\DeleteAccountRequest;
use App\Http\Requests\Account\UpdateAccountRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\RefreshCookie;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class MeController extends Controller
{
    public function show(#[CurrentUser] User $user): UserResource
    {
        return new UserResource($user);
    }

    public function update(UpdateAccountRequest $request, #[CurrentUser] User $user, UpdateAccount $updateAccount): JsonResponse
    {
        $refreshToken = $updateAccount->handle($user, $request->changes());
        $response = UserResource::make($user)->response();

        return $refreshToken === null ? $response : $response->withCookie(RefreshCookie::make($refreshToken));
    }

    public function destroy(DeleteAccountRequest $request, #[CurrentUser] User $user, DeleteAccount $deleteAccount): Response
    {
        $deleteAccount->handle($user);

        return response()->noContent()->withCookie(RefreshCookie::expired());
    }
}
