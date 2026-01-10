<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $perPage = min((int) $request->get('per_page', 20), 100);
        
        $query = Group::forUser($userId);
        
        $groups = $query->orderBy('order')->orderBy('name')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $groups,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'order' => 'nullable|integer|min:0',
        ]);

        $validated['user_id'] = auth()->id();
        
        $group = Group::create($validated);
        
        return response()->json([
            'success' => true,
            'message' => 'Группа успешно создана',
            'data' => $group,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Group $group): JsonResponse
    {
        $this->authorize('view', $group);
        
        return response()->json([
            'success' => true,
            'data' => $group->load(['typesOfWork']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Group $group): JsonResponse
    {
        $this->authorize('update', $group);
        
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'order' => 'nullable|integer|min:0',
        ]);
        
        $group->update($validated);
        
        return response()->json([
            'success' => true,
            'message' => 'Группа успешно обновлена',
            'data' => $group,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Group $group): JsonResponse
    {
        $this->authorize('delete', $group);
        
        $group->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Группа успешно удалена',
        ]);
    }
}

