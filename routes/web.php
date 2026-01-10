<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// ВАЖНО: Роут для storage должен быть ПЕРВЫМ, до всех остальных
// Это нужно, чтобы Laravel обрабатывал запросы к /storage, даже если символическая ссылка не работает
Route::get('/storage/{path}', function ($path) {
    // Защита от path traversal
    $path = str_replace('..', '', $path);
    $path = ltrim($path, '/');
    
    $filePath = storage_path('app/public/' . $path);
    $basePath = storage_path('app/public');
    
    // Проверяем, что файл находится внутри базовой директории
    $realFilePath = realpath($filePath);
    $realBasePath = realpath($basePath);
    
    if (!$realFilePath || !$realBasePath || !str_starts_with($realFilePath, $realBasePath)) {
        \Illuminate\Support\Facades\Log::warning('Storage file access denied - path traversal attempt', [
            'path' => $path,
            'file_path' => $filePath,
        ]);
        abort(404);
    }
    
    if (!file_exists($realFilePath) || !is_file($realFilePath)) {
        \Illuminate\Support\Facades\Log::warning('Storage file not found', [
            'path' => $path,
            'real_file_path' => $realFilePath,
        ]);
        abort(404);
    }
    
    $mimeType = mime_content_type($realFilePath);
    $fileName = basename($realFilePath);
    
    \Illuminate\Support\Facades\Log::debug('Storage file served', [
        'path' => $path,
        'file' => $fileName,
        'mime_type' => $mimeType,
    ]);
    
    return response()->file($realFilePath, [
        'Content-Type' => $mimeType,
        'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->where('path', '.*')->name('storage.serve');

// API маршруты должны быть обработаны до SPA маршрутов
// Они определены в routes/api.php

// Проксирование assets для React приложения - должно быть ПЕРВЫМ
// Если запрашивается /assets/*, отдаем из /frontend/assets/*
Route::get('/assets/{path}', function ($path) {
    // Безопасно получаем имя файла (защита от path traversal)
    $fileName = basename($path);
    $filePath = public_path('frontend/assets/' . $fileName);
    
    // Проверяем существование файла
    if (!file_exists($filePath) || !is_file($filePath)) {
        abort(404, "File not found: {$fileName}");
    }
    
    // Определяем MIME тип по расширению
    $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeTypes = [
        'js' => 'application/javascript; charset=utf-8',
        'mjs' => 'application/javascript; charset=utf-8',
        'css' => 'text/css; charset=utf-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
    ];
    
    $mimeType = $mimeTypes[$extension] ?? mime_content_type($filePath);
    
    return response()->file($filePath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->where('path', '.+')->name('react.assets');

// Проксирование assets для Vue админки (build/assets/*)
Route::get('/build/assets/{path}', function ($path) {
    // Безопасно получаем имя файла (защита от path traversal)
    $fileName = basename($path);
    $filePath = public_path('build/assets/' . $fileName);
    
    // Проверяем существование файла
    if (!file_exists($filePath) || !is_file($filePath)) {
        abort(404, "File not found: {$fileName}");
    }
    
    // Определяем MIME тип по расширению
    $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeTypes = [
        'js' => 'application/javascript; charset=utf-8',
        'mjs' => 'application/javascript; charset=utf-8',
        'css' => 'text/css; charset=utf-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
    ];
    
    $mimeType = $mimeTypes[$extension] ?? mime_content_type($filePath);
    
    return response()->file($filePath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->where('path', '.+')->name('build.assets');

// Проксирование assets для Vue админки (build/assets/*)
// Должно быть ДО catch-all роутов
Route::get('/build/assets/{path}', function ($path) {
    // Безопасно получаем имя файла (защита от path traversal)
    $fileName = basename($path);
    $filePath = public_path('build/assets/' . $fileName);
    
    // Проверяем существование файла
    if (!file_exists($filePath) || !is_file($filePath)) {
        abort(404, "File not found: {$fileName}");
    }
    
    // Определяем MIME тип по расширению
    $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeTypes = [
        'js' => 'application/javascript; charset=utf-8',
        'mjs' => 'application/javascript; charset=utf-8',
        'css' => 'text/css; charset=utf-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
    ];
    
    $mimeType = $mimeTypes[$extension] ?? mime_content_type($filePath);
    
    return response()->file($filePath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->where('path', '.+')->name('build.assets');

// Страница истечения подписки (должна быть до админ-панели)
Route::get('/subscription-expired', [\App\Http\Controllers\SubscriptionExpiredController::class, 'index'])
    ->name('subscription.expired');

// Маршруты для админ-панели (Vue) - с проверкой подписки
Route::middleware('subscription.check')->group(function () {
Route::get('/admin/{any?}', function () {
    return view('admin');
})->where('any', '.*')->name('admin');
});

// Публичный роут для просмотра логов
Route::get('/logs', [\App\Http\Controllers\LogController::class, 'index'])->name('logs.index');

// Маршруты авторизации для calc приложения (публичные, без авторизации)
Route::prefix('calc/auth')->name('calc.auth.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [\App\Http\Controllers\CalcAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [\App\Http\Controllers\CalcAuthController::class, 'login']);
        
        Route::get('/register', [\App\Http\Controllers\CalcAuthController::class, 'showRegisterForm'])->name('register');
        Route::post('/register', [\App\Http\Controllers\CalcAuthController::class, 'register']);
        
        Route::get('/forgot-password', [\App\Http\Controllers\CalcAuthController::class, 'showForgotPasswordForm'])->name('forgot-password');
        Route::post('/forgot-password', [\App\Http\Controllers\CalcAuthController::class, 'sendResetLinkEmail'])->name('password.email');
        
        Route::get('/reset-password/{token}', [\App\Http\Controllers\CalcAuthController::class, 'showResetPasswordForm'])->name('password.reset');
        Route::post('/reset-password', [\App\Http\Controllers\CalcAuthController::class, 'resetPassword'])->name('password.update');
    });
    
    // Выход (требует авторизацию)
    Route::middleware('auth')->group(function () {
        Route::post('/logout', [\App\Http\Controllers\CalcAuthController::class, 'logout'])->name('logout');
    });
});

// Глобальный маршрут-алиас для login (используется middleware auth для редиректа)
// Должен быть ПОСЛЕ префикса calc/auth, чтобы не переопределять его
Route::get('/login', function () {
    // Редиректим на страницу логина calc приложения
    return redirect()->route('calc.auth.login');
})->name('login');

// API маршруты для calc приложения (должны быть ПЕРВЫМИ, перед маршрутом /calc/{any?})
// Требуют авторизацию
Route::middleware(['web', 'auth'])->group(function () {
    Route::post('/calc/api', function (\Illuminate\Http\Request $request) {
        // Обрабатываем запросы от calc приложения локально
        if ($request->has('success')) {
            $success = $request->input('success');
            
            // Обработка различных типов запросов
            $userId = auth()->id();
            
            switch ($success) {
                case 'getRooms':
                    // Возвращаем список комнат из базы данных (только для текущего пользователя и общие)
                    // Можно передать client_id или client_address_id для фильтрации
                    $clientId = $request->input('client_id');
                    $clientAddressId = $request->input('client_address_id');
                    
                    $query = \App\Models\Room::where(function($q) use ($userId) {
                        $q->where('user_id', $userId)->orWhereNull('user_id');
                    });
                    
                    if ($clientAddressId) {
                        // Если фильтруем по адресу, включаем также общие помещения (client_address_id = NULL)
                        $query->where(function($q) use ($clientAddressId) {
                            $q->where('client_address_id', $clientAddressId)
                              ->orWhereNull('client_address_id');
                        });
                    } elseif ($clientId) {
                        // Получаем адреса клиента и затем помещения, включая общие
                        $addressIds = \App\Models\ClientAddress::where('client_id', $clientId)
                            ->where('user_id', $userId)
                            ->pluck('id');
                        
                        if ($addressIds->isNotEmpty()) {
                            $query->where(function($q) use ($addressIds) {
                                $q->whereIn('client_address_id', $addressIds)
                                  ->orWhereNull('client_address_id');
                            });
                        } else {
                            // Если нет адресов, возвращаем только общие помещения
                            $query->whereNull('client_address_id');
                        }
                    }
                    // Если нет фильтров, возвращаем все помещения пользователя и общие
                    
                    $rooms = $query->with(['clientAddress.client'])->get();
                    // Возвращаем только необходимые поля для фронтенда
                    return response()->json($rooms->map(function($room) {
                        return [
                            'id' => $room->id,
                            'name' => $room->name ?? 'Помещение #' . $room->id,
                            'description' => $room->description,
                            'client_address_id' => $room->client_address_id,
                            'user_id' => $room->user_id,
                        ];
                    }));
                
                case 'getGroups':
                    // Возвращаем группы пользователя + общие (user_id = NULL)
                    $groups = \App\Models\Group::where(function($q) use ($userId) {
                        $q->where('user_id', $userId)->orWhereNull('user_id');
                    })->get();
                    return response()->json($groups);
                
                case 'getUnits':
                    $units = \App\Models\Unit::all();
                    return response()->json($units);
                
                case 'getCommunications':
                    // Возвращаем пустой массив или данные из БД, если есть таблица communications
                    return response()->json([]);
                
                case 'getTexturesData':
                    // Возвращаем структуру текстур с производителями (как в property.js)
                    $textures = \App\Models\Texture::forUser($userId)
                        ->where('active', true)
                        ->orderBy('order')
                        ->orderBy('title')
                        ->get();
                    
                    $result = [];
                    foreach ($textures as $texture) {
                        $manufacturers = $texture->manufacturers()
                            ->where(function($q) use ($userId) {
                                $q->where('user_id', $userId)->orWhereNull('user_id');
                            })
                            ->where('active', true)
                            ->get(['id', 'name', 'slug', 'active']);
                        
                        $result[] = [
                            'texture' => [
                                'id' => $texture->id,
                                'title' => $texture->title,
                                'slug' => $texture->slug,
                                'order' => $texture->order,
                                'active' => $texture->active,
                            ],
                            'manufacturers' => $manufacturers->map(function($m) {
                                return [
                                    'id' => $m->id,
                                    'name' => $m->name,
                                    'slug' => $m->slug,
                                    'active' => $m->active,
                                ];
                            })->toArray(),
                        ];
                    }
                    
                    return response()->json($result);
                
                case 'getMaterials':
                    // Возвращаем материалы с фильтрацией
                    $query = \App\Models\Material::forUser($userId)
                        ->where('active', true)
                        ->with(['texture:id,title', 'manufacturer:id,name', 'color:id,name,hex']);
                    
                    // Фильтрация по параметрам
                    if ($request->has('texture_id')) {
                        $query->where('texture_id', $request->input('texture_id'));
                    }
                    
                    if ($request->has('manufacturer_id')) {
                        $query->where('manufacturer_id', $request->input('manufacturer_id'));
                    }
                    
                    if ($request->has('color_id')) {
                        $query->where('color_id', $request->input('color_id'));
                    }
                    
                    if ($request->has('width')) {
                        $query->where('width', $request->input('width'));
                    }
                    
                    $materials = $query->get();
                    
                    return response()->json($materials->map(function($material) {
                        return [
                            'id' => $material->id,
                            'name' => $material->name,
                            'texture_id' => $material->texture_id,
                            'manufacturer_id' => $material->manufacturer_id,
                            'color_id' => $material->color_id,
                            'width' => $material->width,
                            'price' => $material->price,
                            'price_dealer' => $material->price_dealer,
                            'price_montage' => $material->price_montage,
                            'texture' => $material->texture ? [
                                'id' => $material->texture->id,
                                'title' => $material->texture->title,
                            ] : null,
                            'manufacturer' => $material->manufacturer ? [
                                'id' => $material->manufacturer->id,
                                'name' => $material->manufacturer->name,
                            ] : null,
                            'color' => $material->color ? [
                                'id' => $material->color->id,
                                'name' => $material->color->name,
                                'hex' => $material->color->hex,
                            ] : null,
                        ];
                    }));
                
                case 'getClients':
                    // Возвращаем клиентов пользователя с адресами и помещениями
                    $clients = \App\Models\Client::where('user_id', $userId)
                        ->with(['addresses.rooms'])
                        ->get();
                    
                    return response()->json($clients->map(function($client) {
                        return [
                            'id' => $client->id,
                            'name' => $client->name,
                            'phone' => $client->phone,
                            'email' => $client->email,
                            'notes' => $client->notes,
                            'addresses' => $client->addresses->map(function($address) {
                                return [
                                    'id' => $address->id,
                                    'address' => $address->address,
                                    'city' => $address->city,
                                    'postal_code' => $address->postal_code,
                                    'is_default' => $address->is_default,
                                    'rooms' => $address->rooms->map(function($room) {
                                        return [
                                            'id' => $room->id,
                                            'name' => $room->name,
                                            'description' => $room->description,
                                            'client_address_id' => $room->client_address_id,
                                        ];
                                    })->toArray(),
                                ];
                            })->toArray(),
                        ];
                    }));
                
                default:
                    // Для других запросов возвращаем ошибку
                    return response()->json(['error' => 'Unknown request type'], 400);
            }
        }
        
        return response()->json(['error' => 'Invalid request'], 400);
    })->name('calc.api');
    
    // Маршрут для sketch API (POST запросы от формы)
    Route::post('/calc/api/sketch', [\App\Http\Controllers\CalcSketchController::class, 'saveSketch'])->name('calc.api.sketch');
});

// Маршруты для статических файлов calc приложения
Route::get('/calc-assets/{path}', function ($path) {
    // Безопасно получаем путь (защита от path traversal)
    $path = str_replace('..', '', $path);
    $path = ltrim($path, '/');
    
    $filePath = public_path('calc-assets/' . $path);
    $basePath = public_path('calc-assets');
    
    // Проверяем, что файл находится внутри базовой директории
    $realFilePath = realpath($filePath);
    $realBasePath = realpath($basePath);
    
    if (!$realFilePath || !$realBasePath || !str_starts_with($realFilePath, $realBasePath)) {
        abort(404);
    }
    
    if (!file_exists($realFilePath) || !is_file($realFilePath)) {
        abort(404);
    }
    
    $mimeType = mime_content_type($realFilePath);
    $fileName = basename($realFilePath);
    
    return response()->file($realFilePath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->where('path', '.+')->name('calc.assets');

// Маршруты для calc приложения (Vue SPA)
// Должен быть ПОСЛЕ маршрутов для API и статических файлов
// Требует авторизацию (кроме auth маршрутов)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/calc/{any?}', function ($any = null) {
        return view('calc');
    })->where('any', '^(?!auth|api|storage|build|frontend|assets|logs|admin|calc-assets).*')->name('calc');
});

// Маршруты для основного приложения (React)
// Все остальные маршруты (кроме admin, api, storage, build, frontend, assets, logs) отдаются React приложению
Route::get('/{any?}', function ($any = null) {
    // Перед отдачей React view проверяем, не запрашивается ли статический файл
    if ($any && preg_match('/\.(js|css|png|jpg|jpeg|gif|svg|webp|woff|woff2|ttf|eot)$/i', $any)) {
        $filePath = public_path($any);
        if (file_exists($filePath) && is_file($filePath)) {
            return response()->file($filePath);
        }
    }
    
    return view('react');
})->where('any', '^(?!admin|api|storage|build|frontend|assets|logs|calc|calc-assets).*')->name('react');
