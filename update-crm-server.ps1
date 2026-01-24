# PowerShell скрипт для обновления CRM на сервере
# Использование: .\update-crm-server.ps1

Write-Host "===================================" -ForegroundColor Cyan
Write-Host "Обновление CRM на сервере" -ForegroundColor Cyan
Write-Host "===================================" -ForegroundColor Cyan
Write-Host ""

# Команды для выполнения на сервере
$commands = @"
cd ~/crm.siteacces.ru/public_html

echo '1. Проверка текущего состояния...'
git status

echo ''
echo '2. Получение последних изменений...'
git fetch origin

echo ''
echo '3. Обновление кода...'
git pull origin main

echo ''
echo '4. Установка зависимостей...'
composer install --no-dev --optimize-autoloader --no-interaction

echo ''
echo '5. Очистка кеша...'
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

echo ''
echo '6. Проверка маршрутов интеграции...'
php artisan route:list | grep integration

echo ''
echo '7. Проверка подписки...'
php artisan tinker --execute="\`$sub = \App\Models\Subscription::where('domain', 'insales.siteaacess.ru')->first(); if (\`$sub) { echo 'Подписка найдена: ' . \`$sub->domain . PHP_EOL; echo 'Статус: ' . \`$sub->status . PHP_EOL; echo 'Токен: ' . strlen(\`$sub->api_token) . ' символов' . PHP_EOL; } else { echo 'Подписка НЕ НАЙДЕНА!' . PHP_EOL; } exit;"

echo ''
echo '==================================='
echo 'Обновление завершено!'
echo '==================================='
"@

# Выполнение команд на сервере через SSH
ssh dsc23ytp@dragon $commands

Write-Host ""
Write-Host "Готово! Проверьте логи на сервере:" -ForegroundColor Green
Write-Host "ssh dsc23ytp@dragon" -ForegroundColor Yellow
Write-Host "cd ~/crm.siteacces.ru/public_html" -ForegroundColor Yellow
Write-Host "tail -f storage/logs/laravel.log | grep -i integration" -ForegroundColor Yellow
