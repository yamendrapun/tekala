<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For the parts where a demo account can look at everything but save nothing.
 */
class RefuseDemoAccount
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Not 403, because the account has the right and only the demo stops it
        abort_if($user instanceof User && $user->isDemo() && ! $request->isMethodSafe(), 409, __('shop.demo_account'));

        return $next($request);
    }
}
