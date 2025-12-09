<?php

namespace App\Models;

use App\Enums\BoardingStatus;
use App\Enums\IdType;
use App\Enums\PassengerType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class Passenger extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'passenger_slot_id',
        'type',
        'accommodation_class_id',
        'fare_amount',
        'first_name',
        'last_name',
        'gender',
        'birthdate',
        'age_at_travel',
        'nationality',
        'id_type',
        'id_number',
        'id_document_path',
        'id_verified_at',
        'id_verified_by',
        'boarding_status',
        'checked_in_at',
        'checked_in_by',
        'special_requests',
        'requires_assistance',
    ];

    protected $casts = [
        'type' => PassengerType::class,
        'fare_amount' => 'decimal:2',
        'birthdate' => 'date',
        'id_type' => IdType::class,
        'id_verified_at' => 'datetime',
        'boarding_status' => BoardingStatus::class,
        'checked_in_at' => 'datetime',
        'requires_assistance' => 'boolean',
    ];

    // Relationships
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(PassengerSlot::class, 'passenger_slot_id');
    }

    public function accommodationClass(): BelongsTo
    {
        return $this->belongsTo(AccommodationClass::class);
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_verified_by');
    }

    public function checkedInByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    // Helpers
    public function getFullName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function requiresId(): bool
    {
        return $this->type->requiresId();
    }

    public function hasValidId(): bool
    {
        if (!$this->requiresId()) {
            return true;
        }

        // ID type and number are required; document is optional for online booking
        // Document can be verified at check-in
        return !empty($this->id_type) && !empty($this->id_number);
    }

    public function isIdVerified(): bool
    {
        return !is_null($this->id_verified_at);
    }

    public function isCheckedIn(): bool
    {
        return $this->boarding_status === BoardingStatus::CHECKED_IN ||
            $this->boarding_status === BoardingStatus::BOARDED;
    }

    public function checkIn(int $agentId): void
    {
        $this->update([
            'boarding_status' => BoardingStatus::CHECKED_IN,
            'checked_in_at' => now(),
            'checked_in_by' => $agentId,
        ]);
    }

    public function calculateAge(?Carbon $referenceDate = null): ?int
    {
        if (!$this->birthdate) {
            return null;
        }

        $referenceDate = $referenceDate ?? now();
        return $this->birthdate->diffInYears($referenceDate);
    }
}
