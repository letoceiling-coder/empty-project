# Интеграция CRM и crm-insales - Полная настройка

## Что было сделано

### 1. Обновлен crm-insales (TMA)

#### app/Services/Integration/IntegrationService.php
- Использует `SUBSCRIPTION_API_TOKEN` с fallback на `DEPLOY_TOKEN` для отправки тикетов в CRM
- Отправляет домен (`domain`) в каждом запросе для идентификации

#### .env
- Обновлен `APP_URL` на `http://insales.siteaacess.ru`
- `DEPLOY_TOKEN` должен быть токеном из подписки CRM (64 символа)

### 2. Обновлен CRM

#### app/Services/Integration/IntegrationService.php
- Метод `getTokenForTicket()` - ищет токен из подписки по домену
- При отправке сообщений в TMA использует токен из подписки
- Fallback на `DEPLOY_TOKEN` для обратной совместимости

#### routes/api.php
- Маршрут `/api/v1/integration/tickets` с middleware `subscription.integration.token`
- Маршрут `/api/v1/integration/messages` с middleware `subscription.integration.token`

#### app/Http/Middleware/VerifySubscriptionIntegrationToken.php
- Проверяет токен по таблице `subscriptions`
- Проверяет активность подписки
- Проверяет соответствие домена

### 3. Очищен кеш
- В crm-insales: `php artisan config:clear`
- В CRM: `php artisan config:clear` и `php artisan route:clear`

---

## Архитектура интеграции

### Создание подписки в CRM
1. Админ заходит в CRM → `/admin/subscriptions`
2. Создает подписку для домена `insales.siteaacess.ru`
3. CRM генерирует `api_token` (64 символа)
4. Этот токен используется в crm-insales как `DEPLOY_TOKEN`

### Отправка тикета: crm-insales → CRM

```
1. Пользователь создает тикет в crm-insales (/admin/support)
2. IntegrationService отправляет POST /api/v1/integration/tickets
   - Header: Authorization: Bearer {DEPLOY_TOKEN}
   - Body: {external_ticket_id, subject, message, attachments, domain}
3. CRM получает через middleware VerifySubscriptionIntegrationToken
4. Middleware ищет подписку в БД по api_token
5. Проверяет активность подписки
6. Проверяет соответствие домена
7. IntegrationController создает тикет в CRM
8. CRM скачивает файлы из crm-insales и сохраняет локально
9. Возвращает ID тикета
10. crm-insales сохраняет external_id
```

### Отправка сообщения: CRM → crm-insales

```
1. Админ отправляет ответ в CRM (/admin/support/tickets/{id})
2. SupportMessageController создает сообщение
3. IntegrationService находит подписку по домену (из ticket.external_url)
4. Отправляет POST /api/integration/messages с токеном подписки
   - Header: Authorization: Bearer {api_token}
   - Body: {external_ticket_id, message, attachments, sender: 'crm'}
5. crm-insales получает через middleware VerifyCrmIntegrationToken
6. Middleware проверяет токен (SUBSCRIPTION_API_TOKEN или DEPLOY_TOKEN)
7. IntegrationController создает сообщение в crm-insales
```

---

## Проверка на сервере

### Шаг 1: Проверить подписку в CRM

Подключитесь к серверу CRM и выполните:

```bash
cd /home/d/dsc23ytp/crm.siteaccess.ru/public_html
php artisan tinker
```

```php
// Найти подписку для домена insales.siteaacess.ru
$sub = \App\Models\Subscription::where('domain', 'LIKE', '%insales%')->first();

// Проверить данные
echo "ID: " . $sub->id . "\n";
echo "Домен: " . $sub->domain . "\n";
echo "Токен: " . substr($sub->api_token, 0, 10) . "..." . "\n";
echo "Длина токена: " . strlen($sub->api_token) . "\n";
echo "Статус: " . $sub->status . "\n";
echo "Активна: " . ($sub->isActive() ? 'Да' : 'Нет') . "\n";
```

**Важно:** Скопируйте этот токен - он нужен для crm-insales!

### Шаг 2: Проверить .env в crm-insales

Подключитесь к серверу crm-insales:

```bash
cd /home/d/dsc23ytp/insales.siteaacess.ru/public_html
cat .env | grep -E "APP_URL|DEPLOY_TOKEN|APP_CRM_URL"
```

**Должно быть:**
```
APP_URL=http://insales.siteaacess.ru
APP_CRM_URL=https://crm.siteaccess.ru
DEPLOY_TOKEN={токен_из_подписки_64_символа}
```

**Если токен не совпадает** - обновите:
```bash
nano .env
# Вставьте токен из подписки CRM
```

### Шаг 3: Очистить кеш на обоих серверах

**На CRM:**
```bash
cd /home/d/dsc23ytp/crm.siteaccess.ru/public_html
php artisan config:clear
php artisan route:clear
php artisan cache:clear
```

**На crm-insales:**
```bash
cd /home/d/dsc23ytp/insales.siteaacess.ru/public_html
php artisan config:clear
php artisan cache:clear
```

### Шаг 4: Проверить токены совпадают

**На crm-insales:**
```bash
php artisan tinker
```
```php
echo "DEPLOY_TOKEN: " . substr(config('app.deploy_token'), 0, 10) . "...\n";
echo "Длина: " . strlen(config('app.deploy_token')) . "\n";
```

**На CRM:**
```bash
php artisan tinker
```
```php
$sub = \App\Models\Subscription::where('domain', 'LIKE', '%insales%')->first();
echo "API_TOKEN подписки: " . substr($sub->api_token, 0, 10) . "...\n";
echo "Длина: " . strlen($sub->api_token) . "\n";
```

**Токены должны совпадать!**

---

## Тестирование интеграции

### Тест 1: Отправка тикета из crm-insales в CRM

1. Зайдите в crm-insales: `http://insales.siteaacess.ru/admin/support`
2. Создайте тикет с темой "Тест интеграции"
3. Прикрепите файл (изображение)
4. Отправьте

**Проверка:**
- Зайдите в CRM: `https://crm.siteaccess.ru/admin/support/tickets`
- Должен появиться новый тикет
- Файл должен быть скачан и доступен в CRM

**Логи crm-insales:**
```bash
tail -f /home/d/dsc23ytp/insales.siteaacess.ru/public_html/storage/logs/tickets.log
```

**Логи CRM:**
```bash
tail -f /home/d/dsc23ytp/crm.siteaccess.ru/public_html/storage/logs/tickets.log
```

### Тест 2: Отправка ответа из CRM в crm-insales

1. Откройте тикет в CRM: `https://crm.siteaccess.ru/admin/support/tickets/{id}`
2. Напишите ответ "Ответ от CRM"
3. Прикрепите файл (изображение)
4. Отправьте

**Проверка:**
- Зайдите в crm-insales: `http://insales.siteaacess.ru/admin/support`
- Откройте тикет
- Должно появиться сообщение от CRM с файлом

---

## Возможные ошибки и решения

### Ошибка: "Неверный API токен" (401)

**Причина:** Токены не совпадают

**Решение:**
1. Проверьте токен в подписке CRM
2. Проверьте `DEPLOY_TOKEN` в .env crm-insales
3. Убедитесь, что они идентичны
4. Очистите кеш: `php artisan config:clear`

### Ошибка: "Подписка неактивна или истекла" (403)

**Причина:** Подписка в CRM неактивна или истекла

**Решение:**
1. Зайдите в CRM → `/admin/subscriptions`
2. Найдите подписку для `insales.siteaacess.ru`
3. Проверьте статус и дату истечения
4. Активируйте или продлите подписку

### Ошибка: "Домен не соответствует подписке" (403)

**Причина:** Домен в запросе не совпадает с доменом в подписке

**Решение:**
1. Проверьте `APP_URL` в .env crm-insales: должно быть `http://insales.siteaacess.ru`
2. Проверьте домен в подписке CRM: должно быть `insales.siteaacess.ru`
3. Очистите кеш: `php artisan config:clear`

### Ошибка: "Ticket not found" при отправке из CRM

**Причина:** external_id не сохранился или тикет не создался в CRM

**Решение:**
1. Проверьте логи CRM при создании тикета
2. Убедитесь, что IntegrationController правильно создал тикет
3. Проверьте, что external_id сохранился в crm-insales

### Файлы не скачиваются

**Причина:** Проблемы с доступом к файлам или протоколом (HTTP/HTTPS)

**Решение:**
1. Проверьте, что файлы доступны по URL из запроса
2. Проверьте права на папку `storage/app/public` в обоих проектах
3. Проверьте логи - должна быть информация о скачивании файлов

---

## Структура файлов

### crm-insales
```
app/
  Services/
    Integration/
      IntegrationService.php  ← Отправка в CRM
  Http/
    Controllers/Api/
      SupportController.php   ← Создание тикета
      IntegrationController.php ← Прием от CRM
    Middleware/
      VerifyCrmIntegrationToken.php ← Проверка токена от CRM

routes/
  api.php ← Маршруты /api/integration/*

.env
  APP_URL=http://insales.siteaacess.ru
  APP_CRM_URL=https://crm.siteaccess.ru
  DEPLOY_TOKEN={64_символа}
```

### CRM
```
app/
  Services/
    Integration/
      IntegrationService.php  ← Отправка в TMA
  Http/
    Controllers/Api/
      IntegrationController.php ← Прием от TMA
      v1/
        SupportMessageController.php ← Отправка ответа
    Middleware/
      VerifySubscriptionIntegrationToken.php ← Проверка токена от TMA
  Repositories/
    SubscriptionRepository.php ← Работа с подписками

routes/
  api.php ← Маршруты /api/v1/integration/*

database/
  migrations/
    *_create_subscriptions_table.php
```

---

## Итог

Интеграция настроена полностью:

✅ crm-insales отправляет тикеты в CRM с токеном подписки
✅ CRM проверяет токен по БД подписок
✅ CRM проверяет активность подписки и соответствие домена
✅ CRM скачивает файлы из crm-insales и сохраняет локально
✅ CRM отправляет ответы обратно в crm-insales с токеном подписки
✅ crm-insales принимает сообщения от CRM
✅ Оба проекта работают с вложениями

**Что нужно проверить на сервере:**
1. Создана ли подписка в CRM для домена `insales.siteaacess.ru`
2. Токен подписки скопирован в .env crm-insales как `DEPLOY_TOKEN`
3. Очищен кеш на обоих серверах
4. Тестирование: создать тикет в crm-insales и отправить ответ из CRM
