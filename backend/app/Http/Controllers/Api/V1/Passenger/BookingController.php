<?php

namespace App\Http\Controllers\Api\V1\Passenger;

use App\Enums\BookingStatus;
use App\Enums\PassengerType;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Passenger;
use App\Models\Schedule;
use App\Models\ScheduleAccommodation;
use App\Models\Ticket;
use App\Providers\OperatorServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    /**
     * Create a new booking.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'schedule_id' => 'required|integer|exists:schedules,id',
            'contact_name' => 'required|string|max:255',
            'contact_email' => 'required|email|max:255',
            'contact_phone' => 'required|string|max:50',
            'adult_count' => 'required|integer|min:1|max:20',
            'child_count' => 'nullable|integer|min:0|max:20',
            'infant_count' => 'nullable|integer|min:0|max:10',
            'accommodations' => 'required|array',
            'accommodations.*.schedule_accommodation_id' => 'required|integer|exists:schedule_accommodations,id',
            'accommodations.*.quantity' => 'nullable|integer|min:0',
            'accommodations.*.adult_quantity' => 'nullable|integer|min:0',
            'accommodations.*.child_quantity' => 'nullable|integer|min:0',
            'accommodations.*.infant_quantity' => 'nullable|integer|min:0',
        ]);

        $operator = OperatorServiceProvider::getOperator();
        if (!$operator) {
            return response()->json([
                'success' => false,
                'message' => 'Operator context required for booking',
            ], 400);
        }

        $schedule = Schedule::find($request->input('schedule_id'));
        
        if (!$schedule || !$schedule->canBook()) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule is not available for booking',
            ], 400);
        }

        $adultCount = $request->input('adult_count', 1);
        $childCount = $request->input('child_count', 0);
        $infantCount = $request->input('infant_count', 0);
        $totalPassengers = $adultCount + $childCount + $infantCount;

        // Validate accommodations and calculate pricing
        $accommodations = $request->input('accommodations');
        $totalSlots = 0;
        $subtotal = 0;
        $accommodationDetails = [];

        foreach ($accommodations as $acc) {
            $scheduleAcc = ScheduleAccommodation::find($acc['schedule_accommodation_id']);
            
            if (!$scheduleAcc || $scheduleAcc->schedule_id !== $schedule->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid accommodation selection',
                ], 400);
            }

            // Get quantities per passenger type (default to all adults if not specified)
            $adultQty = $acc['adult_quantity'] ?? $acc['quantity'] ?? 0;
            $childQty = $acc['child_quantity'] ?? 0;
            $infantQty = $acc['infant_quantity'] ?? 0;
            $totalQty = $adultQty + $childQty + $infantQty;

            // For backwards compatibility, if only 'quantity' is provided
            if (!isset($acc['adult_quantity']) && isset($acc['quantity'])) {
                $totalQty = $acc['quantity'];
                $adultQty = $acc['quantity']; // Assume all are adults
            }

            if ($scheduleAcc->available_slots < ($adultQty + $childQty)) {
                return response()->json([
                    'success' => false,
                    'message' => "Not enough slots available for {$scheduleAcc->accommodationClass->name}",
                ], 400);
            }

            $totalSlots += ($adultQty + $childQty); // Infants don't need slots
            
            // Calculate price per passenger type
            $adultTotal = $scheduleAcc->getPriceForType('adult') * $adultQty;
            $childTotal = $scheduleAcc->getPriceForType('child') * $childQty;
            $infantTotal = $scheduleAcc->getPriceForType('infant') * $infantQty;
            $accSubtotal = $adultTotal + $childTotal + $infantTotal;
            
            $subtotal += $accSubtotal;
            
            $accommodationDetails[] = [
                'schedule_accommodation' => $scheduleAcc,
                'adult_quantity' => $adultQty,
                'child_quantity' => $childQty,
                'infant_quantity' => $infantQty,
                'quantity' => $totalQty,
                'adult_price' => $scheduleAcc->getPriceForType('adult'),
                'child_price' => $scheduleAcc->getPriceForType('child'),
                'infant_price' => $scheduleAcc->getPriceForType('infant'),
                'subtotal' => $accSubtotal,
            ];
        }

        // Infants don't need separate slots
        $requiredSlots = $adultCount + $childCount;
        if ($totalSlots < $requiredSlots) {
            return response()->json([
                'success' => false,
                'message' => 'Selected accommodations do not have enough capacity for passengers',
            ], 400);
        }

        // Calculate fees
        $platformFee = $this->calculatePlatformFee($subtotal);
        $totalAmount = $subtotal + $platformFee;

        // Create booking in transaction
        try {
            $booking = DB::transaction(function () use (
                $operator, $schedule, $request, $adultCount, $childCount, $infantCount,
                $totalPassengers, $subtotal, $platformFee, $totalAmount, $accommodationDetails
            ) {
                // Create booking
                $booking = Booking::create([
                    'operator_id' => $operator->id,
                    'schedule_id' => $schedule->id,
                    'user_id' => auth()->id(),
                    'contact_name' => $request->input('contact_name'),
                    'contact_email' => $request->input('contact_email'),
                    'contact_phone' => $request->input('contact_phone'),
                    'adult_count' => $adultCount,
                    'child_count' => $childCount,
                    'infant_count' => $infantCount,
                    'total_passengers' => $totalPassengers,
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'platform_fee' => $platformFee,
                    'total_amount' => $totalAmount,
                    'currency' => 'PHP',
                    'status' => BookingStatus::PENDING,
                    'payment_status' => PaymentStatus::PENDING,
                    'expires_at' => now()->addMinutes(30),
                    'booked_at' => now(),
                    'source' => 'web',
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                // Reserve slots
                foreach ($accommodationDetails as $detail) {
                    $detail['schedule_accommodation']->decrement('available_slots', $detail['quantity']);
                }

                return $booking;
            });

            $booking->load(['schedule.route.originPort', 'schedule.route.destinationPort', 'schedule.vessel']);

            return response()->json([
                'success' => true,
                'message' => 'Booking created successfully',
                'data' => [
                    'booking_reference' => $booking->booking_reference,
                    'expires_at' => $booking->expires_at->toIso8601String(),
                    'total_amount' => $booking->total_amount,
                    'booking' => $this->formatBooking($booking),
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create booking: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get booking by reference.
     */
    public function show(string $reference): JsonResponse
    {
        $booking = Booking::where('booking_reference', $reference)
            ->with([
                'schedule.route.originPort',
                'schedule.route.destinationPort',
                'schedule.vessel',
                'passengers.accommodationClass',
                'passengers.ticket',
                'operator',
            ])
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatBookingDetailed($booking),
        ]);
    }

    /**
     * Add passengers to booking.
     */
    public function addPassengers(Request $request, string $reference): JsonResponse
    {
        $booking = Booking::where('booking_reference', $reference)->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
            ], 404);
        }

        if (!$booking->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Passengers can only be added to pending bookings',
            ], 400);
        }

        if ($booking->isExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'Booking has expired',
            ], 400);
        }

        $request->validate([
            'passengers' => 'required|array',
            'passengers.*.type' => 'required|in:adult,child,infant',
            'passengers.*.first_name' => 'required|string|max:100',
            'passengers.*.last_name' => 'required|string|max:100',
            'passengers.*.gender' => 'nullable|in:male,female,other',
            'passengers.*.birthdate' => 'nullable|date|before:today',
            'passengers.*.nationality' => 'nullable|string|max:100',
            'passengers.*.schedule_accommodation_id' => 'required|integer',
            'passengers.*.id_type' => 'nullable|string|max:50',
            'passengers.*.id_number' => 'nullable|string|max:50',
            'passengers.*.special_requests' => 'nullable|string|max:500',
            'passengers.*.requires_assistance' => 'nullable|boolean',
        ]);

        $passengers = $request->input('passengers');
        
        // Validate passenger counts
        $adultCount = collect($passengers)->where('type', 'adult')->count();
        $childCount = collect($passengers)->where('type', 'child')->count();
        $infantCount = collect($passengers)->where('type', 'infant')->count();

        if ($adultCount !== $booking->adult_count || 
            $childCount !== $booking->child_count || 
            $infantCount !== $booking->infant_count) {
            return response()->json([
                'success' => false,
                'message' => 'Passenger counts do not match booking',
            ], 400);
        }

        try {
            DB::transaction(function () use ($booking, $passengers) {
                // Delete existing passengers if any
                $booking->passengers()->delete();

                foreach ($passengers as $index => $passengerData) {
                    $scheduleAcc = ScheduleAccommodation::find($passengerData['schedule_accommodation_id']);
                    
                    // Calculate fare based on passenger type
                    $fareAmount = $scheduleAcc ? $scheduleAcc->getPriceForType($passengerData['type']) : 0;
                    
                    Passenger::create([
                        'booking_id' => $booking->id,
                        'type' => PassengerType::from($passengerData['type']),
                        'accommodation_class_id' => $scheduleAcc?->accommodation_class_id,
                        'fare_amount' => $fareAmount,
                        'first_name' => $passengerData['first_name'],
                        'last_name' => $passengerData['last_name'],
                        'gender' => $passengerData['gender'] ?? null,
                        'birthdate' => $passengerData['birthdate'] ?? null,
                        'nationality' => $passengerData['nationality'] ?? 'Filipino',
                        'id_type' => $passengerData['id_type'] ?? null,
                        'id_number' => $passengerData['id_number'] ?? null,
                        'special_requests' => $passengerData['special_requests'] ?? null,
                        'requires_assistance' => $passengerData['requires_assistance'] ?? false,
                    ]);
                }
            });

            $booking->load('passengers.accommodationClass');

            return response()->json([
                'success' => true,
                'message' => 'Passengers added successfully',
                'data' => [
                    'passengers' => $booking->passengers->map(fn($p) => [
                        'id' => $p->id,
                        'type' => $p->type->value,
                        'full_name' => $p->getFullName(),
                        'requires_id' => $p->requiresId(),
                        'has_valid_id' => $p->hasValidId(),
                        'accommodation' => $p->accommodationClass?->name,
                        'fare_amount' => $p->fare_amount,
                    ]),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add passengers: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload ID document for passenger.
     */
    public function uploadId(Request $request, string $reference, Passenger $passenger): JsonResponse
    {
        $booking = Booking::where('booking_reference', $reference)->first();

        if (!$booking || $passenger->booking_id !== $booking->id) {
            return response()->json([
                'success' => false,
                'message' => 'Passenger not found for this booking',
            ], 404);
        }

        $request->validate([
            'id_type' => 'required|string|in:passport,drivers_license,national_id,voters_id,philhealth,sss,gsis,postal_id,prc_id,owwa_id,ofw_id,senior_citizen_id,student_id',
            'id_number' => 'required|string|max:50',
            'id_document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        try {
            $file = $request->file('id_document');
            $path = $file->store("bookings/{$booking->id}/ids", 'public');

            $passenger->update([
                'id_type' => $request->input('id_type'),
                'id_number' => $request->input('id_number'),
                'id_document_path' => $path,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'ID document uploaded successfully',
                'data' => [
                    'id_type' => $passenger->id_type,
                    'id_number' => $passenger->id_number,
                    'has_valid_id' => $passenger->hasValidId(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload ID: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Confirm booking (mock payment).
     */
    public function confirm(Request $request, string $reference): JsonResponse
    {
        $booking = Booking::where('booking_reference', $reference)->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
            ], 404);
        }

        if (!$booking->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending bookings can be confirmed',
            ], 400);
        }

        if ($booking->isExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'Booking has expired',
            ], 400);
        }

        // ID verification will be done by check-in personnel
        $passengers = $booking->passengers;

        $request->validate([
            'payment_method' => 'required|string|in:card,gcash,maya,bank_transfer,otc',
        ]);

        try {
            DB::transaction(function () use ($booking, $request, $passengers) {
                // Confirm booking
                $booking->update([
                    'status' => BookingStatus::CONFIRMED,
                    'payment_status' => PaymentStatus::PAID,
                    'payment_method' => $request->input('payment_method'),
                    'confirmed_at' => now(),
                ]);

                // Generate tickets for each passenger
                foreach ($passengers as $passenger) {
                    $ticketNumber = $this->generateTicketNumber();
                    $qrData = json_encode([
                        'ticket' => $ticketNumber,
                        'booking' => $booking->booking_reference,
                        'passenger' => $passenger->id,
                        'schedule' => $booking->schedule_id,
                    ]);

                    Ticket::create([
                        'booking_id' => $booking->id,
                        'passenger_id' => $passenger->id,
                        'ticket_number' => $ticketNumber,
                        'qr_code_data' => $qrData,
                        'status' => 'valid',
                    ]);
                }

                $booking->recordCommission();
            });

            $booking->load([
                'passengers.ticket',
                'schedule.route.originPort',
                'schedule.route.destinationPort',
                'schedule.vessel',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Booking confirmed successfully',
                'data' => $this->formatBookingDetailed($booking),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm booking: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel booking.
     */
    public function cancel(Request $request, string $reference): JsonResponse
    {
        $booking = Booking::where('booking_reference', $reference)->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
            ], 404);
        }

        if (!$booking->canCancel()) {
            return response()->json([
                'success' => false,
                'message' => 'This booking cannot be cancelled',
            ], 400);
        }

        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($booking, $request) {
                // Cancel tickets
                $booking->tickets()->update(['status' => 'cancelled']);

                // Give the reserved seats back to the schedule
                $booking->load('passengers');
                $booking->releaseSlots();

                // Cancel booking
                $booking->cancel($request->input('reason'));
            });

            return response()->json([
                'success' => true,
                'message' => 'Booking cancelled successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel booking: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user's bookings.
     */
    public function myBookings(Request $request): JsonResponse
    {
        $user = $request->user();

        $bookings = Booking::where('user_id', $user->id)
            ->with([
                'schedule.route.originPort',
                'schedule.route.destinationPort',
                'schedule.vessel',
                'operator',
            ])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $bookings->items(),
            'meta' => [
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'per_page' => $bookings->perPage(),
                'total' => $bookings->total(),
            ],
        ]);
    }

    /**
     * Download ticket PDF.
     */
    public function downloadTicket(Request $request, Ticket $ticket): JsonResponse
    {
        $user = $request->user();

        if ($ticket->booking->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        // In a real app, this would generate and return a PDF
        $ticket->load(['booking.schedule.route.originPort', 'booking.schedule.route.destinationPort', 'passenger']);

        return response()->json([
            'success' => true,
            'data' => [
                'ticket_number' => $ticket->ticket_number,
                'passenger' => $ticket->passenger->getFullName(),
                'route' => "{$ticket->booking->schedule->route->originPort->name} → {$ticket->booking->schedule->route->destinationPort->name}",
                'departure_date' => $ticket->booking->schedule->departure_date->format('Y-m-d'),
                'departure_time' => $ticket->booking->schedule->departure_time->format('H:i'),
                'qr_code_data' => $ticket->qr_code_data,
                'status' => $ticket->status,
            ],
        ]);
    }

    /**
     * Calculate platform fee.
     */
    private function calculatePlatformFee(float $subtotal): float
    {
        // Fixed fee of 2.5% for demo purposes
        return round($subtotal * 0.025, 2);
    }

    /**
     * Generate unique ticket number.
     */
    private function generateTicketNumber(): string
    {
        do {
            $number = 'TKT-' . strtoupper(Str::random(8));
        } while (Ticket::where('ticket_number', $number)->exists());

        return $number;
    }

    /**
     * Format booking for response.
     */
    private function formatBooking(Booking $booking): array
    {
        return [
            'id' => $booking->id,
            'booking_reference' => $booking->booking_reference,
            'schedule' => [
                'id' => $booking->schedule->id,
                'route' => [
                    'name' => $booking->schedule->route->getDisplayName(),
                    'origin_port' => [
                        'id' => $booking->schedule->route->originPort->id,
                        'name' => $booking->schedule->route->originPort->name,
                    ],
                    'destination_port' => [
                        'id' => $booking->schedule->route->destinationPort->id,
                        'name' => $booking->schedule->route->destinationPort->name,
                    ],
                ],
                'vessel' => [
                    'id' => $booking->schedule->vessel->id,
                    'name' => $booking->schedule->vessel->name,
                ],
                'departure_date' => $booking->schedule->departure_date->format('Y-m-d'),
                'departure_time' => $booking->schedule->departure_time->format('H:i'),
                'arrival_time' => $booking->schedule->arrival_time->format('H:i'),
            ],
            'contact_name' => $booking->contact_name,
            'contact_email' => $booking->contact_email,
            'contact_phone' => $booking->contact_phone,
            'adult_count' => $booking->adult_count,
            'child_count' => $booking->child_count,
            'infant_count' => $booking->infant_count,
            'total_passengers' => $booking->total_passengers,
            'subtotal' => $booking->subtotal,
            'discount_amount' => $booking->discount_amount,
            'platform_fee' => $booking->platform_fee,
            'total_amount' => $booking->total_amount,
            'currency' => $booking->currency,
            'status' => $booking->status->value,
            'payment_status' => $booking->payment_status->value,
            'expires_at' => $booking->expires_at?->toIso8601String(),
            'created_at' => $booking->created_at->toIso8601String(),
        ];
    }

    /**
     * Format booking with full details.
     */
    private function formatBookingDetailed(Booking $booking): array
    {
        $data = $this->formatBooking($booking);

        $data['passengers'] = $booking->passengers->map(fn($p) => [
            'id' => $p->id,
            'type' => $p->type->value,
            'full_name' => $p->getFullName(),
            'first_name' => $p->first_name,
            'last_name' => $p->last_name,
            'gender' => $p->gender,
            'birthdate' => $p->birthdate?->format('Y-m-d'),
            'nationality' => $p->nationality,
            'accommodation_class' => $p->accommodationClass ? [
                'id' => $p->accommodationClass->id,
                'name' => $p->accommodationClass->name,
            ] : null,
            'fare_amount' => $p->fare_amount,
            'boarding_status' => $p->boarding_status,
            'has_valid_id' => $p->hasValidId(),
            'is_checked_in' => $p->isCheckedIn(),
            'ticket' => $p->ticket ? [
                'id' => $p->ticket->id,
                'ticket_number' => $p->ticket->ticket_number,
                'qr_code_url' => $p->ticket->qr_code_url,
                'qr_code_data' => $p->ticket->qr_code_data,
                'status' => $p->ticket->status,
            ] : null,
        ]);

        if ($booking->operator) {
            $data['operator'] = [
                'id' => $booking->operator->id,
                'name' => $booking->operator->name,
            ];
        }

        return $data;
    }
}
