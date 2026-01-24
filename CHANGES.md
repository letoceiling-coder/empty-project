# Изменения для интеграции CRM и crm-insales

## Файлы изменены

### crm-insales (C:\OSPanel\domains\crm-insales)

1. **app/Services/Integration/IntegrationService.php**
   - Строки 24-30: Использует `SUBSCRIPTION_API_TOKEN` → `DEPLOY_TOKEN` (fallback)
   
2. **.env**
   - `APP_URL=http://insales.siteaacess.ru` (было: `insales.loc`)

### CRM (C:\OSPanel\domains\CRM)

1. **app/Services/Integration/IntegrationService.php**
   - Строки 15-19: Убрал инициализацию `deployToken` в конструкторе
   - Строки 24-102: Обновил `sendMessageToTma()` - использует `getTokenForTicket()`
   - Строки 108-178: Обновил `sendStatusChangeToTma()` - использует `getTokenForTicket()`
   - Строки 180-200: Добавил метод `getTokenForTicket()` - ищет токен из подписки по домену

## Как работает

### 1. Отправка тикета: crm-insales → CRM

```php
// crm-insales/app/Services/Integration/IntegrationService.php
$this->apiToken = config('app.subscription_api_token') 
    ?: env('SUBSCRIPTION_API_TOKEN') 
    ?: config('app.deploy_token') 
    ?: env('DEPLOY_TOKEN'); // Токен из подписки

// Отправка POST /api/v1/integration/tickets
Http::withToken($this->apiToken)->post($url, $payload);
```

```php
// CRM/app/Http/Middleware/VerifySubscriptionIntegrationToken.php
$subscription = $this->repository->findByApiToken($token); // Ищет в БД
if ($subscription && $subscription->isActive()) {
    // Проверяет домен
    // Пропускает запрос
}
```

### 2. Отправка ответа: CRM → crm-insales

```php
// CRM/app/Services/Integration/IntegrationService.php
private function getTokenForTicket(Ticket $ticket): ?string
{
    $domain = parse_url($ticket->external_url, PHP_URL_HOST);
    $subscription = Subscription::where('domain', $domain)
        ->where('status', 'active')
        ->first();
    
    return $subscription->api_token; // Токен из подписки
}

// Отправка POST /api/integration/messages
Http::withToken($token)->post($url, $payload);
```

```php
// crm-insales/app/Http/Middleware/VerifyCrmIntegrationToken.php
$expectedToken = config('app.subscription_api_token') 
    ?: env('SUBSCRIPTION_API_TOKEN') 
    ?: config('app.deploy_token') 
    ?: env('DEPLOY_TOKEN');

if ($token === $expectedToken) {
    // Пропускает запрос
}
```

## Требования на сервере

### CRM (https://crm.siteaccess.ru)

1. **Подписка в БД:**
   - Домен: `insales.siteaacess.ru`
   - api_token: 64 символа (сгенерирован автоматически)
   - status: `active`
   - expires_at: дата в будущем

2. **Очищенный кеш:**
   ```bash
   php artisan config:clear
   php artisan route:clear
   ```

### crm-insales (http://insales.siteaacess.ru)

1. **.env:**
   ```
   APP_URL=http://insales.siteaacess.ru
   APP_CRM_URL=https://crm.siteaccess.ru
   DEPLOY_TOKEN={токен из подписки CRM - 64 символа}
   ```

2. **Очищенный кеш:**
   ```bash
   php artisan config:clear
   ```

## Проверка работы

### Команды для проверки на сервере

**CRM - проверить подписку:**
```bash
php artisan tinker --execute="
\$sub = \\App\\Models\\Subscription::where('domain', 'LIKE', '%insales%')->first();
echo 'Домен: ' . \$sub->domain . PHP_EOL;
echo 'Токен (первые 10): ' . substr(\$sub->api_token, 0, 10) . '...' . PHP_EOL;
echo 'Длина токена: ' . strlen(\$sub->api_token) . PHP_EOL;
echo 'Статус: ' . \$sub->status . PHP_EOL;
"
```

**crm-insales - проверить токен:**
```bash
php artisan tinker --execute="
echo 'DEPLOY_TOKEN (первые 10): ' . substr(config('app.deploy_token'), 0, 10) . '...' . PHP_EOL;
echo 'Длина токена: ' . strlen(config('app.deploy_token')) . PHP_EOL;
echo 'CRM URL: ' . config('app.crm_url') . PHP_EOL;
"
```

**Токены должны совпадать!**

## Тест интеграции

1. Зайти в crm-insales: `http://insales.siteaacess.ru/admin/support`
2. Создать тикет с файлом
3. Проверить в CRM: `https://crm.siteaccess.ru/admin/support/tickets`
4. Ответить в CRM с файлом
5. Проверить в crm-insales

**Логи:**
- CRM: `storage/logs/tickets.log`
- crm-insales: `storage/logs/tickets.log`
