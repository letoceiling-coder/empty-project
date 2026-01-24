<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Принудительное использование HTTPS (глобально)
        $middleware->append(\App\Http\Middleware\ForceHttps::class);
        
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'deploy.token' => \App\Http\Middleware\VerifyDeployToken::class,
            'subscription.check' => \App\Http\Middleware\CheckSubscription::class,
            'crm.integration.token' => \App\Http\Middleware\VerifyCrmIntegrationToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Не логируем ошибки Method Not Allowed для API эндпоинтов
        // Это нормальное поведение, когда браузер или бот делает GET запрос на POST эндпоинт
        $exceptions->dontReport([
            \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException::class,
        ]);
        
        // Настройка редиректа для неавторизованных пользователей
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            
            // Если запрос идет на /calc или связанные маршруты, редиректим на /calc/auth/login
            if ($request->is('calc*')) {
                return redirect()->guest('/calc/auth/login');
            }
            
            // Для других маршрутов используем /calc/auth/login как fallback
            return redirect()->guest('/calc/auth/login');
        });
    })->create();
