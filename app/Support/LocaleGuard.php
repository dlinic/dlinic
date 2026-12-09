<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\App;

/**
 * Switches the app language for as long as this object is held, then puts the
 * previous language back. Keep it in a local variable: it is released (and the
 * language restored) when the method that holds it returns, whatever the path.
 */
final class LocaleGuard
{
    private string $previous;

    public function __construct(string $locale)
    {
        $this->previous = App::getLocale();
        App::setLocale($locale);
    }

    public function __destruct()
    {
        App::setLocale($this->previous);
    }
}
