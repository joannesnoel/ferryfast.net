<?php

namespace App\Models;

use App\Traits\BelongsToOperator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Route extends Model
{
    use HasFactory, BelongsToOperator;

    protected $fillable = [
        'operator_id',
        'origin_port_id',
        'destination_port_id',
        'name',
        'code',
        'distance_km',
        'base_duration_minutes',
        'description',
        'status',
    ];

    protected $casts = [
        'distance_km' => 'decimal:2',
        'base_duration_minutes' => 'integer',
    ];

    // Relationships
    public function originPort(): BelongsTo
    {
        return $this->belongsTo(Port::class, 'origin_port_id');
    }

    public function destinationPort(): BelongsTo
    {
        return $this->belongsTo(Port::class, 'destination_port_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // Helpers
    public function getDisplayName(): string
    {
        if ($this->name) {
            return $this->name;
        }

        return "{$this->originPort->name} → {$this->destinationPort->name}";
    }

    public function getDurationFormatted(): string
    {
        if (!$this->base_duration_minutes) {
            return 'N/A';
        }

        $hours = floor($this->base_duration_minutes / 60);
        $minutes = $this->base_duration_minutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return "{$hours}h {$minutes}m";
        } elseif ($hours > 0) {
            return "{$hours}h";
        } else {
            return "{$minutes}m";
        }
    }
}
