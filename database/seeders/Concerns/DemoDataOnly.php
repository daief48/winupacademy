<?php

namespace Database\Seeders\Concerns;

/** Demo/placeholder seeders refuse to run outside local/testing (so db:seed in production adds no fake data). */
trait DemoDataOnly
{
    protected function demoAllowed(): bool
    {
        if (app()->environment('local', 'testing')) {
            return true;
        }

        $this->command?->warn(static::class.' contains demo/placeholder data and only runs when APP_ENV is local or testing; skipped.');

        return false;
    }
}
