# ✅ Чек-лист полной интеграции CRM ↔ crm-insales

## Проверка перед началом

- [x] CRM код в репозитории (git@github.com:letoceiling-coder/skrooty-crm.git)
- [x] Все изменения CRM закоммичены и запушены
- [x] crm-insales код изменен локально

## Шаг 1: Обновить CRM на сервере ⚠️

### Выполните один из вариантов:

**Вариант А (автоматически):**
```powershell
cd C:\OSPanel\domains\crm-insales
.\update-crm-server.ps1
```

**Вариант Б (вручную):**
```bash
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html
git pull origin main
php artisan config:clear && php artisan route:clear && php artisan cache:clear
```

- [ ] CRM обновлен на сервере
- [ ] Кеш очищен
- [ ] Маршруты `/api/v1/integration/tickets` и `/messages` есть

## Шаг 2: Получить токен подписки ⚠️

```bash
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html
php artisan tinker
```

```php
$sub = \App\Models\Subscription::where('domain', 'insales.siteaacess.ru')->first();
echo "Token: {$sub->api_token}\n";
echo "Status: {$sub->status}\n";
exit
```

- [ ] Подписка найдена
- [ ] Статус: `active`
- [ ] **Токен скопирован** (64 символа)

Если подписка неактивна:
```php
$sub->update(['status' => 'active', 'expires_at' => now()->addYear()]);
```

## Шаг 3: Настроить .env в crm-insales ⚠️

Откройте `C:\OSPanel\domains\crm-insales\.env` и добавьте/измените:

```env
# URL CRM для отправки тикетов
APP_CRM_URL=https://crm.siteaccess.ru

# Домен текущего проекта
APP_URL=http://insales.siteaacess.ru

# Токен подписки из CRM (64 символа)
DEPLOY_TOKEN=вставить_скопированный_токен_здесь
```

- [ ] `APP_CRM_URL` = `https://crm.siteaccess.ru`
- [ ] `APP_URL` = `http://insales.siteaacess.ru`
- [ ] `DEPLOY_TOKEN` = 64 символа
- [ ] Кеш очищен: `php artisan config:clear`

## Шаг 4: Проверить конфигурацию crm-insales

```bash
cd C:\OSPanel\domains\crm-insales
php artisan tinker
```

```php
echo "CRM URL: " . config('app.crm_url') . "\n";
echo "Token length: " . strlen(config('app.deploy_token')) . "\n";
echo "Domain: " . parse_url(config('app.url'), PHP_URL_HOST) . "\n";
exit
```

Должно быть:
- [ ] CRM URL: `https://crm.siteaccess.ru`
- [ ] Token length: `64`
- [ ] Domain: `insales.siteaacess.ru`

## Шаг 5: Тестирование интеграции 🧪

### 5.1. Создать тикет в TMA

1. Откройте: http://localhost/crm-insales/admin/support
2. Создайте тикет с файлом
3. Проверьте логи:

```bash
cd C:\OSPanel\domains\crm-insales
tail -f storage/logs/tickets.log
```

Должно быть:
- [ ] `Ticket sent to CRM` (успех)
- [ ] Нет ошибок `Failed to send ticket`

### 5.2. Проверить в CRM

```bash
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html
tail -f storage/logs/laravel.log | grep -i integration
```

Должно быть:
- [ ] `Integration request: token verified`
- [ ] `Ticket created successfully`

### 5.3. Открыть тикет в CRM

1. Откройте: https://crm.siteaccess.ru/admin/support/tickets
2. Найдите новый тикет
3. Проверьте:
   - [ ] Тикет присутствует
   - [ ] Тема правильная
   - [ ] Файл прикреплен
   - [ ] Файл открывается

### 5.4. Отправить ответ из CRM

1. В тикете CRM напишите ответ с файлом
2. Отправьте
3. Проверьте логи CRM:

```bash
tail -f storage/logs/laravel.log | grep "Message sent"
```

4. Проверьте в crm-insales:
   - [ ] Сообщение от CRM появилось
   - [ ] Файл прикреплен

## Итоговая проверка ✅

- [ ] Тикеты отправляются из TMA в CRM
- [ ] Файлы прикрепляются и скачиваются
- [ ] CRM может отправлять ответы в TMA
- [ ] Файлы в ответах работают
- [ ] Токен валидируется по домену
- [ ] Подписка активна

## Troubleshooting

### Ошибка: "CRM URL: not set"
```bash
# В .env добавить:
APP_CRM_URL=https://crm.siteaccess.ru
# Очистить кеш:
php artisan config:clear
```

### Ошибка: "API токен не предоставлен"
```bash
# Проверить в .env:
DEPLOY_TOKEN=...
# Должно быть 64 символа
# Очистить кеш:
php artisan config:clear
```

### Ошибка: "Неверный API токен"
```bash
# Получить правильный токен из CRM:
ssh dsc23ytp@dragon
cd ~/crm.siteacces.ru/public_html
php artisan tinker
$sub = \App\Models\Subscription::where('domain', 'insales.siteaacess.ru')->first();
echo $sub->api_token;
exit
```

### Ошибка: "Домен не соответствует подписке"
```bash
# Проверить APP_URL в .env crm-insales:
APP_URL=http://insales.siteaacess.ru
# Проверить domain в подписке CRM:
# Должны совпадать (без протокола)
```

### Файлы не открываются
```bash
# В crm-insales выполнить:
php artisan storage:link
# Проверить права:
chmod -R 775 storage/app/public
```

## Документация

- `INTEGRATION_COMPLETE.md` - полная документация интеграции
- `UPDATE_CRM_QUICK.md` - быстрое обновление CRM
- `DEPLOY_CRM_SERVER.md` - детальная инструкция по деплою

## Контакты для поддержки

- Репозиторий CRM: git@github.com:letoceiling-coder/skrooty-crm.git
- Сервер: dsc23ytp@dragon
- Домен CRM: https://crm.siteaccess.ru
- Домен TMA: http://insales.siteaacess.ru
