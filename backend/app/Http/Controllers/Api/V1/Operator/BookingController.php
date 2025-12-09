<?php

namespace App\Http\Controllers\Api\V1\Operator;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Providers\OperatorServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    /**
     * Display a listing of bookings.
     */
    public function index(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        
        $query = Booking::where('operator_id', $operator->id)
            ->with(['schedule.route.originPort', 'schedule.route.destinationPort', 'schedule.vessel', 'user', 'passengers']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->has('schedule_id')) {
            $query->where('schedule_id', $request->schedule_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('booking_reference', 'ilike', "%{$search}%")
                    ->orWhere('contact_name', 'ilike', "%{$search}%")
                    ->orWhere('contact_email', 'ilike', "%{$search}%")
                    ->orWhere('contact_phone', 'ilike', "%{$search}%");
            });
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $bookings = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 20));

        // Add check-in summary to each booking
        $data = collect($bookings->items())->map(function ($booking) {
            $bookingArray = $booking->toArray();
            $passengers = $booking->passengers;
            $checkedIn = $passengers->filter(fn($p) => $p->isCheckedIn())->count();
            $bookingArray['check_in_summary'] = [
                'total' => $passengers->count(),
                'checked_in' => $checkedIn,
                'pending' => $passengers->count() - $checkedIn,
            ];
            // Remove full passengers array from list response to reduce payload
            unset($bookingArray['passengers']);
            return $bookingArray;
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'per_page' => $bookings->perPage(),
                'total' => $bookings->total(),
            ],
        ]);
    }

    /**
     * Display the specified booking.
     */
    public function show(Booking $booking): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($booking->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
            ], 404);
        }

        $booking->load([
            'schedule.route.originPort',
            'schedule.route.destinationPort',
            'schedule.vessel',
            'passengers.accommodationClass',
            'passengers.ticket',
            'payments',
            'user',
        ]);

        return response()->json([
            'success' => true,
            'data' => $booking,
        ]);
    }

    /**
     * Cancel a booking.
     */
    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($booking->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
            ], 404);
        }

        if (!$booking->canCancel()) {
            return response()->json([
                'success' => false,
                'message' => 'Booking cannot be cancelled',
            ], 400);
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $booking->cancel($validated['reason'] ?? 'Cancelled by operator');

        // Release slots
        foreach ($booking->passengers as $passenger) {
            if ($passenger->slot) {
                $passenger->slot->scheduleAccommodation->incrementSlots();
            }
            
            // Cancel ticket if exists
            if ($passenger->ticket) {
                $passenger->ticket->cancel();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully',
            'data' => $booking->fresh(),
        ]);
    }

    /**
     * Process a refund for a booking.
     */
    public function refund(Request $request, Booking $booking): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        if ($booking->operator_id !== $operator->id) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
            ], 404);
        }

        if (!$booking->isCancelled()) {
            return response()->json([
                'success' => false,
                'message' => 'Only cancelled bookings can be refunded',
            ], 400);
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0|max:' . $booking->total_amount,
            'reason' => 'nullable|string|max:500',
        ]);

        // Create refund payment record
        $booking->payments()->create([
            'amount' => -$validated['amount'],
            'currency' => $booking->currency,
            'status' => 'completed',
            'payment_method' => 'refund',
            'reference_number' => 'REF-' . strtoupper(uniqid()),
            'notes' => $validated['reason'] ?? 'Refund processed',
            'processed_at' => now(),
        ]);

        $booking->update(['payment_status' => 'refunded']);

        return response()->json([
            'success' => true,
            'message' => 'Refund processed successfully',
            'data' => $booking->fresh(['payments']),
        ]);
    }
}
