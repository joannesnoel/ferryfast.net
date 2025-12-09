<?php

namespace App\Models;

use App\Traits\BelongsToOperator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccommodationClass extends Model
{
    use HasFactory, BelongsToOperator;

    protected $fillable = [
        'operator_id',
        'name',
        'code',
        'description',
        'amenities',
        'default_price',
        'color_code',
        'icon',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'amenities' => 'array',
        'default_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function vesselAccommodations(): HasMany
    {
        return $this->hasMany(VesselAccommodation::class);
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(Passenger::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
