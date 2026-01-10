<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSketchRequest;
use App\Http\Requests\UpdateSketchRequest;
use App\Models\Sketch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SketchController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $perPage = min((int) $request->get('per_page', 20), 100);
        
        $query = Sketch::byUser($userId)
            ->with(['client', 'clientAddress', 'room', 'texture', 'manufacturer', 'color', 'material']);
        
        // Фильтрация
        if ($request->has('client_id')) {
            $query->where('client_id', $request->get('client_id'));
        }
        
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }
        
        $sketches = $query->orderBy('created_at', 'desc')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $sketches,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSketchRequest $request): JsonResponse
    {
        $sketch = Sketch::create($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Чертеж успешно создан',
            'data' => $sketch->load([
                'client', 'clientAddress', 'room',
                'texture', 'manufacturer', 'color', 'material'
            ]),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Sketch $sketch): JsonResponse
    {
        $this->authorize('view', $sketch);
        
        $sketch->load([
            'user', 'client', 'clientAddress', 'room',
            'texture', 'manufacturer', 'color', 'material',
            'walls', 'diagonals', 'vertices', 'innerCutouts',
            'lighting', 'canvas', 'seams', 'images',
            'estimate.items.typeOfWork', 'estimate.items.material'
        ]);
        
        return response()->json([
            'success' => true,
            'data' => $sketch,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSketchRequest $request, Sketch $sketch): JsonResponse
    {
        $this->authorize('update', $sketch);
        
        $sketch->update($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Чертеж успешно обновлен',
            'data' => $sketch->load([
                'client', 'clientAddress', 'room',
                'texture', 'manufacturer', 'color', 'material'
            ]),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Sketch $sketch): JsonResponse
    {
        $this->authorize('delete', $sketch);
        
        $sketch->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Чертеж успешно удален',
        ]);
    }
}

