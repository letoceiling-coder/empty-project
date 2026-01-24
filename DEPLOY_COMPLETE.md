# Деплой CRM выполнен

## Что было сделано

1. ✅ Выполнен деплой CRM проекта: `php artisan deploy --insecure`
2. ✅ Улучшена проверка домена в middleware (удаление протокола и www)
3. ✅ Добавлена более детальная отладочная информация

## Текущая ситуация

### Проблема
Тикет создается в TMA, но не попадает в CRM. Ошибка 403: "Неверный секретный ключ" с `received_length: 64, expected_length: 9`.

### Возможные причины

1. **Токен не найден в базе подписок CRM**
   - Проверьте, что подписка создана в CRM
   - Убедитесь, что токен в `.env` TMA совпадает с `api_token` в подписке

2. **Домен не совпадает**
   - В подписке: `insales.siteaacess.ru` (с двумя 'a')
   - TMA отправляет домен из `APP_URL`
   - Проверьте, что домены совпадают

3. **Подписка неактивна**
   - Проверьте статус подписки в CRM
   - Убедитесь, что `expires_at` не истек

## Проверка

### 1. Проверьте подписку в CRM

```bash
cd C:\OSPanel\domains\CRM
php artisan tinker
```

В tinker:
```php
$subscription = \App\Models\Subscription::where('domain', 'insales.siteaacess.ru')->first();
if ($subscription) {
    echo "ID: {$subscription->id}\n";
    echo "Domain: {$subscription->domain}\n";
    echo "Status: {$subscription->status}\n";
    echo "Token: " . substr($subscription->api_token, 0, 20) . "...\n";
    echo "Expires: {$subscription->expires_at}\n";
    echo "Is Active: " . ($subscription->isActive() ? 'Yes' : 'No') . "\n";
} else {
    echo "Подписка НЕ найдена!\n";
}
exit
```

### 2. Проверьте токен в TMA

```bash
php diagnose-integration.php
```

Или проверьте вручную:
```bash
php artisan tinker
```

В tinker:
```php
$token = config('app.subscription_api_token') ?: env('SUBSCRIPTION_API_TOKEN') ?: config('app.deploy_token');
echo "Token length: " . strlen($token) . "\n";
echo "Token preview: " . substr($token, 0, 20) . "...\n";
exit
```

### 3. Создайте тестовый тикет

1. Откройте: http://insales.siteaacess.ru/admin/support
2. Создайте тикет
3. Проверьте логи TMA:
   ```bash
   tail -n 50 storage/logs/tickets.log
   ```
4. Проверьте логи CRM:
   ```bash
   cd C:\OSPanel\domains\CRM
   tail -n 100 storage/logs/laravel.log | grep -i "integration\|subscription\|token"
   ```

## Что искать в логах CRM

### Успешная проверка:
```
Integration request: token verified
```

### Проблемы:
- `Integration request: invalid token` - токен не найден в базе
- `Integration request: inactive subscription` - подписка неактивна
- `Integration request: domain mismatch` - домены не совпадают

## Следующие шаги

1. Проверьте подписку в CRM (см. выше)
2. Убедитесь, что токен в TMA совпадает с токеном подписки
3. Проверьте домен в `APP_URL` TMA
4. Создайте тестовый тикет и проверьте логи
5. Если проблема сохраняется, проверьте детальные логи CRM
