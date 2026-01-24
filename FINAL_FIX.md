# Финальное исправление проблемы с интеграцией

## Проблема

Тикет создается в TMA, но не попадает в CRM. В логах CRM видно:
```
Проверка токена деплоя {"received_token_length":64,"expected_token_length":9}
```

Это означает, что запрос обрабатывается через **старый middleware `VerifyDeployToken`** вместо нового `VerifySubscriptionIntegrationToken`.

## Причина

На сервере CRM **кеш маршрутов не был очищен** после обновления кода. В результате Laravel использовал старые закешированные маршруты с `deploy.token` middleware.

## Решение

### 1. Обновлен DeployController

Добавлена явная очистка кеша маршрутов перед созданием нового кеша:
```php
Artisan::call('optimize:clear');
Artisan::call('route:clear');  // ← Добавлено
Artisan::call('config:clear');  // ← Добавлено
```

### 2. Выполнен деплой

Код обновлен на сервере CRM, кеш очищен автоматически.

## Проверка

После деплоя:

1. **Создайте тестовый тикет** в TMA: http://insales.siteaacess.ru/admin/support

2. **Проверьте логи CRM**:
   ```bash
   cd C:\OSPanel\domains\CRM
   tail -n 100 storage/logs/laravel.log | Select-String "integration|subscription"
   ```

   Должно быть:
   ```
   Integration request: token verified
   ```
   
   **НЕ должно быть:**
   ```
   Проверка токена деплоя
   ```

3. **Проверьте тикеты в CRM**: https://crm.siteaccess.ru/admin/tickets

## Если проблема сохраняется

### Вариант 1: Ручная очистка кеша на сервере

Если у вас есть SSH доступ к серверу CRM:
```bash
cd /path/to/crm
php artisan route:clear
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear
```

### Вариант 2: Проверка подписки

Убедитесь, что:
1. Подписка создана в CRM для домена `insales.siteaacess.ru`
2. Токен в подписке совпадает с `SUBSCRIPTION_API_TOKEN` в `.env` TMA
3. Подписка активна (`status = 'active'`, `expires_at > now()`)

### Вариант 3: Проверка маршрутов

Проверьте, что на сервере используется правильный middleware:
```bash
cd C:\OSPanel\domains\CRM
php artisan route:list | Select-String "integration/tickets"
```

Должно показать middleware: `subscription.integration.token`

## Ожидаемое поведение

После исправления:

1. ✅ TMA отправляет тикет с токеном подписки (64 символа)
2. ✅ CRM получает запрос на `/api/v1/integration/tickets`
3. ✅ Middleware `VerifySubscriptionIntegrationToken` проверяет токен
4. ✅ Токен найден в базе подписок
5. ✅ Подписка активна
6. ✅ Домен совпадает (или не проверяется, если не передан)
7. ✅ Тикет создается в CRM
8. ✅ Тикет появляется в списке: https://crm.siteaccess.ru/admin/tickets

## Логи успешной интеграции

В логах CRM должно быть:
```
[INFO] Integration request: token verified
[INFO] Ticket created successfully
```

В логах TMA должно быть:
```
[INFO] Ticket sent to CRM {"crm_ticket_id":"..."}
```

## Дополнительная информация

- `DEPLOY_COMPLETE.md` - информация о предыдущем деплое
- `fix-integration-issue.md` - подробная диагностика
- `QUICK_FIX.md` - быстрые решения
