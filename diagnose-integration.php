#!/usr/bin/env php
<?php

/**
 * Скрипт диагностики проблемы с интеграцией тикетов
 */

echo "\n=== Диагностика интеграции тикетов ===\n\n";

// 1. Проверка TMA
echo "📋 TMA (текущий проект):\n";
echo "────────────────────────────────────────\n";

// Проверяем .env
$envFile = __DIR__ . '/.env';
if (!file_exists($envFile)) {
    echo "❌ Файл .env не найден\n";
    exit(1);
}

$env = [];
$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    $line = trim($line);
    if (empty($line) || $line[0] === '#') continue;
    $parts = explode('=', $line, 2);
    if (count($parts) === 2) {
        $env[trim($parts[0])] = trim($parts[1], '"\'');
    }
}

// Проверяем токены
$subscriptionToken = $env['SUBSCRIPTION_API_TOKEN'] ?? null;
$deployToken = $env['DEPLOY_TOKEN'] ?? null;
$appUrl = $env['APP_URL'] ?? null;
$crmUrl = $env['APP_CRM_URL'] ?? null;

echo "SUBSCRIPTION_API_TOKEN: ";
if ($subscriptionToken) {
    $len = strlen($subscriptionToken);
    if ($len === 64) {
        echo "✅ Установлен ($len символов)\n";
    } else {
        echo "⚠️  Установлен, но длина неверная ($len символов, должно быть 64)\n";
    }
} else {
    echo "❌ НЕ установлен\n";
}

echo "DEPLOY_TOKEN: ";
if ($deployToken) {
    $len = strlen($deployToken);
    echo "✅ Установлен ($len символов) - будет использован как fallback\n";
} else {
    echo "⚠️  НЕ установлен\n";
}

echo "APP_URL: " . ($appUrl ?: "❌ НЕ установлен") . "\n";
echo "APP_CRM_URL: " . ($crmUrl ?: "❌ НЕ установлен") . "\n";

// Проверяем домен
if ($appUrl) {
    $domain = parse_url($appUrl, PHP_URL_HOST);
    echo "Домен проекта: " . ($domain ?: "не определен") . "\n";
}

echo "\n";

// 2. Проверка конфигурации Laravel
echo "📋 Конфигурация Laravel:\n";
echo "────────────────────────────────────────\n";

// Загружаем Laravel
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$configSubscriptionToken = config('app.subscription_api_token');
$configDeployToken = config('app.deploy_token');
$configCrmUrl = config('app.crm_url');
$configAppUrl = config('app.url');

echo "config('app.subscription_api_token'): ";
if ($configSubscriptionToken) {
    echo "✅ " . substr($configSubscriptionToken, 0, 10) . "... (" . strlen($configSubscriptionToken) . " символов)\n";
} else {
    echo "❌ NULL\n";
}

echo "config('app.deploy_token'): ";
if ($configDeployToken) {
    echo "✅ " . substr($configDeployToken, 0, 10) . "... (" . strlen($configDeployToken) . " символов)\n";
} else {
    echo "❌ NULL\n";
}

echo "config('app.crm_url'): " . ($configCrmUrl ?: "❌ NULL") . "\n";
echo "config('app.url'): " . ($configAppUrl ?: "❌ NULL") . "\n";

// Определяем, какой токен будет использован
echo "\n🔍 Анализ:\n";
echo "────────────────────────────────────────\n";

$usedToken = $configSubscriptionToken ?: $configDeployToken;
if ($usedToken) {
    $len = strlen($usedToken);
    echo "Будет использован токен длиной: $len символов\n";
    
    if ($len === 64) {
        echo "✅ Это токен подписки - правильно!\n";
        echo "   Убедитесь, что в CRM:\n";
        echo "   1. Создана подписка с этим токеном\n";
        echo "   2. Очищен кеш: php artisan config:clear\n";
        echo "   3. Используется middleware subscription.integration.token\n";
    } elseif ($len === 9) {
        echo "⚠️  Это DEPLOY_TOKEN (старый способ)\n";
        echo "   Рекомендуется перейти на токены подписок\n";
    } else {
        echo "⚠️  Неожиданная длина токена\n";
    }
} else {
    echo "❌ Токен не настроен!\n";
}

echo "\n";

// 3. Проверка CRM (если доступен)
echo "📋 CRM (C:\\OSPanel\\domains\\CRM):\n";
echo "────────────────────────────────────────\n";

$crmPath = 'C:\\OSPanel\\domains\\CRM';
if (is_dir($crmPath)) {
    echo "✅ Директория CRM найдена\n";
    
    // Проверяем routes
    $routesFile = $crmPath . '\\routes\\api.php';
    if (file_exists($routesFile)) {
        $routesContent = file_get_contents($routesFile);
        if (strpos($routesContent, 'subscription.integration.token') !== false) {
            echo "✅ Routes используют subscription.integration.token\n";
        } elseif (strpos($routesContent, 'deploy.token') !== false && strpos($routesContent, 'integration') !== false) {
            echo "⚠️  Routes используют deploy.token (старый способ)\n";
            echo "   Нужно обновить на subscription.integration.token\n";
        } else {
            echo "⚠️  Не удалось определить middleware в routes\n";
        }
    } else {
        echo "⚠️  Файл routes/api.php не найден\n";
    }
    
    // Проверяем middleware
    $middlewareFile = $crmPath . '\\app\\Http\\Middleware\\VerifySubscriptionIntegrationToken.php';
    if (file_exists($middlewareFile)) {
        echo "✅ Middleware VerifySubscriptionIntegrationToken существует\n";
    } else {
        echo "❌ Middleware VerifySubscriptionIntegrationToken НЕ найден\n";
        echo "   Нужно создать файл или применить изменения\n";
    }
} else {
    echo "⚠️  Директория CRM не найдена: $crmPath\n";
    echo "   Проверьте путь вручную\n";
}

echo "\n";

// 4. Рекомендации
echo "💡 Рекомендации:\n";
echo "────────────────────────────────────────\n";

$issues = [];

if (!$subscriptionToken && !$deployToken) {
    $issues[] = "❌ Не настроен ни SUBSCRIPTION_API_TOKEN, ни DEPLOY_TOKEN";
}

if ($subscriptionToken && strlen($subscriptionToken) !== 64) {
    $issues[] = "⚠️  SUBSCRIPTION_API_TOKEN имеет неверную длину (должно быть 64 символа)";
}

if (!$appUrl) {
    $issues[] = "⚠️  APP_URL не настроен";
}

if (!$crmUrl) {
    $issues[] = "⚠️  APP_CRM_URL не настроен";
}

if (empty($issues)) {
    echo "✅ Все основные настройки выглядят правильно\n";
    echo "\nСледующие шаги:\n";
    echo "1. Убедитесь, что подписка создана в CRM\n";
    echo "2. Очистите кеш в обоих проектах:\n";
    echo "   - TMA: php artisan config:clear\n";
    echo "   - CRM: cd C:\\OSPanel\\domains\\CRM && php artisan config:clear\n";
    echo "3. Создайте тестовый тикет и проверьте логи\n";
} else {
    foreach ($issues as $issue) {
        echo "$issue\n";
    }
}

echo "\n";
echo "📝 Для подробной информации см. fix-integration-issue.md\n";
echo "\n";
