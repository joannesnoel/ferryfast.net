<?php

namespace App\Traits;

use App\Models\Operator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOperator
{
    /**
     * Boot the trait.
     */
    protected static function bootBelongsToOperator(): void
    {
        // Add global scope to filter by current operator
        static::addGlobalScope('operator', function (Builder $builder) {
            if ($operator = app('operator')) {
                $builder->where($builder->getModel()->getTable() . '.operator_id', $operator->id);
            }
        });

        // Automatically set operator_id when creating
        static::creating(function ($model) {
            if (!$model->operator_id && $operator = app('operator')) {
                $model->operator_id = $operator->id;
            }
        });
    }

    /**
     * Get the operator that owns this model.
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /**
     * Scope a query to a specific operator.
     */
    public function scopeForOperator(Builder $query, Operator|int $operator): Builder
    {
        $operatorId = $operator instanceof Operator ? $operator->id : $operator;
        
        return $query->withoutGlobalScope('operator')->where('operator_id', $operatorId);
    }

    /**
     * Scope a query to exclude operator filtering.
     */
    public function scopeWithoutOperatorScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('operator');
    }
}
