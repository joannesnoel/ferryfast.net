<?php

namespace App\Models;

use App\Observers\OperatorObserver;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ObservedBy([OperatorObserver::class])]
class Operator extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'name',
        'slug',
        'domain',
        'logo_path',
        'email',
        'phone',
        'address',
        'settings',
        'status',
    ];

    protected $casts = [
        'settings' => 'array',
    ];

    // Relationships
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function vessels(): HasMany
    {
        return $this->hasMany(Vessel::class);
    }

    public function ports(): HasMany
    {
        return $this->hasMany(Port::class);
    }

    public function routes(): HasMany
    {
        return $this->hasMany(Route::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function accommodationClasses(): HasMany
    {
        return $this->hasMany(AccommodationClass::class);
    }

    public function feeConfig(): HasOne
    {
        return $this->hasOne(OperatorFeeConfig::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(PlatformCommission::class);
    }

    // Helpers
    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
