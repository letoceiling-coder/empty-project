# Команды для исправления токена и проверки интеграции

## Проблема: Токены не совпадают

**CRM токен:** `csvw2W3rBZ...` (64 символа)
**crm-insales токен:** `4dc714198d...` (64 символа)

Нужно обновить DEPLOY_TOKEN в crm-insales на токен из подписки CRM.

---

## Шаг 1: Получить полный токен из CRM

```bash
cd ~/crm.siteacces.ru/public_html
php artisan tinker --execute="
\$sub = \\App\\Models\\Subscription::where('domain', 'insales.siteaacess.ru')->first();
if (\$sub) {
    echo \$sub->api_token . PHP_EOL;
} else {
    echo 'Подписка не найдена!' . PHP_EOL;
}
"
```

**Скопируйте весь токен (64 символа) который выведется!**

---

## Шаг 2: Обновить DEPLOY_TOKEN в crm-insales

```bash
cd ~/insales.siteaacess.ru/public_html
nano .env
```

**Найдите строку:**
```
DEPLOY_TOKEN=4dc714198d297556aa76904a976abbff1ab3707f4d4533eecbc3c037a62dae07
```

**Замените на токен из подписки CRM (который вы скопировали в шаге 1):**
```
DEPLOY_TOKEN=csvw2W3rBZ...полный_токен_64_символа
```

**Сохраните:** `Ctrl+O`, `Enter`, `Ctrl+X`

---

## Шаг 3: Проверить что токен обновился

```bash
cd ~/insales.siteaacess.ru/public_html
php artisan config:clear
php artisan tinker --execute="
\$token = config('app.deploy_token');
if (\$token) {
    echo 'DEPLOY_TOKEN: ' . substr(\$token, 0, 10) . '...' . PHP_EOL;
    echo 'Длина: ' . strlen(\$token) . ' символов' . PHP_EOL;
    echo 'Первые 10 символов должны быть: csvw2W3rBZ' . PHP_EOL;
} else {
    echo 'DEPLOY_TOKEN не настроен!' . PHP_EOL;
}
"
```

**Проверьте что первые 10 символов совпадают с токеном из CRM: `csvw2W3rBZ`**

---

## Шаг 4: Очистить кеш на обоих серверах

### 4.1. Очистить кеш в CRM

```bash
cd ~/crm.siteacces.ru/public_html
php artisan config:clear
php artisan route:clear
php artisan cache:clear
php artisan view:clear
echo "✅ Кеш очищен в CRM"
```

### 4.2. Очистить кеш в crm-insales

```bash
cd ~/insales.siteaacess.ru/public_html
php artisan config:clear
php artisan cache:clear
php artisan view:clear
echo "✅ Кеш очищен в crm-insales"
```

---

## Шаг 5: Финальная проверка токенов

### 5.1. Проверить токен в CRM

```bash
cd ~/crm.siteacces.ru/public_html
php artisan tinker --execute="
\$sub = \\App\\Models\\Subscription::where('domain', 'insales.siteaacess.ru')->first();
if (\$sub) {
    echo 'CRM - Токен подписки:' . PHP_EOL;
    echo '  Первые 15: ' . substr(\$sub->api_token, 0, 15) . '...' . PHP_EOL;
    echo '  Длина: ' . strlen(\$sub->api_token) . PHP_EOL;
}
"
```

### 5.2. Проверить токен в crm-insales

```bash
cd ~/insales.siteaacess.ru/public_html
php artisan tinker --execute="
\$token = config('app.deploy_token');
if (\$token) {
    echo 'crm-insales - DEPLOY_TOKEN:' . PHP_EOL;
    echo '  Первые 15: ' . substr(\$token, 0, 15) . '...' . PHP_EOL;
    echo '  Длина: ' . strlen(\$token) . PHP_EOL;
}
"
```

**✅ Токены должны совпадать! Первые 15 символов должны быть одинаковыми.**

---

## Шаг 6: Проверка маршрутов

### 6.1. Проверить маршруты в CRM

```bash
cd ~/crm.siteacces.ru/public_html
php artisan route:list | grep integration
```

**Должны быть:**
```
POST   api/v1/integration/tickets
POST   api/v1/integration/messages
```

### 6.2. Проверить маршруты в crm-insales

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

## Шаг 7: Тестирование интеграции

### 7.1. Мониторинг логов (в отдельных терминалах)

**Терминал 1 - Логи CRM:**
```bash
cd ~/crm.siteacces.ru/public_html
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
   - Тема: "Тест интеграции после исправления токена"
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
2. Должен появиться новый тикет "Тест интеграции после исправления токена"
3. Файл должен быть скачан и доступен

### 7.3. Тест 2: Отправить ответ из CRM

1. Откройте тикет в CRM: `https://crm.siteaccess.ru/admin/support/tickets/{id}`
2. Напишите ответ: "Ответ от CRM - токен исправлен"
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

## Шаг 8: Если есть ошибки

### 8.1. Ошибка "Неверный API токен" (401)

**Проверьте:**
```bash
# В CRM
cd ~/crm.siteacces.ru/public_html
php artisan tinker --execute="\$sub = \\App\\Models\\Subscription::where('domain', 'insales.siteaacess.ru')->first(); echo substr(\$sub->api_token, 0, 20);"

# В crm-insales
cd ~/insales.siteaacess.ru/public_html
php artisan tinker --execute="echo substr(config('app.deploy_token'), 0, 20);"
```

**Токены должны совпадать!**

### 8.2. Ошибка "Подписка неактивна" (403)

**Проверьте статус подписки:**
```bash
cd ~/crm.siteacces.ru/public_html
php artisan tinker --execute="
\$sub = \\App\\Models\\Subscription::where('domain', 'insales.siteaacess.ru')->first();
echo 'Статус: ' . \$sub->status . PHP_EOL;
echo 'Активна: ' . (\$sub->isActive() ? 'Да' : 'Нет') . PHP_EOL;
echo 'Истекает: ' . (\$sub->expires_at ? \$sub->expires_at->format('Y-m-d H:i:s') : 'не указано') . PHP_EOL;
"
```

**Если неактивна - активируйте через `/admin/subscriptions` в CRM**

### 8.3. Ошибка "Домен не соответствует" (403)

**Проверьте домены:**
```bash
# В CRM
cd ~/crm.siteacces.ru/public_html
php artisan tinker --execute="\$sub = \\App\\Models\\Subscription::where('domain', 'insales.siteaacess.ru')->first(); echo 'Домен в подписке: ' . \$sub->domain . PHP_EOL;"

# В crm-insales
cd ~/insales.siteaacess.ru/public_html
php artisan tinker --execute="echo 'APP_URL: ' . config('app.url') . PHP_EOL; echo 'Домен: ' . parse_url(config('app.url'), PHP_URL_HOST) . PHP_EOL;"
```

**Домены должны совпадать: `insales.siteaacess.ru`**

---

## Итоговый чеклист

- [ ] Токен из подписки CRM скопирован
- [ ] DEPLOY_TOKEN обновлен в .env crm-insales
- [ ] Токены совпадают (первые 15 символов одинаковые)
- [ ] Кеш очищен на обоих серверах
- [ ] Маршруты проверены
- [ ] Тест 1: Тикет создан в crm-insales → появился в CRM с файлом
- [ ] Тест 2: Ответ отправлен из CRM → появился в crm-insales с файлом
- [ ] Логи не показывают ошибок
