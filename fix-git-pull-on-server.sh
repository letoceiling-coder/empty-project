#!/bin/bash
# Скрипт для исправления проблемы с git pull на сервере CRM

echo "Исправление проблемы с git pull..."

# Переходим в директорию проекта
cd ~/crm.siteacces.ru/public_html

# Удаляем конфликтующие файлы
echo "Удаление конфликтующих файлов..."
rm -f FETCH_HEAD
# composer.phar лучше не удалять, переместим его
if [ -f composer.phar ]; then
    mv composer.phar composer.phar.backup
    echo "composer.phar перемещен в composer.phar.backup"
fi

# Выполняем git pull
echo "Выполнение git pull..."
git pull origin main

# Если composer.phar был перемещен, вернем его обратно
if [ -f composer.phar.backup ]; then
    mv composer.phar.backup composer.phar
    echo "composer.phar восстановлен"
fi

# Очищаем кеш
echo "Очистка кеша..."
php artisan route:clear
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan optimize:clear

echo "Готово!"
