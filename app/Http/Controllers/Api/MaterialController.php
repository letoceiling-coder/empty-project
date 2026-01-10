<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMaterialRequest;
use App\Http\Requests\UpdateMaterialRequest;
use App\Models\Material;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $perPage = min((int) $request->get('per_page', 20), 100);
        
        $query = Material::forUser($userId)
            ->with(['texture', 'manufacturer', 'color'])
            ->where('active', true);
        
        // Фильтрация
        if ($request->has('texture_id')) {
            $query->where('texture_id', $request->get('texture_id'));
        }
        
        if ($request->has('manufacturer_id')) {
            $query->where('manufacturer_id', $request->get('manufacturer_id'));
        }
        
        if ($request->has('color_id')) {
            $query->where('color_id', $request->get('color_id'));
        }
        
        if ($request->has('width')) {
            $query->where('width', $request->get('width'));
        }
        
        $materials = $query->orderBy('created_at', 'desc')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $materials,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMaterialRequest $request): JsonResponse
    {
        $material = Material::create($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Материал успешно создан',
            'data' => $material->load(['texture', 'manufacturer', 'color']),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Material $material): JsonResponse
    {
        $this->authorize('view', $material);
        
        return response()->json([
            'success' => true,
            'data' => $material->load(['texture', 'manufacturer', 'color', 'user']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMaterialRequest $request, Material $material): JsonResponse
    {
        $this->authorize('update', $material);
        
        $material->update($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Материал успешно обновлен',
            'data' => $material->load(['texture', 'manufacturer', 'color']),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Material $material): JsonResponse
    {
        $this->authorize('delete', $material);
        
        $material->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Материал успешно удален',
        ]);
    }
}

