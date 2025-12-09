<?php

namespace App\Console\Commands;

use App\Models\PassengerSlot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReleaseExpiredReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:release-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Release expired seat/slot reservations that were not completed';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Checking for expired slot reservations...');

        // Find slots that are reserved but booking is expired or cancelled
        // These are orphaned reservations that should be released
        $expiredSlots = PassengerSlot::whereHas('passenger.booking', function ($query) {
            $query->whereIn('status', ['expired', 'cancelled']);
        })->get();

        $count = $expiredSlots->count();

        if ($count === 0) {
            $this->info('No expired reservations found.');
            return Command::SUCCESS;
        }

        $this->info("Found {$count} expired reservations to release.");

        foreach ($expiredSlots as $slot) {
            try {
                // Increment available slots
                if ($slot->scheduleAccommodation) {
                    $slot->scheduleAccommodation->incrementSlots();
                }

                $bookingRef = $slot->passenger?->booking?->booking_reference ?? 'unknown';
                
                // Delete the reservation
                $slot->delete();

                $this->line("  - Released slot for booking: {$bookingRef}");

                Log::info('Released expired slot reservation', [
                    'slot_id' => $slot->id,
                    'booking_reference' => $bookingRef,
                ]);
            } catch (\Exception $e) {
                $this->error("  - Failed to release slot {$slot->id}: {$e->getMessage()}");
                Log::error('Failed to release expired slot', [
                    'slot_id' => $slot->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Released {$count} expired reservations.");

        return Command::SUCCESS;
    }
}
