# Исправление проблемы с интеграцией тикетов

## Проблема

Тикет создается в TMA, но не попадает в CRM. В логах видно:
```
Failed to send ticket to CRM {"status":403,"response":"Неверный секретный ключ","debug":{"received_length":64,"expected_length":9}}
```

Это означает:
- TMA отправляет токен подписки (64 символа) ✅
- CRM ожидает старый DEPLOY_TOKEN (9 символов) ❌

## Причины

1. **В CRM не очищен кеш конфигурации** - изменения в routes не применены
2. **Подписка не создана в CRM** - токен не найден в базе данных
3. **Токен не настроен в TMA** - используется fallback на DEPLOY_TOKEN

## Решение

### Шаг 1: Проверьте подписку в CRM

1. Откройте: https://crm.siteaccess.ru/admin/subscriptions
2. Проверьте, есть ли подписка для домена `insales.siteaccess.ru`
3. Если нет - создайте подписку:
   - Domain: `insales.siteaccess.ru`
   - Plan: `monthly`
   - Скопируйте API Token (64 символа)

### Шаг 2: Настройте токен в TMA

Откройте `.env` в TMA и добавьте:
```env
SUBSCRIPTION_API_TOKEN=ваш_токен_из_crm_64_символа
```

**ВАЖНО**: Токен должен быть длиной 64 символа!

### Шаг 3: Очистите кеш в CRM

Выполните в терминале:
```bash
cd C:\OSPanel\domains\CRM
php artisan config:clear
php artisan cache:clear
php artisan route:clear
```

### Шаг 4: Очистите кеш в TMA

```bash
cd C:\OSPanel\domains\crm-insales
php artisan config:clear
php artisan cache:clear
```

### Шаг 5: Проверьте настройку

Запустите скрипт проверки:
```bash
php check-subscription-token.php
```

Должно быть:
```
✅ SUBSCRIPTION_API_TOKEN: установлен (64 символа)
✅ APP_URL: http://insales.siteaccess.ru
✅ APP_CRM_URL: https://crm.siteaccess.ru
```

### Шаг 6: Проверьте логи CRM

После создания тикета проверьте логи CRM:
```bash
cd C:\OSPanel\domains\CRM
tail -n 50 storage/logs/laravel.log | grep -i "integration\|subscription\|token"
```

Ищите:
- `Integration request: token verified` - ✅ токен принят
- `Integration request: invalid token` - ❌ токен не найден
- `Integration request: inactive subscription` - ❌ подписка неактивна

## Диагностика

### Проверка 1: Какой токен используется в TMA?

Добавьте временный лог в `app/Services/Integration/IntegrationService.php`:

```php
public function sendTicketToCrm(SupportTicket $ticket, array $attachments = []): ?string
{
    // ВРЕМЕННЫЙ ЛОГ ДЛЯ ДИАГНОСТИКИ
    Log::channel('tickets')->info('DEBUG: Token check', [
        'subscription_token_set' => !empty(config('app.subscription_api_token')),
        'subscription_token_env' => !empty(env('SUBSCRIPTION_API_TOKEN')),
        'deploy_token_set' => !empty(config('app.deploy_token')),
        'api_token_length' => $this->apiToken ? strlen($this->apiToken) : 0,
        'api_token_preview' => $this->apiToken ? substr($this->apiToken, 0, 10) . '...' : 'null',
    ]);
    
    // ... остальной код
}
```

После создания тикета проверьте логи:
```bash
tail -n 100 storage/logs/tickets.log | grep "DEBUG: Token check"
```

### Проверка 2: Какой middleware используется в CRM?

Проверьте файл `C:\OSPanel\domains\CRM\routes\api.php`:

Должно быть:
```php
Route::middleware('subscription.integration.token')->prefix('integration')->group(function () {
    Route::post('tickets', [\App\Http\Controllers\Api\IntegrationController::class, 'receiveTicket']);
    Route::post('messages', [\App\Http\Controllers\Api\IntegrationController::class, 'receiveMessage']);
});
```

**НЕ должно быть:**
```php
Route::middleware('deploy.token')->prefix('integration')->group(function () {
    // ...
});
```

### Проверка 3: Есть ли подписка в базе CRM?

Выполните в CRM:
```bash
cd C:\OSPanel\domains\CRM
php artisan tinker
```

В tinker:
```php
$subscription = \App\Models\Subscription::where('domain', 'insales.siteaccess.ru')->first();
if ($subscription) {
    echo "Подписка найдена:\n";
    echo "ID: {$subscription->id}\n";
    echo "Domain: {$subscription->domain}\n";
    echo "Status: {$subscription->status}\n";
    echo "Token length: " . strlen($subscription->api_token) . "\n";
    echo "Token preview: " . substr($subscription->api_token, 0, 10) . "...\n";
} else {
    echo "Подписка НЕ найдена!\n";
}
exit
```

## Быстрое исправление

Если нужно быстро исправить без создания подписки (временное решение):

1. В CRM временно верните старый middleware:
   ```php
   // В C:\OSPanel\domains\CRM\routes\api.php
   Route::middleware('deploy.token')->prefix('integration')->group(function () {
       Route::post('tickets', [\App\Http\Controllers\Api\IntegrationController::class, 'receiveTicket']);
       Route::post('messages', [\App\Http\Controllers\Api\IntegrationController::class, 'receiveMessage']);
   });
   ```

2. Очистите кеш в CRM:
   ```bash
   cd C:\OSPanel\domains\CRM
   php artisan config:clear
   php artisan route:clear
   ```

3. Убедитесь, что в TMA настроен DEPLOY_TOKEN:
   ```env
   DEPLOY_TOKEN=ваш_deploy_token_9_символов
   ```

**⚠️ ВНИМАНИЕ**: Это временное решение! Рекомендуется настроить систему подписок правильно.

## Проверка после исправления

1. Создайте тестовый тикет в TMA
2. Проверьте логи TMA:
   ```bash
   tail -n 50 storage/logs/tickets.log
   ```
   Должно быть: `Ticket sent to CRM` с `crm_ticket_id`

3. Проверьте тикеты в CRM:
   https://crm.siteaccess.ru/admin/tickets

4. Тикет должен появиться в списке!

## Если проблема сохраняется

1. Проверьте, что файл middleware существует:
   ```bash
   ls C:\OSPanel\domains\CRM\app\Http\Middleware\VerifySubscriptionIntegrationToken.php
   ```

2. Проверьте регистрацию middleware:
   ```bash
   grep "subscription.integration.token" C:\OSPanel\domains\CRM\bootstrap\app.php
   ```

3. Проверьте логи CRM на наличие ошибок:
   ```bash
   cd C:\OSPanel\domains\CRM
   tail -n 200 storage/logs/laravel.log
   ```
