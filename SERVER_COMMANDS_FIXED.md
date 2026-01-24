# Команды для проверки интеграции на сервере (ИСПРАВЛЕНО)

## Важно: Пути к проектам

Сначала нужно найти правильные пути к проектам:

```bash
# Найти путь к CRM
find ~ -name "IntegrationService.php" -path "*/CRM/*" 2>/dev/null | head -1

# Или проверить стандартные пути
ls -la ~/crm.siteaccess.ru/public_html 2>/dev/null
ls -la ~/crm.siteaccess.ru 2>/dev/null
ls -la ~/CRM/public_html 2>/dev/null
ls -la ~/CRM 2>/dev/null
```

---

## Шаг 1: Обновление проектов

### 1.1. Обновить CRM проект

**Сначала найдите правильный путь к CRM:**
```bash
# Попробуйте найти CRM проект
ls -la ~ | grep -i crm
# Или
find ~ -type d -name "*crm*" 2>/dev/null | head -5
```

**После того как найдете путь, например: `~/CRM/public_html` или `~/crm/public_html`:**

```bash
# Замените ПУТЬ_К_CRM на найденный путь
cd ~/ПУТЬ_К_CRM/public_html
# Или если нет public_html:
cd ~/ПУТЬ_К_CRM

git status
git pull origin main
```

**Проверка:**
```bash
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
ls -la app/Services/Integration/IntegrationService.php
```

---

## Шаг 2: Проверка подписки в CRM

**⚠️ ВАЖНО: Эти команды выполняются ТОЛЬКО в CRM проекте, не в crm-insales!**

### 2.1. Найти правильный путь к CRM и проверить подписку

```bash
# Найдите путь к CRM (выберите правильный из результатов)
ls -la ~/CRM/public_html 2>/dev/null || ls -la ~/crm/public_html 2>/dev/null || ls -la ~/crm.siteaccess.ru 2>/dev/null

# После того как найдете путь, перейдите в него
cd ~/НАЙДЕННЫЙ_ПУТЬ/public_html
# Или если нет public_html:
cd ~/НАЙДЕННЫЙ_ПУТЬ

# Теперь проверьте подписку
php artisan tinker
```

**В tinker выполните:**
```php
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
exit
```

**Альтернатива - одной командой (если знаете путь к CRM):**
```bash
cd ~/ПУТЬ_К_CRM/public_html
php artisan tinker --execute="
\$sub = \\App\\Models\\Subscription::where('domain', 'LIKE', '%insales%')->first();
if (\$sub) {
    echo '✅ Подписка найдена:' . PHP_EOL;
    echo '   ID: ' . \$sub->id . PHP_EOL;
    echo '   Домен: ' . \$sub->domain . PHP_EOL;
    echo '   Токен (первые 10): ' . substr(\$sub->api_token, 0, 10) . '...' . PHP_EOL;
    echo '   Длина токена: ' . strlen(\$sub->api_token) . ' символов' . PHP_EOL;
    echo '   Статус: ' . \$sub->status . PHP_EOL;
    echo '   Активна: ' . (\$sub->isActive() ? 'Да ✅' : 'Нет ❌') . PHP_EOL;
} else {
    echo '❌ Подписка не найдена!' . PHP_EOL;
}
"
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

echo "\nДругие настройки:\n";
echo "   APP_URL: " . config('app.url') . "\n";
echo "   APP_CRM_URL: " . config('app.crm_url') . "\n";
echo "   Домен: " . parse_url(config('app.url'), PHP_URL_HOST) . "\n";

exit
```

**Альтернатива - одной командой:**
```bash
cd ~/insales.siteaacess.ru/public_html
php artisan tinker --execute="
\$token = config('app.deploy_token') ?: env('DEPLOY_TOKEN');
if (\$token) {
    echo '✅ DEPLOY_TOKEN найден:' . PHP_EOL;
    echo '   Токен (первые 10): ' . substr(\$token, 0, 10) . '...' . PHP_EOL;
    echo '   Длина: ' . strlen(\$token) . ' символов' . PHP_EOL;
} else {
    echo '❌ DEPLOY_TOKEN не настроен!' . PHP_EOL;
}
echo PHP_EOL . 'Другие настройки:' . PHP_EOL;
echo '   APP_URL: ' . config('app.url') . PHP_EOL;
echo '   APP_CRM_URL: ' . config('app.crm_url') . PHP_EOL;
echo '   Домен: ' . parse_url(config('app.url'), PHP_URL_HOST) . PHP_EOL;
"
```

### 3.2. Сравнить токены

**Выполните команды из шага 2 (CRM) и шага 3 (crm-insales) и сравните токены - они должны совпадать!**

**Если токены НЕ совпадают, обновите .env в crm-insales:**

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
cd ~/ПУТЬ_К_CRM/public_html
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

## Шаг 5: Проверка маршрутов

### 5.1. Проверить маршруты в CRM

```bash
cd ~/ПУТЬ_К_CRM/public_html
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
cd ~/ПУТЬ_К_CRM/public_html
php artisan tinker --execute="
\$sub = \\App\\Models\\Subscription::where('domain', 'LIKE', '%insales%')->first();
if (\$sub) {
    echo 'CRM - Подписка:' . PHP_EOL;
    echo '  Домен: ' . \$sub->domain . PHP_EOL;
    echo '  Токен: ' . substr(\$sub->api_token, 0, 15) . '...' . PHP_EOL;
    echo '  Длина: ' . strlen(\$sub->api_token) . PHP_EOL;
    echo '  Статус: ' . \$sub->status . PHP_EOL;
    echo '  Активна: ' . (\$sub->isActive() ? 'Да ✅' : 'Нет ❌') . PHP_EOL;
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

## Быстрый скрипт для поиска CRM проекта

Создайте временный скрипт для поиска:

```bash
cat > /tmp/find_crm.sh << 'EOF'
#!/bin/bash
echo "Поиск CRM проекта..."
echo ""

# Проверяем стандартные пути
paths=(
    "$HOME/crm.siteaccess.ru/public_html"
    "$HOME/crm.siteaccess.ru"
    "$HOME/CRM/public_html"
    "$HOME/CRM"
    "$HOME/crm/public_html"
    "$HOME/crm"
)

for path in "${paths[@]}"; do
    if [ -d "$path" ] && [ -f "$path/app/Services/Integration/IntegrationService.php" ]; then
        echo "✅ Найден CRM проект: $path"
        echo "   Проверка файла:"
        ls -la "$path/app/Services/Integration/IntegrationService.php"
        echo ""
        echo "Используйте этот путь для команд:"
        echo "cd $path"
        exit 0
    fi
done

echo "❌ CRM проект не найден в стандартных местах"
echo "Попробуйте найти вручную:"
echo "find ~ -name 'IntegrationService.php' -path '*/CRM/*' 2>/dev/null"
EOF

chmod +x /tmp/find_crm.sh
/tmp/find_crm.sh
```

---

## Команды для быстрого выполнения (после нахождения пути к CRM)

**Замените `~/ПУТЬ_К_CRM` на найденный путь:**

```bash
# 1. Обновление проектов
cd ~/ПУТЬ_К_CRM/public_html && git pull origin main
cd ~/insales.siteaacess.ru/public_html && git pull origin main

# 2. Проверка подписки в CRM
cd ~/ПУТЬ_К_CRM/public_html
php artisan tinker --execute="\$sub = \\App\\Models\\Subscription::where('domain', 'LIKE', '%insales%')->first(); if (\$sub) { echo 'Токен: ' . substr(\$sub->api_token, 0, 20) . '...\nДлина: ' . strlen(\$sub->api_token) . '\nСтатус: ' . \$sub->status . '\n'; } else { echo 'Подписка не найдена!\n'; }"

# 3. Проверка токена в crm-insales
cd ~/insales.siteaacess.ru/public_html
php artisan tinker --execute="\$token = config('app.deploy_token'); if (\$token) { echo 'Токен: ' . substr(\$token, 0, 20) . '...\nДлина: ' . strlen(\$token) . '\n'; } else { echo 'DEPLOY_TOKEN не настроен!\n'; }"

# 4. Очистка кеша
cd ~/ПУТЬ_К_CRM/public_html && php artisan config:clear && php artisan route:clear && php artisan cache:clear
cd ~/insales.siteaacess.ru/public_html && php artisan config:clear && php artisan cache:clear

# 5. Проверка маршрутов
cd ~/ПУТЬ_К_CRM/public_html && php artisan route:list | grep integration
cd ~/insales.siteaacess.ru/public_html && php artisan route:list | grep integration
```

---

## Итоговый чеклист

- [ ] Найден правильный путь к CRM проекту
- [ ] Оба проекта обновлены через git
- [ ] Подписка найдена в CRM для домена `insales.siteaacess.ru`
- [ ] Токен подписки скопирован в `.env` crm-insales как `DEPLOY_TOKEN`
- [ ] Токены совпадают (64 символа)
- [ ] Кеш очищен на обоих серверах
- [ ] Маршруты проверены
- [ ] Тест 1: Тикет создан в crm-insales → появился в CRM с файлом
- [ ] Тест 2: Ответ отправлен из CRM → появился в crm-insales с файлом
