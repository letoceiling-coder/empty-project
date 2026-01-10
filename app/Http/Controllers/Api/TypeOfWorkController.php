<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTypeOfWorkRequest;
use App\Http\Requests\UpdateTypeOfWorkRequest;
use App\Models\TypeOfWork;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TypeOfWorkController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $perPage = min((int) $request->get('per_page', 20), 100);
        
        $query = TypeOfWork::forUser($userId)
            ->with(['group', 'kind', 'unit'])
            ->where('active', true);
        
        // Фильтрация
        if ($request->has('kind_id')) {
            $query->where('kind_id', $request->get('kind_id'));
        }
        
        if ($request->has('group_id')) {
            $query->where('group_id', $request->get('group_id'));
        }
        
        $typesOfWork = $query->orderBy('order')->orderBy('name')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $typesOfWork,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTypeOfWorkRequest $request): JsonResponse
    {
        $typeOfWork = TypeOfWork::create($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Тип работы успешно создан',
            'data' => $typeOfWork->load(['group', 'kind', 'unit']),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(TypeOfWork $typeOfWork): JsonResponse
    {
        $this->authorize('view', $typeOfWork);
        
        return response()->json([
            'success' => true,
            'data' => $typeOfWork->load(['group', 'kind', 'unit', 'user']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTypeOfWorkRequest $request, TypeOfWork $typeOfWork): JsonResponse
    {
        $this->authorize('update', $typeOfWork);
        
        $typeOfWork->update($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Тип работы успешно обновлен',
            'data' => $typeOfWork->load(['group', 'kind', 'unit']),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TypeOfWork $typeOfWork): JsonResponse
    {
        $this->authorize('delete', $typeOfWork);
        
        $typeOfWork->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Тип работы успешно удален',
        ]);
    }
}

