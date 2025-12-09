<?php

namespace App\Providers;

use App\Models\Operator;
use Illuminate\Support\ServiceProvider;

class OperatorServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('operator', function () {
            return null;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Set the current operator.
     */
    public static function setOperator(?Operator $operator): void
    {
        app()->instance('operator', $operator);
    }

    /**
     * Get the current operator.
     */
    public static function getOperator(): ?Operator
    {
        return app('operator');
    }
}
