# Проверка маршрутов на сервере

## После обновления кода

Выполните на сервере для проверки:

```bash
cd ~/crm.siteacces.ru/public_html

# 1. Проверьте наличие middleware в routes
grep -n "subscription.integration.token" routes/api.php

# 2. Проверьте маршруты integration
grep -n "integration" routes/api.php

# 3. Проверьте весь блок integration
sed -n '/integration/,/});/p' routes/api.php

# 4. Или посмотрите весь файл routes/api.php вокруг строки 110
sed -n '105,120p' routes/api.php
```

## Ожидаемый результат

Должно быть:
```php
// Integration API (защищен токеном подписки)
Route::middleware('subscription.integration.token')->prefix('integration')->group(function () {
    Route::post('tickets', [\App\Http\Controllers\Api\IntegrationController::class, 'receiveTicket']);
    Route::post('messages', [\App\Http\Controllers\Api\IntegrationController::class, 'receiveMessage']);
});
```

## Проверка middleware

```bash
# Проверьте, что middleware существует
ls -la app/Http/Middleware/VerifySubscriptionIntegrationToken.php

# Проверьте регистрацию в bootstrap/app.php
grep "subscription.integration.token" bootstrap/app.php
```

## Тестирование

После проверки создайте тестовый тикет в TMA и проверьте логи:

```bash
tail -f storage/logs/laravel.log | grep -i "integration"
```

Должно быть:
```
Integration request: token verified
```

НЕ должно быть:
```
Проверка токена деплоя
```
