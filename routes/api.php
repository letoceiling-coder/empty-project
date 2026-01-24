<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AdminMenuController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\DeployController;
use App\Http\Controllers\Api\SupportController;
use App\Http\Controllers\Api\BotController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\TypeOfWorkController;
use App\Http\Controllers\Api\SketchController;
use App\Http\Controllers\Api\EstimateController;
use App\Http\Controllers\Api\EstimateItemController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\TextureController;
use App\Http\Controllers\Api\ManufacturerController;
use App\Http\Controllers\Api\ColorController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\v1\FolderController;
use App\Http\Controllers\Api\v1\MediaController;
use Illuminate\Support\Facades\Route;



Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// Защищённые роуты
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/user', [AuthController::class, 'user']);
    
    
    // Меню
    Route::get('/admin/menu', [AdminMenuController::class, 'index']);
    
    // Уведомления
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/all', [NotificationController::class, 'all']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    
    // Прокси для изображений
    Route::get('/image-proxy', [\App\Http\Controllers\Api\ImageProxyController::class, 'proxy']);
    
    // Справочники и материалы
    Route::apiResource('materials', MaterialController::class);
    Route::apiResource('types-of-work', TypeOfWorkController::class);
    Route::apiResource('textures', TextureController::class);
    Route::apiResource('manufacturers', ManufacturerController::class);
    Route::apiResource('colors', ColorController::class);
    Route::apiResource('groups', GroupController::class);
    
    // Клиенты и адреса
    Route::apiResource('clients', ClientController::class);
    
    // Чертежи
    Route::apiResource('sketches', SketchController::class);
    Route::post('sketches/{sketch}/generate-estimate', [EstimateController::class, 'generateFromSketch']);
    
    // Сметы
    Route::apiResource('estimates', EstimateController::class);
    Route::post('estimates/{estimate}/recalculate', [EstimateController::class, 'recalculate']);
    Route::get('estimates/{estimate}/items', [EstimateItemController::class, 'index']);
    Route::post('estimates/{estimate}/items', [EstimateItemController::class, 'store']);
    Route::get('estimate-items/{estimateItem}', [EstimateItemController::class, 'show']);
    Route::put('estimate-items/{estimateItem}', [EstimateItemController::class, 'update']);
    Route::delete('estimate-items/{estimateItem}', [EstimateItemController::class, 'destroy']);
    
    // Media API (v1)
    Route::prefix('v1')->group(function () {
        // Folders
        Route::get('folders/tree/all', [FolderController::class, 'tree'])->name('folders.tree');
        Route::post('folders/update-positions', [FolderController::class, 'updatePositions'])->name('folders.update-positions');
        Route::post('folders/{id}/restore', [FolderController::class, 'restore'])->name('folders.restore');
        Route::apiResource('folders', FolderController::class);
        
        // Media
        Route::post('media/{id}/restore', [MediaController::class, 'restore'])->name('media.restore');
        Route::delete('media/trash/empty', [MediaController::class, 'emptyTrash'])->name('media.trash.empty');
        Route::apiResource('media', MediaController::class);
        
        // Admin only routes (Roles and Users management)
        Route::middleware('admin')->group(function () {
            Route::apiResource('roles', RoleController::class);
            Route::apiResource('users', UserController::class);
            
            // Bots management
            Route::apiResource('bots', BotController::class);
            Route::get('bots/{id}/check-webhook', [BotController::class, 'checkWebhook']);
            Route::post('bots/{id}/register-webhook', [BotController::class, 'registerWebhook']);
            
            // Support tickets
            Route::get('support/tickets', [SupportController::class, 'index']);
            Route::get('support/tickets/{id}', [SupportController::class, 'show']);
            Route::post('support/ticket', [SupportController::class, 'store']);
            Route::post('support/message', [SupportController::class, 'sendMessage']);
        });
    });
});

// Integration API - прием сообщений от CRM (protected by crm.integration.token middleware)
Route::middleware('crm.integration.token')->prefix('integration')->group(function () {
    Route::post('/messages', [\App\Http\Controllers\Api\IntegrationController::class, 'receiveMessage']);
    Route::post('/status', [\App\Http\Controllers\Api\IntegrationController::class, 'receiveStatusChange']);
    Route::post('/notifications', [\App\Http\Controllers\Api\IntegrationController::class, 'receiveNotification']);
});

// Legacy webhooks (deprecated, use /api/integration/*)
Route::middleware('deploy.token')->prefix('support/webhook')->group(function () {
    Route::post('/message', [SupportController::class, 'webhookMessage']);
    Route::post('/status', [SupportController::class, 'webhookStatus']);
});

// Маршрут для деплоя (защищен токеном)
Route::post('/deploy', [DeployController::class, 'deploy'])
    ->middleware('deploy.token');

// Маршрут для выполнения seeders (защищен токеном)
Route::post('/seed', [DeployController::class, 'seed'])
    ->middleware('deploy.token');

// Webhook от GitHub для автоматического деплоя (проверка подписи внутри контроллера)
Route::post('/webhook/github', [\App\Http\Controllers\Api\WebhookController::class, 'github']);

// Проверка подписки (публичный endpoint, используется фронтендом)
Route::get('/subscription/check', [\App\Http\Controllers\Api\SubscriptionCheckController::class, 'check']);

// Публичные роуты для просмотра логов
Route::get('/logs', [\App\Http\Controllers\LogController::class, 'getLogs']);
Route::get('/logs/files', [\App\Http\Controllers\LogController::class, 'getLogFilesList']);
Route::post('/logs/clear', [\App\Http\Controllers\LogController::class, 'clearLogs']);

// Telegram webhook (публичный роут, Telegram отправляет POST запросы)
Route::post('/telegram/webhook/{id}', [BotController::class, 'handleWebhook'])
    ->where('id', '[0-9]+')
    ->name('telegram.webhook');

