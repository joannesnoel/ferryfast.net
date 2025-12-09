<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VesselSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'vessel_id',
        'name',
        'code',
        'deck_level',
        'description',
        'sort_order',
    ];

    // Relationships
    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function accommodations(): HasMany
    {
        return $this->hasMany(VesselAccommodation::class);
    }
}
