<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayMongoService
{
    private string $apiUrl;
    private string $secretKey;

    public function __construct()
    {
        $this->apiUrl = config('paymongo.api_url');
        $this->secretKey = config('paymongo.secret_key');
    }

    /**
     * Create a checkout session for a booking.
     */
    public function createCheckoutSession(Booking $booking, string $successUrl, string $cancelUrl): array
    {
        $booking->load([
            'schedule.route.originPort',
            'schedule.route.destinationPort',
            'schedule.vessel',
            'passengers.accommodationClass',
            'operator',
        ]);

        // Build line items
        $lineItems = $this->buildLineItems($booking);

        $payload = [
            'data' => [
                'attributes' => [
                    'billing' => [
                        'name' => $booking->contact_name,
                        'email' => $booking->contact_email,
                        'phone' => $booking->contact_phone,
                    ],
                    'send_email_receipt' => config('paymongo.checkout.send_email_receipt', true),
                    'show_description' => config('paymongo.checkout.show_description', true),
                    'show_line_items' => config('paymongo.checkout.show_line_items', true),
                    'description' => $this->buildDescription($booking),
                    'line_items' => $lineItems,
                    'payment_method_types' => config('paymongo.payment_methods'),
                    'success_url' => $successUrl,
                    'cancel_url' => $cancelUrl,
                    'reference_number' => $booking->booking_reference,
                    'metadata' => [
                        'booking_reference' => $booking->booking_reference,
                        'booking_id' => $booking->id,
                        'operator_id' => $booking->operator_id,
                    ],
                ],
            ],
        ];

        $response = Http::withBasicAuth($this->secretKey, '')
            ->post("{$this->apiUrl}/checkout_sessions", $payload);

        if (!$response->successful()) {
            Log::error('PayMongo checkout session creation failed', [
                'booking' => $booking->booking_reference,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            throw new \Exception(
                $response->json('errors.0.detail') ?? 'Failed to create checkout session'
            );
        }

        $data = $response->json('data');

        // Create a pending payment record
        Payment::create([
            'operator_id' => $booking->operator_id,
            'booking_id' => $booking->id,
            'gateway' => 'paymongo',
            'transaction_id' => $data['id'],
            'reference_number' => $booking->booking_reference,
            'amount' => $booking->total_amount,
            'currency' => $booking->currency,
            'status' => 'pending',
            'payment_method' => 'checkout_session',
            'metadata' => [
                'checkout_session_id' => $data['id'],
                'checkout_url' => $data['attributes']['checkout_url'],
            ],
        ]);

        return [
            'checkout_session_id' => $data['id'],
            'checkout_url' => $data['attributes']['checkout_url'],
        ];
    }

    /**
     * Retrieve a checkout session by ID.
     */
    public function getCheckoutSession(string $sessionId): array
    {
        $response = Http::withBasicAuth($this->secretKey, '')
            ->get("{$this->apiUrl}/checkout_sessions/{$sessionId}");

        if (!$response->successful()) {
            throw new \Exception('Failed to retrieve checkout session');
        }

        return $response->json('data');
    }

    /**
     * Expire a checkout session.
     */
    public function expireCheckoutSession(string $sessionId): bool
    {
        $response = Http::withBasicAuth($this->secretKey, '')
            ->post("{$this->apiUrl}/checkout_sessions/{$sessionId}/expire");

        return $response->successful();
    }

    /**
     * Create a refund for a payment.
     */
    public function createRefund(Payment $payment, float $amount, string $reason = 'requested_by_customer'): array
    {
        $amountCentavos = (int) ($amount * 100);

        $payload = [
            'data' => [
                'attributes' => [
                    'amount' => $amountCentavos,
                    'payment_id' => $payment->transaction_id,
                    'reason' => $reason,
                    'metadata' => [
                        'booking_reference' => $payment->reference_number,
                    ],
                ],
            ],
        ];

        $response = Http::withBasicAuth($this->secretKey, '')
            ->post("{$this->apiUrl}/refunds", $payload);

        if (!$response->successful()) {
            Log::error('PayMongo refund creation failed', [
                'payment' => $payment->id,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            throw new \Exception(
                $response->json('errors.0.detail') ?? 'Failed to create refund'
            );
        }

        return $response->json('data');
    }

    /**
     * Verify webhook signature.
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $webhookSecret = config('paymongo.webhook_secret');
        
        if (empty($webhookSecret)) {
            Log::warning('PayMongo webhook secret not configured');
            return false;
        }

        // Parse the signature header
        // Format: t=timestamp,te=test_signature,li=live_signature
        $parts = [];
        foreach (explode(',', $signature) as $part) {
            [$key, $value] = explode('=', $part, 2);
            $parts[$key] = $value;
        }

        $timestamp = $parts['t'] ?? '';
        $testSignature = $parts['te'] ?? '';
        $liveSignature = $parts['li'] ?? '';

        // Use test signature in test mode, live signature in live mode
        $expectedSignature = config('paymongo.mode') === 'live' ? $liveSignature : $testSignature;

        // Compute expected signature
        $signedPayload = "{$timestamp}.{$payload}";
        $computedSignature = hash_hmac('sha256', $signedPayload, $webhookSecret);

        return hash_equals($computedSignature, $expectedSignature);
    }

    /**
     * Build line items for the checkout session.
     */
    private function buildLineItems(Booking $booking): array
    {
        $lineItems = [];
        $route = $booking->schedule->route;
        $departureDate = $booking->schedule->departure_date->format('M d, Y');
        $departureTime = $booking->schedule->departure_time->format('g:i A');

        // Group passengers by accommodation
        $passengersByAccommodation = $booking->passengers->groupBy('accommodation_class_id');

        foreach ($passengersByAccommodation as $passengers) {
            $accommodationClass = $passengers->first()->accommodationClass;
            $accommodationName = $accommodationClass ? $accommodationClass->name : 'Standard';

            foreach ($passengers as $passenger) {
                $typeLabel = ucfirst($passenger->type->value);
                $lineItems[] = [
                    'currency' => 'PHP',
                    'amount' => (int) ($passenger->fare_amount * 100), // centavos
                    'name' => "{$route->originPort->name} to {$route->destinationPort->name}",
                    'description' => "{$typeLabel} - {$accommodationName} ({$departureDate} {$departureTime})",
                    'quantity' => 1,
                ];
            }
        }

        // Add platform fee if present
        if ($booking->platform_fee > 0) {
            $lineItems[] = [
                'currency' => 'PHP',
                'amount' => (int) ($booking->platform_fee * 100),
                'name' => 'Service Fee',
                'description' => 'Booking service fee',
                'quantity' => 1,
            ];
        }

        return $lineItems;
    }

    /**
     * Build description for the checkout session.
     */
    private function buildDescription(Booking $booking): string
    {
        $route = $booking->schedule->route;
        $vessel = $booking->schedule->vessel;
        $departureDate = $booking->schedule->departure_date->format('M d, Y');
        $departureTime = $booking->schedule->departure_time->format('g:i A');

        return sprintf(
            'Ferry ticket from %s to %s on %s at %s via %s (%d passenger%s)',
            $route->originPort->name,
            $route->destinationPort->name,
            $departureDate,
            $departureTime,
            $vessel->name,
            $booking->total_passengers,
            $booking->total_passengers > 1 ? 's' : ''
        );
    }
}
