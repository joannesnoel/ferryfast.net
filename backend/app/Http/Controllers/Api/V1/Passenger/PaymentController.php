<?php

namespace App\Http\Controllers\Api\V1\Passenger;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Ticket;
use App\Services\PayMongoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    private PayMongoService $payMongoService;

    public function __construct(PayMongoService $payMongoService)
    {
        $this->payMongoService = $payMongoService;
    }

    /**
     * Create a PayMongo checkout session for a booking.
     */
    public function createCheckoutSession(Request $request, string $reference): JsonResponse
    {
        $request->validate([
            'success_url' => 'required|url',
            'cancel_url' => 'required|url',
        ]);

        $booking = Booking::where('booking_reference', $reference)
            ->with(['passengers', 'schedule.route.originPort', 'schedule.route.destinationPort', 'schedule.vessel', 'operator'])
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
            ], 404);
        }

        if (!$booking->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending bookings can be paid',
            ], 400);
        }

        if ($booking->isExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'Booking has expired',
            ], 400);
        }

        if ($booking->passengers->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Please add passengers before proceeding to payment',
            ], 400);
        }

        if (empty(config('paymongo.secret_key'))) {
            Log::error('PayMongo secret key is not configured; cannot start checkout', ['booking' => $reference]);

            return response()->json([
                'success' => false,
                'message' => 'Online payment is not set up yet. Please contact the operator to complete this booking.',
            ], 503);
        }

        try {
            $result = $this->payMongoService->createCheckoutSession(
                $booking,
                $request->input('success_url'),
                $request->input('cancel_url')
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'checkout_url' => $result['checkout_url'],
                    'checkout_session_id' => $result['checkout_session_id'],
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create checkout session', [
                'booking' => $reference,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment session: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle PayMongo webhook events.
     */
    public function handleWebhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('Paymongo-Signature', '');

        // Verify webhook signature in production
        if (config('paymongo.mode') === 'live' && !empty(config('paymongo.webhook_secret'))) {
            if (!$this->payMongoService->verifyWebhookSignature($payload, $signature)) {
                Log::warning('Invalid PayMongo webhook signature', [
                    'signature' => $signature,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Invalid signature',
                ], 401);
            }
        }

        $event = json_decode($payload, true);
        $eventType = $event['data']['attributes']['type'] ?? '';
        $eventData = $event['data']['attributes']['data'] ?? [];

        Log::info('PayMongo webhook received', [
            'type' => $eventType,
            'event_id' => $event['data']['id'] ?? '',
        ]);

        switch ($eventType) {
            case 'checkout_session.payment.paid':
                return $this->handleCheckoutPaid($eventData);

            case 'payment.paid':
                return $this->handlePaymentPaid($eventData);

            case 'payment.failed':
                return $this->handlePaymentFailed($eventData);

            default:
                Log::info('Unhandled PayMongo webhook event', ['type' => $eventType]);
                return response()->json(['success' => true, 'message' => 'Event received']);
        }
    }

    /**
     * Verify payment status (for polling from frontend).
     * Also checks with PayMongo if booking is still pending.
     */
    public function verifyPayment(string $reference): JsonResponse
    {
        $booking = Booking::where('booking_reference', $reference)
            ->with(['payments', 'passengers.ticket', 'passengers'])
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
            ], 404);
        }

        // If booking is still pending, check PayMongo for payment status
        if ($booking->isPending()) {
            $latestPayment = $booking->payments()->where('status', 'pending')->latest()->first();
            
            if ($latestPayment && $latestPayment->transaction_id) {
                try {
                    $checkoutSession = $this->payMongoService->getCheckoutSession($latestPayment->transaction_id);
                    $status = $checkoutSession['attributes']['payment_intent']['attributes']['status'] ?? null;
                    $payments = $checkoutSession['attributes']['payments'] ?? [];
                    
                    // If payment succeeded, confirm the booking
                    if ($status === 'succeeded' || !empty($payments)) {
                        $this->confirmBookingFromCheckout($booking, $checkoutSession, $latestPayment);
                        $booking->refresh();
                        $booking->load(['passengers.ticket']);
                    }
                } catch (\Exception $e) {
                    Log::warning('Failed to verify payment with PayMongo', [
                        'booking' => $reference,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $latestPayment = $booking->payments()->latest()->first();

        return response()->json([
            'success' => true,
            'data' => [
                'booking_reference' => $booking->booking_reference,
                'booking_status' => $booking->status->value,
                'payment_status' => $booking->payment_status->value,
                'is_paid' => $booking->isPaid(),
                'is_confirmed' => $booking->isConfirmed(),
                'payment' => $latestPayment ? [
                    'status' => $latestPayment->status,
                    'payment_method' => $latestPayment->payment_method,
                    'paid_at' => $latestPayment->paid_at?->toIso8601String(),
                ] : null,
            ],
        ]);
    }

    /**
     * Confirm booking from checkout session data.
     */
    private function confirmBookingFromCheckout(Booking $booking, array $checkoutSession, Payment $payment): void
    {
        $payments = $checkoutSession['attributes']['payments'] ?? [];
        $paymentData = $payments[0] ?? [];
        $paymentMethod = $paymentData['attributes']['source']['type'] ?? 'checkout';
        $paymentId = $paymentData['id'] ?? $payment->transaction_id;

        DB::transaction(function () use ($booking, $payment, $paymentMethod, $paymentId) {
            // Update payment record
            $payment->update([
                'status' => 'completed',
                'transaction_id' => $paymentId,
                'payment_method' => $paymentMethod,
                'paid_at' => now(),
            ]);

            // Confirm the booking
            $booking->update([
                'status' => BookingStatus::CONFIRMED,
                'payment_status' => PaymentStatus::PAID,
                'payment_method' => $paymentMethod,
                'confirmed_at' => now(),
            ]);

            // Generate tickets for all passengers
            foreach ($booking->passengers as $passenger) {
                if (!$passenger->ticket) {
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
            }

            $booking->recordCommission();
        });

        Log::info('Booking confirmed via payment verification', [
            'booking_reference' => $booking->booking_reference,
            'payment_method' => $paymentMethod,
        ]);
    }

    /**
     * Handle checkout session paid event.
     */
    private function handleCheckoutPaid(array $eventData): JsonResponse
    {
        $checkoutSessionId = $eventData['id'] ?? '';
        $metadata = $eventData['attributes']['metadata'] ?? [];
        $bookingReference = $metadata['booking_reference'] ?? '';
        $payments = $eventData['attributes']['payments'] ?? [];

        if (empty($bookingReference)) {
            Log::warning('Checkout paid event missing booking reference', [
                'checkout_session_id' => $checkoutSessionId,
            ]);
            return response()->json(['success' => true, 'message' => 'No booking reference']);
        }

        $booking = Booking::where('booking_reference', $bookingReference)->first();

        if (!$booking) {
            Log::warning('Booking not found for checkout paid event', [
                'booking_reference' => $bookingReference,
            ]);
            return response()->json(['success' => true, 'message' => 'Booking not found']);
        }

        // Already processed
        if ($booking->isConfirmed()) {
            return response()->json(['success' => true, 'message' => 'Already confirmed']);
        }

        // Get payment details
        $paymentId = $payments[0]['id'] ?? '';
        $paymentAttributes = $payments[0]['attributes'] ?? [];
        $paymentMethod = $paymentAttributes['source']['type'] ?? 'checkout';
        $paidAmount = ($paymentAttributes['amount'] ?? 0) / 100; // Convert from centavos

        try {
            DB::transaction(function () use ($booking, $checkoutSessionId, $paymentId, $paymentMethod, $paidAmount) {
                // Update payment record
                $payment = Payment::where('booking_id', $booking->id)
                    ->where('transaction_id', $checkoutSessionId)
                    ->first();

                if ($payment) {
                    $payment->update([
                        'status' => 'completed',
                        'transaction_id' => $paymentId ?: $checkoutSessionId,
                        'payment_method' => $paymentMethod,
                        'paid_at' => now(),
                    ]);
                } else {
                    // Create payment if not exists
                    Payment::create([
                        'operator_id' => $booking->operator_id,
                        'booking_id' => $booking->id,
                        'gateway' => 'paymongo',
                        'transaction_id' => $paymentId ?: $checkoutSessionId,
                        'reference_number' => $booking->booking_reference,
                        'amount' => $paidAmount ?: $booking->total_amount,
                        'currency' => 'PHP',
                        'status' => 'completed',
                        'payment_method' => $paymentMethod,
                        'paid_at' => now(),
                    ]);
                }

                // Confirm the booking
                $booking->update([
                    'status' => BookingStatus::CONFIRMED,
                    'payment_status' => PaymentStatus::PAID,
                    'payment_method' => $paymentMethod,
                    'confirmed_at' => now(),
                ]);

                // Generate tickets for all passengers
                foreach ($booking->passengers as $passenger) {
                    if (!$passenger->ticket) {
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
                }

                $booking->recordCommission();
            });

            Log::info('Booking confirmed via PayMongo webhook', [
                'booking_reference' => $bookingReference,
                'payment_method' => $paymentMethod,
            ]);

            return response()->json(['success' => true, 'message' => 'Booking confirmed']);
        } catch (\Exception $e) {
            Log::error('Failed to process checkout paid event', [
                'booking_reference' => $bookingReference,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process payment',
            ], 500);
        }
    }

    /**
     * Handle direct payment paid event.
     */
    private function handlePaymentPaid(array $eventData): JsonResponse
    {
        // This handles direct payment intents if used
        $paymentId = $eventData['id'] ?? '';
        $metadata = $eventData['attributes']['metadata'] ?? [];
        $bookingReference = $metadata['booking_reference'] ?? '';

        if (empty($bookingReference)) {
            return response()->json(['success' => true, 'message' => 'No booking reference']);
        }

        // Similar logic to handleCheckoutPaid
        Log::info('Direct payment paid event received', [
            'payment_id' => $paymentId,
            'booking_reference' => $bookingReference,
        ]);

        return response()->json(['success' => true, 'message' => 'Payment received']);
    }

    /**
     * Handle payment failed event.
     */
    private function handlePaymentFailed(array $eventData): JsonResponse
    {
        $paymentId = $eventData['id'] ?? '';
        $metadata = $eventData['attributes']['metadata'] ?? [];
        $bookingReference = $metadata['booking_reference'] ?? '';

        if (!empty($bookingReference)) {
            $payment = Payment::whereHas('booking', function ($q) use ($bookingReference) {
                $q->where('booking_reference', $bookingReference);
            })->where('status', 'pending')->first();

            if ($payment) {
                $payment->markAsFailed();
            }
        }

        Log::info('Payment failed event', [
            'payment_id' => $paymentId,
            'booking_reference' => $bookingReference,
        ]);

        return response()->json(['success' => true, 'message' => 'Payment failure recorded']);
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
}
