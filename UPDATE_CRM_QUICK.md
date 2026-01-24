# Быстрое обновление CRM на сервере

## Вариант 1: Использовать готовый скрипт (Windows PowerShell)

```powershell
cd C:\OSPanel\domains\crm-insales
.\update-crm-server.ps1
```

Скрипт автоматически:
1. Подключится к серверу
2. Получит последние изменения из git
3. Установит зависимости
4. Очистит кеш
5. Проверит маршруты и подписку

## Вариант 2: Вручную через SSH

```bash
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html

# Обновить код
git pull origin main

# Очистить кеш
php artisan config:clear && php artisan route:clear && php artisan cache:clear

# Проверить маршруты
php artisan route:list | grep integration
```

## Вариант 3: Через веб-интерфейс (если настроен webhook)

Просто сделайте `git push` в локальном репозитории CRM - сервер обновится автоматически через GitHub webhook.

```bash
cd C:\OSPanel\domains\CRM
git push origin main
```

## После обновления

Проверьте, что всё работает:

```bash
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html

# Проверьте подписку
php artisan tinker
```

```php
$sub = \App\Models\Subscription::where('domain', 'insales.siteaacess.ru')->first();
echo "Domain: {$sub->domain}\n";
echo "Status: {$sub->status}\n";
echo "Token: {$sub->api_token}\n";
exit
```

**Скопируйте токен** и добавьте в `.env` проекта crm-insales:

```env
DEPLOY_TOKEN=скопированный_токен_64_символа
APP_CRM_URL=https://crm.siteaccess.ru
```

Затем очистите кеш в crm-insales:

```bash
cd C:\OSPanel\domains\crm-insales
php artisan config:clear
```

## Проверка интеграции

Создайте тестовый тикет в crm-insales и проверьте логи на обоих серверах:

**В crm-insales:**
```bash
tail -f storage/logs/tickets.log
```

**На сервере CRM:**
```bash
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html
tail -f storage/logs/laravel.log | grep -i integration
```

Должно появиться:
```
Integration request: token verified
Ticket created successfully
```
