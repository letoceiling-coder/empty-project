# Решение проблемы с вложениями (ERR_CONNECTION_RESET)

## Проблема

URL вложений преобразованы в HTTPS, но получаем `ERR_CONNECTION_RESET`:
- URL: `https://insales.siteaacess.ru/storage/support/attachments/...`
- Ошибка: `net::ERR_CONNECTION_RESET`

Это означает, что TMA не доступен по HTTPS или SSL сертификат не настроен.

## Решения

### Вариант 1: Настроить SSL для TMA (рекомендуется)

Настройте SSL сертификат для `insales.siteaacess.ru`:
- Используйте Let's Encrypt
- Или купите SSL сертификат
- Настройте редирект HTTP → HTTPS

### Вариант 2: Проксирование вложений через CRM

Если TMA не может быть доступен по HTTPS, можно настроить проксирование вложений через CRM.

#### Шаг 1: Создайте контроллер для проксирования

```php
// app/Http/Controllers/Api/AttachmentProxyController.php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AttachmentProxyController extends Controller
{
    public function proxy(Request $request, string $domain, string $path)
    {
        // Проверка безопасности - только разрешенные домены
        $allowedDomains = [
            'insales.siteaacess.ru',
            'insales.siteaccess.ru',
        ];
        
        if (!in_array($domain, $allowedDomains)) {
            abort(403, 'Domain not allowed');
        }
        
        // Формируем URL вложения
        $url = "http://{$domain}/storage/support/attachments/{$path}";
        
        try {
            // Загружаем файл
            $response = Http::timeout(30)->get($url);
            
            if (!$response->successful()) {
                abort(404, 'Attachment not found');
            }
            
            // Определяем MIME тип
            $contentType = $response->header('Content-Type') 
                ?: 'application/octet-stream';
            
            // Возвращаем файл
            return response($response->body(), 200, [
                'Content-Type' => $contentType,
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        } catch (\Exception $e) {
            Log::error('Attachment proxy error', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
            abort(500, 'Failed to load attachment');
        }
    }
}
```

#### Шаг 2: Добавьте маршрут

```php
// routes/api.php
Route::get('/attachments/proxy/{domain}/{path}', [AttachmentProxyController::class, 'proxy'])
    ->where('path', '.*');
```

#### Шаг 3: Обновите IntegrationController для использования прокси

```php
// В IntegrationController при сохранении вложений
$attachments = array_map(function ($att) {
    if (isset($att['url'])) {
        // Преобразуем URL в прокси через CRM
        $url = $att['url'];
        if (str_contains($url, 'insales.siteaacess.ru')) {
            // Извлекаем путь
            $path = parse_url($url, PHP_URL_PATH);
            $path = ltrim($path, '/storage/support/attachments/');
            // Формируем URL прокси
            $att['url'] = url("/api/attachments/proxy/insales.siteaacess.ru/{$path}");
        }
    }
    return $att;
}, $attachments);
```

### Вариант 3: Использовать относительные URL

Если TMA и CRM на одном домене или поддоменах, можно использовать относительные URL.

## Рекомендация

**Лучшее решение**: Настроить SSL для TMA (`insales.siteaacess.ru`). Это:
- Безопаснее
- Проще в поддержке
- Не требует дополнительного кода

Если SSL настроить нельзя, используйте Вариант 2 (проксирование).

## Проверка доступности HTTPS

Проверьте, доступен ли TMA по HTTPS:
```bash
curl -I https://insales.siteaacess.ru
```

Если получаете ошибку SSL, нужно настроить сертификат.
