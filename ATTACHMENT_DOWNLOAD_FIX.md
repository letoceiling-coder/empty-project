# Исправление скачивания вложений

## Проблема

При скачивании вложений с TMA получаем ошибку:
```
cURL error 7: Failed to connect to insales.siteaacess.ru port 443
```

Это означает, что TMA не доступен по HTTPS (порт 443 не отвечает).

## Решение

Добавлен fallback на HTTP:
1. Сначала пробуем HTTPS (если URL был HTTP)
2. Если HTTPS не работает - пробуем HTTP
3. Если оба не работают - сохраняем оригинальный URL

## Обновление на сервере

```bash
cd ~/crm.siteacces.ru/public_html
git pull origin main
php artisan route:clear
php artisan config:clear
```

## Проверка

После обновления создайте новый тикет с вложением и проверьте логи:

```bash
tail -n 50 storage/logs/laravel.log | grep -i "attachment"
```

Должно быть:
```
Attachment downloaded and saved
```

Или если HTTPS не работает:
```
HTTPS failed, trying HTTP
Attachment downloaded and saved
```

## Проверка сохраненных файлов

```bash
ls -la storage/app/public/support/attachments/
```

Файлы должны быть там.

## Если проблема сохраняется

Проверьте доступность TMA:

```bash
# Проверка HTTPS
curl -I https://insales.siteaacess.ru/storage/support/attachments/test.png

# Проверка HTTP
curl -I http://insales.siteaacess.ru/storage/support/attachments/test.png
```

Если оба не работают, проверьте:
1. Доступен ли TMA вообще
2. Правильно ли настроен storage link в TMA
3. Есть ли файл по указанному пути
