# Инструкция по настройке интеграции тикетов

## Что было сделано

Система интеграции тикетов между TMA и CRM переведена на использование токенов подписок. Теперь каждая подписка имеет уникальный токен для безопасной интеграции.

## Изменения в коде

### TMA (текущий проект - insales.siteaccess.ru)

1. **IntegrationService** - обновлен для использования токена подписки
2. **VerifyCrmIntegrationToken** - новый middleware для проверки токена при приеме данных от CRM
3. Добавлена конфигурация `subscription_api_token`

### CRM (C:\OSPanel\domains\CRM)

1. **VerifySubscriptionIntegrationToken** - новый middleware для проверки токена подписки
2. Endpoints `/api/v1/integration/*` теперь используют токен подписки вместо DEPLOY_TOKEN
3. Система автоматически проверяет активность подписки и соответствие домена

## Шаги для запуска

### 1. Создайте подписку в CRM

1. Откройте браузер и перейдите по адресу: https://crm.siteaccess.ru/admin/subscriptions
2. Нажмите кнопку "Создать подписку" или "Add Subscription"
3. Заполните форму:
   - **Domain**: `insales.siteaccess.ru` (или ваш текущий домен)
   - **Plan**: выберите тарифный план (например, "monthly")
   - **Starts at**: текущая дата
   - **Expires at**: дата окончания (например, +1 месяц)
4. Нажмите "Сохранить"
5. После создания откроется страница с деталями подписки
6. **ВАЖНО**: Скопируйте значение поля "API Token" (это будет строка из 64 символов)

### 2. Настройте .env в TMA

Откройте файл `.env` в корне проекта TMA и добавьте/обновите следующие строки:

```env
# URL CRM системы
APP_CRM_URL=https://crm.siteaccess.ru

# Токен подписки (64 символа, скопированный из CRM)
SUBSCRIPTION_API_TOKEN=вставьте_сюда_токен_из_crm

# Идентификатор проекта
APP_PROJECT_IDENTIFIER=tma

# URL текущего проекта
APP_URL=http://insales.siteaccess.ru
```

**Пример:**
```env
SUBSCRIPTION_API_TOKEN=a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6a7b8c9d0e1f2
```

### 3. Очистите кеш в обоих проектах

#### В TMA (текущий проект):
```bash
php artisan config:clear
php artisan cache:clear
```

#### В CRM:
```bash
cd C:\OSPanel\domains\CRM
php artisan config:clear
php artisan cache:clear
cd C:\OSPanel\domains\crm-insales
```

### 4. Проверьте работу

1. Откройте TMA: http://insales.siteaccess.ru/admin/support
2. Создайте новый тикет:
   - Заполните тему
   - Добавьте сообщение
   - Можете прикрепить файл
   - Нажмите "Отправить"
3. После отправки должно появиться уведомление "Тикет успешно создан"
4. Откройте CRM: https://crm.siteaccess.ru/admin/tickets
5. Проверьте, что тикет появился в списке

### 5. Проверьте логи

Если тикет не появился в CRM, проверьте логи:

#### В TMA:
```bash
cat storage/logs/tickets.log
```

Ищите строки с:
- "Ticket sent to CRM" - успешная отправка
- "Failed to send ticket to CRM" - ошибка отправки

#### В CRM:
```bash
cd C:\OSPanel\domains\CRM
cat storage/logs/laravel.log
```

Ищите строки с:
- "Integration request: token verified" - токен прошел проверку
- "Integration request: invalid token" - неверный токен
- "Integration request: inactive subscription" - подписка неактивна

## Возможные ошибки и решения

### Ошибка 401: "API токен не предоставлен"
**Причина**: Не настроен `SUBSCRIPTION_API_TOKEN` в .env  
**Решение**: Добавьте токен в .env и выполните `php artisan config:clear`

### Ошибка 401: "Неверный API токен"
**Причина**: Токен не найден в базе подписок CRM  
**Решение**: 
1. Проверьте, что токен скопирован правильно (64 символа)
2. Убедитесь, что подписка создана в CRM
3. Проверьте, что токен совпадает с токеном в базе CRM

### Ошибка 403: "Подписка неактивна или истекла"
**Причина**: Подписка просрочена или приостановлена  
**Решение**: 
1. Откройте https://crm.siteaccess.ru/admin/subscriptions
2. Найдите подписку для вашего домена
3. Проверьте статус и дату окончания
4. Если истекла - продлите подписку
5. Если приостановлена - активируйте

### Ошибка 403: "Домен не соответствует подписке"
**Причина**: Домен в `APP_URL` не совпадает с доменом подписки  
**Решение**: 
1. Проверьте `APP_URL` в .env TMA
2. Проверьте домен подписки в CRM
3. Они должны совпадать точно (например, оба `insales.siteaccess.ru`)

## Дополнительные возможности

### Регенерация токена

Если токен скомпрометирован:
1. Откройте подписку в CRM
2. Нажмите "Regenerate Token"
3. Скопируйте новый токен
4. Обновите `SUBSCRIPTION_API_TOKEN` в .env TMA
5. Выполните `php artisan config:clear`

### Продление подписки

1. Откройте подписку в CRM
2. Нажмите "Extend"
3. Укажите количество месяцев
4. Подтвердите

### Проверка статуса подписки

Можно программно проверить статус через API:
```bash
curl -X POST https://crm.siteaccess.ru/api/v1/subscription/check \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"domain": "insales.siteaccess.ru"}'
```

## Обратная совместимость

Старая система с `DEPLOY_TOKEN` продолжает работать:
- Если `SUBSCRIPTION_API_TOKEN` не настроен, используется `DEPLOY_TOKEN`
- Это временное решение для плавного перехода
- Рекомендуется перейти на токены подписок для лучшей безопасности

## Контакты

При возникновении проблем обращайтесь к документации:
- `SUBSCRIPTION_TOKEN_INTEGRATION.md` - полная техническая документация
- Логи в `storage/logs/tickets.log` (TMA)
- Логи в `storage/logs/laravel.log` (CRM)
