<?php

namespace App\Http\Controllers\Api\V1\Passenger;

use App\Http\Controllers\Controller;
use App\Models\Port;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\ScheduleAccommodation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * Get list of ports for search dropdowns.
     */
    public function ports(Request $request): JsonResponse
    {
        $query = Port::query()->active();

        // If operator is set, scope to operator. Otherwise get all active ports.
        // The BelongsToOperator trait handles this automatically.

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('city', 'ilike', "%{$search}%")
                    ->orWhere('code', 'ilike', "%{$search}%");
            });
        }

        $ports = $query->orderBy('name')
            ->get(['id', 'name', 'code', 'city', 'province', 'operator_id']);

        return response()->json([
            'success' => true,
            'data' => $ports->map(fn($port) => [
                'id' => $port->id,
                'name' => $port->name,
                'code' => $port->code,
                'city' => $port->city,
                'province' => $port->province,
                'display_name' => $port->getFullName(),
            ]),
        ]);
    }

    /**
     * Get list of routes.
     */
    public function routes(Request $request): JsonResponse
    {
        $query = Route::query()
            ->active()
            ->with(['originPort', 'destinationPort']);

        if ($request->has('origin_port_id')) {
            $query->where('origin_port_id', $request->input('origin_port_id'));
        }

        if ($request->has('destination_port_id')) {
            $query->where('destination_port_id', $request->input('destination_port_id'));
        }

        $routes = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $routes->map(fn($route) => [
                'id' => $route->id,
                'name' => $route->getDisplayName(),
                'code' => $route->code,
                'origin_port' => [
                    'id' => $route->originPort->id,
                    'name' => $route->originPort->name,
                    'code' => $route->originPort->code,
                ],
                'destination_port' => [
                    'id' => $route->destinationPort->id,
                    'name' => $route->destinationPort->name,
                    'code' => $route->destinationPort->code,
                ],
                'distance_km' => $route->distance_km,
                'duration' => $route->getDurationFormatted(),
            ]),
        ]);
    }

    /**
     * Search for available schedules.
     */
    public function search(Request $request): JsonResponse
    {
        // Merge 'date' into 'departure_date' if provided (for frontend compatibility)
        if ($request->has('date') && !$request->has('departure_date')) {
            $request->merge(['departure_date' => $request->input('date')]);
        }

        $request->validate([
            'origin_port_id' => 'required|integer|exists:ports,id',
            'destination_port_id' => 'required|integer|exists:ports,id',
            'departure_date' => 'required|date|after_or_equal:today',
            'passengers' => 'nullable|integer|min:1|max:50',
            'adults' => 'nullable|integer|min:1|max:20',
            'children' => 'nullable|integer|min:0|max:20',
            'infants' => 'nullable|integer|min:0|max:10',
        ]);

        $originPortId = $request->input('origin_port_id');
        $destinationPortId = $request->input('destination_port_id');
        $departureDate = $request->input('departure_date');
        
        // Calculate total passengers from adults/children or use passengers param
        $adults = $request->input('adults', 1);
        $children = $request->input('children', 0);
        $infants = $request->input('infants', 0);
        $passengers = $request->input('passengers', $adults + $children); // infants don't need seats

        $schedules = Schedule::query()
            ->upcoming()
            ->forRoute($originPortId, $destinationPortId)
            ->forDate($departureDate)
            ->with([
                'route.originPort',
                'route.destinationPort',
                'vessel',
                'accommodations.accommodationClass',
                'operator',
            ])
            ->orderBy('departure_time')
            ->get();

        // Filter out schedules without available capacity
        $schedules = $schedules->filter(function ($schedule) use ($passengers) {
            return $schedule->canBook() && $schedule->getTotalAvailableSlots() >= $passengers;
        });

        return response()->json([
            'success' => true,
            'data' => $schedules->values()->map(fn($schedule) => $this->formatSchedule($schedule)),
            'meta' => [
                'origin_port' => Port::find($originPortId)?->name,
                'destination_port' => Port::find($destinationPortId)?->name,
                'departure_date' => $departureDate,
                'passengers' => $passengers,
                'total_schedules' => $schedules->count(),
            ],
        ]);
    }

    /**
     * Get schedule details.
     */
    public function show(Schedule $schedule): JsonResponse
    {
        $schedule->load([
            'route.originPort',
            'route.destinationPort',
            'vessel',
            'accommodations.vesselAccommodation.accommodationClass',
            'accommodations.vesselAccommodation.section',
            'accommodations.accommodationClass', // Fallback if vesselAccommodation not set
            'operator',
        ]);

        if (!$schedule->canBook()) {
            return response()->json([
                'success' => false,
                'message' => 'This schedule is not available for booking',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatScheduleDetailed($schedule),
        ]);
    }

    /**
     * Format schedule for list view.
     */
    private function formatSchedule(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'operator' => [
                'id' => $schedule->operator->id,
                'name' => $schedule->operator->name,
                'slug' => $schedule->operator->slug,
            ],
            'route' => [
                'id' => $schedule->route->id,
                'name' => $schedule->route->getDisplayName(),
                'origin_port' => [
                    'id' => $schedule->route->originPort->id,
                    'name' => $schedule->route->originPort->name,
                    'code' => $schedule->route->originPort->code,
                ],
                'destination_port' => [
                    'id' => $schedule->route->destinationPort->id,
                    'name' => $schedule->route->destinationPort->name,
                    'code' => $schedule->route->destinationPort->code,
                ],
                'duration' => $schedule->route->getDurationFormatted(),
            ],
            'vessel' => [
                'id' => $schedule->vessel->id,
                'name' => $schedule->vessel->name,
                'type' => $schedule->vessel->type,
            ],
            'departure_date' => $schedule->departure_date->format('Y-m-d'),
            'departure_time' => $schedule->departure_time->format('H:i'),
            'arrival_time' => $schedule->arrival_time->format('H:i'),
            'status' => $schedule->status->value,
            'available_slots' => $schedule->getTotalAvailableSlots(),
            'lowest_price' => $schedule->getLowestPrice(),
            'can_book' => $schedule->canBook(),
        ];
    }

    /**
     * Format schedule with detailed accommodation info.
     */
    private function formatScheduleDetailed(Schedule $schedule): array
    {
        $data = $this->formatSchedule($schedule);
        
        $data['accommodations'] = $schedule->accommodations->map(function ($acc) {
            $vesselAccommodation = $acc->vesselAccommodation;
            $accommodationClass = $vesselAccommodation?->accommodationClass ?? $acc->accommodationClass;
            $section = $vesselAccommodation?->section;

            return [
                'id' => $acc->id,
                'adult_price' => $acc->adult_price,
                'child_price' => $acc->getEffectiveChildPrice(),
                'infant_price' => $acc->getEffectiveInfantPrice(),
                // Keep 'price' as alias for adult_price for backwards compatibility
                'price' => $acc->adult_price,
                'available_slots' => $acc->available_slots,
                'total_slots' => $acc->total_slots ?? $acc->total_capacity,
                'total_capacity' => $acc->total_capacity,
                'status' => $this->getAccommodationStatus($acc),
                'vessel_accommodation' => $vesselAccommodation ? [
                    'id' => $vesselAccommodation->id,
                    'accommodation_class_id' => $accommodationClass?->id,
                    'accommodation_class' => $accommodationClass ? [
                        'id' => $accommodationClass->id,
                        'name' => $accommodationClass->name,
                        'code' => $accommodationClass->code,
                        'description' => $accommodationClass->description,
                        'amenities' => $accommodationClass->amenities ?? [],
                        'color_code' => $accommodationClass->color_code ?? 'primary',
                        'icon' => $accommodationClass->icon ?? 'mdi-seat',
                    ] : null,
                    'section' => $section ? [
                        'id' => $section->id,
                        'name' => $section->name,
                    ] : null,
                ] : null,
                // Also include direct accommodation_class for backwards compatibility
                'accommodation_class' => $accommodationClass ? [
                    'id' => $accommodationClass->id,
                    'name' => $accommodationClass->name,
                    'code' => $accommodationClass->code,
                    'description' => $accommodationClass->description,
                    'amenities' => $accommodationClass->amenities ?? [],
                ] : null,
            ];
        });

        return $data;
    }

    /**
     * Get accommodation status based on availability.
     */
    private function getAccommodationStatus($acc): string
    {
        if ($acc->status === 'closed' || $acc->status === 'sold_out') {
            return 'sold_out';
        }
        
        if ($acc->available_slots <= 0) {
            return 'sold_out';
        }
        
        if ($acc->available_slots <= 5) {
            return 'limited';
        }
        
        return 'available';
    }
}
