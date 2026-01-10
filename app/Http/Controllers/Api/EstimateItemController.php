<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEstimateItemRequest;
use App\Models\Estimate;
use App\Models\EstimateItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EstimateItemController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Estimate $estimate): JsonResponse
    {
        // Проверяем права на смету
        $this->authorize('view', $estimate);
        
        $items = $estimate->items()
            ->with(['typeOfWork', 'material', 'kind', 'unit'])
            ->orderBy('order')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreEstimateItemRequest $request): JsonResponse
    {
        $estimate = Estimate::findOrFail($request->get('estimate_id'));
        
        // Проверяем права на смету
        $this->authorize('update', $estimate);
        
        $item = EstimateItem::create($request->validated());
        
        // Итоги пересчитываются автоматически через события модели
        
        return response()->json([
            'success' => true,
            'message' => 'Позиция сметы успешно добавлена',
            'data' => $item->load(['typeOfWork', 'material', 'kind', 'unit']),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(EstimateItem $estimateItem): JsonResponse
    {
        // Проверяем права на смету
        $this->authorize('view', $estimateItem->estimate);
        
        return response()->json([
            'success' => true,
            'data' => $estimateItem->load(['typeOfWork', 'material', 'kind', 'unit', 'estimate']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StoreEstimateItemRequest $request, EstimateItem $estimateItem): JsonResponse
    {
        // Проверяем права на смету
        $this->authorize('update', $estimateItem->estimate);
        
        $estimateItem->update($request->validated());
        
        // Итоги пересчитываются автоматически через события модели
        
        return response()->json([
            'success' => true,
            'message' => 'Позиция сметы успешно обновлена',
            'data' => $estimateItem->load(['typeOfWork', 'material', 'kind', 'unit']),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(EstimateItem $estimateItem): JsonResponse
    {
        // Проверяем права на смету
        $this->authorize('update', $estimateItem->estimate);
        
        $estimateItem->delete();
        
        // Итоги пересчитываются автоматически через события модели
        
        return response()->json([
            'success' => true,
            'message' => 'Позиция сметы успешно удалена',
        ]);
    }
}

