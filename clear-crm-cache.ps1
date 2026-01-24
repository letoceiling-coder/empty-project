# Скрипт для очистки кеша CRM через API

$crmUrl = "https://crm.siteaccess.ru"
$deployToken = "123456789"  # Замените на ваш DEPLOY_TOKEN

Write-Host "Очистка кеша CRM..." -ForegroundColor Yellow

$headers = @{
    "Authorization" = "Bearer $deployToken"
    "Content-Type" = "application/json"
}

try {
    $response = Invoke-RestMethod -Uri "$crmUrl/api/cache/clear" `
        -Method POST `
        -Headers $headers `
        -SkipCertificateCheck
    
    if ($response.success) {
        Write-Host "✅ Кеш успешно очищен!" -ForegroundColor Green
        Write-Host "Детали:" -ForegroundColor Cyan
        $response.data | Format-List
    } else {
        Write-Host "❌ Ошибка: $($response.message)" -ForegroundColor Red
    }
} catch {
    Write-Host "❌ Ошибка при очистке кеша:" -ForegroundColor Red
    Write-Host $_.Exception.Message -ForegroundColor Red
    
    # Если endpoint еще не существует, попробуем через deploy
    Write-Host "`nПопытка очистки через deploy endpoint..." -ForegroundColor Yellow
    try {
        $deployResponse = Invoke-RestMethod -Uri "$crmUrl/api/deploy" `
            -Method POST `
            -Headers $headers `
            -Body (@{
                commit_hash = "manual-cache-clear"
                branch = "main"
            } | ConvertTo-Json) `
            -SkipCertificateCheck
        
        if ($deployResponse.success) {
            Write-Host "✅ Деплой выполнен, кеш должен быть очищен" -ForegroundColor Green
        }
    } catch {
        Write-Host "❌ Ошибка при деплое: $($_.Exception.Message)" -ForegroundColor Red
    }
}

Write-Host "`nГотово!" -ForegroundColor Green
