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
            $response = Http::timeout(10)->get($url);
            
            if ($response->successful()) {
                $contentType = $response->header('Content-Type') ?? 'image/jpeg';
                
                return response($response->body(), 200)
                    ->header('Content-Type', $contentType)
                    ->header('Cache-Control', 'public, max-age=3600')
                    ->header('Access-Control-Allow-Origin', '*');
            }
            
            return response()->json(['error' => 'Failed to fetch image'], 500);
        } catch (\Exception $e) {
            Log::error('Image proxy error', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json(['error' => 'Proxy error'], 500);
        }
    }
}
