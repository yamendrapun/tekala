<?php

namespace App\Enums;

enum IdeaStatus: string
{
    case Open = 'open';
    // The shop has decided to get it. Votes still count, because voters get an email.
    case Planned = 'planned';
    case InShop = 'in_shop';
}
