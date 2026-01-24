# Скрипт для проверки и синхронизации DEPLOY_TOKEN между системами

Write-Host "Проверка токенов между системами..." -ForegroundColor Cyan
Write-Host ""

# Пути к проектам
$tmaPath = "C:\OSPanel\domains\crm-insales"
$crmPath = "C:\OSPanel\domains\CRM"

# Функция для получения токена из .env
function Get-TokenFromEnv {
    param([string]$envPath)
    
    if (-not (Test-Path $envPath)) {
        Write-Host "[ERROR] Файл .env не найден: $envPath" -ForegroundColor Red
        return $null
    }
    
    $content = Get-Content $envPath -Raw
    if ($content -match 'DEPLOY_TOKEN\s*=\s*(.+)') {
        $token = $matches[1].Trim().Trim('"').Trim("'")
        return $token
    }
    
    return $null
}

# Получаем токены
Write-Host "Получение токенов из .env файлов..." -ForegroundColor Yellow
$tmaToken = Get-TokenFromEnv "$tmaPath\.env"
$crmToken = Get-TokenFromEnv "$crmPath\.env"

Write-Host ""
Write-Host "TMA (crm-insales):" -ForegroundColor Cyan
if ($tmaToken) {
    $tmaLength = $tmaToken.Length
    $tmaPreview = if ($tmaLength -gt 10) { $tmaToken.Substring(0, 3) + "..." + $tmaToken.Substring($tmaLength - 3) } else { "***" }
    Write-Host "  Токен: $tmaPreview (длина: $tmaLength символов)" -ForegroundColor Green
} else {
    Write-Host "  [ERROR] Токен не найден в .env" -ForegroundColor Red
}

Write-Host ""
Write-Host "CRM:" -ForegroundColor Cyan
if ($crmToken) {
    $crmLength = $crmToken.Length
    $crmPreview = if ($crmLength -gt 10) { $crmToken.Substring(0, 3) + "..." + $crmToken.Substring($crmLength - 3) } else { "***" }
    Write-Host "  Токен: $crmPreview (длина: $crmLength символов)" -ForegroundColor Green
} else {
    Write-Host "  [ERROR] Токен не найден в .env" -ForegroundColor Red
}

Write-Host ""

# Проверяем совпадение
if ($tmaToken -and $crmToken) {
    if ($tmaToken -eq $crmToken) {
        Write-Host "[OK] Токены совпадают!" -ForegroundColor Green
        Write-Host ""
        Write-Host "Если тикеты все еще не отправляются, выполните:" -ForegroundColor Yellow
        Write-Host "   cd $tmaPath" -ForegroundColor Gray
        Write-Host "   php artisan config:clear" -ForegroundColor Gray
        Write-Host ""
        Write-Host "   cd $crmPath" -ForegroundColor Gray
        Write-Host "   php artisan config:clear" -ForegroundColor Gray
    } else {
        Write-Host "[ERROR] Токены НЕ совпадают!" -ForegroundColor Red
        Write-Host ""
        Write-Host "Для синхронизации:" -ForegroundColor Yellow
        Write-Host ""
        Write-Host "1. Скопируйте токен из TMA:" -ForegroundColor Cyan
        Write-Host "   $tmaToken" -ForegroundColor Gray
        Write-Host ""
        Write-Host "2. Откройте файл .env в CRM:" -ForegroundColor Cyan
        Write-Host "   $crmPath\.env" -ForegroundColor Gray
        Write-Host ""
        Write-Host "3. Найдите или добавьте строку:" -ForegroundColor Cyan
        Write-Host "   DEPLOY_TOKEN=$tmaToken" -ForegroundColor Gray
        Write-Host ""
        Write-Host "4. Очистите кэш конфигурации:" -ForegroundColor Cyan
        Write-Host "   cd $crmPath" -ForegroundColor Gray
        Write-Host "   php artisan config:clear" -ForegroundColor Gray
        Write-Host ""
        
        # Предлагаем автоматическую синхронизацию
        $sync = Read-Host "Синхронизировать токены автоматически? (y/n)"
        if ($sync -eq 'y' -or $sync -eq 'Y') {
            Write-Host ""
            Write-Host "Синхронизация токенов..." -ForegroundColor Yellow
            
            # Читаем .env файл CRM
            $crmEnvPath = "$crmPath\.env"
            $crmEnvContent = Get-Content $crmEnvPath -Raw
            
            # Заменяем или добавляем DEPLOY_TOKEN
            if ($crmEnvContent -match 'DEPLOY_TOKEN\s*=\s*.+') {
                $crmEnvContent = $crmEnvContent -replace 'DEPLOY_TOKEN\s*=\s*.+', "DEPLOY_TOKEN=$tmaToken"
                Write-Host "  Обновлен существующий токен" -ForegroundColor Green
            } else {
                $crmEnvContent += "`nDEPLOY_TOKEN=$tmaToken`n"
                Write-Host "  Добавлен новый токен" -ForegroundColor Green
            }
            
            # Сохраняем файл
            Set-Content -Path $crmEnvPath -Value $crmEnvContent -NoNewline
            Write-Host "  Файл .env обновлен" -ForegroundColor Green
            
            Write-Host ""
            Write-Host "Очистка кэша конфигурации..." -ForegroundColor Yellow
            Push-Location $crmPath
            php artisan config:clear
            Pop-Location
            Write-Host "  Кэш очищен" -ForegroundColor Green
            Write-Host ""
            Write-Host "Синхронизация завершена!" -ForegroundColor Green
        }
    }
} else {
    Write-Host "[WARNING] Не удалось получить один или оба токена" -ForegroundColor Yellow
    Write-Host ""
    Write-Host "Убедитесь, что:" -ForegroundColor Yellow
    Write-Host "1. Файлы .env существуют в обоих проектах" -ForegroundColor Gray
    Write-Host "2. В файлах .env есть строка DEPLOY_TOKEN=..." -ForegroundColor Gray
}

Write-Host ""
