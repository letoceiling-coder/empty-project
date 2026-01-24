<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ImageProxyController extends Controller
{
    /**
     * Прокси для загрузки изображений из CRM
     * GET /api/image-proxy?url=...
     */
    public function proxy(Request $request)
    {
        $url = $request->get('url');
        
        if (!$url) {
            return response()->json(['error' => 'URL parameter is required'], 400);
        }

        // Проверяем, что URL ведет на CRM
        $allowedDomains = [
            'crm.siteaccess.ru',
            parse_url(config('app.url'), PHP_URL_HOST) ?? 'crm.siteaccess.ru',
        ];
        
        $urlHost = parse_url($url, PHP_URL_HOST);
        if (!in_array($urlHost, $allowedDomains)) {
            return response()->json(['error' => 'Domain not allowed'], 403);
        }

        try {
            // Отключаем проверку SSL для локальной разработки
            $response = Http::withoutVerifying()
                ->timeout(10)
                ->get($url);
            
            if ($response->successful()) {
                $contentType = $response->header('Content-Type') ?? 'image/jpeg';
                
                // Получаем бинарные данные
                $imageData = $response->body();
                
                return response($imageData, 200)
                    ->header('Content-Type', $contentType)
                    ->header('Cache-Control', 'public, max-age=3600')
                    ->header('Access-Control-Allow-Origin', '*')
                    ->header('Access-Control-Allow-Methods', 'GET')
                    ->header('Access-Control-Allow-Headers', 'Content-Type');
            }
            
            Log::error('Image proxy failed', [
                'url' => $url,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            
            return response()->json(['error' => 'Failed to fetch image'], 500);
        } catch (\Exception $e) {
            Log::error('Image proxy error', [
                'url' => $url,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json(['error' => 'Proxy error: ' . $e->getMessage()], 500);
        }
    }
}
