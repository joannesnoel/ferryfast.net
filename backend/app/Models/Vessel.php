<?php

namespace App\Models;

use App\Traits\BelongsToOperator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vessel extends Model
{
    use HasFactory, BelongsToOperator;

    protected $fillable = [
        'operator_id',
        'name',
        'code',
        'type',
        'description',
        'total_capacity',
        'amenities',
        'images',
        'status',
    ];

    protected $casts = [
        'amenities' => 'array',
        'images' => 'array',
    ];

    // Relationships
    public function sections(): HasMany
    {
        return $this->hasMany(VesselSection::class)->orderBy('sort_order');
    }

    public function accommodations(): HasMany
    {
        return $this->hasMany(VesselAccommodation::class);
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
    public function calculateTotalCapacity(): int
    {
        return $this->accommodations()->sum('capacity');
    }

    public function updateTotalCapacity(): void
    {
        $this->update(['total_capacity' => $this->calculateTotalCapacity()]);
    }
}
