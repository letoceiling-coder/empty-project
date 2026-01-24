# Полная интеграция между CRM и crm-insales

## Архитектура системы

### Проект crm-insales (TMA)
- **Домен**: http://insales.siteaacess.ru/
- **Функция**: Отправляет тикеты в CRM
- **Отправляет на**: `https://crm.siteaccess.ru/api/v1/integration/tickets`
- **Использует токен**: токен подписки из таблицы `subscriptions` в CRM (64 символа)

### Проект CRM
- **Домен**: https://crm.siteaccess.ru
- **Функция**: Принимает тикеты от TMA, отправляет сообщения обратно
- **Принимает на**: `/api/v1/integration/tickets` и `/api/v1/integration/messages`
- **Проверяет токен**: через middleware `VerifySubscriptionIntegrationToken` по таблице `subscriptions`

## Шаг 1: Создать подписку в CRM

### Вариант А: Через админ-панель
1. Откройте CRM: https://crm.siteaccess.ru/admin/subscriptions
2. Нажмите "Создать подписку"
3. Укажите:
   - **Домен**: `insales.siteaacess.ru` (точно как в APP_URL проекта TMA)
   - **Статус**: `active`
   - **План**: выберите подходящий
   - **Дата окончания**: установите в будущем
4. Сохраните - токен сгенерируется автоматически (64 символа)
5. **Скопируйте токен** - он понадобится для настройки TMA

### Вариант Б: Через tinker
```bash
cd C:\OSPanel\domains\CRM
php artisan tinker
```

```php
$subscription = \App\Models\Subscription::create([
    'domain' => 'insales.siteaacess.ru',
    'status' => 'active',
    'plan' => 'standard',
    'starts_at' => now(),
    'expires_at' => now()->addYear(),
]);

echo "Создана подписка:\n";
echo "ID: {$subscription->id}\n";
echo "Domain: {$subscription->domain}\n";
echo "Token: {$subscription->api_token}\n";
echo "Token length: " . strlen($subscription->api_token) . "\n";

exit
```

## Шаг 2: Настроить crm-insales

### 2.1. Обновить .env файл
Откройте `C:\OSPanel\domains\crm-insales\.env` и добавьте/измените:

```env
# URL CRM для отправки тикетов
APP_CRM_URL=https://crm.siteaccess.ru

# Домен текущего проекта (TMA)
APP_URL=http://insales.siteaacess.ru

# Токен подписки из CRM (скопируйте из шага 1)
DEPLOY_TOKEN=ваш_токен_64_символа_из_подписки_crm
```

### 2.2. Очистить кеш
```bash
cd C:\OSPanel\domains\crm-insales
php artisan config:clear
php artisan route:clear
```

## Шаг 3: Проверить интеграцию

### 3.1. Проверить конфигурацию TMA
```bash
cd C:\OSPanel\domains\crm-insales
php artisan tinker
```

```php
echo "CRM URL: " . config('app.crm_url') . "\n";
echo "Token length: " . strlen(config('app.deploy_token')) . "\n";
echo "Domain: " . parse_url(config('app.url'), PHP_URL_HOST) . "\n";
exit
```

Должно быть:
- CRM URL: `https://crm.siteaccess.ru`
- Token length: `64`
- Domain: `insales.siteaacess.ru`

### 3.2. Создать тестовый тикет
1. Откройте TMA: http://insales.siteaacess.ru/admin/support
2. Создайте новый тикет с файлом
3. Проверьте логи:

```bash
# В TMA
tail -f storage/logs/tickets.log | findstr "Ticket sent to CRM"

# В CRM
cd C:\OSPanel\domains\CRM
tail -f storage/logs/laravel.log | findstr "Integration"
```

### 3.3. Проверить, что тикет появился в CRM
1. Откройте CRM: https://crm.siteaccess.ru/admin/support/tickets
2. Должен появиться новый тикет с файлом

## Шаг 4: Настроить отправку сообщений из CRM

### 4.1. Создать токен для crm-insales (если еще нет)
В crm-insales middleware `crm.integration.token` использует:
- `config('app.subscription_api_token')` или 
- `config('app.deploy_token')`

Убедитесь, что в `.env` crm-insales есть:
```env
DEPLOY_TOKEN=ваш_токен_64_символа
```

### 4.2. Проверить middleware в crm-insales
Middleware `VerifyCrmIntegrationToken` должен проверять токен при приеме сообщений от CRM.

### 4.3. Отправить сообщение из CRM
1. Откройте тикет в CRM
2. Отправьте ответ с файлом
3. Проверьте, что сообщение появилось в TMA

## Итоговая схема потока данных

### Отправка тикета (TMA → CRM):
```
1. Пользователь создает тикет в TMA (/admin/support)
2. TMA вызывает IntegrationService::sendTicketToCrm()
3. Отправляет POST на https://crm.siteaccess.ru/api/v1/integration/tickets
   - Header: Authorization: Bearer {токен_64_символа}
   - Body: {external_ticket_id, subject, message, attachments, domain}
4. CRM получает запрос через middleware VerifySubscriptionIntegrationToken
5. Middleware проверяет токен в таблице subscriptions по домену
6. IntegrationController::receiveTicket() создает тикет в CRM
7. CRM скачивает файлы из TMA и сохраняет у себя
8. CRM возвращает ID тикета
9. TMA сохраняет external_id для связи
```

### Отправка сообщения (CRM → TMA):
```
1. Админ отправляет ответ в CRM
2. CRM отправляет POST на http://insales.siteaacess.ru/api/integration/messages
   - Header: Authorization: Bearer {токен}
   - Body: {external_ticket_id (ID из CRM), message, attachments, sender: 'crm'}
3. TMA получает через middleware VerifyCrmIntegrationToken
4. IntegrationController::receiveMessage() находит тикет по external_id
5. Создает сообщение с sender='crm'
6. Возвращает успех
```

## Работа с файлами

### В TMA (crm-insales):
- Файлы загружаются через SupportService
- Сохраняются в `storage/app/public/support/attachments/`
- URL формат: `http://insales.siteaacess.ru/storage/support/attachments/file.ext`
- При отправке в CRM передается массив:
  ```json
  {
    "name": "filename.ext",
    "url": "http://insales.siteaacess.ru/storage/...",
    "size": 12345,
    "mime_type": "image/png"
  }
  ```

### В CRM:
- IntegrationController::processAttachments() скачивает файлы из TMA
- Сохраняет в `storage/app/public/support/attachments/`
- Создает новый URL: `https://crm.siteaccess.ru/storage/support/attachments/...`
- Сохраняет оригинальный URL для справки

## Проверка статуса интеграции

### Команда для быстрой проверки:
```bash
# В TMA
cd C:\OSPanel\domains\crm-insales
php artisan tinker --execute="
echo '=== TMA Configuration ===' . PHP_EOL;
echo 'CRM URL: ' . config('app.crm_url') . PHP_EOL;
echo 'Token length: ' . strlen(config('app.deploy_token')) . PHP_EOL;
echo 'Domain: ' . parse_url(config('app.url'), PHP_URL_HOST) . PHP_EOL;
exit;
"

# В CRM
cd C:\OSPanel\domains\CRM
php artisan tinker --execute="
\$sub = \App\Models\Subscription::where('domain', 'insales.siteaacess.ru')->first();
if (\$sub) {
    echo '=== CRM Subscription ===' . PHP_EOL;
    echo 'Domain: ' . \$sub->domain . PHP_EOL;
    echo 'Status: ' . \$sub->status . PHP_EOL;
    echo 'Token length: ' . strlen(\$sub->api_token) . PHP_EOL;
    echo 'Expires: ' . \$sub->expires_at . PHP_EOL;
} else {
    echo 'Subscription NOT FOUND!' . PHP_EOL;
}
exit;
"
```

## Troubleshooting

### Ошибка: "API токен не предоставлен"
- Проверьте, что `DEPLOY_TOKEN` установлен в `.env` TMA
- Очистите кеш: `php artisan config:clear`

### Ошибка: "Неверный API токен"
- Проверьте, что токен в TMA совпадает с токеном подписки в CRM
- Длина токена должна быть 64 символа

### Ошибка: "Домен не соответствует подписке"
- Проверьте `APP_URL` в TMA: `http://insales.siteaacess.ru`
- Проверьте `domain` в подписке CRM: `insales.siteaacess.ru`
- Домены должны совпадать (без учета протокола и www)

### Файлы не скачиваются
- Проверьте, что storage доступен:
  - TMA: `http://insales.siteaacess.ru/storage` должен работать
  - Выполните: `php artisan storage:link`
- Проверьте права на папку `storage/app/public`

### Тикеты не приходят в CRM
1. Проверьте логи TMA: `storage/logs/tickets.log`
2. Проверьте логи CRM: `storage/logs/laravel.log`
3. Убедитесь, что подписка активна: `status='active'` и `expires_at > now()`

## Готовые изменения в файлах

### crm-insales (изменено):
- ✅ `app/Services/Integration/IntegrationService.php` - использует DEPLOY_TOKEN
- ✅ `app/Http/Controllers/Api/IntegrationController.php` - принимает сообщения от CRM
- ✅ `routes/api.php` - маршруты для приема сообщений от CRM

### CRM (уже реализовано):
- ✅ `app/Http/Controllers/Api/IntegrationController.php` - принимает тикеты, скачивает файлы
- ✅ `app/Http/Middleware/VerifySubscriptionIntegrationToken.php` - проверяет токен по подпискам
- ✅ `app/Models/Subscription.php` - модель подписки с токеном
- ✅ `routes/api.php` - маршрут `/api/v1/integration/tickets` с middleware

### Что нужно сделать вручную:
1. ⚠️ Создать подписку в CRM для домена `insales.siteaacess.ru`
2. ⚠️ Скопировать токен подписки в `.env` TMA как `DEPLOY_TOKEN`
3. ⚠️ Добавить в `.env` TMA: `APP_CRM_URL=https://crm.siteaccess.ru`
4. ⚠️ Проверить `APP_URL` в TMA: `http://insales.siteaacess.ru`
5. ⚠️ Очистить кеш в обоих проектах
