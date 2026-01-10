<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEstimateRequest;
use App\Http\Requests\UpdateEstimateRequest;
use App\Models\Estimate;
use App\Models\Sketch;
use App\Services\EstimateGenerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EstimateController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $perPage = min((int) $request->get('per_page', 20), 100);
        
        $query = Estimate::where('user_id', $userId)
            ->with(['sketch', 'client']);
        
        // Фильтрация
        if ($request->has('client_id')) {
            $query->where('client_id', $request->get('client_id'));
        }
        
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }
        
        $estimates = $query->orderBy('created_at', 'desc')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $estimates,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreEstimateRequest $request): JsonResponse
    {
        $estimate = Estimate::create($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Смета успешно создана',
            'data' => $estimate->load(['sketch', 'client']),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Estimate $estimate): JsonResponse
    {
        $this->authorize('view', $estimate);
        
        $estimate->load([
            'sketch', 'client', 'user',
            'items.typeOfWork', 'items.material', 'items.kind', 'items.unit'
        ]);
        
        return response()->json([
            'success' => true,
            'data' => $estimate,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateEstimateRequest $request, Estimate $estimate): JsonResponse
    {
        $this->authorize('update', $estimate);
        
        $estimate->update($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Смета успешно обновлена',
            'data' => $estimate->load(['sketch', 'client']),
        ]);
    }
    
    /**
     * Генерация сметы из чертежа
     */
    public function generateFromSketch(Request $request, Sketch $sketch): JsonResponse
    {
        $this->authorize('view', $sketch);
        
        $service = new EstimateGenerationService();
        $options = $request->only(['skip_works']);
        
        $estimate = $service->generateFromSketch($sketch, $options);
        
        return response()->json([
            'success' => true,
            'message' => 'Смета успешно сгенерирована из чертежа',
            'data' => $estimate,
        ], 201);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Estimate $estimate): JsonResponse
    {
        $this->authorize('delete', $estimate);
        
        $estimate->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Смета успешно удалена',
        ]);
    }

    /**
     * Пересчитать итоги сметы
     */
    public function recalculate(Estimate $estimate): JsonResponse
    {
        $this->authorize('update', $estimate);
        
        $estimate->calculateTotals();
        
        return response()->json([
            'success' => true,
            'message' => 'Итоги сметы пересчитаны',
            'data' => $estimate->fresh(),
        ]);
    }
}

