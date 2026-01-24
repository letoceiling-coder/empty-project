# Интеграция тикетов через токены подписок

## Обзор системы

Система интеграции тикетов теперь использует токены подписок вместо глобального `DEPLOY_TOKEN`. Каждая подписка в CRM имеет уникальный токен для идентификации домена.

## Архитектура

### CRM (C:\OSPanel\domains\CRM)

**1. Модель подписки (`app/Models/Subscription.php`)**
- `domain` - домен подписки (уникальный)
- `api_token` - 64-символьный токен (генерируется автоматически)
- `status` - статус подписки (active, expired, suspended)
- `expires_at` - дата окончания подписки
- `plan` - тарифный план

**2. Middleware для проверки токенов**

- `VerifySubscriptionIntegrationToken` - проверяет токен для интеграции тикетов
  - Проверяет наличие токена в Authorization Bearer
  - Валидирует токен через базу подписок
  - Проверяет активность подписки
  - Проверяет соответствие домена

**3. Endpoints для интеграции**

```
POST /api/v1/integration/tickets - Прием тикетов от TMA
POST /api/v1/integration/messages - Прием сообщений от TMA
```

Оба защищены middleware `subscription.integration.token`

**4. Управление подписками**

```
GET /api/v1/subscriptions - Список подписок
POST /api/v1/subscriptions - Создание подписки
GET /api/v1/subscriptions/{id} - Просмотр подписки
PUT /api/v1/subscriptions/{id} - Обновление подписки
POST /api/v1/subscriptions/{id}/regenerate-token - Регенерация токена
```

### TMA (текущий проект)

**1. IntegrationService (`app/Services/Integration/IntegrationService.php`)**

Обновлен для использования токена подписки:
- Использует `SUBSCRIPTION_API_TOKEN` из .env
- Fallback на `DEPLOY_TOKEN` для обратной совместимости
- Отправляет домен проекта с каждым запросом
- Использует токен в Authorization Bearer header

**2. Middleware для приема от CRM**

- `VerifyCrmIntegrationToken` - проверяет токен при приеме данных от CRM
  - Проверяет токен из конфигурации
  - Защищает endpoints `/api/integration/messages` и `/api/integration/status`

## Настройка интеграции

### Шаг 1: Создание подписки в CRM

1. Откройте админ-панель CRM: https://crm.siteaccess.ru/admin/subscriptions
2. Нажмите "Создать подписку"
3. Укажите домен проекта TMA (например, `insales.siteaccess.ru`)
4. Выберите тарифный план
5. Сохраните подписку
6. Скопируйте сгенерированный API токен (64 символа)

### Шаг 2: Настройка TMA

Добавьте в `.env` файл TMA:

```env
# URL CRM системы
APP_CRM_URL=https://crm.siteaccess.ru

# Токен подписки (получен при создании подписки в CRM)
SUBSCRIPTION_API_TOKEN=ваш_токен_из_crm_64_символа

# Идентификатор проекта
APP_PROJECT_IDENTIFIER=tma

# URL текущего проекта (для идентификации домена)
APP_URL=http://insales.siteaccess.ru
```

### Шаг 3: Очистка кеша

После настройки выполните команды в обоих проектах:

```bash
# В TMA
php artisan config:clear
php artisan cache:clear

# В CRM
cd C:\OSPanel\domains\CRM
php artisan config:clear
php artisan cache:clear
```

### Шаг 4: Проверка интеграции

1. Создайте тикет в TMA через `/admin/support`
2. Проверьте логи: `storage/logs/tickets.log`
3. Проверьте, что тикет появился в CRM: https://crm.siteaccess.ru/admin/tickets

## Формат запросов

### TMA → CRM: Отправка тикета

```http
POST /api/v1/integration/tickets
Authorization: Bearer {SUBSCRIPTION_API_TOKEN}
Content-Type: application/json

{
  "external_ticket_id": "019bf0b6-2baf-7090-937d-59150a770b61",
  "subject": "test 555",
  "message": "test 555",
  "attachments": [],
  "external_url": "http://insales.siteaccess.ru",
  "project": "tma",
  "domain": "insales.siteaccess.ru"
}
```

**Ответ (успех):**
```json
{
  "success": true,
  "message": "Ticket created successfully",
  "data": {
    "id": "019bf0c1-a2b3-7456-8901-23456789abcd",
    "external_id": "019bf0b6-2baf-7090-937d-59150a770b61",
    "subject": "test 555",
    "status": "open"
  }
}
```

### TMA → CRM: Отправка сообщения

```http
POST /api/v1/integration/messages
Authorization: Bearer {SUBSCRIPTION_API_TOKEN}
Content-Type: application/json

{
  "external_ticket_id": "019bf0c1-a2b3-7456-8901-23456789abcd",
  "message": "Дополнительное сообщение",
  "body": "Дополнительное сообщение",
  "attachments": [],
  "sender": "tma",
  "external_message_id": "019bf0b6-2bb2-715a-a570-4ec3bc58a681",
  "domain": "insales.siteaccess.ru"
}
```

### CRM → TMA: Отправка сообщения

```http
POST /api/integration/messages
Authorization: Bearer {SUBSCRIPTION_API_TOKEN}
Content-Type: application/json

{
  "external_ticket_id": "019bf0b6-2baf-7090-937d-59150a770b61",
  "message": "Ответ от поддержки",
  "sender": "crm",
  "attachments": []
}
```

### CRM → TMA: Изменение статуса

```http
POST /api/integration/status
Authorization: Bearer {SUBSCRIPTION_API_TOKEN}
Content-Type: application/json

{
  "external_ticket_id": "019bf0b6-2baf-7090-937d-59150a770b61",
  "status": "closed"
}
```

## Проверка подписки

### API для проверки статуса подписки

```http
POST /api/v1/subscription/check
Authorization: Bearer {SUBSCRIPTION_API_TOKEN}
Content-Type: application/json

{
  "domain": "insales.siteaccess.ru"
}
```

**Ответ:**
```json
{
  "success": true,
  "status": "active",
  "expires_at": "2026-02-24 12:00:00",
  "is_active": true
}
```

## Логирование

### TMA
- `storage/logs/tickets.log` - логи отправки тикетов и сообщений

### CRM
- `storage/logs/laravel.log` - общие логи
- Логи интеграции через `Log::channel('tickets')`

## Коды ошибок

| Код | Описание | Причина |
|-----|----------|---------|
| 401 | API токен не предоставлен | Отсутствует Authorization header |
| 401 | Неверный API токен | Токен не найден в базе подписок |
| 403 | Подписка неактивна или истекла | Подписка просрочена или приостановлена |
| 403 | Домен не соответствует подписке | Домен в запросе не совпадает с доменом подписки |
| 404 | Тикет не найден | Тикет с указанным ID не существует |
| 422 | Ошибка валидации | Некорректные данные в запросе |
| 500 | Внутренняя ошибка сервера | Проверьте логи |

## Миграция с DEPLOY_TOKEN

Старая система с глобальным `DEPLOY_TOKEN` остается для обратной совместимости:

1. Если в TMA не настроен `SUBSCRIPTION_API_TOKEN`, система использует `DEPLOY_TOKEN`
2. В CRM старые endpoints с `deploy.token` middleware остаются активными
3. Рекомендуется перейти на систему подписок для лучшей безопасности

## Безопасность

- Токены генерируются автоматически (64 символа, случайная строка)
- Токен уникален для каждой подписки
- Подписки автоматически проверяются на активность
- Логируются все попытки доступа с неверными токенами
- Домен проверяется для каждого запроса

## Регенерация токена

Если токен скомпрометирован:

1. В админ-панели CRM откройте подписку
2. Нажмите "Regenerate Token"
3. Скопируйте новый токен
4. Обновите `SUBSCRIPTION_API_TOKEN` в `.env` файле TMA
5. Выполните `php artisan config:clear` в TMA

## Управление подписками через API

Для автоматизации управления подписками доступен API:

### Создание подписки

```http
POST /api/v1/subscriptions
Authorization: Bearer {ADMIN_TOKEN}
Content-Type: application/json

{
  "domain": "insales.siteaccess.ru",
  "plan": "monthly",
  "starts_at": "2026-01-24 12:00:00",
  "expires_at": "2026-02-24 12:00:00"
}
```

### Продление подписки

```http
POST /api/v1/subscriptions/{id}/extend
Authorization: Bearer {ADMIN_TOKEN}
Content-Type: application/json

{
  "months": 1
}
```

## Файлы, затронутые изменениями

### TMA (текущий проект)
- `app/Services/Integration/IntegrationService.php` - обновлена логика токенов
- `app/Http/Middleware/VerifyCrmIntegrationToken.php` - новый middleware
- `bootstrap/app.php` - регистрация middleware
- `routes/api.php` - применение middleware
- `config/app.php` - добавлен `subscription_api_token`

### CRM (C:\OSPanel\domains\CRM)
- `app/Models/Subscription.php` - модель подписки
- `app/Repositories/SubscriptionRepository.php` - репозиторий
- `app/Services/SubscriptionService.php` - сервис управления
- `app/Http/Middleware/VerifySubscriptionIntegrationToken.php` - новый middleware
- `app/Http/Controllers/Api/v1/SubscriptionController.php` - управление подписками
- `app/Http/Controllers/Api/v1/SubscriptionCheckController.php` - проверка статуса
- `app/Http/Controllers/Api/IntegrationController.php` - прием тикетов/сообщений
- `bootstrap/app.php` - регистрация middleware
- `routes/api.php` - применение middleware

## Поддержка

При возникновении проблем проверьте:

1. Токен правильно скопирован из CRM (64 символа)
2. Подписка активна и не истекла
3. Домен в подписке совпадает с `APP_URL` в TMA
4. Конфигурация очищена после изменений в `.env`
5. Логи для детальной информации об ошибках
