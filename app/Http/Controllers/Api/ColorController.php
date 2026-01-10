<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Color;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ColorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $perPage = min((int) $request->get('per_page', 20), 100);
        
        $query = Color::forUser($userId)
            ->where('active', true);
        
        $colors = $query->orderBy('order')->orderBy('name')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $colors,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'hex' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'rgb' => 'nullable|string|max:50',
            'order' => 'nullable|integer|min:0',
            'active' => 'nullable|boolean',
        ]);

        $validated['user_id'] = auth()->id();
        
        $color = Color::create($validated);
        
        return response()->json([
            'success' => true,
            'message' => 'Цвет успешно создан',
            'data' => $color,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Color $color): JsonResponse
    {
        $this->authorize('view', $color);
        
        return response()->json([
            'success' => true,
            'data' => $color,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Color $color): JsonResponse
    {
        $this->authorize('update', $color);
        
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'hex' => 'sometimes|required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'rgb' => 'nullable|string|max:50',
            'order' => 'nullable|integer|min:0',
            'active' => 'nullable|boolean',
        ]);
        
        $color->update($validated);
        
        return response()->json([
            'success' => true,
            'message' => 'Цвет успешно обновлен',
            'data' => $color,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Color $color): JsonResponse
    {
        $this->authorize('delete', $color);
        
        $color->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Цвет успешно удален',
        ]);
    }
}

