# Исправление проблемы с вложениями (Mixed Content)

## Проблема

При просмотре тикета в CRM вложения (изображения) не загружаются из-за Mixed Content:
- CRM работает по HTTPS
- URL вложений из TMA используют HTTP
- Браузер блокирует загрузку HTTP ресурсов на HTTPS странице

## Решение

### 1. В TMA (app/Services/SupportService.php)

Преобразование HTTP в HTTPS при формировании URL вложений:
```php
$url = Storage::disk('public')->url($path);
// Преобразуем HTTP в HTTPS для совместимости с CRM (HTTPS)
if (str_starts_with($url, 'http://')) {
    $url = str_replace('http://', 'https://', $url);
}
```

### 2. В CRM (app/Http/Controllers/Api/IntegrationController.php)

Преобразование HTTP в HTTPS при сохранении вложений:
```php
// Преобразуем HTTP URL вложений в HTTPS для совместимости
$attachments = $validated['attachments'] ?? [];
if (!empty($attachments)) {
    $attachments = array_map(function ($att) {
        if (isset($att['url']) && str_starts_with($att['url'], 'http://')) {
            $att['url'] = str_replace('http://', 'https://', $att['url']);
        }
        return $att;
    }, $attachments);
}
```

## Применение изменений

### TMA
```bash
cd C:\OSPanel\domains\crm-insales
php artisan deploy --insecure
```

### CRM
```bash
cd ~/crm.siteacces.ru/public_html
git pull origin main
php artisan route:clear
php artisan config:clear
```

## Проверка

После применения изменений:

1. Создайте новый тикет с вложением в TMA
2. Откройте тикет в CRM
3. Вложение должно загружаться без ошибок Mixed Content

## Альтернативное решение

Если проблема сохраняется, можно настроить проксирование вложений через CRM или использовать относительные URL.

## Примечание

Убедитесь, что TMA доступен по HTTPS. Если нет, нужно настроить SSL сертификат для `insales.siteaacess.ru`.
