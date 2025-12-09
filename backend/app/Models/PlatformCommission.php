<?php

namespace App\Models;

use App\Traits\BelongsToOperator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformCommission extends Model
{
    use HasFactory, BelongsToOperator;

    protected $fillable = [
        'operator_id',
        'booking_id',
        'booking_reference',
        'passenger_count',
        'gross_amount',
        'commission_amount',
        'fee_calculation',
        'status',
        'collected_at',
    ];

    protected $casts = [
        'passenger_count' => 'integer',
        'gross_amount' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'fee_calculation' => 'array',
        'collected_at' => 'datetime',
    ];

    // Relationships
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeCollected($query)
    {
        return $query->where('status', 'collected');
    }

    // Helpers
    public function markAsCollected(): void
    {
        $this->update([
            'status' => 'collected',
            'collected_at' => now(),
        ]);
    }
}
