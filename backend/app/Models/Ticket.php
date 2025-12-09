<?php

namespace App\Models;

use App\Traits\GeneratesReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    use HasFactory, GeneratesReference;

    protected $fillable = [
        'booking_id',
        'passenger_id',
        'ticket_number',
        'qr_code_data',
        'qr_code_path',
        'status',
        'validated_at',
        'validated_by',
    ];

    protected $casts = [
        'validated_at' => 'datetime',
    ];

    protected $appends = ['qr_code_url'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ticket) {
            if (empty($ticket->ticket_number)) {
                $ticket->ticket_number = static::generateTicketNumber();
            }
        });
    }

    // Relationships
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(Passenger::class);
    }

    public function validatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    // Helpers
    public function isValid(): bool
    {
        return $this->status === 'valid';
    }

    public function isUsed(): bool
    {
        return $this->status === 'used';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function markAsUsed(int $userId): void
    {
        $this->update([
            'status' => 'used',
            'validated_at' => now(),
            'validated_by' => $userId,
        ]);
    }

    public function cancel(): void
    {
        $this->update(['status' => 'cancelled']);
    }

    /**
     * Get QR code URL - generates a data URL from qr_code_data if no image stored.
     */
    public function getQrCodeUrlAttribute(): ?string
    {
        // If we have a stored QR code image, return its URL
        if ($this->qr_code_path) {
            return \Illuminate\Support\Facades\Storage::url($this->qr_code_path);
        }

        // Generate QR code data URL from qr_code_data
        if ($this->qr_code_data) {
            // Use a simple QR code API service or generate inline
            // For now, use a public QR code API
            $data = urlencode($this->qr_code_data);
            return "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data={$data}";
        }

        return null;
    }
}
