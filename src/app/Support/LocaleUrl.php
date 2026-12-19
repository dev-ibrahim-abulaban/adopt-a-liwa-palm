<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

class LocaleUrl
{
    /** The current page in the other language. */
    public static function switchTo(string $locale): string
    {
        $route = Route::current();
        if (! $route?->getName() || $route->methods()[0] !== 'GET') {
            return url('/'.$locale);
        }

        return route($route->getName(), [...$route->parameters(), 'locale' => $locale]);
    }

    public static function other(): string
    {
        return app()->getLocale() === 'ar' ? 'en' : 'ar';
    }
}
