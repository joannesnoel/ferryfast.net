<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassengerSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'schedule_accommodation_id',
        'passenger_id',
        'slot_number',
        'status',
        'reserved_session_id',
        'reserved_until',
    ];

    protected $casts = [
        'reserved_until' => 'datetime',
    ];

    // Relationships
    public function scheduleAccommodation(): BelongsTo
    {
        return $this->belongsTo(ScheduleAccommodation::class);
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(Passenger::class);
    }

    // Scopes
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeReserved($query)
    {
        return $query->where('status', 'reserved');
    }

    public function scopeExpiredReservations($query)
    {
        return $query->where('status', 'reserved')
            ->where('reserved_until', '<', now());
    }

    // Helpers
    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }

    public function isReserved(): bool
    {
        return $this->status === 'reserved';
    }

    public function isBooked(): bool
    {
        return $this->status === 'booked';
    }

    public function reserve(string $sessionId, int $minutes = null): void
    {
        $minutes = $minutes ?? config('ferry.reservation.ttl_minutes', 10);
        
        $this->update([
            'status' => 'reserved',
            'reserved_session_id' => $sessionId,
            'reserved_until' => now()->addMinutes($minutes),
        ]);
    }

    public function release(): void
    {
        $this->update([
            'status' => 'available',
            'reserved_session_id' => null,
            'reserved_until' => null,
            'passenger_id' => null,
        ]);
    }

    public function confirm(int $passengerId): void
    {
        $this->update([
            'status' => 'booked',
            'passenger_id' => $passengerId,
            'reserved_session_id' => null,
            'reserved_until' => null,
        ]);
    }
}
