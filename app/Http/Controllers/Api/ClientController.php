<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $perPage = min((int) $request->get('per_page', 20), 100);
        
        $query = Client::where('user_id', $userId)
            ->with(['addresses', 'sketches', 'estimates']);
        
        // Поиск по имени
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where('name', 'like', "%{$search}%");
        }
        
        $clients = $query->orderBy('name')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $clients,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreClientRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Клиент успешно создан',
            'data' => $client->load(['addresses']),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Client $client): JsonResponse
    {
        $this->authorize('view', $client);
        
        return response()->json([
            'success' => true,
            'data' => $client->load(['addresses.rooms', 'sketches', 'estimates']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StoreClientRequest $request, Client $client): JsonResponse
    {
        $this->authorize('update', $client);
        
        $client->update($request->validated());
        
        return response()->json([
            'success' => true,
            'message' => 'Клиент успешно обновлен',
            'data' => $client->load(['addresses']),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Client $client): JsonResponse
    {
        $this->authorize('delete', $client);
        
        $client->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Клиент успешно удален',
        ]);
    }
}

