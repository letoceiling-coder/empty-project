<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreManufacturerRequest;
use App\Http\Requests\UpdateManufacturerRequest;
use App\Models\Manufacturer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManufacturerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $perPage = min((int) $request->get('per_page', 20), 100);
        
        $query = Manufacturer::forUser($userId)
            ->where('active', true);
        
        $manufacturers = $query->orderBy('name')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $manufacturers,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreManufacturerRequest $request): JsonResponse
    {
        $manufacturer = Manufacturer::create($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Производитель успешно создан',
            'data' => $manufacturer,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Manufacturer $manufacturer): JsonResponse
    {
        $this->authorize('view', $manufacturer);
        
        return response()->json([
            'success' => true,
            'data' => $manufacturer->load(['textures']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateManufacturerRequest $request, Manufacturer $manufacturer): JsonResponse
    {
        $this->authorize('update', $manufacturer);
        
        $manufacturer->update($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Производитель успешно обновлен',
            'data' => $manufacturer,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Manufacturer $manufacturer): JsonResponse
    {
        $this->authorize('delete', $manufacturer);
        
        $manufacturer->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Производитель успешно удален',
        ]);
    }
}

