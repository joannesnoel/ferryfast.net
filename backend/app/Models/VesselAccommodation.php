<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VesselAccommodation extends Model
{
    use HasFactory;

    protected $fillable = [
        'vessel_id',
        'accommodation_class_id',
        'vessel_section_id',
        'capacity',
        'default_price',
        'has_seat_numbers',
        'seat_prefix',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'default_price' => 'decimal:2',
        'has_seat_numbers' => 'boolean',
    ];

    // Relationships
    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function accommodationClass(): BelongsTo
    {
        return $this->belongsTo(AccommodationClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(VesselSection::class, 'vessel_section_id');
    }

    public function scheduleAccommodations(): HasMany
    {
        return $this->hasMany(ScheduleAccommodation::class);
    }

    // Get effective price (accommodation class default or override)
    public function getEffectivePrice(): float
    {
        return $this->default_price ?? $this->accommodationClass->default_price ?? 0;
    }
}
