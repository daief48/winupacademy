<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Safety net: tests use RefreshDatabase, which would wipe the shared MySQL database
        // if config was cached (php artisan config:cache) and phpunit.xml's sqlite override was ignored.
        if (config('database.default') !== 'sqlite') {
            throw new RuntimeException('Tests must run on sqlite in-memory. Run `php artisan config:clear` and retry.');
        }

        $this->withoutVite();
    }
}
