<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Carries the refresh token, out of reach for JavaScript.
 */
class RefreshCookie
{
    private const string NAME = 'refresh_token';

    public static function make(string $token): Cookie
    {
        return self::cookie()
            ->withValue($token)
            ->withExpires(now()->addDays(config()->integer('jwt.refresh_days')));
    }

    /** Tells the browser to delete it. */
    public static function expired(): Cookie
    {
        return self::cookie()->withValue('')->withExpires(1);
    }

    public static function read(Request $request): string
    {
        $token = $request->cookie(self::NAME);

        // Somebody can send a list instead of a text
        return is_string($token) ? $token : '';
    }

    private static function cookie(): Cookie
    {
        return Cookie::create(self::NAME)
            // Only sent to these requests, and never by a form on another website
            ->withPath('/api/v1/auth')
            ->withSameSite(Cookie::SAMESITE_STRICT)
            ->withHttpOnly()
            // A developer's computer has no HTTPS
            ->withSecure(! app()->isLocal());
    }
}
