#!/bin/bash
# Скрипт для создания символической ссылки storage в TMA

echo "Создание символической ссылки storage..."

cd ~/insales.siteaacess.ru/public_html

# Проверяем, существует ли уже ссылка
if [ -L "public/storage" ]; then
    echo "Символическая ссылка уже существует:"
    ls -la public/storage
    readlink public/storage
    echo ""
    read -p "Удалить существующую ссылку и создать новую? (y/n) " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        rm public/storage
    else
        echo "Отменено."
        exit 0
    fi
fi

# Пробуем через artisan
echo "Попытка создания через php artisan storage:link..."
php artisan storage:link 2>/dev/null

if [ -L "public/storage" ]; then
    echo "✅ Символическая ссылка создана через artisan!"
    ls -la public/storage
    exit 0
fi

# Если не получилось, создаем вручную
echo "Создание символической ссылки вручную..."
ln -s ../storage/app/public public/storage

if [ -L "public/storage" ]; then
    echo "✅ Символическая ссылка создана вручную!"
    ls -la public/storage
    readlink public/storage
else
    echo "❌ Ошибка создания символической ссылки"
    echo "Проверьте права доступа и путь к storage/app/public"
    exit 1
fi

# Проверяем доступность файла
echo ""
echo "Проверка доступности файла..."
if [ -f "storage/app/public/support/attachments/SEhJOl980JEMaie7GOmVBvfdnj9Gm73rEK3LsEpL.png" ]; then
    echo "✅ Файл существует в storage"
    echo "Проверьте доступность через веб:"
    echo "http://insales.siteaacess.ru/storage/support/attachments/SEhJOl980JEMaie7GOmVBvfdnj9Gm73rEK3LsEpL.png"
else
    echo "⚠️  Файл не найден в storage (это нормально, если это другой файл)"
fi

echo ""
echo "Готово!"
