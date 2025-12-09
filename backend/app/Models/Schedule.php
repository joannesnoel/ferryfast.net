<?php

namespace App\Models;

use App\Enums\ScheduleStatus;
use App\Traits\BelongsToOperator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Schedule extends Model
{
    use HasFactory, BelongsToOperator;

    protected $fillable = [
        'operator_id',
        'route_id',
        'vessel_id',
        'departure_date',
        'departure_time',
        'arrival_time',
        'status',
        'booking_open_until',
        'notes',
    ];

    protected $casts = [
        'departure_date' => 'date',
        'departure_time' => 'datetime',
        'arrival_time' => 'datetime',
        'status' => ScheduleStatus::class,
        'booking_open_until' => 'datetime',
    ];

    /**
     * Convert the model instance to an array (for API serialization).
     */
    public function toArray(): array
    {
        $array = parent::toArray();
        
        // Format date fields for HTML form inputs
        if ($this->departure_date) {
            $array['departure_date'] = $this->departure_date->format('Y-m-d');
        }
        if ($this->departure_time) {
            $array['departure_time'] = $this->departure_time->format('H:i');
        }
        if ($this->arrival_time) {
            $array['arrival_time'] = $this->arrival_time->format('H:i');
        }
        if ($this->booking_open_until) {
            $array['booking_open_until'] = $this->booking_open_until->format('Y-m-d\TH:i');
        }
        
        return $array;
    }

    // Relationships
    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function accommodations(): HasMany
    {
        return $this->hasMany(ScheduleAccommodation::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    // Scopes
    public function scopeScheduled($query)
    {
        return $query->where('status', ScheduleStatus::SCHEDULED);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('departure_date', '>=', now()->toDateString())
            ->whereIn('status', [ScheduleStatus::SCHEDULED, ScheduleStatus::DELAYED]);
    }

    public function scopeForDate($query, $date)
    {
        return $query->where('departure_date', $date);
    }

    public function scopeForRoute($query, $originPortId, $destinationPortId)
    {
        return $query->whereHas('route', function ($q) use ($originPortId, $destinationPortId) {
            $q->where('origin_port_id', $originPortId)
                ->where('destination_port_id', $destinationPortId);
        });
    }

    // Helpers
    public function getDepartureDateTime(): Carbon
    {
        return Carbon::parse($this->departure_date->format('Y-m-d') . ' ' . $this->departure_time->format('H:i:s'));
    }

    public function getArrivalDateTime(): Carbon
    {
        $arrival = Carbon::parse($this->departure_date->format('Y-m-d') . ' ' . $this->arrival_time->format('H:i:s'));
        
        // If arrival is before departure, it's next day
        if ($arrival->lt($this->getDepartureDateTime())) {
            $arrival->addDay();
        }
        
        return $arrival;
    }

    public function canBook(): bool
    {
        if (!$this->status->canBook()) {
            return false;
        }

        // Check if booking is still open
        if ($this->booking_open_until && now()->gt($this->booking_open_until)) {
            return false;
        }

        // Check if departure is in the future (with buffer)
        $minHoursBefore = config('ferry.booking.min_hours_before_departure', 1);
        $cutoff = $this->getDepartureDateTime()->subHours($minHoursBefore);
        
        return now()->lt($cutoff);
    }

    public function getTotalAvailableSlots(): int
    {
        return $this->accommodations()->sum('available_slots');
    }

    public function getLowestPrice(): float
    {
        return $this->accommodations()->min('adult_price') ?? 0;
    }
}
