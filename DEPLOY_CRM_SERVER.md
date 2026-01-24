# Обновление файлов CRM на сервере

## Способ 1: Автоматический деплой через API (рекомендуется)

### Из проекта CRM (локально):

```bash
cd C:\OSPanel\domains\CRM

# Убедитесь, что все изменения закоммичены
git status

# Запушьте изменения в репозиторий
git push origin main

# Выполните деплой на сервер
php artisan deploy --server=production
```

### Или через curl:

```bash
# Замените YOUR_DEPLOY_TOKEN на токен из .env сервера
curl -X POST https://crm.siteaccess.ru/deploy \
  -H "Authorization: Bearer YOUR_DEPLOY_TOKEN" \
  -H "Content-Type: application/json"
```

## Способ 2: Ручное обновление на сервере

### Подключитесь к серверу:

```bash
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html
```

### Выполните обновление:

```bash
# 1. Переключитесь на ветку main
git checkout main

# 2. Получите последние изменения
git fetch origin

# 3. Обновите код
git pull origin main

# 4. Установите зависимости (если нужно)
composer install --no-dev --optimize-autoloader

# 5. Очистите кеш
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# 6. Проверьте, что всё работает
php artisan route:list | grep integration
```

## Способ 3: Проверка текущей версии на сервере

```bash
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html

# Проверьте последний коммит
git log --oneline -1

# Проверьте статус
git status

# Проверьте, что маршруты интеграции есть
php artisan route:list | grep -i integration
```

Должно быть:
```
POST  v1/integration/tickets   subscription.integration.token  IntegrationController@receiveTicket
POST  v1/integration/messages  subscription.integration.token  IntegrationController@receiveMessage
```

## Проверка после обновления

### 1. Проверьте маршруты:

```bash
cd ~/crm.siteacces.ru/public_html
php artisan route:list | grep integration
```

### 2. Проверьте middleware:

```bash
ls -la app/Http/Middleware/VerifySubscriptionIntegrationToken.php
```

### 3. Проверьте контроллер:

```bash
ls -la app/Http/Controllers/Api/IntegrationController.php
```

### 4. Проверьте подписку:

```bash
php artisan tinker
```

```php
$subscription = \App\Models\Subscription::where('domain', 'insales.siteaacess.ru')->first();
if ($subscription) {
    echo "Domain: {$subscription->domain}\n";
    echo "Status: {$subscription->status}\n";
    echo "Token length: " . strlen($subscription->api_token) . "\n";
    echo "Expires: {$subscription->expires_at}\n";
} else {
    echo "Subscription NOT FOUND!\n";
}
exit
```

### 5. Проверьте логи:

```bash
tail -f storage/logs/laravel.log | grep -i integration
```

## Тестирование интеграции

После обновления файлов на сервере, протестируйте отправку тикета из TMA:

### В crm-insales (локально):

1. Убедитесь, что `.env` настроен:
   ```env
   APP_CRM_URL=https://crm.siteaccess.ru
   DEPLOY_TOKEN=токен_из_подписки_64_символа
   ```

2. Очистите кеш:
   ```bash
   php artisan config:clear
   ```

3. Создайте тестовый тикет через админ-панель:
   - Откройте: http://localhost/crm-insales/admin/support (или ваш локальный адрес)
   - Создайте тикет с файлом

4. Проверьте логи:
   ```bash
   tail -f storage/logs/tickets.log
   ```

   Должно быть:
   ```
   Ticket sent to CRM
   ```

### На сервере CRM:

```bash
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html
tail -f storage/logs/laravel.log | grep -i "Integration request: token verified"
```

Должно появиться:
```
Integration request: token verified
Ticket created successfully
```

## Troubleshooting

### Ошибка: "Middleware not found"

```bash
cd ~/crm.siteacces.ru/public_html
php artisan config:clear
php artisan route:clear
```

### Ошибка: "Class not found"

```bash
cd ~/crm.siteacces.ru/public_html
composer dump-autoload
```

### Ошибка: "Permission denied"

```bash
cd ~/crm.siteacces.ru/public_html
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

## Файлы, которые должны быть на сервере

Проверьте наличие этих файлов:

```bash
cd ~/crm.siteacces.ru/public_html

# Контроллер интеграции
ls -la app/Http/Controllers/Api/IntegrationController.php

# Middleware для проверки токена
ls -la app/Http/Middleware/VerifySubscriptionIntegrationToken.php

# Модель подписки
ls -la app/Models/Subscription.php

# Репозиторий подписок
ls -la app/Repositories/SubscriptionRepository.php

# Маршруты
grep -n "integration" routes/api.php
```

Должно быть:
```
Line 111-114: Integration API маршруты с middleware subscription.integration.token
```

## Важные замечания

1. **Токен подписки**: Убедитесь, что подписка для `insales.siteaacess.ru` существует и активна
2. **Домен**: Домен в подписке должен точно совпадать с `APP_URL` в TMA
3. **HTTPS**: CRM работает по HTTPS, TMA может работать по HTTP
4. **Storage**: Убедитесь, что `storage/app/public` доступен через symlink

## Быстрая проверка готовности

```bash
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html

# Одной командой проверить всё
echo "=== Git Status ===" && \
git status && \
echo -e "\n=== Routes ===" && \
php artisan route:list | grep integration && \
echo -e "\n=== Subscription ===" && \
php artisan tinker --execute="echo \App\Models\Subscription::where('domain', 'insales.siteaacess.ru')->exists() ? 'EXISTS' : 'NOT FOUND'; exit;"
```
