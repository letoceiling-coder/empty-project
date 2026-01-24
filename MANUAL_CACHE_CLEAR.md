# Ручная очистка кеша на сервере CRM

## Проблема

После деплоя файлы на сервере не обновляются, потому что:
1. `git pull` не выполняется или не обновляет файлы
2. Кеш маршрутов создается из старого кода

## Решение: Ручная очистка кеша

Если у вас есть SSH доступ к серверу CRM, выполните:

```bash
cd /path/to/crm  # Путь к проекту CRM на сервере
php artisan route:clear
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan optimize:clear
```

Или одной командой:
```bash
php artisan optimize:clear && php artisan route:clear && php artisan config:clear
```

## Альтернатива: Через API

Если нет SSH доступа, можно создать временный endpoint для очистки кеша:

### 1. Создайте временный контроллер

```php
// app/Http/Controllers/Api/CacheController.php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;

class CacheController extends Controller
{
    public function clear(Request $request)
    {
        // Защита токеном (используйте тот же токен, что и для деплоя)
        $token = $request->header('Authorization');
        $expectedToken = env('DEPLOY_TOKEN');
        
        if (!$token || !$expectedToken || $token !== 'Bearer ' . $expectedToken) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        Artisan::call('route:clear');
        Artisan::call('config:clear');
        Artisan::call('cache:clear');
        Artisan::call('view:clear');
        Artisan::call('optimize:clear');
        
        return response()->json([
            'success' => true,
            'message' => 'Cache cleared',
            'output' => Artisan::output(),
        ]);
    }
}
```

### 2. Добавьте маршрут

```php
// routes/api.php
Route::post('/cache/clear', [\App\Http\Controllers\Api\CacheController::class, 'clear'])
    ->middleware('deploy.token');
```

### 3. Вызовите через curl

```bash
curl -X POST https://crm.siteaccess.ru/api/cache/clear \
  -H "Authorization: Bearer YOUR_DEPLOY_TOKEN"
```

## Проверка обновления файлов

После очистки кеша проверьте, что файлы обновились:

```bash
# На сервере
cd /path/to/crm
grep -n "route:clear" app/Http/Controllers/Api/DeployController.php
```

Должна быть строка с `Artisan::call('route:clear');`

## Принудительное обновление через git

Если файлы не обновляются через `git pull`, попробуйте:

```bash
cd /path/to/crm
git fetch origin
git reset --hard origin/main
php artisan route:clear
php artisan config:clear
```

**⚠️ ВНИМАНИЕ**: `git reset --hard` удалит все локальные изменения!

## Диагностика проблемы с git pull

Проверьте логи деплоя на сервере:

```bash
tail -n 200 storage/logs/laravel.log | grep -i "git pull\|deploy"
```

Ищите:
- `Git pull выполнен успешно` - ✅ git pull работает
- `Git pull не удался` - ❌ проблема с git pull
- `Файлы обновлены после git pull` - ✅ файлы обновились
- `Нет изменений после git pull` - ⚠️ код уже актуален (но может быть проблема)

## Быстрое решение

Если нужно срочно исправить проблему:

1. **Очистите кеш вручную** (см. выше)
2. **Проверьте маршруты**:
   ```bash
   php artisan route:list | grep integration
   ```
   
   Должно показать middleware: `subscription.integration.token`

3. **Создайте тестовый тикет** и проверьте логи
