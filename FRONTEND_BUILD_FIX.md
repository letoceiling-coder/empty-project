# Исправление проблемы с загрузкой файлов сборки

## Проблема

При переходе на страницу `/admin/support` появляются ошибки 404:
- `sweetalert2.esm.all-BQxta0Da.js` - 404 (Not Found)
- `Support-EQo4-znw.js` - Failed to fetch dynamically imported module

## Что было исправлено

1. ✅ **Пересобран проект** - выполнен `npm run build` для генерации актуальных файлов
2. ✅ **Удален дублирующийся маршрут** - убран дубликат маршрута `/build/assets/{path}` в `routes/web.php`
3. ✅ **Очищен кэш Laravel** - выполнены команды:
   - `php artisan config:clear`
   - `php artisan route:clear`
4. ✅ **Обновлен `.htaccess`** - добавлено правило для прямой отдачи статических файлов из `/build/assets/`
5. ✅ **Обновлена конфигурация Vite** - добавлены настройки для правильной генерации путей в production

## Решение проблемы

### Шаг 1: ОЧИСТИТЕ КЭШ БРАУЗЕРА (ОБЯЗАТЕЛЬНО!)

**ВАЖНО:** После пересборки проекта Vite генерирует новые имена файлов с новыми хешами. Браузер пытается загрузить старые файлы из кэша, которые больше не существуют.

**Выполните одно из действий:**

**Chrome/Edge:**
- Нажмите `Ctrl + Shift + Delete`
- Выберите "Изображения и файлы в кэше"
- Выберите "За все время"
- Нажмите "Удалить данные"

**Или выполните Hard Refresh:**
- Нажмите `Ctrl + F5` (Windows) или `Cmd + Shift + R` (Mac)
- Или откройте DevTools (F12) → вкладка Network → установите галочку "Disable cache"

**Или через DevTools:**
- Откройте DevTools (F12)
- Правой кнопкой на кнопку обновления → "Очистить кэш и жесткая перезагрузка"

### Шаг 2: Проверьте доступность файлов

Убедитесь, что файлы доступны по URL:
- `http://insales.siteaacess.ru/build/assets/Support-EQo4-znw.js`
- `http://insales.siteaacess.ru/build/assets/sweetalert2.esm.all-BQxta0Da.js`

Если файлы не доступны, проверьте:
1. Права доступа к файлам в `public/build/assets/`
2. Конфигурацию веб-сервера (Apache/Nginx)
3. Настройки `.htaccess` (если используется Apache)

### Шаг 3: Пересоберите проект (если проблема сохраняется)

```bash
cd c:\OSPanel\domains\crm-insales
npm run build
php artisan config:clear
php artisan route:clear
```

### Шаг 4: Проверьте конфигурацию веб-сервера

Убедитесь, что веб-сервер правильно обрабатывает статические файлы из `public/build/assets/`.

**Для Apache (.htaccess):**
Убедитесь, что в `public/.htaccess` есть правила для обработки статических файлов.

**Для Nginx:**
Убедитесь, что настроена правильная обработка статических файлов:
```nginx
location /build/assets/ {
    alias /path/to/public/build/assets/;
    expires 1y;
    add_header Cache-Control "public, immutable";
}
```

## Как работает загрузка файлов

1. **Laravel Vite Plugin** генерирует манифест `public/build/manifest.json`
2. При использовании `@vite()` в Blade шаблоне, Laravel читает манифест
3. Для динамических импортов (lazy loading) Vue Router использует пути из манифеста
4. Файлы загружаются через маршрут `/build/assets/{path}` (определен в `routes/web.php`)

## Проверка работы

После выполнения всех шагов:

1. Откройте консоль браузера (F12)
2. Перейдите на `/admin/support`
3. Проверьте, что нет ошибок 404
4. Убедитесь, что все файлы загружаются успешно

## Дополнительная информация

- Манифест Vite: `public/build/manifest.json`
- Собранные файлы: `public/build/assets/`
- Конфигурация Vite: `vite.config.js`
- Blade шаблон админки: `resources/views/admin.blade.php`

## Если проблема сохраняется

1. Проверьте логи веб-сервера на наличие ошибок
2. Убедитесь, что `APP_URL` в `.env` правильно настроен
3. Проверьте, что все зависимости установлены: `npm install`
4. Попробуйте удалить `node_modules` и `package-lock.json`, затем переустановить:
   ```bash
   rm -rf node_modules package-lock.json
   npm install
   npm run build
   ```
