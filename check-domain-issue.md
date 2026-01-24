# Проверка проблемы с доменом

## Проблема

В подписке CRM указан домен: `insales.siteaacess.ru` (с двумя 'a')

Но TMA может отправлять домен из `APP_URL`, который может быть:
- `insales.siteaccess.ru` (с одним 'a')
- `insales.siteaacess.ru` (с двумя 'a')
- `insales.loc` (локальный)

## Решение

### Вариант 1: Обновить домен в подписке CRM

1. Откройте: https://crm.siteaccess.ru/admin/subscriptions
2. Найдите подписку для `insales.siteaacess.ru`
3. Измените домен на правильный (без опечатки): `insales.siteaccess.ru`
4. Или оставьте как есть, если это правильный домен

### Вариант 2: Обновить APP_URL в TMA

Проверьте `.env` в TMA и убедитесь, что `APP_URL` соответствует домену в подписке:

```env
APP_URL=http://insales.siteaacess.ru
```

Или если правильный домен без опечатки:
```env
APP_URL=http://insales.siteaccess.ru
```

И обновите подписку в CRM соответственно.

### Вариант 3: Временно отключить проверку домена

Если нужно быстро исправить, можно временно сделать проверку домена более гибкой в middleware CRM.

## Проверка

После исправления создайте тестовый тикет и проверьте логи CRM:

```bash
cd C:\OSPanel\domains\CRM
tail -n 100 storage/logs/laravel.log | grep -i "domain\|integration"
```

Ищите:
- `Integration request: token verified` - ✅ все хорошо
- `Integration request: domain mismatch` - ❌ домены не совпадают
