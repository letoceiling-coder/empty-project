#!/bin/bash

# Скрипт для обновления CRM на сервере
# Использование: bash update-crm-server.sh

echo "==================================="
echo "Обновление CRM на сервере"
echo "==================================="
echo ""

# Подключение к серверу и выполнение команд
ssh dsc23ytp@dragon << 'ENDSSH'
cd ~/crm.siteacces.ru/public_html

echo "1. Проверка текущего состояния..."
git status

echo ""
echo "2. Получение последних изменений..."
git fetch origin

echo ""
echo "3. Обновление кода..."
git pull origin main

echo ""
echo "4. Установка зависимостей..."
composer install --no-dev --optimize-autoloader --no-interaction

echo ""
echo "5. Очистка кеша..."
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

echo ""
echo "6. Проверка маршрутов интеграции..."
php artisan route:list | grep integration

echo ""
echo "7. Проверка подписки..."
php artisan tinker --execute="
\$sub = \App\Models\Subscription::where('domain', 'insales.siteaacess.ru')->first();
if (\$sub) {
    echo 'Подписка найдена: ' . \$sub->domain . PHP_EOL;
    echo 'Статус: ' . \$sub->status . PHP_EOL;
    echo 'Токен: ' . strlen(\$sub->api_token) . ' символов' . PHP_EOL;
} else {
    echo 'Подписка НЕ НАЙДЕНА!' . PHP_EOL;
}
exit;
"

echo ""
echo "==================================="
echo "Обновление завершено!"
echo "==================================="

ENDSSH

echo ""
echo "Готово! Проверьте логи на сервере:"
echo "ssh dsc23ytp@dragon"
echo "cd ~/crm.siteacces.ru/public_html"
echo "tail -f storage/logs/laravel.log | grep -i integration"
