<?php

namespace App\Models;

use App\Enums\StockReason;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * One line in the stock history. Only created by ChangeStock.
 */
#[Unguarded]
class StockMovement extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reason' => StockReason::class];
    }
}
