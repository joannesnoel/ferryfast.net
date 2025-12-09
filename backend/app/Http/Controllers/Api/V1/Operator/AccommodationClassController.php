<?php

namespace App\Http\Controllers\Api\V1\Operator;

use App\Http\Controllers\Controller;
use App\Models\AccommodationClass;
use App\Providers\OperatorServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccommodationClassController extends Controller
{
    /**
     * Display a listing of accommodation classes.
     */
    public function index(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        
        $query = AccommodationClass::where('operator_id', $operator->id);

        if ($request->has('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        $classes = $query->ordered()->get();

        return response()->json([
            'success' => true,
            'data' => $classes,
        ]);
    }

    /**
     * Store a newly created accommodation class.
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
                Rule::unique('accommodation_classes')->where('operator_id', $operator->id),
            ],
            'description' => 'nullable|string',
            'amenities' => 'nullable|array',
            'default_price' => 'nullable|numeric|min:0',
            'color_code' => 'nullable|string|max:7',
            'icon' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $class = AccommodationClass::create([
            'operator_id' => $operator->id,
            ...$validated,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Accommodation class created successfully',
            'data' => $class,
        ], 201);
    }

    /**
     * Display the specified accommodation class.
     */
    public function show(AccommodationClass $accommodationClass): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($accommodationClass->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Accommodation class not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $accommodationClass,
        ]);
    }

    /**
     * Update the specified accommodation class.
     */
    public function update(Request $request, AccommodationClass $accommodationClass): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($accommodationClass->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Accommodation class not found',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => [
                'sometimes',
                'string',
                'max:10',
                Rule::unique('accommodation_classes')->where('operator_id', $operator->id)->ignore($accommodationClass->id),
            ],
            'description' => 'nullable|string',
            'amenities' => 'nullable|array',
            'default_price' => 'nullable|numeric|min:0',
            'color_code' => 'nullable|string|max:7',
            'icon' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $accommodationClass->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Accommodation class updated successfully',
            'data' => $accommodationClass,
        ]);
    }

    /**
     * Remove the specified accommodation class.
     */
    public function destroy(AccommodationClass $accommodationClass): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($accommodationClass->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Accommodation class not found',
            ], 404);
        }

        // Check if class is used in any vessel accommodations
        if ($accommodationClass->vesselAccommodations()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete accommodation class that is in use',
            ], 400);
        }

        $accommodationClass->delete();

        return response()->json([
            'success' => true,
            'message' => 'Accommodation class deleted successfully',
        ]);
    }
}
