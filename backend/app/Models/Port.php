<?php

namespace App\Models;

use App\Traits\BelongsToOperator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Port extends Model
{
    use HasFactory, BelongsToOperator;

    protected $fillable = [
        'operator_id',
        'name',
        'code',
        'city',
        'province',
        'country',
        'address',
        'latitude',
        'longitude',
        'timezone',
        'facilities',
        'contact_info',
        'status',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'facilities' => 'array',
        'contact_info' => 'array',
    ];

    // Relationships
    public function originRoutes(): HasMany
    {
        return $this->hasMany(Route::class, 'origin_port_id');
    }

    public function destinationRoutes(): HasMany
    {
        return $this->hasMany(Route::class, 'destination_port_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // Helpers
    public function getFullName(): string
    {
        $parts = array_filter([$this->name, $this->city, $this->province]);
        return implode(', ', $parts);
    }
}
