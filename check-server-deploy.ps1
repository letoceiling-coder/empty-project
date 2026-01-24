# Скрипт проверки готовности сервера для выполнения деплоя (PowerShell)
# Выполните на сервере: .\check-server-deploy.ps1

Write-Host "==========================================" -ForegroundColor Cyan
Write-Host "Проверка готовности сервера для деплоя" -ForegroundColor Cyan
Write-Host "==========================================" -ForegroundColor Cyan
Write-Host ""

$Errors = 0
$ProjectPath = Get-Location

# 1. Проверка PHP
Write-Host "1. Проверка PHP..." -ForegroundColor Yellow
try {
    $phpPath = Get-Command php -ErrorAction Stop | Select-Object -ExpandProperty Source
    $phpVersion = & php --version | Select-Object -First 1
    Write-Host "✓ PHP найден: $phpPath" -ForegroundColor Green
    Write-Host "  Версия: $phpVersion" -ForegroundColor Gray
    
    $phpMajor = [int]((& php -r "echo PHP_MAJOR_VERSION;") -split '\s')[0]
    $phpMinor = [int]((& php -r "echo PHP_MINOR_VERSION;") -split '\s')[0]
    if ($phpMajor -ge 8 -and $phpMinor -ge 2) {
        Write-Host "✓ Версия PHP подходит (8.2+)" -ForegroundColor Green
    } else {
        Write-Host "⚠ Версия PHP может быть недостаточной (рекомендуется 8.2+)" -ForegroundColor Yellow
    }
} catch {
    Write-Host "✗ PHP не найден" -ForegroundColor Red
    $Errors++
}
Write-Host ""

# 2. Проверка Composer
Write-Host "2. Проверка Composer..." -ForegroundColor Yellow
$composerPath = $null
try {
    $composerPath = Get-Command composer -ErrorAction Stop | Select-Object -ExpandProperty Source
    Write-Host "✓ Composer найден: $composerPath" -ForegroundColor Green
    & composer --version | Select-Object -First 1
} catch {
    if (Test-Path "$ProjectPath\bin\composer") {
        $composerPath = "$ProjectPath\bin\composer"
        Write-Host "✓ Composer найден локально: $composerPath" -ForegroundColor Green
    } elseif (Test-Path "$ProjectPath\composer.phar") {
        $composerPath = "php $ProjectPath\composer.phar"
        Write-Host "✓ Composer найден: composer.phar" -ForegroundColor Green
    } else {
        Write-Host "✗ Composer не найден" -ForegroundColor Red
        Write-Host "  Установите composer или добавьте COMPOSER_PATH в .env" -ForegroundColor Gray
        $Errors++
    }
}
Write-Host ""

# 3. Проверка Git
Write-Host "3. Проверка Git..." -ForegroundColor Yellow
try {
    $gitPath = Get-Command git -ErrorAction Stop | Select-Object -ExpandProperty Source
    Write-Host "✓ Git найден: $gitPath" -ForegroundColor Green
    $gitVersion = & git --version
    Write-Host "  $gitVersion" -ForegroundColor Gray
    
    if (Test-Path "$ProjectPath\.git") {
        Write-Host "✓ Директория является git репозиторием" -ForegroundColor Green
        
        $remoteUrl = & git remote get-url origin 2>&1
        if ($LASTEXITCODE -eq 0 -and $remoteUrl) {
            Write-Host "✓ Remote origin настроен: $remoteUrl" -ForegroundColor Green
        } else {
            Write-Host "⚠ Remote origin не настроен" -ForegroundColor Yellow
        }
        
        $currentBranch = & git rev-parse --abbrev-ref HEAD 2>&1
        if ($LASTEXITCODE -eq 0 -and $currentBranch -ne "HEAD") {
            Write-Host "✓ Текущая ветка: $currentBranch" -ForegroundColor Green
        } else {
            Write-Host "⚠ Состояние detached HEAD (не критично)" -ForegroundColor Yellow
        }
    } else {
        Write-Host "✗ Директория не является git репозиторием" -ForegroundColor Red
        $Errors++
    }
} catch {
    Write-Host "✗ Git не найден" -ForegroundColor Red
    $Errors++
}
Write-Host ""

# 4. Проверка прав на запись
Write-Host "4. Проверка прав на запись..." -ForegroundColor Yellow
try {
    $testFile = "$ProjectPath\.write-test"
    "test" | Out-File -FilePath $testFile -ErrorAction Stop
    Remove-Item $testFile -ErrorAction Stop
    Write-Host "✓ Есть права на запись в директорию проекта" -ForegroundColor Green
} catch {
    Write-Host "✗ Нет прав на запись в директорию проекта" -ForegroundColor Red
    $Errors++
}

$dirs = @("storage", "bootstrap\cache", "public\build")
foreach ($dir in $dirs) {
    $dirPath = Join-Path $ProjectPath $dir
    if (Test-Path $dirPath) {
        try {
            $testFile = Join-Path $dirPath ".write-test"
            "test" | Out-File -FilePath $testFile -ErrorAction Stop
            Remove-Item $testFile -ErrorAction Stop
            Write-Host "✓ Есть права на запись в $dir" -ForegroundColor Green
        } catch {
            Write-Host "✗ Нет прав на запись в $dir" -ForegroundColor Red
            $Errors++
        }
    }
}
Write-Host ""

# 5. Проверка .env файла
Write-Host "5. Проверка .env файла..." -ForegroundColor Yellow
$envPath = Join-Path $ProjectPath ".env"
if (Test-Path $envPath) {
    Write-Host "✓ Файл .env существует" -ForegroundColor Green
    
    $envContent = Get-Content $envPath -Raw
    if ($envContent -match "DEPLOY_TOKEN=(.+)") {
        $deployToken = $matches[1].Trim().Trim('"').Trim("'")
        if ($deployToken) {
            Write-Host "✓ DEPLOY_TOKEN настроен" -ForegroundColor Green
        } else {
            Write-Host "✗ DEPLOY_TOKEN пустой в .env" -ForegroundColor Red
            $Errors++
        }
    } else {
        Write-Host "✗ DEPLOY_TOKEN не найден в .env" -ForegroundColor Red
        $Errors++
    }
    
    if ($envContent -match "PHP_PATH=(.+)") {
        $phpPathEnv = $matches[1].Trim().Trim('"').Trim("'")
        if ($phpPathEnv -and (Test-Path $phpPathEnv)) {
            Write-Host "✓ PHP_PATH настроен: $phpPathEnv" -ForegroundColor Green
        } elseif ($phpPathEnv) {
            Write-Host "⚠ PHP_PATH указан, но файл не найден: $phpPathEnv" -ForegroundColor Yellow
        }
    }
    
    if ($envContent -match "COMPOSER_PATH=(.+)") {
        $composerPathEnv = $matches[1].Trim().Trim('"').Trim("'")
        if ($composerPathEnv -and (Test-Path $composerPathEnv)) {
            Write-Host "✓ COMPOSER_PATH настроен: $composerPathEnv" -ForegroundColor Green
        } elseif ($composerPathEnv) {
            Write-Host "⚠ COMPOSER_PATH указан, но файл не найден: $composerPathEnv" -ForegroundColor Yellow
        }
    }
} else {
    Write-Host "✗ Файл .env не найден" -ForegroundColor Red
    $Errors++
}
Write-Host ""

# 6. Проверка базы данных
Write-Host "6. Проверка подключения к базе данных..." -ForegroundColor Yellow
if (Test-Path $envPath) {
    $envContent = Get-Content $envPath -Raw
    $dbConnection = if ($envContent -match "DB_CONNECTION=(.+)") { $matches[1].Trim().Trim('"').Trim("'") } else { $null }
    $dbHost = if ($envContent -match "DB_HOST=(.+)") { $matches[1].Trim().Trim('"').Trim("'") } else { $null }
    $dbDatabase = if ($envContent -match "DB_DATABASE=(.+)") { $matches[1].Trim().Trim('"').Trim("'") } else { $null }
    
    if ($dbConnection -and $dbHost -and $dbDatabase) {
        Write-Host "✓ Параметры БД настроены: $dbConnection://$dbHost/$dbDatabase" -ForegroundColor Green
    } else {
        Write-Host "⚠ Параметры БД не полностью настроены" -ForegroundColor Yellow
    }
}
Write-Host ""

# 7. Проверка Laravel Artisan
Write-Host "7. Проверка Laravel Artisan..." -ForegroundColor Yellow
$artisanPath = Join-Path $ProjectPath "artisan"
if (Test-Path $artisanPath) {
    Write-Host "✓ Файл artisan найден" -ForegroundColor Green
    
    try {
        $artisanVersion = & php $artisanPath --version 2>&1
        if ($LASTEXITCODE -eq 0) {
            Write-Host "✓ Artisan работает" -ForegroundColor Green
        } else {
            Write-Host "✗ Artisan не работает (проверьте зависимости)" -ForegroundColor Red
            $Errors++
        }
    } catch {
        Write-Host "✗ Artisan не работает" -ForegroundColor Red
        $Errors++
    }
} else {
    Write-Host "✗ Файл artisan не найден" -ForegroundColor Red
    $Errors++
}
Write-Host ""

# 8. Проверка зависимостей
Write-Host "8. Проверка зависимостей..." -ForegroundColor Yellow
$vendorPath = Join-Path $ProjectPath "vendor"
if (Test-Path $vendorPath) {
    Write-Host "✓ Директория vendor существует" -ForegroundColor Green
    
    $autoloadPath = Join-Path $vendorPath "autoload.php"
    if (Test-Path $autoloadPath) {
        Write-Host "✓ Composer зависимости установлены" -ForegroundColor Green
    } else {
        Write-Host "⚠ Composer зависимости могут быть неполными" -ForegroundColor Yellow
    }
} else {
    Write-Host "⚠ Директория vendor не найдена (зависимости не установлены)" -ForegroundColor Yellow
    Write-Host "  Выполните: composer install" -ForegroundColor Gray
}
Write-Host ""

# 9. Проверка git safe.directory
Write-Host "9. Проверка git safe.directory..." -ForegroundColor Yellow
try {
    $gitSafe = & git config --global --get-regexp "safe.directory" 2>&1 | Select-String $ProjectPath
    if ($gitSafe) {
        Write-Host "✓ Директория добавлена в git safe.directory" -ForegroundColor Green
    } else {
        Write-Host "⚠ Директория не в git safe.directory (может быть добавлена автоматически)" -ForegroundColor Yellow
        Write-Host "  Для ручной настройки: git config --global --add safe.directory '$ProjectPath'" -ForegroundColor Gray
    }
} catch {
    Write-Host "⚠ Не удалось проверить git safe.directory" -ForegroundColor Yellow
}
Write-Host ""

# 10. Проверка файлов фронтенда
Write-Host "10. Проверка файлов фронтенда..." -ForegroundColor Yellow
$buildPath = Join-Path $ProjectPath "public\build"
if (Test-Path $buildPath) {
    $manifestPath = Join-Path $buildPath "manifest.json"
    if (Test-Path $manifestPath) {
        Write-Host "✓ Файлы фронтенда найдены (manifest.json существует)" -ForegroundColor Green
    } else {
        Write-Host "⚠ Директория public\build существует, но manifest.json не найден" -ForegroundColor Yellow
        Write-Host "  Файлы должны быть собраны локально и закоммичены в git" -ForegroundColor Gray
    }
} else {
    Write-Host "⚠ Директория public\build не найдена" -ForegroundColor Yellow
    Write-Host "  Файлы должны быть собраны локально и закоммичены в git" -ForegroundColor Gray
}
Write-Host ""

# Итоги
Write-Host "==========================================" -ForegroundColor Cyan
if ($Errors -eq 0) {
    Write-Host "✓ Сервер готов к деплою!" -ForegroundColor Green
    Write-Host ""
    Write-Host "Следующие шаги:" -ForegroundColor Yellow
    Write-Host "1. Убедитесь, что DEPLOY_TOKEN в .env совпадает с токеном на клиенте"
    Write-Host "2. Проверьте, что URL сервера правильный в DEPLOY_SERVER_URL на клиенте"
    Write-Host "3. Выполните деплой с клиента: php artisan deploy --insecure"
} else {
    Write-Host "✗ Найдено ошибок: $Errors" -ForegroundColor Red
    Write-Host ""
    Write-Host "Исправьте ошибки перед выполнением деплоя" -ForegroundColor Yellow
}
Write-Host "==========================================" -ForegroundColor Cyan

exit $Errors
