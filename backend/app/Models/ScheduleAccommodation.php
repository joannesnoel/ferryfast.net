<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleAccommodation extends Model
{
    use HasFactory;

    protected $fillable = [
        'schedule_id',
        'vessel_accommodation_id',
        'accommodation_class_id',
        'adult_price',
        'child_price',
        'infant_price',
        'available_slots',
        'total_slots',
        'total_capacity',
        'status',
    ];

    protected $casts = [
        'adult_price' => 'decimal:2',
        'child_price' => 'decimal:2',
        'infant_price' => 'decimal:2',
        'available_slots' => 'integer',
        'total_slots' => 'integer',
    ];

    /**
     * Get the price for a specific passenger type.
     */
    public function getPriceForType(string $type): float
    {
        return match ($type) {
            'adult' => (float) $this->adult_price,
            'child' => (float) ($this->child_price ?? $this->adult_price * 0.5), // Default 50% of adult
            'infant' => (float) ($this->infant_price ?? 0), // Default free
            default => (float) $this->adult_price,
        };
    }

    /**
     * Get the effective child price (with default calculation).
     */
    public function getEffectiveChildPrice(): float
    {
        return (float) ($this->child_price ?? $this->adult_price * 0.5);
    }

    /**
     * Get the effective infant price (with default).
     */
    public function getEffectiveInfantPrice(): float
    {
        return (float) ($this->infant_price ?? 0);
    }

    // Relationships
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function vesselAccommodation(): BelongsTo
    {
        return $this->belongsTo(VesselAccommodation::class);
    }

    public function accommodationClass(): BelongsTo
    {
        return $this->belongsTo(AccommodationClass::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(PassengerSlot::class);
    }

    // Helpers
    public function isAvailable(): bool
    {
        return $this->status === 'available' && $this->available_slots > 0;
    }

    public function getAccommodationClass(): AccommodationClass
    {
        return $this->vesselAccommodation->accommodationClass;
    }

    public function getSection(): ?VesselSection
    {
        return $this->vesselAccommodation->section;
    }

    public function decrementSlots(int $count = 1): void
    {
        $this->decrement('available_slots', $count);
        
        if ($this->available_slots <= 0) {
            $this->update(['status' => 'sold_out']);
        } elseif ($this->available_slots <= 5) {
            $this->update(['status' => 'limited']);
        }
    }

    public function incrementSlots(int $count = 1): void
    {
        $this->increment('available_slots', $count);
        
        if ($this->available_slots > 5) {
            $this->update(['status' => 'available']);
        } elseif ($this->available_slots > 0) {
            $this->update(['status' => 'limited']);
        }
    }
}
