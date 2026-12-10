<?php
// Every route of the application. Handlers: [Controller::class, 'method'].
declare(strict_types=1);

use App\Controllers\{AuthController, HomeController, TargetController};
use App\Core\{Router, Schema};
use App\Middleware\{RequireAuth, VerifyCsrf};

return static function (Router $r): void {
    Schema::ensureOnce();   // builds the tables from database/schema.sql on the first request (no SSH needed)

    // Public.
    $r->get('/', [HomeController::class, 'index']);
    $r->get('/s/{slug}', [HomeController::class, 'show']);
    $r->get('/s/{slug}/go', [HomeController::class, 'go']);
    $r->get('/demo', [HomeController::class, 'demo']);
    $r->get('/api/health', [HomeController::class, 'health']);

    // Accounts live in MS: /auth/login sends the browser there, /auth/callback brings it back.
    $r->get('/login', [AuthController::class, 'form']);
    $r->get('/auth/login', [AuthController::class, 'start']);
    $r->get('/auth/callback', [AuthController::class, 'callback']);
    $r->post('/logout', [AuthController::class, 'logout'], [VerifyCsrf::class]);

    // The signed-in account.
    $r->group('/targets', [RequireAuth::class], function (Router $r): void {
        $r->get('/', [TargetController::class, 'index']);
        $r->get('/new', [TargetController::class, 'create']);
        $r->post('/', [TargetController::class, 'store'], [VerifyCsrf::class]);
        $r->get('/{id}/edit', [TargetController::class, 'edit']);
        $r->post('/{id}', [TargetController::class, 'update'], [VerifyCsrf::class]);
        $r->post('/{id}/delete', [TargetController::class, 'delete'], [VerifyCsrf::class]);
    });
};
