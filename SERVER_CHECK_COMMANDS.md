# Команды для проверки интеграции на сервере

## Шаг 1: Обновление проектов

### 1.1. Обновить CRM проект

```bash
ssh dsc23ytp@dragon
cd ~/crm.siteaccess.ru/public_html
git status
git pull origin main
```

**Проверка:**
```bash
# Убедитесь, что файл обновлен
ls -la app/Services/Integration/IntegrationService.php
```

### 1.2. Обновить crm-insales проект

```bash
cd ~/insales.siteaacess.ru/public_html
git status
git pull origin main
```

**Проверка:**
```bash
# Убедитесь, что файл обновлен
ls -la app/Services/Integration/IntegrationService.php
```

---

## Шаг 2: Проверка подписки в CRM

### 2.1. Найти подписку для домена insales.siteaacess.ru

```bash
cd ~/crm.siteaccess.ru/public_html
php artisan tinker
```

**В tinker выполните:**
```php
// Найти подписку
$sub = \App\Models\Subscription::where('domain', 'LIKE', '%insales%')->first();

if ($sub) {
    echo "✅ Подписка найдена:\n";
    echo "   ID: " . $sub->id . "\n";
    echo "   Домен: " . $sub->domain . "\n";
    echo "   Токен (первые 10): " . substr($sub->api_token, 0, 10) . "...\n";
    echo "   Длина токена: " . strlen($sub->api_token) . " символов\n";
    echo "   Статус: " . $sub->status . "\n";
    echo "   Истекает: " . ($sub->expires_at ? $sub->expires_at->format('Y-m-d H:i:s') : 'не указано') . "\n";
    echo "   Активна: " . ($sub->isActive() ? 'Да ✅' : 'Нет ❌') . "\n";
} else {
    echo "❌ Подписка не найдена!\n";
    echo "   Нужно создать подписку через /admin/subscriptions в CRM\n";
}
```

**Выйдите из tinker:**
```php
exit
```

---

## Шаг 3: Проверка токена в crm-insales

### 3.1. Проверить текущий DEPLOY_TOKEN

```bash
cd ~/insales.siteaacess.ru/public_html
php artisan tinker
```

**В tinker выполните:**
```php
$deployToken = config('app.deploy_token') ?: env('DEPLOY_TOKEN');

if ($deployToken) {
    echo "✅ DEPLOY_TOKEN найден:\n";
    echo "   Токен (первые 10): " . substr($deployToken, 0, 10) . "...\n";
    echo "   Длина: " . strlen($deployToken) . " символов\n";
} else {
    echo "❌ DEPLOY_TOKEN не настроен!\n";
}

// Проверить другие настройки
echo "\nДругие настройки:\n";
echo "   APP_URL: " . config('app.url') . "\n";
echo "   APP_CRM_URL: " . config('app.crm_url') . "\n";
echo "   Домен: " . parse_url(config('app.url'), PHP_URL_HOST) . "\n";
```

**Выйдите из tinker:**
```php
exit
```

### 3.2. Сравнить токены

**Если токены НЕ совпадают, обновите .env:**

```bash
cd ~/insales.siteaacess.ru/public_html
nano .env
```

**Найдите строку:**
```
DEPLOY_TOKEN=старый_токен
```

**Замените на токен из подписки CRM:**
```
DEPLOY_TOKEN=новый_токен_из_подписки_64_символа
```

**Сохраните:** `Ctrl+O`, `Enter`, `Ctrl+X`

**Проверьте еще раз:**
```bash
php artisan tinker --execute="echo 'DEPLOY_TOKEN: ' . substr(config('app.deploy_token'), 0, 10) . '...' . PHP_EOL; echo 'Длина: ' . strlen(config('app.deploy_token')) . PHP_EOL;"
```

---

## Шаг 4: Очистка кеша

### 4.1. Очистить кеш в CRM

```bash
cd ~/crm.siteaccess.ru/public_html
php artisan config:clear
php artisan route:clear
php artisan cache:clear
php artisan view:clear
```

**Проверка:**
```bash
echo "✅ Кеш очищен в CRM"
```

### 4.2. Очистить кеш в crm-insales

```bash
cd ~/insales.siteaacess.ru/public_html
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

**Проверка:**
```bash
echo "✅ Кеш очищен в crm-insales"
```

---

## Шаг 5: Проверка маршрутов

### 5.1. Проверить маршруты в CRM

```bash
cd ~/crm.siteaccess.ru/public_html
php artisan route:list | grep integration
```

**Должны быть:**
```
POST   api/v1/integration/tickets
POST   api/v1/integration/messages
```

### 5.2. Проверить маршруты в crm-insales

```bash
cd ~/insales.siteaacess.ru/public_html
php artisan route:list | grep integration
```

**Должны быть:**
```
POST   api/integration/messages
POST   api/integration/status
```

---

## Шаг 6: Финальная проверка настроек

### 6.1. Проверить все настройки в CRM

```bash
cd ~/crm.siteaccess.ru/public_html
php artisan tinker --execute="
\$sub = \\App\\Models\\Subscription::where('domain', 'LIKE', '%insales%')->first();
if (\$sub) {
    echo 'CRM - Подписка:' . PHP_EOL;
    echo '  Домен: ' . \$sub->domain . PHP_EOL;
    echo '  Токен: ' . substr(\$sub->api_token, 0, 15) . '...' . PHP_EOL;
    echo '  Длина: ' . strlen(\$sub->api_token) . PHP_EOL;
    echo '  Статус: ' . \$sub->status . PHP_EOL;
    echo '  Активна: ' . (\$sub->isActive() ? 'Да' : 'Нет') . PHP_EOL;
} else {
    echo '❌ Подписка не найдена!' . PHP_EOL;
}
"
```

### 6.2. Проверить все настройки в crm-insales

```bash
cd ~/insales.siteaacess.ru/public_html
php artisan tinker --execute="
echo 'crm-insales - Настройки:' . PHP_EOL;
echo '  APP_URL: ' . config('app.url') . PHP_EOL;
echo '  APP_CRM_URL: ' . config('app.crm_url') . PHP_EOL;
echo '  Домен: ' . parse_url(config('app.url'), PHP_URL_HOST) . PHP_EOL;
\$token = config('app.deploy_token');
if (\$token) {
    echo '  DEPLOY_TOKEN: ' . substr(\$token, 0, 15) . '...' . PHP_EOL;
    echo '  Длина токена: ' . strlen(\$token) . PHP_EOL;
} else {
    echo '  ❌ DEPLOY_TOKEN не настроен!' . PHP_EOL;
}
"
```

### 6.3. Сравнить токены

**Выполните обе команды выше и сравните токены - они должны совпадать!**

---

## Шаг 7: Тестирование интеграции

### 7.1. Мониторинг логов (в отдельных терминалах)

**Терминал 1 - Логи CRM:**
```bash
cd ~/crm.siteaccess.ru/public_html
tail -f storage/logs/tickets.log
```

**Терминал 2 - Логи crm-insales:**
```bash
cd ~/insales.siteaacess.ru/public_html
tail -f storage/logs/tickets.log
```

### 7.2. Тест 1: Создать тикет в crm-insales

1. Откройте в браузере: `http://insales.siteaacess.ru/admin/support`
2. Создайте новый тикет:
   - Тема: "Тест интеграции"
   - Сообщение: "Проверка отправки тикета в CRM"
   - Прикрепите файл (изображение)
3. Отправьте тикет

**Проверка в логах crm-insales:**
```
[INFO] Ticket sent to CRM
[INFO] Ticket created
```

**Проверка в логах CRM:**
```
[INFO] Integration request: token verified
[INFO] Ticket created successfully
[INFO] Attachment downloaded and saved
```

**Проверка в CRM:**
1. Откройте: `https://crm.siteaccess.ru/admin/support/tickets`
2. Должен появиться новый тикет "Тест интеграции"
3. Файл должен быть скачан и доступен

### 7.3. Тест 2: Отправить ответ из CRM

1. Откройте тикет в CRM: `https://crm.siteaccess.ru/admin/support/tickets/{id}`
2. Напишите ответ: "Ответ от CRM - тест интеграции"
3. Прикрепите файл (изображение)
4. Отправьте

**Проверка в логах CRM:**
```
[INFO] Message sent to TMA
```

**Проверка в логах crm-insales:**
```
[INFO] CRM integration request: token verified
[INFO] Message received
```

**Проверка в crm-insales:**
1. Откройте: `http://insales.siteaacess.ru/admin/support`
2. Откройте тикет
3. Должно появиться сообщение от CRM с файлом

---

## Шаг 8: Проверка ошибок

### 8.1. Если тикет не отправляется из crm-insales

**Проверьте логи:**
```bash
cd ~/insales.siteaacess.ru/public_html
tail -n 50 storage/logs/tickets.log | grep -i error
```

**Возможные ошибки:**
- `API Token not configured` → Проверьте DEPLOY_TOKEN в .env
- `Failed to send ticket to CRM` → Проверьте токен и URL CRM
- `status: 401` → Токены не совпадают
- `status: 403` → Подписка неактивна или домен не совпадает

### 8.2. Если сообщение не отправляется из CRM

**Проверьте логи:**
```bash
cd ~/crm.siteaccess.ru/public_html
tail -n 50 storage/logs/tickets.log | grep -i error
```

**Возможные ошибки:**
- `API token not found for ticket` → Подписка не найдена по домену
- `Failed to send message to TMA` → Проверьте external_url в тикете

---

## Команды для быстрого выполнения (копировать по порядку)

```bash
# 1. Обновление проектов
cd ~/crm.siteaccess.ru/public_html && git pull origin main
cd ~/insales.siteaacess.ru/public_html && git pull origin main

# 2. Проверка подписки в CRM
cd ~/crm.siteaccess.ru/public_html
php artisan tinker --execute="\$sub = \\App\\Models\\Subscription::where('domain', 'LIKE', '%insales%')->first(); if (\$sub) { echo 'Токен: ' . substr(\$sub->api_token, 0, 20) . '...\nДлина: ' . strlen(\$sub->api_token) . '\nСтатус: ' . \$sub->status . '\n'; } else { echo 'Подписка не найдена!\n'; }"

# 3. Проверка токена в crm-insales
cd ~/insales.siteaacess.ru/public_html
php artisan tinker --execute="\$token = config('app.deploy_token'); if (\$token) { echo 'Токен: ' . substr(\$token, 0, 20) . '...\nДлина: ' . strlen(\$token) . '\n'; } else { echo 'DEPLOY_TOKEN не настроен!\n'; }"

# 4. Очистка кеша
cd ~/crm.siteaccess.ru/public_html && php artisan config:clear && php artisan route:clear && php artisan cache:clear
cd ~/insales.siteaacess.ru/public_html && php artisan config:clear && php artisan cache:clear

# 5. Проверка маршрутов
cd ~/crm.siteaccess.ru/public_html && php artisan route:list | grep integration
cd ~/insales.siteaacess.ru/public_html && php artisan route:list | grep integration
```

---

## Итоговый чеклист

После выполнения всех шагов проверьте:

- [ ] Оба проекта обновлены через git
- [ ] Подписка создана в CRM для домена `insales.siteaacess.ru`
- [ ] Токен подписки скопирован в `.env` crm-insales как `DEPLOY_TOKEN`
- [ ] Токены совпадают (64 символа)
- [ ] Кеш очищен на обоих серверах
- [ ] Маршруты проверены
- [ ] Тест 1: Тикет создан в crm-insales → появился в CRM с файлом
- [ ] Тест 2: Ответ отправлен из CRM → появился в crm-insales с файлом
- [ ] Логи не показывают ошибок
