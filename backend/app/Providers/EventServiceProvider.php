<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        \App\Events\BookingConfirmed::class => [
            \App\Listeners\SendBookingConfirmationEmail::class,
            \App\Listeners\SendBookingConfirmationSms::class,
            \App\Listeners\GenerateTickets::class,
            \App\Listeners\CalculatePlatformCommission::class,
        ],
        \App\Events\BookingCancelled::class => [
            \App\Listeners\SendBookingCancellationEmail::class,
            \App\Listeners\ReleaseReservedSlots::class,
        ],
        \App\Events\PassengerCheckedIn::class => [
            \App\Listeners\UpdateBoardingStatus::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
