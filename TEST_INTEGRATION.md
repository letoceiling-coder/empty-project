# Тестирование интеграции - Финальные команды

## ✅ Токены совпадают!
- CRM: `csvw2W3rBZLdaER...`
- TMA: `csvw2W3rBZLdaER...`
- Кеш очищен на обоих серверах

---

## Шаг 1: Мониторинг логов (в отдельных терминалах)

### Терминал 1 - Логи CRM:
```bash
cd ~/crm.siteacces.ru/public_html
tail -f storage/logs/tickets.log
```

### Терминал 2 - Логи crm-insales:
```bash
cd ~/insales.siteaacess.ru/public_html
tail -f storage/logs/tickets.log
```

**Оставьте эти терминалы открытыми для мониторинга!**

---

## Шаг 2: Тест 1 - Отправка тикета из crm-insales в CRM

### 2.1. Создать тикет в crm-insales

1. Откройте в браузере: `http://insales.siteaacess.ru/admin/support`
2. Создайте новый тикет:
   - **Тема:** "Тест интеграции - токен исправлен"
   - **Сообщение:** "Проверка отправки тикета в CRM после исправления токена"
   - **Прикрепите файл** (изображение, например .jpg или .png)
3. Нажмите "Отправить"

### 2.2. Проверка в логах crm-insales

**В терминале с логами crm-insales должны появиться:**
```
[INFO] Ticket created
[INFO] Message created
[INFO] Ticket sent to CRM
```

**Если есть ошибки:**
```
[ERROR] Failed to send ticket to CRM
[ERROR] API Token not configured
```

### 2.3. Проверка в логах CRM

**В терминале с логами CRM должны появиться:**
```
[INFO] Integration request: token verified
[INFO] Ticket created successfully
[INFO] Attachment downloaded and saved
```

**Если есть ошибки:**
```
[WARNING] Integration request: invalid token
[WARNING] Integration request: domain mismatch
[WARNING] Integration request: inactive subscription
```

### 2.4. Проверка в CRM (браузер)

1. Откройте: `https://crm.siteaccess.ru/admin/support/tickets`
2. Должен появиться новый тикет **"Тест интеграции - токен исправлен"**
3. Откройте тикет
4. Проверьте:
   - ✅ Сообщение отображается
   - ✅ Файл скачан и доступен для просмотра/скачивания

---

## Шаг 3: Тест 2 - Отправка ответа из CRM в crm-insales

### 3.1. Отправить ответ из CRM

1. Откройте тикет в CRM: `https://crm.siteaccess.ru/admin/support/tickets/{id}`
   (ID тикета из предыдущего шага)
2. В поле ответа напишите: **"Ответ от CRM - интеграция работает!"**
3. **Прикрепите файл** (изображение, например .jpg или .png)
4. Нажмите "Отправить"

### 3.2. Проверка в логах CRM

**В терминале с логами CRM должны появиться:**
```
[INFO] Message sent to TMA
```

**Если есть ошибки:**
```
[ERROR] Failed to send message to TMA
[ERROR] API token not found for ticket
```

### 3.3. Проверка в логах crm-insales

**В терминале с логами crm-insales должны появиться:**
```
[INFO] CRM integration request: token verified
[INFO] Message received
```

**Если есть ошибки:**
```
[WARNING] CRM integration request: missing token
[WARNING] CRM integration request: invalid token
```

### 3.4. Проверка в crm-insales (браузер)

1. Откройте: `http://insales.siteaacess.ru/admin/support`
2. Откройте тикет **"Тест интеграции - токен исправлен"**
3. Проверьте:
   - ✅ Появилось новое сообщение от CRM
   - ✅ Файл прикреплен и доступен для просмотра/скачивания

---

## Шаг 4: Проверка ошибок (если что-то не работает)

### 4.1. Если тикет не отправляется из crm-insales

**Проверьте логи:**
```bash
cd ~/insales.siteaacess.ru/public_html
tail -n 100 storage/logs/tickets.log | grep -i error
```

**Возможные ошибки и решения:**

1. **`API Token not configured`**
   ```bash
   # Проверьте токен
   php artisan tinker --execute="echo config('app.deploy_token') ? 'OK' : 'NOT SET';"
   ```

2. **`Failed to send ticket to CRM` + `status: 401`**
   - Токены не совпадают - проверьте еще раз
   ```bash
   # CRM
   cd ~/crm.siteacces.ru/public_html
   php artisan tinker --execute="\$sub = \\App\\Models\\Subscription::where('domain', 'insales.siteaacess.ru')->first(); echo substr(\$sub->api_token, 0, 20);"
   
   # crm-insales
   cd ~/insales.siteaacess.ru/public_html
   php artisan tinker --execute="echo substr(config('app.deploy_token'), 0, 20);"
   ```

3. **`status: 403` + `Подписка неактивна`**
   ```bash
   cd ~/crm.siteacces.ru/public_html
   php artisan tinker --execute="
   \$sub = \\App\\Models\\Subscription::where('domain', 'insales.siteaacess.ru')->first();
   echo 'Статус: ' . \$sub->status . PHP_EOL;
   echo 'Активна: ' . (\$sub->isActive() ? 'Да' : 'Нет') . PHP_EOL;
   echo 'Истекает: ' . (\$sub->expires_at ? \$sub->expires_at->format('Y-m-d H:i:s') : 'не указано') . PHP_EOL;
   "
   ```
   - Если неактивна - активируйте через `/admin/subscriptions` в CRM

4. **`status: 403` + `Домен не соответствует`**
   ```bash
   # Проверьте домены
   cd ~/insales.siteaacess.ru/public_html
   php artisan tinker --execute="echo 'APP_URL: ' . config('app.url') . PHP_EOL; echo 'Домен: ' . parse_url(config('app.url'), PHP_URL_HOST) . PHP_EOL;"
   ```
   - Домен должен быть: `insales.siteaacess.ru`

### 4.2. Если сообщение не отправляется из CRM

**Проверьте логи:**
```bash
cd ~/crm.siteacces.ru/public_html
tail -n 100 storage/logs/tickets.log | grep -i error
```

**Возможные ошибки и решения:**

1. **`API token not found for ticket`**
   - Подписка не найдена по домену из `ticket.external_url`
   ```bash
   cd ~/crm.siteacces.ru/public_html
   php artisan tinker --execute="
   \$ticket = \\App\\Models\\Ticket::latest()->first();
   echo 'External URL: ' . \$ticket->external_url . PHP_EOL;
   \$domain = parse_url(\$ticket->external_url, PHP_URL_HOST);
   echo 'Домен из URL: ' . \$domain . PHP_EOL;
   \$sub = \\App\\Models\\Subscription::where('domain', \$domain)->first();
   echo 'Подписка найдена: ' . (\$sub ? 'Да' : 'Нет') . PHP_EOL;
   "
   ```

2. **`Failed to send message to TMA` + `status: 401`**
   - Токен не совпадает - проверьте еще раз
   - Убедитесь что подписка активна

---

## Шаг 5: Проверка маршрутов (если нужно)

### 5.1. Проверить маршруты в CRM

```bash
cd ~/crm.siteacces.ru/public_html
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

## Итоговый чеклист успешной интеграции

- [x] Токены совпадают
- [x] Кеш очищен
- [ ] **Тест 1:** Тикет создан в crm-insales → появился в CRM с файлом
- [ ] **Тест 2:** Ответ отправлен из CRM → появился в crm-insales с файлом
- [ ] Логи не показывают ошибок
- [ ] Файлы скачиваются и отображаются в обоих системах

---

## Команды для быстрой проверки статуса

```bash
# Проверить токены совпадают
echo "=== Проверка токенов ==="
cd ~/crm.siteacces.ru/public_html
echo -n "CRM: "
php artisan tinker --execute="\$sub = \\App\\Models\\Subscription::where('domain', 'insales.siteaacess.ru')->first(); echo substr(\$sub->api_token, 0, 15) . '...' . PHP_EOL;"

cd ~/insales.siteaacess.ru/public_html
echo -n "TMA: "
php artisan tinker --execute="echo substr(config('app.deploy_token'), 0, 15) . '...' . PHP_EOL;"

# Проверить статус подписки
echo ""
echo "=== Статус подписки ==="
cd ~/crm.siteacces.ru/public_html
php artisan tinker --execute="
\$sub = \\App\\Models\\Subscription::where('domain', 'insales.siteaacess.ru')->first();
echo 'Статус: ' . \$sub->status . PHP_EOL;
echo 'Активна: ' . (\$sub->isActive() ? 'Да ✅' : 'Нет ❌') . PHP_EOL;
"
```

---

## Готово к тестированию! 🚀

Теперь выполните **Шаг 2** и **Шаг 3** для проверки работы интеграции.
