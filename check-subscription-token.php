#!/usr/bin/env php
<?php

/**
 * Скрипт проверки настройки токена подписки
 * 
 * Использование:
 * php check-subscription-token.php
 */

echo "\n=== Проверка настройки токена подписки ===\n\n";

// Проверяем наличие .env файла
if (!file_exists(__DIR__ . '/.env')) {
    echo "❌ Ошибка: Файл .env не найден\n";
    exit(1);
}

// Загружаем .env
$env = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$config = [];

foreach ($env as $line) {
    // Пропускаем комментарии и пустые строки
    $line = trim($line);
    if (empty($line) || $line[0] === '#') {
        continue;
    }
    
    // Парсим KEY=VALUE
    $parts = explode('=', $line, 2);
    if (count($parts) === 2) {
        $key = trim($parts[0]);
        $value = trim($parts[1], '"\'');
        $config[$key] = $value;
    }
}

// Проверяем обязательные параметры
$checks = [
    'APP_URL' => 'URL текущего проекта',
    'APP_CRM_URL' => 'URL CRM системы',
    'SUBSCRIPTION_API_TOKEN' => 'Токен подписки',
];

$errors = [];
$warnings = [];

foreach ($checks as $key => $description) {
    if (!isset($config[$key]) || empty($config[$key])) {
        $errors[] = "❌ $key ($description) не настроен";
    } else {
        echo "✅ $key: {$config[$key]}\n";
        
        // Дополнительные проверки
        if ($key === 'SUBSCRIPTION_API_TOKEN') {
            $tokenLength = strlen($config[$key]);
            if ($tokenLength !== 64) {
                $warnings[] = "⚠️  Токен должен быть длиной 64 символа, у вас: $tokenLength";
            }
        }
    }
}

echo "\n";

// Проверка fallback на DEPLOY_TOKEN
if (isset($config['DEPLOY_TOKEN']) && !empty($config['DEPLOY_TOKEN'])) {
    if (!isset($config['SUBSCRIPTION_API_TOKEN']) || empty($config['SUBSCRIPTION_API_TOKEN'])) {
        echo "⚠️  SUBSCRIPTION_API_TOKEN не настроен, будет использован DEPLOY_TOKEN\n";
        echo "   Рекомендуется настроить SUBSCRIPTION_API_TOKEN для лучшей безопасности\n\n";
    }
}

// Проверка домена
if (isset($config['APP_URL'])) {
    $domain = parse_url($config['APP_URL'], PHP_URL_HOST);
    if ($domain) {
        echo "🌐 Домен проекта: $domain\n";
        echo "   Убедитесь, что этот домен совпадает с доменом в подписке CRM\n\n";
    }
}

// Выводим ошибки
if (!empty($errors)) {
    echo "Ошибки:\n";
    foreach ($errors as $error) {
        echo "$error\n";
    }
    echo "\n";
}

// Выводим предупреждения
if (!empty($warnings)) {
    echo "Предупреждения:\n";
    foreach ($warnings as $warning) {
        echo "$warning\n";
    }
    echo "\n";
}

// Итоговый результат
if (empty($errors) && empty($warnings)) {
    echo "✅ Все проверки пройдены!\n";
    echo "Не забудьте выполнить: php artisan config:clear\n\n";
    exit(0);
} elseif (empty($errors)) {
    echo "⚠️  Есть предупреждения, но настройка в целом корректна\n";
    echo "Не забудьте выполнить: php artisan config:clear\n\n";
    exit(0);
} else {
    echo "❌ Обнаружены ошибки в настройке\n";
    echo "Исправьте ошибки в .env файле и запустите скрипт снова\n\n";
    exit(1);
}
