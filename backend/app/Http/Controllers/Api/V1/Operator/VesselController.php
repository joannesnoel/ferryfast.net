<?php

namespace App\Http\Controllers\Api\V1\Operator;

use App\Http\Controllers\Controller;
use App\Models\Vessel;
use App\Models\VesselAccommodation;
use App\Providers\OperatorServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VesselController extends Controller
{
    /**
     * Display a listing of vessels.
     */
    public function index(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        
        $query = Vessel::where('operator_id', $operator->id)
            ->with(['accommodations.accommodationClass']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('code', 'ilike', "%{$search}%");
            });
        }

        $vessels = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $vessels,
        ]);
    }

    /**
     * Store a newly created vessel.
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
                Rule::unique('vessels')->where('operator_id', $operator->id),
            ],
            'type' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'amenities' => 'nullable|array',
            'images' => 'nullable|array',
            'status' => 'nullable|in:active,inactive,maintenance',
        ]);

        $vessel = Vessel::create([
            'operator_id' => $operator->id,
            ...$validated,
            'status' => $validated['status'] ?? 'active',
            'total_capacity' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Vessel created successfully',
            'data' => $vessel,
        ], 201);
    }

    /**
     * Display the specified vessel.
     */
    public function show(Vessel $vessel): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($vessel->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vessel not found',
            ], 404);
        }

        $vessel->load(['accommodations.accommodationClass', 'sections']);

        return response()->json([
            'success' => true,
            'data' => $vessel,
        ]);
    }

    /**
     * Update the specified vessel.
     */
    public function update(Request $request, Vessel $vessel): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($vessel->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vessel not found',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => [
                'sometimes',
                'string',
                'max:10',
                Rule::unique('vessels')->where('operator_id', $operator->id)->ignore($vessel->id),
            ],
            'type' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'amenities' => 'nullable|array',
            'images' => 'nullable|array',
            'status' => 'nullable|in:active,inactive,maintenance',
        ]);

        $vessel->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Vessel updated successfully',
            'data' => $vessel,
        ]);
    }

    /**
     * Remove the specified vessel.
     */
    public function destroy(Vessel $vessel): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($vessel->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vessel not found',
            ], 404);
        }

        // Check if vessel has any active schedules
        if ($vessel->schedules()->whereIn('status', ['scheduled', 'boarding'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete vessel with active schedules',
            ], 400);
        }

        $vessel->delete();

        return response()->json([
            'success' => true,
            'message' => 'Vessel deleted successfully',
        ]);
    }

    /**
     * Get vessel accommodations.
     */
    public function accommodations(Vessel $vessel): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($vessel->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vessel not found',
            ], 404);
        }

        $accommodations = $vessel->accommodations()
            ->with(['accommodationClass', 'section'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $accommodations,
        ]);
    }

    /**
     * Store a new vessel accommodation.
     */
    public function storeAccommodation(Request $request, Vessel $vessel): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($vessel->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vessel not found',
            ], 404);
        }

        $validated = $request->validate([
            'accommodation_class_id' => 'required|exists:accommodation_classes,id',
            'vessel_section_id' => 'nullable|exists:vessel_sections,id',
            'capacity' => 'required|integer|min:1',
            'default_price' => 'nullable|numeric|min:0',
            'has_seat_numbers' => 'boolean',
            'seat_prefix' => 'nullable|string|max:10',
        ]);

        $accommodation = VesselAccommodation::create([
            'vessel_id' => $vessel->id,
            ...$validated,
        ]);

        // Update vessel total capacity
        $vessel->updateTotalCapacity();

        return response()->json([
            'success' => true,
            'message' => 'Accommodation added successfully',
            'data' => $accommodation->load('accommodationClass'),
        ], 201);
    }

    /**
     * Update a vessel accommodation.
     */
    public function updateAccommodation(Request $request, Vessel $vessel, VesselAccommodation $accommodation): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($vessel->operator_id !== $operator->id || $accommodation->vessel_id !== $vessel->id) {
            return response()->json([
                'success' => false,
                'message' => 'Accommodation not found',
            ], 404);
        }

        $validated = $request->validate([
            'accommodation_class_id' => 'sometimes|exists:accommodation_classes,id',
            'vessel_section_id' => 'nullable|exists:vessel_sections,id',
            'capacity' => 'sometimes|integer|min:1',
            'default_price' => 'nullable|numeric|min:0',
            'has_seat_numbers' => 'boolean',
            'seat_prefix' => 'nullable|string|max:10',
        ]);

        $accommodation->update($validated);

        // Update vessel total capacity
        $vessel->updateTotalCapacity();

        return response()->json([
            'success' => true,
            'message' => 'Accommodation updated successfully',
            'data' => $accommodation->load('accommodationClass'),
        ]);
    }

    /**
     * Delete a vessel accommodation.
     */
    public function destroyAccommodation(Vessel $vessel, VesselAccommodation $accommodation): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($vessel->operator_id !== $operator->id || $accommodation->vessel_id !== $vessel->id) {
            return response()->json([
                'success' => false,
                'message' => 'Accommodation not found',
            ], 404);
        }

        $accommodation->delete();

        // Update vessel total capacity
        $vessel->updateTotalCapacity();

        return response()->json([
            'success' => true,
            'message' => 'Accommodation deleted successfully',
        ]);
    }
}
