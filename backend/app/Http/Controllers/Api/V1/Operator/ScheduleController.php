<?php

namespace App\Http\Controllers\Api\V1\Operator;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\ScheduleAccommodation;
use App\Models\VesselAccommodation;
use App\Providers\OperatorServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * Display a listing of schedules.
     */
    public function index(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        
        $query = Schedule::where('operator_id', $operator->id)
            ->with(['route.originPort', 'route.destinationPort', 'vessel', 'accommodations.accommodationClass']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('route_id')) {
            $query->where('route_id', $request->route_id);
        }

        if ($request->has('vessel_id')) {
            $query->where('vessel_id', $request->vessel_id);
        }

        if ($request->has('date_from')) {
            $query->where('departure_date', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('departure_date', '<=', $request->date_to);
        }

        if ($request->boolean('upcoming', false)) {
            $query->where('departure_date', '>=', today());
        }

        $schedules = $query->orderBy('departure_date')
            ->orderBy('departure_time')
            ->paginate($request->input('per_page', 20));

        // Transform schedules to include total_available
        $data = collect($schedules->items())->map(function ($schedule) {
            $scheduleArray = $schedule->toArray();
            $scheduleArray['total_available'] = $schedule->accommodations->sum('available_slots');
            $scheduleArray['total_capacity'] = $schedule->accommodations->sum('total_capacity') 
                ?: $schedule->accommodations->sum('total_slots');
            return $scheduleArray;
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $schedules->currentPage(),
                'last_page' => $schedules->lastPage(),
                'per_page' => $schedules->perPage(),
                'total' => $schedules->total(),
            ],
        ]);
    }

    /**
     * Store a newly created schedule.
     */
    public function store(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $validated = $request->validate([
            'route_id' => 'required|exists:routes,id',
            'vessel_id' => 'required|exists:vessels,id',
            'departure_date' => 'required|date|after_or_equal:today',
            'departure_time' => 'required|date_format:H:i',
            'arrival_time' => 'required|date_format:H:i',
            'status' => 'nullable|in:scheduled,cancelled,delayed,boarding,departed,completed',
            'booking_open_until' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $schedule = Schedule::create([
            'operator_id' => $operator->id,
            ...$validated,
            'status' => $validated['status'] ?? 'scheduled',
        ]);

        // Create schedule accommodations based on vessel accommodations
        $this->createScheduleAccommodations($schedule);

        $schedule->load(['route.originPort', 'route.destinationPort', 'vessel', 'accommodations.accommodationClass']);

        return response()->json([
            'success' => true,
            'message' => 'Schedule created successfully',
            'data' => $schedule,
        ], 201);
    }

    /**
     * Display the specified schedule.
     */
    public function show(Schedule $schedule): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($schedule->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found',
            ], 404);
        }

        $schedule->load(['route.originPort', 'route.destinationPort', 'vessel', 'accommodations.accommodationClass']);

        return response()->json([
            'success' => true,
            'data' => $schedule,
        ]);
    }

    /**
     * Update the specified schedule.
     */
    public function update(Request $request, Schedule $schedule): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($schedule->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found',
            ], 404);
        }

        $validated = $request->validate([
            'route_id' => 'sometimes|exists:routes,id',
            'vessel_id' => 'sometimes|exists:vessels,id',
            'departure_date' => 'sometimes|date',
            'departure_time' => 'sometimes|date_format:H:i',
            'arrival_time' => 'sometimes|date_format:H:i',
            'status' => 'nullable|in:scheduled,cancelled,delayed,boarding,departed,completed',
            'booking_open_until' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        // If vessel changed, update accommodations
        $vesselChanged = isset($validated['vessel_id']) && $validated['vessel_id'] != $schedule->vessel_id;

        $schedule->update($validated);

        if ($vesselChanged) {
            // Remove old accommodations and create new ones
            $schedule->accommodations()->delete();
            $this->createScheduleAccommodations($schedule);
        }

        $schedule->load(['route.originPort', 'route.destinationPort', 'vessel', 'accommodations.accommodationClass']);

        return response()->json([
            'success' => true,
            'message' => 'Schedule updated successfully',
            'data' => $schedule,
        ]);
    }

    /**
     * Remove the specified schedule.
     */
    public function destroy(Schedule $schedule): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($schedule->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found',
            ], 404);
        }

        // Check if schedule has any confirmed bookings
        if ($schedule->bookings()->whereIn('status', ['confirmed', 'completed'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete schedule with confirmed bookings',
            ], 400);
        }

        $schedule->delete();

        return response()->json([
            'success' => true,
            'message' => 'Schedule deleted successfully',
        ]);
    }

    /**
     * Update pricing for a schedule.
     */
    public function updatePricing(Request $request, Schedule $schedule): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($schedule->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found',
            ], 404);
        }

        $validated = $request->validate([
            'accommodations' => 'required|array',
            'accommodations.*.id' => 'required|exists:schedule_accommodations,id',
            'accommodations.*.adult_price' => 'required|numeric|min:0',
            'accommodations.*.child_price' => 'nullable|numeric|min:0',
            'accommodations.*.infant_price' => 'nullable|numeric|min:0',
        ]);

        foreach ($validated['accommodations'] as $accommodation) {
            $updateData = ['adult_price' => $accommodation['adult_price']];
            
            if (isset($accommodation['child_price'])) {
                $updateData['child_price'] = $accommodation['child_price'];
            }
            if (isset($accommodation['infant_price'])) {
                $updateData['infant_price'] = $accommodation['infant_price'];
            }
            
            ScheduleAccommodation::where('id', $accommodation['id'])
                ->where('schedule_id', $schedule->id)
                ->update($updateData);
        }

        $schedule->load(['accommodations.accommodationClass']);

        return response()->json([
            'success' => true,
            'message' => 'Pricing updated successfully',
            'data' => $schedule,
        ]);
    }

    /**
     * Update schedule status.
     */
    public function updateStatus(Request $request, Schedule $schedule): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($schedule->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found',
            ], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:scheduled,cancelled,delayed,boarding,departed,completed',
        ]);

        $schedule->update(['status' => $validated['status']]);

        return response()->json([
            'success' => true,
            'message' => 'Status updated successfully',
            'data' => $schedule,
        ]);
    }

    /**
     * Get schedule manifest.
     */
    public function manifest(Schedule $schedule): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($schedule->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found',
            ], 404);
        }

        $schedule->load([
            'route.originPort',
            'route.destinationPort',
            'vessel',
            'bookings' => function ($query) {
                $query->whereIn('status', ['confirmed', 'completed'])
                    ->with(['passengers.accommodationClass', 'passengers.ticket']);
            },
        ]);

        $passengers = $schedule->bookings->flatMap->passengers;

        $summary = [
            'total_passengers' => $passengers->count(),
            'checked_in' => $passengers->where('boarding_status', 'checked_in')->count(),
            'boarded' => $passengers->where('boarding_status', 'boarded')->count(),
            'by_type' => [
                'adult' => $passengers->where('type.value', 'adult')->count(),
                'child' => $passengers->where('type.value', 'child')->count(),
                'infant' => $passengers->where('type.value', 'infant')->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'schedule' => $schedule,
                'summary' => $summary,
                'passengers' => $passengers->values(),
            ],
        ]);
    }

    /**
     * Create schedule accommodations from vessel accommodations.
     */
    private function createScheduleAccommodations(Schedule $schedule): void
    {
        $vesselAccommodations = VesselAccommodation::where('vessel_id', $schedule->vessel_id)
            ->with('accommodationClass')
            ->get();

        foreach ($vesselAccommodations as $va) {
            $adultPrice = $va->getEffectivePrice();
            ScheduleAccommodation::create([
                'schedule_id' => $schedule->id,
                'vessel_accommodation_id' => $va->id,
                'accommodation_class_id' => $va->accommodation_class_id,
                'adult_price' => $adultPrice,
                'child_price' => $adultPrice * 0.5, // Default 50% of adult price
                'infant_price' => 0, // Default free for infants
                'available_slots' => $va->capacity,
                'total_slots' => $va->capacity,
                'total_capacity' => $va->capacity,
                'status' => 'available',
            ]);
        }
    }
}
