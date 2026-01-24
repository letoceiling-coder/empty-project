# Создание символической ссылки storage в TMA

## Проблема

В TMA нет символической ссылки `public/storage` → `storage/app/public`, поэтому файлы недоступны через веб:
- Файлы есть: `storage/app/public/support/attachments/SEhJOl980JEMaie7GOmVBvfdnj9Gm73rEK3LsEpL.png`
- Запрос идет: `https://insales.siteaacess.ru/storage/support/attachments/...`
- Но `/storage` не существует в `public/`

## Решение

### На сервере TMA выполните:

```bash
cd ~/insales.siteaacess.ru/public_html
php artisan storage:link
```

Если команда не работает, создайте ссылку вручную:

```bash
cd ~/insales.siteaacess.ru/public_html
ln -s ../storage/app/public public/storage
```

Или с абсолютным путем:
```bash
cd ~/insales.siteaacess.ru/public_html
ln -s /home/dsc23ytp/insales.siteaacess.ru/public_html/storage/app/public public/storage
```

## Проверка

После создания ссылки:

```bash
# Проверьте наличие ссылки
ls -la public/storage

# Должно показать:
# lrwxrwxrwx ... storage -> ../storage/app/public

# Или проверьте путь:
readlink public/storage
# Должно показать: ../storage/app/public
```

## Тестирование

Проверьте доступность файла через веб:

```bash
curl -I http://insales.siteaacess.ru/storage/support/attachments/SEhJOl980JEMaie7GOmVBvfdnj9Gm73rEK3LsEpL.png
```

Должен вернуть HTTP 200.

Или откройте в браузере:
```
http://insales.siteaacess.ru/storage/support/attachments/SEhJOl980JEMaie7GOmVBvfdnj9Gm73rEK3LsEpL.png
```

## Если проблема сохраняется

### 1. Проверьте права доступа

```bash
chmod -R 755 storage/app/public
chown -R dsc23ytp:www-data storage/app/public  # или ваш пользователь:группа
```

### 2. Проверьте конфигурацию веб-сервера

Убедитесь, что символические ссылки разрешены в Apache/Nginx.

### 3. Проверьте .htaccess (для Apache)

В `public/.htaccess` должна быть строка:
```apache
Options +FollowSymLinks
```

### 4. Альтернатива: Настроить маршрут для storage

Если символическая ссылка не работает, можно создать маршрут для проксирования:

```php
// routes/web.php
Route::get('/storage/{path}', function ($path) {
    $filePath = storage_path('app/public/' . $path);
    if (file_exists($filePath)) {
        return response()->file($filePath);
    }
    abort(404);
})->where('path', '.*');
```

Но лучше использовать символическую ссылку - это стандартный способ Laravel.
