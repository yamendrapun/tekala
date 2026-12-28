<?php

namespace App\Models\Concerns;

/**
 * For models with a column for each language, such as name_en and name_ja.
 */
trait HasTranslations
{
    /** The text in the language of the request. */
    public function translated(string $column): string
    {
        return $this->getAttribute($column.'_'.app()->getLocale());
    }
}
