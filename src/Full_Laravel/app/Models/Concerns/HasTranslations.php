<?php

namespace App\Models\Concerns;

/**
 * Columns are stored as name_en / name_ar. tr('name') returns the one for
 * the current locale, falling back to English.
 */
trait HasTranslations
{
    public function tr(string $field): ?string
    {
        $locale = app()->getLocale();

        return $this->getAttribute("{$field}_{$locale}") ?: $this->getAttribute("{$field}_en");
    }
}
