# СРОЧНО: Очистка кеша на сервере CRM

## Проблема

После деплоя файлы не обновляются на сервере, потому что `git pull` показывает warning и кеш маршрутов создается из старого кода.

## Решение: Принудительная очистка кеша

### Вариант 1: Через API endpoint (рекомендуется)

Я создал специальный endpoint для очистки кеша. Выполните:

```powershell
# В PowerShell
$crmUrl = "https://crm.siteaccess.ru"
$deployToken = "ваш_DEPLOY_TOKEN"  # Из .env CRM

$headers = @{
    "Authorization" = "Bearer $deployToken"
    "Content-Type" = "application/json"
}

Invoke-RestMethod -Uri "$crmUrl/api/cache/clear" `
    -Method POST `
    -Headers $headers `
    -SkipCertificateCheck
```

Или используйте готовый скрипт:
```powershell
.\clear-crm-cache.ps1
```

(Не забудьте обновить `$deployToken` в скрипте)

### Вариант 2: Через curl

```bash
curl -X POST https://crm.siteaccess.ru/api/cache/clear \
  -H "Authorization: Bearer ваш_DEPLOY_TOKEN" \
  -H "Content-Type: application/json" \
  -k
```

### Вариант 3: Если endpoint еще не доступен

Если endpoint еще не работает (потому что файлы не обновились), попробуйте вызвать деплой еще раз, но с принудительной очисткой:

```powershell
$crmUrl = "https://crm.siteaccess.ru"
$deployToken = "ваш_DEPLOY_TOKEN"

$headers = @{
    "Authorization" = "Bearer $deployToken"
    "Content-Type" = "application/json"
}

$body = @{
    commit_hash = "manual-cache-clear"
    branch = "main"
} | ConvertTo-Json

Invoke-RestMethod -Uri "$crmUrl/api/deploy" `
    -Method POST `
    -Headers $headers `
    -Body $body `
    -SkipCertificateCheck
```

### Вариант 4: Если есть SSH доступ

```bash
ssh user@crm.siteaccess.ru
cd /path/to/crm
php artisan route:clear
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan optimize:clear
```

## Проверка после очистки

После очистки кеша:

1. **Проверьте, что файлы обновились** (если есть SSH):
   ```bash
   grep -n "route:clear" app/Http/Controllers/Api/DeployController.php
   ```
   
   Должна быть строка с `Artisan::call('route:clear');`

2. **Создайте тестовый тикет** в TMA

3. **Проверьте логи CRM**:
   ```bash
   tail -n 50 storage/logs/laravel.log | grep -i "integration"
   ```
   
   Должно быть: `Integration request: token verified`
   
   НЕ должно быть: `Проверка токена деплоя`

## Если проблема сохраняется

Если после очистки кеша проблема сохраняется:

1. **Проверьте маршруты**:
   ```bash
   php artisan route:list | grep integration
   ```
   
   Должно показать middleware: `subscription.integration.token`

2. **Проверьте подписку** в CRM:
   - Откройте: https://crm.siteaccess.ru/admin/subscriptions
   - Убедитесь, что подписка для `insales.siteaacess.ru` существует
   - Проверьте, что токен совпадает с `SUBSCRIPTION_API_TOKEN` в TMA

3. **Проверьте логи** для детальной информации

## Где взять DEPLOY_TOKEN

DEPLOY_TOKEN находится в `.env` файле CRM на сервере:
```env
DEPLOY_TOKEN=ваш_токен_здесь
```

Или в локальном `.env` CRM проекта (если он совпадает).
