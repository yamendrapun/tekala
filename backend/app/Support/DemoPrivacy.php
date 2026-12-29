<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Everybody knows the password of the demo admin. What other visitors typed in, such as
 * their name and address, must stay hidden there.
 */
class DemoPrivacy
{
    public const string HIDDEN = '•••';

    /** @param  User|null  $customer  Null after the customer deleted the account */
    public static function hides(Request $request, ?User $customer): bool
    {
        return $request->user()?->isDemo() === true && $customer?->isDemo() !== true;
    }
}
