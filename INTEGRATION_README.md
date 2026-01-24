# Интеграция тикетов TMA ↔ CRM через токены подписок

## Краткое описание

Интеграция между TMA (insales.siteaccess.ru) и CRM (crm.siteaccess.ru) для обмена тикетами поддержки через уникальные токены подписок.

## Быстрый старт

### 1. Создайте подписку в CRM
```
https://crm.siteaccess.ru/admin/subscriptions
→ Создать подписку
→ Domain: insales.siteaccess.ru
→ Скопируйте API Token (64 символа)
```

### 2. Настройте .env в TMA
```env
SUBSCRIPTION_API_TOKEN=ваш_токен_из_crm_64_символа
APP_URL=http://insales.siteaccess.ru
APP_CRM_URL=https://crm.siteaccess.ru
```

### 3. Очистите кеш
```bash
# TMA
php artisan config:clear

# CRM
cd C:\OSPanel\domains\CRM
php artisan config:clear
```

### 4. Проверьте настройку
```bash
php check-subscription-token.php
```

### 5. Протестируйте
```
http://insales.siteaccess.ru/admin/support
→ Создать тикет
→ Проверить в CRM: https://crm.siteaccess.ru/admin/tickets
```

## Архитектура

```
┌─────────────────────────────────────────────────────────────────┐
│                         Создание подписки                        │
│                  https://crm.siteaccess.ru/admin/subscriptions   │
│                                                                   │
│  Domain: insales.siteaccess.ru                                   │
│  Token:  a1b2c3...xyz (64 символа, генерируется автоматически)  │
│  Status: active                                                  │
│  Expires: 2026-02-24                                            │
└─────────────────────────────────────────────────────────────────┘
                              ↓
        ┌─────────────────────────────────────────┐
        │   TMA (.env)                            │
        │   SUBSCRIPTION_API_TOKEN=a1b2c3...xyz   │
        │   APP_URL=http://insales.siteaccess.ru  │
        └─────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                      Отправка тикета из TMA                      │
│                                                                   │
│  POST /api/v1/integration/tickets                               │
│  Authorization: Bearer a1b2c3...xyz                             │
│                                                                   │
│  {                                                                │
│    "external_ticket_id": "uuid",                                │
│    "subject": "Проблема с...",                                  │
│    "message": "Описание...",                                    │
│    "domain": "insales.siteaccess.ru"                           │
│  }                                                                │
└─────────────────────────────────────────────────────────────────┘
                              ↓
        ┌─────────────────────────────────────────┐
        │   CRM - Проверка токена                │
        │   VerifySubscriptionIntegrationToken    │
        │   ✓ Токен валиден                      │
        │   ✓ Подписка активна                   │
        │   ✓ Домен совпадает                    │
        └─────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                    Тикет создан в CRM                            │
│                https://crm.siteaccess.ru/admin/tickets           │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                   Ответ администратора в CRM                     │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                 Отправка ответа обратно в TMA                    │
│                                                                   │
│  POST /api/integration/messages                                 │
│  Authorization: Bearer a1b2c3...xyz                             │
│                                                                   │
│  {                                                                │
│    "external_ticket_id": "uuid",                                │
│    "message": "Ответ от поддержки...",                         │
│    "sender": "crm"                                              │
│  }                                                                │
└─────────────────────────────────────────────────────────────────┘
                              ↓
        ┌─────────────────────────────────────────┐
        │   TMA - Проверка токена                │
        │   VerifyCrmIntegrationToken             │
        │   ✓ Токен валиден                      │
        └─────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│              Сообщение добавлено в тикет TMA                     │
│                  http://insales.siteaccess.ru/admin/support      │
└─────────────────────────────────────────────────────────────────┘
```

## Ключевые особенности

✅ **Безопасность**: Уникальный токен для каждой подписки  
✅ **Проверка домена**: Автоматическая валидация домена отправителя  
✅ **Проверка активности**: Автоматическая проверка статуса подписки  
✅ **Двусторонняя связь**: TMA ↔ CRM обмен сообщениями  
✅ **Логирование**: Детальные логи всех операций  
✅ **Обратная совместимость**: Fallback на DEPLOY_TOKEN  

## API Endpoints

### CRM (принимает от TMA)
- `POST /api/v1/integration/tickets` - создание тикета
- `POST /api/v1/integration/messages` - добавление сообщения

### TMA (принимает от CRM)
- `POST /api/integration/messages` - получение сообщения от поддержки
- `POST /api/integration/status` - изменение статуса тикета

## Middleware

### CRM
- `VerifySubscriptionIntegrationToken` - проверка токена подписки для входящих запросов от TMA

### TMA
- `VerifyCrmIntegrationToken` - проверка токена для входящих запросов от CRM

## Модели данных

### Подписка (CRM)
```php
{
  "id": 1,
  "domain": "insales.siteaccess.ru",
  "api_token": "a1b2c3d4e5f6...",
  "status": "active",
  "starts_at": "2026-01-24 12:00:00",
  "expires_at": "2026-02-24 12:00:00",
  "plan": "monthly"
}
```

### Тикет
```php
{
  "id": "019bf0b6-2baf-7090-937d-59150a770b61",
  "external_id": "019bf0c1-a2b3-7456-8901-23456789abcd",
  "subject": "test 555",
  "status": "open",
  "messages": [...]
}
```

## Коды ошибок

| Код | Сообщение | Действие |
|-----|-----------|----------|
| 401 | API токен не предоставлен | Проверьте Authorization header |
| 401 | Неверный API токен | Проверьте SUBSCRIPTION_API_TOKEN |
| 403 | Подписка неактивна | Активируйте/продлите подписку |
| 403 | Домен не соответствует | Проверьте APP_URL и домен подписки |

## Файлы документации

- `SETUP_INSTRUCTIONS.md` - пошаговая инструкция по настройке
- `SUBSCRIPTION_TOKEN_INTEGRATION.md` - полная техническая документация
- `check-subscription-token.php` - скрипт проверки настройки

## Тестирование

### 1. Проверка конфигурации
```bash
php check-subscription-token.php
```

### 2. Создание тикета через UI
```
http://insales.siteaccess.ru/admin/support
```

### 3. Проверка логов
```bash
# TMA
tail -f storage/logs/tickets.log

# CRM
cd C:\OSPanel\domains\CRM
tail -f storage/logs/laravel.log
```

### 4. Ручная проверка через curl
```bash
# Проверка статуса подписки
curl -X POST https://crm.siteaccess.ru/api/v1/subscription/check \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"domain": "insales.siteaccess.ru"}'

# Отправка тикета
curl -X POST https://crm.siteaccess.ru/api/v1/integration/tickets \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "external_ticket_id": "019bf0b6-2baf-7090-937d-59150a770b61",
    "subject": "Test ticket",
    "message": "Test message",
    "domain": "insales.siteaccess.ru",
    "project": "tma"
  }'
```

## Поддержка

При возникновении проблем:
1. Проверьте логи
2. Запустите `php check-subscription-token.php`
3. Убедитесь, что подписка активна
4. Проверьте, что домены совпадают
5. Очистите кеш конфигурации

## Изменённые файлы

### TMA
- `app/Services/Integration/IntegrationService.php`
- `app/Http/Middleware/VerifyCrmIntegrationToken.php` ⭐ новый
- `config/app.php`
- `bootstrap/app.php`
- `routes/api.php`

### CRM
- `app/Http/Middleware/VerifySubscriptionIntegrationToken.php` ⭐ новый
- `bootstrap/app.php`
- `routes/api.php`

---

**Версия**: 2.0  
**Дата**: 2026-01-24  
**Статус**: Готово к использованию
