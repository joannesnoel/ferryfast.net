<?php

namespace App\Models;

use App\Enums\FeeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperatorFeeConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'operator_id',
        'fee_type',
        'percentage_rate',
        'fixed_fee',
        'currency',
        'effective_from',
        'effective_until',
    ];

    protected $casts = [
        'fee_type' => FeeType::class,
        'percentage_rate' => 'decimal:2',
        'fixed_fee' => 'decimal:2',
        'effective_from' => 'date',
        'effective_until' => 'date',
    ];

    // Relationships
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    // Helpers
    public function isActive(): bool
    {
        $now = now();

        if ($this->effective_from && $now->lt($this->effective_from)) {
            return false;
        }

        if ($this->effective_until && $now->gt($this->effective_until)) {
            return false;
        }

        return true;
    }
}
