# Исправление проблемы с символической ссылкой storage

## Проблема

В TMA нет символической ссылки `public/storage` → `storage/app/public`, поэтому файлы недоступны через веб:
- Файлы есть: `storage/app/public/support/attachments/SEhJOl980JEMaie7GOmVBvfdnj9Gm73rEK3LsEpL.png`
- Запрос идет: `https://insales.siteaacess.ru/storage/support/attachments/...`
- Но `/storage` не существует в `public/`

## Решение

### Вариант 1: Создать символическую ссылку (рекомендуется)

На сервере TMA выполните:

```bash
cd ~/insales.siteaacess.ru/public_html
php artisan storage:link
```

Это создаст символическую ссылку `public/storage` → `storage/app/public`.

### Вариант 2: Создать вручную

Если `php artisan storage:link` не работает:

```bash
cd ~/insales.siteaacess.ru/public_html
ln -s ../storage/app/public public/storage
```

Или с абсолютным путем:
```bash
cd ~/insales.siteaacess.ru/public_html
ln -s /home/dsc23ytp/insales.siteaacess.ru/public_html/storage/app/public public/storage
```

### Вариант 3: Проверить права доступа

Убедитесь, что веб-сервер может читать файлы:

```bash
chmod -R 755 storage/app/public
chown -R dsc23ytp:www-data storage/app/public  # или ваш пользователь:группа
```

## Проверка

После создания ссылки:

```bash
ls -la public/storage
```

Должно показать:
```
lrwxrwxrwx ... storage -> ../storage/app/public
```

Или:
```bash
readlink public/storage
```

Должно показать путь к `storage/app/public`.

## Тестирование

Проверьте доступность файла:

```bash
curl -I http://insales.siteaacess.ru/storage/support/attachments/SEhJOl980JEMaie7GOmVBvfdnj9Gm73rEK3LsEpL.png
```

Должен вернуть HTTP 200.

## Если проблема сохраняется

Проверьте конфигурацию веб-сервера (Apache/Nginx):
- Убедитесь, что символические ссылки разрешены
- Проверьте, что `public/storage` доступен через веб
