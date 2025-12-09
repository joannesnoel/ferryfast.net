<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Services\PayMongoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CleanupExpiredBookings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bookings:cleanup-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark expired pending bookings and release their reserved slots';

    /**
     * Execute the console command.
     */
    public function handle(PayMongoService $payMongoService): int
    {
        $this->info('Starting cleanup of expired bookings...');

        // Find all pending bookings that have expired
        $expiredBookings = Booking::where('status', BookingStatus::PENDING)
            ->where('expires_at', '<', now())
            ->with(['passengers.slot', 'payments'])
            ->get();

        $count = $expiredBookings->count();
        $this->info("Found {$count} expired bookings to process.");

        foreach ($expiredBookings as $booking) {
            try {
                DB::transaction(function () use ($booking, $payMongoService) {
                    // Mark booking as expired with failed payment status
                    $booking->update([
                        'status' => BookingStatus::EXPIRED,
                        'payment_status' => PaymentStatus::FAILED,
                    ]);

                    // Release reserved slots
                    foreach ($booking->passengers as $passenger) {
                        if ($passenger->slot) {
                            // Increment available slots in schedule accommodation
                            $passenger->slot->scheduleAccommodation?->incrementSlots();
                            
                            // Delete the slot reservation
                            $passenger->slot->delete();
                        }
                    }

                    // Try to expire the PayMongo checkout session if exists
                    $pendingPayment = $booking->payments()
                        ->where('status', 'pending')
                        ->where('gateway', 'paymongo')
                        ->first();

                    if ($pendingPayment && $pendingPayment->transaction_id) {
                        try {
                            $payMongoService->expireCheckoutSession($pendingPayment->transaction_id);
                        } catch (\Exception $e) {
                            // Session might already be expired or completed
                            Log::debug('Could not expire PayMongo session', [
                                'session_id' => $pendingPayment->transaction_id,
                                'error' => $e->getMessage(),
                            ]);
                        }

                        $pendingPayment->update(['status' => 'expired']);
                    }

                    Log::info('Expired booking cleaned up', [
                        'booking_reference' => $booking->booking_reference,
                        'expired_at' => $booking->expires_at,
                    ]);
                });

                $this->line("  - Expired: {$booking->booking_reference}");
            } catch (\Exception $e) {
                $this->error("  - Failed to expire {$booking->booking_reference}: {$e->getMessage()}");
                Log::error('Failed to cleanup expired booking', [
                    'booking_reference' => $booking->booking_reference,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Cleanup complete. Processed {$count} bookings.");

        return Command::SUCCESS;
    }
}
