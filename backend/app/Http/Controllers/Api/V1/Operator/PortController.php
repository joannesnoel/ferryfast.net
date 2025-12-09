<?php

namespace App\Http\Controllers\Api\V1\Operator;

use App\Http\Controllers\Controller;
use App\Models\Port;
use App\Providers\OperatorServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PortController extends Controller
{
    /**
     * Display a listing of ports.
     */
    public function index(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        
        $query = Port::where('operator_id', $operator->id);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('code', 'ilike', "%{$search}%")
                    ->orWhere('city', 'ilike', "%{$search}%");
            });
        }

        $ports = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $ports,
        ]);
    }

    /**
     * Store a newly created port.
     */
    public function store(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('ports')->where('operator_id', $operator->id),
            ],
            'city' => 'required|string|max:255',
            'province' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'timezone' => 'nullable|string|max:50',
            'facilities' => 'nullable|array',
            'contact_info' => 'nullable|array',
            'status' => 'nullable|in:active,inactive',
        ]);

        $port = Port::create([
            'operator_id' => $operator->id,
            ...$validated,
            'status' => $validated['status'] ?? 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Port created successfully',
            'data' => $port,
        ], 201);
    }

    /**
     * Display the specified port.
     */
    public function show(Port $port): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($port->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Port not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $port,
        ]);
    }

    /**
     * Update the specified port.
     */
    public function update(Request $request, Port $port): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($port->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Port not found',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => [
                'sometimes',
                'string',
                'max:10',
                Rule::unique('ports')->where('operator_id', $operator->id)->ignore($port->id),
            ],
            'city' => 'sometimes|string|max:255',
            'province' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'timezone' => 'nullable|string|max:50',
            'facilities' => 'nullable|array',
            'contact_info' => 'nullable|array',
            'status' => 'nullable|in:active,inactive',
        ]);

        $port->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Port updated successfully',
            'data' => $port,
        ]);
    }

    /**
     * Remove the specified port.
     */
    public function destroy(Port $port): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($port->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Port not found',
            ], 404);
        }

        // Check if port is used in any routes
        if ($port->originRoutes()->exists() || $port->destinationRoutes()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete port that is used in routes',
            ], 400);
        }

        $port->delete();

        return response()->json([
            'success' => true,
            'message' => 'Port deleted successfully',
        ]);
    }
}
