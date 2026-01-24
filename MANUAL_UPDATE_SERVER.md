# Ручное обновление кода на сервере CRM

## Проблема

Git pull не выполняется из-за конфликтующих файлов:
- `FETCH_HEAD`
- `composer.phar`

В результате код на сервере не обновляется, и запросы обрабатываются через старый middleware.

## Решение: Выполните на сервере

Подключитесь к серверу по SSH и выполните:

```bash
cd ~/crm.siteacces.ru/public_html

# 1. Удалите конфликтующие файлы
rm -f FETCH_HEAD
mv composer.phar composer.phar.backup 2>/dev/null || true

# 2. Выполните git pull
git pull origin main

# 3. Восстановите composer.phar если нужно
if [ -f composer.phar.backup ]; then
    mv composer.phar.backup composer.phar
fi

# 4. Очистите кеш
php artisan route:clear
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan optimize:clear
```

Или используйте готовый скрипт:
```bash
chmod +x fix-git-pull-on-server.sh
./fix-git-pull-on-server.sh
```

## Проверка после обновления

### 1. Проверьте, что routes/api.php обновлен

```bash
grep -A 3 "integration/tickets" routes/api.php
```

Должно быть:
```php
Route::middleware('subscription.integration.token')->prefix('integration')->group(function () {
    Route::post('tickets', [\App\Http\Controllers\Api\IntegrationController::class, 'receiveTicket']);
```

**НЕ должно быть:**
```php
Route::middleware('deploy.token')->prefix('integration')->group(function () {
```

### 2. Проверьте, что middleware существует

```bash
ls -la app/Http/Middleware/VerifySubscriptionIntegrationToken.php
```

Файл должен существовать.

### 3. Проверьте регистрацию middleware

```bash
grep "subscription.integration.token" bootstrap/app.php
```

Должно быть:
```php
'subscription.integration.token' => \App\Http\Middleware\VerifySubscriptionIntegrationToken::class,
```

### 4. Создайте тестовый тикет

После обновления создайте тикет в TMA и проверьте логи CRM:

```bash
tail -n 50 storage/logs/laravel.log | grep -i "integration"
```

Должно быть:
```
Integration request: token verified
```

**НЕ должно быть:**
```
Проверка токена деплоя
```

## Если проблема сохраняется

### Вариант 1: Принудительное обновление

```bash
cd ~/crm.siteacces.ru/public_html
git fetch origin
git reset --hard origin/main
php artisan route:clear
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear
```

**⚠️ ВНИМАНИЕ**: `git reset --hard` удалит все локальные изменения!

### Вариант 2: Проверка прав доступа

Убедитесь, что у пользователя есть права на запись:
```bash
ls -la routes/api.php
chmod 644 routes/api.php  # если нужно
```

### Вариант 3: Проверка версии файла

Проверьте, что файл действительно обновлен:
```bash
grep -n "route:clear" app/Http/Controllers/Api/DeployController.php
```

Должна быть строка с `Artisan::call('route:clear');`

## Альтернатива: Обновление через веб-интерфейс

Если нет SSH доступа, можно попробовать через API endpoint (если он уже доступен):

```powershell
$headers = @{
    "Authorization" = "Bearer ваш_DEPLOY_TOKEN"
}
Invoke-RestMethod -Uri "https://crm.siteaccess.ru/api/cache/clear" `
    -Method POST -Headers $headers -SkipCertificateCheck
```

Но это только очистит кеш, не обновит код. Для обновления кода нужен SSH доступ.
