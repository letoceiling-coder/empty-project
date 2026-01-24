<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware для проверки токена при приеме данных от CRM.
 * 
 * Проверяет что запрос от CRM использует правильный токен подписки.
 */
class VerifyCrmIntegrationToken
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Получаем токен из разных источников
        $authHeader = $request->header('Authorization');
        $token = null;

        // Проверяем Authorization header с Bearer токеном
        if ($authHeader && preg_match('/Bearer\s+(.+)$/i', $authHeader, $matches)) {
            $token = $matches[1];
        }

        // Fallback на другие заголовки
        $token = $token
            ?? $request->header('X-API-Token')
            ?? $request->header('X-Subscription-Token')
            ?? $request->input('api_token');

        if (!$token) {
            Log::channel('tickets')->warning('CRM integration request: missing token', [
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'API токен не предоставлен',
            ], 401);
        }

        // Проверяем токен из конфигурации
        $expectedToken = config('app.subscription_api_token') 
            ?: env('SUBSCRIPTION_API_TOKEN') 
            ?: config('app.deploy_token') 
            ?: env('DEPLOY_TOKEN') 
            ?: null;

        if (!$expectedToken) {
            Log::channel('tickets')->error('CRM integration: API token not configured', [
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'API токен не настроен на сервере',
            ], 500);
        }

        // Сравниваем токены
        if ($token !== $expectedToken) {
            Log::channel('tickets')->warning('CRM integration request: invalid token', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'token_length' => strlen($token),
                'expected_length' => strlen($expectedToken),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Неверный API токен',
            ], 401);
        }

        // Логируем успешную проверку
        Log::channel('tickets')->info('CRM integration request: token verified', [
            'ip' => $request->ip(),
            'path' => $request->path(),
        ]);

        return $next($request);
    }
}
