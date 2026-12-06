<?php
// Loads the environment and boots shared services. Project-specific View functions go here.
declare(strict_types=1);

use App\Core\{Database, Env, Lang, Session, View};

// Our helpers first: they win over Illuminate's e()/env() (which need extra packages).
require __DIR__ . '/Core/helpers.php';
require dirname(__DIR__) . '/vendor/autoload.php';

Env::load(base_path('.env'));
date_default_timezone_set((string) env('APP_TIMEZONE', 'UTC'));
ini_set('display_errors', env('APP_DEBUG', 'false') === 'true' ? '1' : '0');
Database::boot();
Lang::set(Lang::default());

// Every page knows whether an account is signed in and the public address of the site.
View::share(fn (): array => ['signed_in' => (int) Session::get('user_id', 0) > 0, 'app_url' => rtrim((string) env('APP_URL', ''), '/')]);
