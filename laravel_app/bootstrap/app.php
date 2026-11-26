<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(
            fn (Request $request): ?string => $request->is('api/*')
                ? null
                : '/auth/login'
        );

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'role' => CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Vui lòng đăng nhập để sử dụng tính năng này.',
                ], 401);
            }
        });
    })->create();

$hostingPublicPath = dirname(__DIR__, 2).'/public_html';

if (basename($app->basePath()) === 'laravel_app' && is_dir($hostingPublicPath)) {
    $app->usePublicPath($hostingPublicPath);
}

return $app;
