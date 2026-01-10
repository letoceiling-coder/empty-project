<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTextureRequest;
use App\Http\Requests\UpdateTextureRequest;
use App\Models\Texture;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TextureController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $perPage = min((int) $request->get('per_page', 20), 100);
        
        $query = Texture::forUser($userId)
            ->where('active', true);
        
        $textures = $query->orderBy('order')->orderBy('title')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $textures,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTextureRequest $request): JsonResponse
    {
        $texture = Texture::create($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Текстура успешно создана',
            'data' => $texture,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Texture $texture): JsonResponse
    {
        $this->authorize('view', $texture);
        
        return response()->json([
            'success' => true,
            'data' => $texture->load(['manufacturers']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTextureRequest $request, Texture $texture): JsonResponse
    {
        $this->authorize('update', $texture);
        
        $texture->update($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Текстура успешно обновлена',
            'data' => $texture,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Texture $texture): JsonResponse
    {
        $this->authorize('delete', $texture);
        
        $texture->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Текстура успешно удалена',
        ]);
    }
}

