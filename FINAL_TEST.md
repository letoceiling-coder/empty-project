# Финальная проверка и тестирование

## ✅ Что проверено

1. ✅ Код обновлен на сервере (git pull выполнен)
2. ✅ Маршруты правильные - используется `subscription.integration.token`
3. ✅ Middleware зарегистрирован в `bootstrap/app.php`
4. ✅ Кеш очищен

## Финальная проверка на сервере

Выполните на сервере:

```bash
cd ~/crm.siteacces.ru/public_html

# 1. Проверьте, что middleware файл существует
ls -la app/Http/Middleware/VerifySubscriptionIntegrationToken.php

# 2. Убедитесь, что кеш маршрутов не мешает (очистите еще раз для уверенности)
php artisan route:clear
php artisan config:clear

# 3. Проверьте подписку в базе данных
php artisan tinker
```

В tinker выполните:
```php
$subscription = \App\Models\Subscription::where('domain', 'insales.siteaacess.ru')->first();
if ($subscription) {
    echo "✅ Подписка найдена:\n";
    echo "ID: {$subscription->id}\n";
    echo "Domain: {$subscription->domain}\n";
    echo "Status: {$subscription->status}\n";
    echo "Token length: " . strlen($subscription->api_token) . "\n";
    echo "Is Active: " . ($subscription->isActive() ? 'Yes' : 'No') . "\n";
    echo "Expires: {$subscription->expires_at}\n";
} else {
    echo "❌ Подписка НЕ найдена!\n";
}
exit
```

## Тестирование интеграции

### 1. Создайте тестовый тикет в TMA

Откройте: http://insales.siteaacess.ru/admin/support
- Создайте тикет с темой и сообщением
- При необходимости прикрепите файл
- Нажмите "Отправить"

### 2. Проверьте логи TMA

```bash
# В TMA проекте
tail -n 50 storage/logs/tickets.log
```

Ищите:
- ✅ `Ticket sent to CRM` с `crm_ticket_id` - успех
- ❌ `Failed to send ticket to CRM` - ошибка

### 3. Проверьте логи CRM

На сервере CRM:
```bash
tail -n 100 storage/logs/laravel.log | grep -i "integration\|subscription"
```

**Должно быть:**
```
Integration request: token verified
IntegrationController: Ticket created successfully
```

**НЕ должно быть:**
```
Проверка токена деплоя
Integration request: invalid token
Integration request: inactive subscription
```

### 4. Проверьте тикеты в CRM

Откройте: https://crm.siteaccess.ru/admin/tickets

Тикет должен появиться в списке с:
- Темой из TMA
- Статусом "Открыт"
- Сообщением от пользователя

## Если проблема сохраняется

### Проверка 1: Токен в TMA

В TMA проекте проверьте:
```bash
php artisan tinker
```

В tinker:
```php
$token = config('app.subscription_api_token') ?: env('SUBSCRIPTION_API_TOKEN');
echo "Token length: " . strlen($token) . "\n";
echo "Token preview: " . substr($token, 0, 20) . "...\n";
exit
```

Токен должен быть длиной 64 символа и совпадать с токеном подписки в CRM.

### Проверка 2: Домен

Убедитесь, что домен в подписке совпадает с `APP_URL` в TMA:
- Подписка: `insales.siteaacess.ru`
- TMA APP_URL: `http://insales.siteaacess.ru` (или `https://`)

### Проверка 3: Кеш маршрутов

Если все еще видно "Проверка токена деплоя", попробуйте:

```bash
# На сервере CRM
php artisan route:clear
php artisan route:cache  # Создайте новый кеш
# Или временно отключите кеш маршрутов
```

## Ожидаемый результат

После всех проверок:

1. ✅ Тикет создается в TMA
2. ✅ TMA отправляет тикет в CRM с токеном подписки (64 символа)
3. ✅ CRM проверяет токен через `VerifySubscriptionIntegrationToken`
4. ✅ Токен найден в базе подписок
5. ✅ Подписка активна
6. ✅ Тикет создается в CRM
7. ✅ Тикет появляется в списке: https://crm.siteaccess.ru/admin/tickets

## Успех!

Если все работает, интеграция настроена правильно! 🎉
