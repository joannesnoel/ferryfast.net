<?php

namespace App\Http\Controllers\Api\V1\Operator;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Passenger;
use App\Models\Schedule;
use App\Models\Ticket;
use App\Providers\OperatorServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckInController extends Controller
{
    /**
     * Lookup booking/ticket for check-in.
     */
    public function lookup(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $validated = $request->validate([
            'q' => 'required|string|min:3',
            'schedule_id' => 'nullable|exists:schedules,id',
        ]);

        $query = $validated['q'];
        
        // Check if the query is a JSON QR code
        $decoded = json_decode($query, true);
        if (json_last_error() === JSON_ERROR_NONE && isset($decoded['ticket'])) {
            // QR code format: {"ticket":"TKT-XXXXXXXX","booking":"FT-XXXXXXXX","passenger":ID,"schedule":ID}
            $query = $decoded['ticket'];
        } elseif (json_last_error() === JSON_ERROR_NONE && isset($decoded['booking'])) {
            $query = $decoded['booking'];
        }

        $booking = null;

        // Try to find by ticket number first
        $ticket = Ticket::where('ticket_number', $query)
            ->whereHas('booking', fn($q) => $q->where('operator_id', $operator->id))
            ->with(['booking'])
            ->first();

        if ($ticket) {
            $booking = $ticket->booking;
        }

        // Try to find by booking reference
        if (!$booking) {
            $booking = Booking::where('operator_id', $operator->id)
                ->where('booking_reference', $query)
                ->first();
        }

        // Try to find by passenger name (get first matching booking)
        if (!$booking) {
            $passenger = Passenger::whereHas('booking', fn($q) => $q->where('operator_id', $operator->id))
                ->where(function ($q) use ($query) {
                    $q->where('first_name', 'ilike', "%{$query}%")
                        ->orWhere('last_name', 'ilike', "%{$query}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) ILIKE ?", ["%{$query}%"]);
                })
                ->first();
            
            if ($passenger) {
                $booking = $passenger->booking;
            }
        }

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'No results found',
            ], 404);
        }

        // Load the booking with all relationships
        $booking->load([
            'passengers.accommodationClass',
            'passengers.ticket',
            'schedule.route.originPort',
            'schedule.route.destinationPort',
            'schedule.vessel',
        ]);

        // Format the response to match frontend expectations
        return response()->json([
            'success' => true,
            'data' => $this->formatCheckInResponse($booking),
        ]);
    }

    /**
     * Format booking for check-in response.
     */
    private function formatCheckInResponse(Booking $booking): array
    {
        $passengers = $booking->passengers;
        $checkedInCount = $passengers->filter(fn($p) => $p->isCheckedIn())->count();

        return [
            'booking' => [
                'reference' => $booking->booking_reference,
                'status' => $booking->status->value,
                'payment_status' => $booking->payment_status->value,
                'schedule' => [
                    'id' => $booking->schedule->id,
                    'route' => [
                        'origin' => $booking->schedule->route->originPort->name,
                        'destination' => $booking->schedule->route->destinationPort->name,
                    ],
                    'departure_at' => $booking->schedule->departure_date->format('Y-m-d') . 'T' . $booking->schedule->departure_time->format('H:i:s'),
                    'vessel' => [
                        'name' => $booking->schedule->vessel->name,
                    ],
                ],
            ],
            'passengers' => $passengers->map(fn($p) => [
                'id' => $p->id,
                'ticket_number' => $p->ticket?->ticket_number,
                'name' => $p->getFullName(),
                'type' => $p->type->value,
                'accommodation_class' => $p->accommodationClass?->name ?? 'Standard',
                'boarding_status' => $p->boarding_status->value,
                'checked_in_at' => $p->checked_in_at?->toIso8601String(),
                'id_type' => $p->id_type,
                'id_number' => $p->id_number,
                'id_document_url' => $p->id_document_path ? asset('storage/' . $p->id_document_path) : null,
            ])->values()->toArray(),
            'summary' => [
                'total' => $passengers->count(),
                'checked_in' => $checkedInCount,
                'pending' => $passengers->count() - $checkedInCount,
            ],
        ];
    }

    /**
     * Check in passengers (supports bulk check-in).
     */
    public function checkIn(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $validated = $request->validate([
            'booking_reference' => 'required|string',
            'passenger_ids' => 'required|array|min:1',
            'passenger_ids.*' => 'exists:passengers,id',
            'id_verified' => 'boolean',
        ]);

        // Find booking
        $booking = Booking::where('operator_id', $operator->id)
            ->where('booking_reference', $validated['booking_reference'])
            ->with(['passengers.ticket'])
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
            ], 404);
        }

        // Check if booking is confirmed
        if (!$booking->isConfirmed()) {
            return response()->json([
                'success' => false,
                'message' => 'Booking is not confirmed',
            ], 400);
        }

        $checkedIn = [];
        $errors = [];

        foreach ($validated['passenger_ids'] as $passengerId) {
            $passenger = $booking->passengers->find($passengerId);
            
            if (!$passenger) {
                $errors[] = "Passenger ID {$passengerId} not found in this booking";
                continue;
            }

            if ($passenger->isCheckedIn()) {
                $errors[] = "{$passenger->getFullName()} is already checked in";
                continue;
            }

            // Perform check-in
            $passenger->checkIn(Auth::id());

            // Mark ticket as used if exists
            if ($passenger->ticket) {
                $passenger->ticket->markAsUsed(Auth::id());
            }

            $checkedIn[] = [
                'passenger_id' => $passenger->id,
                'ticket_number' => $passenger->ticket?->ticket_number,
                'checked_in_at' => $passenger->checked_in_at->toIso8601String(),
            ];
        }

        // Reload passengers to get updated counts
        $booking->load('passengers');
        $passengers = $booking->passengers;
        $checkedInCount = $passengers->filter(fn($p) => $p->isCheckedIn())->count();

        return response()->json([
            'success' => true,
            'data' => [
                'checked_in' => $checkedIn,
                'errors' => $errors,
                'summary' => [
                    'total' => $passengers->count(),
                    'checked_in' => $checkedInCount,
                    'pending' => $passengers->count() - $checkedInCount,
                ],
            ],
        ]);
    }

    /**
     * Get manifest for a schedule.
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
            'accommodations.accommodationClass',
        ]);

        $bookings = Booking::where('operator_id', $operator->id)
            ->where('schedule_id', $schedule->id)
            ->whereIn('status', ['confirmed', 'completed'])
            ->with(['passengers.accommodationClass', 'passengers.ticket'])
            ->get();

        $passengers = $bookings->flatMap->passengers;

        $summary = [
            'total_bookings' => $bookings->count(),
            'total_passengers' => $passengers->count(),
            'checked_in' => $passengers->filter(fn($p) => $p->isCheckedIn())->count(),
            'pending' => $passengers->filter(fn($p) => !$p->isCheckedIn())->count(),
            'by_type' => [
                'adult' => $passengers->filter(fn($p) => $p->type->value === 'adult')->count(),
                'child' => $passengers->filter(fn($p) => $p->type->value === 'child')->count(),
                'infant' => $passengers->filter(fn($p) => $p->type->value === 'infant')->count(),
            ],
            'by_class' => $passengers->groupBy('accommodation_class_id')
                ->map(fn($group) => [
                    'class' => $group->first()->accommodationClass?->name ?? 'Unknown',
                    'count' => $group->count(),
                    'checked_in' => $group->filter(fn($p) => $p->isCheckedIn())->count(),
                ])
                ->values(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'schedule' => $schedule,
                'summary' => $summary,
                'passengers' => $passengers->map(fn($p) => [
                    'id' => $p->id,
                    'booking_reference' => $p->booking->booking_reference,
                    'name' => $p->getFullName(),
                    'type' => $p->type->value,
                    'accommodation_class' => $p->accommodationClass?->name,
                    'ticket_number' => $p->ticket?->ticket_number,
                    'boarding_status' => $p->boarding_status->value,
                    'checked_in_at' => $p->checked_in_at?->toIso8601String(),
                ])->values(),
            ],
        ]);
    }
}
