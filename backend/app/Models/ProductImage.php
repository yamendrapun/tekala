<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['path', 'alt_en', 'alt_ja', 'position'])]
class ProductImage extends Model
{
    use HasTranslations;
}
