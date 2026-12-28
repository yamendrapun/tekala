<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\IssueRefreshToken;
use App\Actions\Auth\RotateRefreshToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PHPOpenSourceSaver\JWTAuth\JWTAuth;
use Symfony\Component\HttpFoundation\Cookie;

class AuthController extends Controller
{
    private const string REFRESH_COOKIE = 'refresh_token';

    public function __construct(
        private readonly IssueRefreshToken $issueRefreshToken,
        private readonly JWTAuth $jwt,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            ...$request->validated(),
            'locale' => app()->getLocale(),
        ]);

        return $this->loggedIn($user, $this->issueRefreshToken->handle($user), 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::firstWhere('email', $request->validated('email'));

        // Checks a password even when there is no such account. Otherwise the faster
        // answer would tell a stranger which email addresses have one.
        $isCorrect = Hash::check($request->validated('password'), $user->password ?? $this->unusableHash());

        if ($user === null || ! $isCorrect) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return $this->loggedIn($user, $this->issueRefreshToken->handle($user));
    }

    public function refresh(Request $request, RotateRefreshToken $rotateRefreshToken): JsonResponse
    {
        $result = $rotateRefreshToken->handle($this->refreshTokenFrom($request));

        if ($result === null) {
            throw new AuthenticationException;
        }

        return $this->loggedIn(...$result);
    }

    /**
     * Works without a valid access token too, because it may just have expired.
     */
    public function logout(Request $request): Response
    {
        $token = RefreshToken::firstWhere('token_hash', RefreshToken::hash($this->refreshTokenFrom($request)));

        if ($token !== null) {
            RefreshToken::query()->where('family', $token->family)->delete();
        }

        if (auth()->check()) {
            auth()->logout();
        }

        return response()->noContent()->withCookie($this->refreshCookie('', expired: true));
    }

    private function loggedIn(User $user, string $refreshToken, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'access_token' => $this->jwt->fromUser($user),
                'token_type' => 'Bearer',
                'expires_in' => config()->integer('jwt.ttl') * 60,
            ],
        ], $status)->withCookie($this->refreshCookie($refreshToken));
    }

    private function refreshTokenFrom(Request $request): string
    {
        $token = $request->cookie(self::REFRESH_COOKIE);

        // Somebody can send a list instead of a text
        return is_string($token) ? $token : '';
    }

    private function refreshCookie(string $token, bool $expired = false): Cookie
    {
        return Cookie::create(self::REFRESH_COOKIE)
            ->withValue($token)
            ->withExpires($expired ? 1 : now()->addDays(config()->integer('jwt.refresh_days')))
            // Only sent to these requests, and never by a form on another website
            ->withPath('/api/v1/auth')
            ->withSameSite(Cookie::SAMESITE_STRICT)
            ->withHttpOnly()
            // A developer's computer has no HTTPS
            ->withSecure(! app()->isLocal());
    }

    private function unusableHash(): string
    {
        return cache()->rememberForever('auth.unusable-hash', fn (): string => Hash::make(str()->random(40)));
    }
}
