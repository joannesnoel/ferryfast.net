<?php

namespace App\Observers;

use App\Http\Middleware\DynamicCors;
use App\Models\Operator;

class OperatorObserver
{
    /**
     * Handle the Operator "created" event.
     */
    public function created(Operator $operator): void
    {
        // Clear domain cache when a new operator is created with a domain
        if ($operator->domain) {
            DynamicCors::clearOperatorDomainsCache();
        }
    }

    /**
     * Handle the Operator "updated" event.
     */
    public function updated(Operator $operator): void
    {
        // Clear domain cache when operator domain is changed
        if ($operator->isDirty('domain') || $operator->isDirty('status')) {
            DynamicCors::clearOperatorDomainsCache();
        }
    }

    /**
     * Handle the Operator "deleted" event.
     */
    public function deleted(Operator $operator): void
    {
        // Clear domain cache when operator is deleted
        DynamicCors::clearOperatorDomainsCache();
    }

    /**
     * Handle the Operator "restored" event.
     */
    public function restored(Operator $operator): void
    {
        // Clear domain cache when operator is restored
        if ($operator->domain) {
            DynamicCors::clearOperatorDomainsCache();
        }
    }
}
