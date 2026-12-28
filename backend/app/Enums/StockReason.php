<?php

namespace App\Enums;

enum StockReason: string
{
    case Order = 'order';
    case Cancelled = 'cancelled';
    case Restock = 'restock';
    case Correction = 'correction';
}
