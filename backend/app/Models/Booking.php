<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Traits\BelongsToOperator;
use App\Traits\GeneratesReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory, BelongsToOperator, GeneratesReference;

    protected $fillable = [
        'operator_id',
        'booking_reference',
        'schedule_id',
        'user_id',
        'contact_name',
        'contact_email',
        'contact_phone',
        'adult_count',
        'child_count',
        'infant_count',
        'total_passengers',
        'subtotal',
        'discount_amount',
        'platform_fee',
        'total_amount',
        'currency',
        'status',
        'payment_status',
        'payment_method',
        'expires_at',
        'booked_at',
        'confirmed_at',
        'cancelled_at',
        'cancellation_reason',
        'source',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'status' => BookingStatus::class,
        'payment_status' => PaymentStatus::class,
        'expires_at' => 'datetime',
        'booked_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($booking) {
            if (empty($booking->booking_reference)) {
                $booking->booking_reference = static::generateBookingReference();
            }
        });
    }

    // Relationships
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(Passenger::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function commission(): HasOne
    {
        return $this->hasOne(PlatformCommission::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', BookingStatus::PENDING);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', BookingStatus::CONFIRMED);
    }

    public function scopeExpired($query)
    {
        return $query->where('status', BookingStatus::PENDING)
            ->where('expires_at', '<', now());
    }

    // Helpers
    public function isPending(): bool
    {
        return $this->status === BookingStatus::PENDING;
    }

    public function isConfirmed(): bool
    {
        return $this->status === BookingStatus::CONFIRMED;
    }

    public function isCancelled(): bool
    {
        return $this->status === BookingStatus::CANCELLED;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::PAID;
    }

    public function isExpired(): bool
    {
        return $this->status === BookingStatus::EXPIRED ||
            ($this->isPending() && $this->expires_at && now()->gt($this->expires_at));
    }

    public function canCancel(): bool
    {
        return in_array($this->status, [BookingStatus::PENDING, BookingStatus::CONFIRMED]);
    }

    public function confirm(): void
    {
        $this->update([
            'status' => BookingStatus::CONFIRMED,
            'payment_status' => PaymentStatus::PAID,
            'confirmed_at' => now(),
        ]);
    }

    public function cancel(string $reason = null): void
    {
        $this->update([
            'status' => BookingStatus::CANCELLED,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);
    }

    public function markExpired(): void
    {
        $this->update([
            'status' => BookingStatus::EXPIRED,
            'payment_status' => PaymentStatus::FAILED,
        ]);
    }

    public function getCheckedInCount(): int
    {
        return $this->passengers()->where('boarding_status', 'checked_in')->count();
    }

    /**
     * Give reserved seats back to the schedule after a cancellation or expiry.
     *
     * Slots are reserved per accommodation class when the booking is created,
     * so they are released the same way: one slot per seated (non-infant)
     * passenger of each accommodation class.
     */
    public function releaseSlots(): void
    {
        $passengers = $this->relationLoaded('passengers') ? $this->passengers : $this->passengers()->get();

        $seated = $passengers->filter(fn ($p) => $p->type !== \App\Enums\PassengerType::INFANT);

        foreach ($seated->groupBy('accommodation_class_id') as $classId => $group) {
            if (!$classId) {
                continue;
            }

            $accommodation = ScheduleAccommodation::where('schedule_id', $this->schedule_id)
                ->where(function ($query) use ($classId) {
                    $query->where('accommodation_class_id', $classId)
                        ->orWhereHas('vesselAccommodation', fn ($q) => $q->where('accommodation_class_id', $classId));
                })
                ->first();

            if ($accommodation) {
                $accommodation->incrementSlots($group->count());
            }
        }
    }

    /**
     * Record the platform commission for a confirmed booking (idempotent).
     */
    public function recordCommission(): void
    {
        if (!$this->operator_id || $this->commission()->exists()) {
            return;
        }

        PlatformCommission::create([
            'operator_id' => $this->operator_id,
            'booking_id' => $this->id,
            'booking_reference' => $this->booking_reference,
            'passenger_count' => $this->total_passengers,
            'gross_amount' => $this->subtotal,
            'commission_amount' => $this->platform_fee,
            'fee_calculation' => [
                'type' => 'percentage',
                'rate' => $this->subtotal > 0 ? round(($this->platform_fee / $this->subtotal) * 100, 2) : 0,
                'subtotal' => (float) $this->subtotal,
                'platform_fee' => (float) $this->platform_fee,
            ],
            'status' => 'pending',
        ]);
    }
}
