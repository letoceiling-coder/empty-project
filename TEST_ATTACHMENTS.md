# Тестирование вложений после создания символической ссылки

## ✅ Что сделано

Символическая ссылка создана в TMA:
```
public/storage → storage/app/public
```

## Проверка

### 1. Проверьте доступность файла через веб

На сервере TMA:
```bash
curl -I http://insales.siteaacess.ru/storage/support/attachments/SEhJOl980JEMaie7GOmVBvfdnj9Gm73rEK3LsEpL.png
```

Должен вернуть HTTP 200.

### 2. Обновите код CRM (если еще не обновлен)

На сервере CRM:
```bash
cd ~/crm.siteacces.ru/public_html
git pull origin main
php artisan route:clear
php artisan config:clear
```

### 3. Создайте новый тестовый тикет

1. Откройте TMA: http://insales.siteaacess.ru/admin/support
2. Создайте тикет с вложением (изображение)
3. Отправьте тикет

### 4. Проверьте логи CRM

```bash
cd ~/crm.siteacces.ru/public_html
tail -n 50 storage/logs/laravel.log | grep -i "attachment"
```

Должно быть:
```
Attachment downloaded and saved
```

Или если HTTPS не работает:
```
HTTPS connection failed, trying HTTP
Attachment downloaded and saved
```

### 5. Проверьте сохраненные файлы в CRM

```bash
ls -la storage/app/public/support/attachments/
```

Должны быть файлы, скачанные с TMA.

### 6. Откройте тикет в CRM

Откройте: https://crm.siteaccess.ru/admin/tickets/{ticket_id}

Вложение должно загружаться без ошибок!

## Ожидаемый результат

После всех проверок:
- ✅ Файлы доступны через веб в TMA
- ✅ CRM скачивает вложения с TMA
- ✅ Вложения сохраняются в CRM storage
- ✅ Вложения отображаются в тикете CRM

## Если проблема сохраняется

### Проверка 1: Доступность файла в TMA

```bash
# На сервере TMA
curl -I http://insales.siteaacess.ru/storage/support/attachments/SEhJOl980JEMaie7GOmVBvfdnj9Gm73rEK3LsEpL.png
```

Если возвращает 404:
- Проверьте, что файл существует: `ls -la storage/app/public/support/attachments/`
- Проверьте права доступа: `chmod -R 755 storage/app/public`
- Проверьте символическую ссылку: `ls -la public/storage`

### Проверка 2: Скачивание в CRM

Проверьте логи CRM на наличие ошибок:
```bash
tail -n 100 storage/logs/laravel.log | grep -i "error\|attachment"
```

### Проверка 3: Права доступа в CRM

```bash
# На сервере CRM
chmod -R 755 storage/app/public
chown -R dsc23ytp:www-data storage/app/public
```

## Готово!

После создания символической ссылки и обновления кода CRM все должно работать. Создайте новый тестовый тикет и проверьте результат!
