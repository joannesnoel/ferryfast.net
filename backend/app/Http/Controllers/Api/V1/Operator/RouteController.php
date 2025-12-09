<?php

namespace App\Http\Controllers\Api\V1\Operator;

use App\Http\Controllers\Controller;
use App\Models\Route;
use App\Providers\OperatorServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RouteController extends Controller
{
    /**
     * Display a listing of routes.
     */
    public function index(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        
        $query = Route::where('operator_id', $operator->id)
            ->with(['originPort', 'destinationPort']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('code', 'ilike', "%{$search}%")
                    ->orWhereHas('originPort', fn($q) => $q->where('name', 'ilike', "%{$search}%"))
                    ->orWhereHas('destinationPort', fn($q) => $q->where('name', 'ilike', "%{$search}%"));
            });
        }

        $routes = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $routes,
        ]);
    }

    /**
     * Store a newly created route.
     */
    public function store(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $validated = $request->validate([
            'origin_port_id' => 'required|exists:ports,id',
            'destination_port_id' => 'required|exists:ports,id|different:origin_port_id',
            'name' => 'nullable|string|max:255',
            'code' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('routes')->where('operator_id', $operator->id),
            ],
            'distance_km' => 'nullable|numeric|min:0',
            'base_duration_minutes' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
        ]);

        $route = Route::create([
            'operator_id' => $operator->id,
            ...$validated,
            'status' => $validated['status'] ?? 'active',
        ]);

        $route->load(['originPort', 'destinationPort']);

        return response()->json([
            'success' => true,
            'message' => 'Route created successfully',
            'data' => $route,
        ], 201);
    }

    /**
     * Display the specified route.
     */
    public function show(Route $route): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($route->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Route not found',
            ], 404);
        }

        $route->load(['originPort', 'destinationPort']);

        return response()->json([
            'success' => true,
            'data' => $route,
        ]);
    }

    /**
     * Update the specified route.
     */
    public function update(Request $request, Route $route): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($route->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Route not found',
            ], 404);
        }

        $validated = $request->validate([
            'origin_port_id' => 'sometimes|exists:ports,id',
            'destination_port_id' => 'sometimes|exists:ports,id|different:origin_port_id',
            'name' => 'nullable|string|max:255',
            'code' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('routes')->where('operator_id', $operator->id)->ignore($route->id),
            ],
            'distance_km' => 'nullable|numeric|min:0',
            'base_duration_minutes' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
        ]);

        $route->update($validated);
        $route->load(['originPort', 'destinationPort']);

        return response()->json([
            'success' => true,
            'message' => 'Route updated successfully',
            'data' => $route,
        ]);
    }

    /**
     * Remove the specified route.
     */
    public function destroy(Route $route): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($route->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Route not found',
            ], 404);
        }

        // Check if route has any schedules
        if ($route->schedules()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete route with existing schedules',
            ], 400);
        }

        $route->delete();

        return response()->json([
            'success' => true,
            'message' => 'Route deleted successfully',
        ]);
    }
}
