# Быстрое исправление проблемы с интеграцией

## Проблема

Тикет создается в TMA, но не попадает в CRM. Ошибка 403: "Неверный секретный ключ".

## Причина

TMA использует токен длиной 64 символа (токен подписки), но в CRM нет подписки с этим токеном.

## Решение (выберите один вариант)

### Вариант 1: Создать подписку в CRM (рекомендуется)

1. **Откройте CRM**: https://crm.siteaccess.ru/admin/subscriptions

2. **Создайте подписку**:
   - Domain: `insales.siteaccess.ru` (или `insales.loc` если локально)
   - Plan: `monthly`
   - Скопируйте сгенерированный API Token

3. **Обновите .env в TMA**:
   ```env
   SUBSCRIPTION_API_TOKEN=скопированный_токен_из_crm
   ```

4. **Очистите кеш**:
   ```bash
   # TMA
   php artisan config:clear
   
   # CRM
   cd C:\OSPanel\domains\CRM
   php artisan config:clear
   ```

### Вариант 2: Использовать текущий DEPLOY_TOKEN

Если ваш текущий `DEPLOY_TOKEN` (64 символа) - это на самом деле токен подписки:

1. **Создайте подписку в CRM** с этим токеном:
   ```bash
   cd C:\OSPanel\domains\CRM
   php artisan tinker
   ```
   
   В tinker:
   ```php
   $token = 'ваш_deploy_token_64_символа'; // из .env TMA
   \App\Models\Subscription::create([
       'domain' => 'insales.siteaccess.ru',
       'api_token' => $token,
       'status' => 'active',
       'plan' => 'monthly',
       'starts_at' => now(),
       'expires_at' => now()->addMonth(),
   ]);
   exit
   ```

2. **Обновите .env в TMA**:
   ```env
   SUBSCRIPTION_API_TOKEN=ваш_deploy_token_64_символа
   ```

3. **Очистите кеш** (см. выше)

## Проверка

После исправления:

1. Создайте тестовый тикет в TMA
2. Проверьте логи:
   ```bash
   tail -n 50 storage/logs/tickets.log | grep "Ticket sent"
   ```
3. Проверьте тикеты в CRM: https://crm.siteaccess.ru/admin/tickets

## Если не помогло

Запустите диагностику:
```bash
php diagnose-integration.php
```

И проверьте подробную инструкцию: `fix-integration-issue.md`
