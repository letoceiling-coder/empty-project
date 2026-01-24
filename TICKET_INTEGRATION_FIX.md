# Исправление проблемы с интеграцией тикетов

## Проблемы, которые были исправлены

### 1. ✅ Отсутствующий канал логирования 'tickets'

**Проблема:** В логах появлялись ошибки:
```
Log [tickets] is not defined
```

**Решение:** Добавлен канал логирования 'tickets' в оба проекта:
- `config/logging.php` (crm-insales)
- `C:\OSPanel\domains\CRM\config\logging.php` (CRM)

Логи тикетов теперь будут сохраняться в `storage/logs/tickets.log` на 30 дней.

### 2. ⚠️ Несоответствие токенов (64 vs 9 символов)

**Проблема:** При отправке тикета в CRM получаем ошибку 403:
```json
{
  "success": false,
  "message": "Неверный секретный ключ",
  "debug": {
    "received_length": 64,
    "expected_length": 9
  }
}
```

**Причина:** 
- Система TMA (crm-insales) отправляет токен длиной 64 символа
- Система CRM ожидает токен длиной 9 символов
- Токены не совпадают

**Решение:**

1. **Проверьте DEPLOY_TOKEN в системе TMA (crm-insales):**
   - Откройте файл `.env` в проекте `crm-insales`
   - Найдите строку `DEPLOY_TOKEN=...`
   - Скопируйте значение токена

2. **Установите тот же токен в системе CRM:**
   - Откройте файл `.env` в проекте `C:\OSPanel\domains\CRM`
   - Найдите или добавьте строку `DEPLOY_TOKEN=...`
   - Вставьте скопированное значение токена

3. **Очистите кэш конфигурации на обоих системах:**
   ```bash
   # В проекте crm-insales
   php artisan config:clear
   
   # В проекте CRM
   cd C:\OSPanel\domains\CRM
   php artisan config:clear
   ```

4. **Проверьте, что токены совпадают:**
   ```bash
   # В проекте crm-insales
   php artisan tinker
   >>> config('app.deploy_token')
   
   # В проекте CRM
   cd C:\OSPanel\domains\CRM
   php artisan tinker
   >>> config('app.deploy_token')
   ```
   
   Оба значения должны быть **идентичными**.

## Как работает интеграция

### Отправка тикета из TMA в CRM

1. **Создание тикета в TMA:**
   - Пользователь создает тикет через `/admin/support`
   - Тикет сохраняется в базе данных TMA
   - Вызывается `IntegrationService::sendTicketToCrm()`

2. **Отправка в CRM:**
   - URL: `https://crm.siteaccess.ru/api/v1/integration/tickets`
   - Метод: `POST`
   - Заголовок: `Authorization: Bearer {DEPLOY_TOKEN}`
   - Данные:
     ```json
     {
       "external_ticket_id": "uuid-тикета-из-tma",
       "subject": "Тема тикета",
       "message": "Текст сообщения",
       "attachments": [...],
       "external_url": "http://insales.siteaacess.ru",
       "project": "tma"
     }
     ```

3. **Прием в CRM:**
   - Middleware `deploy.token` проверяет токен
   - `IntegrationController::receiveTicket()` создает тикет в CRM
   - Возвращается ID тикета в CRM
   - TMA сохраняет этот ID в поле `external_id`

### Отправка сообщений

Аналогично, сообщения отправляются на:
- URL: `https://crm.siteaccess.ru/api/v1/integration/messages`
- С использованием того же `DEPLOY_TOKEN`

## Проверка работы

После исправления токенов:

1. Создайте тестовый тикет в TMA через `/admin/support`
2. Проверьте логи:
   - `storage/logs/tickets.log` в обоих проектах
   - Должны быть записи об успешной отправке
3. Проверьте в CRM:
   - Откройте `https://crm.siteaccess.ru/admin/tickets`
   - Тикет должен появиться в списке

## Дополнительная информация

- Логи тикетов: `storage/logs/tickets.log` (хранятся 30 дней)
- Конфигурация CRM URL: `config/app.php` → `crm_url`
- Конфигурация проекта: `config/app.php` → `project_identifier`
