<?php

/**
 * Deployment helper for cPanel hosting without SSH.
 *
 * Clears the caches left by the previous release, then runs
 * `php artisan migrate --force` and `php artisan storage:link`.
 *
 * The deploy workflow calls this over HTTPS after every upload. You can also
 * open it in a browser:
 *
 *   https://yourdomain.com/public/setup.php?key=<last 16 chars of APP_KEY>
 *
 * APP_KEY lives in the server's .env (the string after "base64:"). The root
 * .htaccess blocks root-level *.php, which is why the /public/ path is used.
 *
 * Add ?seed=1 only on a fresh install — it refuses to run once the database
 * already has accounts, so a live site can never be reseeded by accident.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';

$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();

// config(), not env(): once `config:cache` has run Laravel no longer loads .env,
// so env('APP_KEY') is empty and every call would be refused.
$appKey = (string) config('app.key');
$given = (string) ($_GET['key'] ?? '');

if ($appKey === '' || $given === '' || ! hash_equals(substr($appKey, -16), $given)) {
    http_response_code(403);
    exit('Forbidden — pass the last 16 characters of APP_KEY as ?key=');
}

header('Content-Type: text/plain; charset=utf-8');

// Stale config/route/view caches from the previous release must not outlive a
// deploy, or the new code runs against the old compiled files.
echo "== CLEAR CACHES ==\n";
foreach (['config:clear', 'route:clear', 'view:clear', 'event:clear'] as $command) {
    Illuminate\Support\Facades\Artisan::call($command);
    echo Illuminate\Support\Facades\Artisan::output();
}

echo "\n== MIGRATE ==\n";
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
echo Illuminate\Support\Facades\Artisan::output();

echo "\n== STORAGE LINK ==\n";
Illuminate\Support\Facades\Artisan::call('storage:link');
echo Illuminate\Support\Facades\Artisan::output();

if (($_GET['seed'] ?? '') === '1') {
    echo "\n== SEED ==\n";
    // Starter data is for a fresh install only — a live site keeps its own.
    if (Illuminate\Support\Facades\DB::table('users')->exists()) {
        echo "skipped — the database already has accounts (seed only runs on a fresh install)\n";
    } else {
        Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
        echo Illuminate\Support\Facades\Artisan::output();
    }
}

// Load the demo catalogue (3 courses + quizzes) on an existing live site, on request.
// Unlike ?seed=1 this skips the demo/local gate and the fresh-install check, so it can
// populate a running site; it is idempotent (keyed by slug) and only adds demo content.
if (($_GET['catalog'] ?? '') === '1') {
    echo "\n== DEMO CATALOGUE ==\n";
    (new \Database\Seeders\SampleCatalogSeeder)->seedCatalog();
    echo "demo catalogue seeded (courses & quizzes are published and idempotent by slug)\n";
}

echo "\n== DONE ==\n";
