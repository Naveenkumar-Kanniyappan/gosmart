<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/*
 * One-command local start: verify the DB connection, create any missing
 * tables (runs only pending migrations, so it is safe to repeat), make sure
 * uploaded images are publicly reachable, then start the dev server.
 */
Artisan::command('app:start {--host=127.0.0.1} {--port=8000}', function () {
    if (! config('app.key')) {
        $this->error('APP_KEY is missing. Run: php artisan key:generate');

        return 1;
    }

    try {
        DB::connection()->getPdo();
    } catch (Throwable $e) {
        $this->error('Database connection failed: '.$e->getMessage());
        $this->line('Check DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env.');

        return 1;
    }

    $this->info('Database connected: '.DB::connection()->getDatabaseName());

    if ($this->call('migrate', ['--force' => true]) !== 0) {
        $this->error('Migrations failed. Server not started.');

        return 1;
    }

    if (! file_exists(public_path('storage'))) {
        $this->call('storage:link');
    }

    return $this->call('serve', [
        '--host' => $this->option('host'),
        '--port' => $this->option('port'),
    ]);
})->purpose('Check DB, create missing tables, and start the dev server');
