# Исправление ошибки 500 на странице /admin/support

## Проблема

После изменений в конфигурации Vite возникла ошибка 500 при загрузке страницы `/admin/support`:
```
Exception trace: resources/views/admin.blade.php:8
@vite(['resources/css/app.css', 'resources/js/admin.js'])
```

## Причина

Laravel Vite Plugin создает манифест в `public/build/.vite/manifest.json`, но Laravel ищет его в `public/build/manifest.json`. При использовании директивы `@vite()` в Blade шаблоне, Laravel не может найти манифест и выдает ошибку 500.

## Решение

### 1. ✅ Добавлен скрипт для автоматического копирования манифеста

В `package.json` добавлен скрипт `copy-manifest`, который автоматически копирует манифест из `.vite/` в корень `build/` после каждой сборки:

```json
{
  "scripts": {
    "build": "vite build && npm run copy-manifest",
    "copy-manifest": "node -e \"...\""
  }
}
```

### 2. ✅ Обновлена конфигурация Vite

В `vite.config.js` добавлены настройки:
- `buildDirectory: 'build'` - явно указана директория сборки
- `outDir: 'public/build'` - явно указан выходной каталог

### 3. ✅ Очищен кэш Laravel

Выполнены команды:
```bash
php artisan config:clear
php artisan view:clear
```

## Проверка

После выполнения исправлений:

1. **Проверьте наличие манифеста:**
   ```bash
   Test-Path public\build\manifest.json
   # Должно вернуть: True
   ```

2. **Проверьте страницу:**
   - Откройте `http://insales.siteaacess.ru/admin/support`
   - Страница должна загружаться без ошибки 500

3. **Проверьте консоль браузера:**
   - Откройте DevTools (F12)
   - Убедитесь, что нет ошибок загрузки файлов

## Автоматическое копирование манифеста

Теперь при каждой сборке (`npm run build`) манифест автоматически копируется в нужное место. Это гарантирует, что Laravel всегда найдет манифест.

## Если проблема сохраняется

1. **Вручную скопируйте манифест:**
   ```bash
   Copy-Item public\build\.vite\manifest.json public\build\manifest.json -Force
   ```

2. **Очистите кэш:**
   ```bash
   php artisan config:clear
   php artisan view:clear
   php artisan route:clear
   ```

3. **Пересоберите проект:**
   ```bash
   npm run build
   ```

## Дополнительная информация

- **Манифест Vite**: `public/build/.vite/manifest.json` (создается Vite)
- **Манифест Laravel**: `public/build/manifest.json` (используется Laravel)
- **Скрипт копирования**: Автоматически выполняется после `npm run build`
