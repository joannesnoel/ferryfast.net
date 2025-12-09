<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use App\Providers\OperatorServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OptionalOperator
{
    /**
     * Handle an incoming request.
     * 
     * This middleware attempts to resolve an operator but allows the request
     * to proceed even if no operator is found. Useful for public routes that
     * can optionally be scoped to an operator.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $operator = $this->resolveOperator($request);

        if ($operator) {
            if ($operator->status !== 'active') {
                return response()->json([
                    'message' => 'Operator is not active',
                    'error' => 'operator_inactive',
                ], 403);
            }

            OperatorServiceProvider::setOperator($operator);
        }

        return $next($request);
    }

    /**
     * Resolve the operator from the request.
     */
    protected function resolveOperator(Request $request): ?Operator
    {
        // Priority 1: X-Operator-ID header
        if ($operatorId = $request->header('X-Operator-ID')) {
            return Operator::find($operatorId);
        }

        // Priority 2: X-Operator-Slug header
        if ($slug = $request->header('X-Operator-Slug')) {
            return Operator::where('slug', $slug)->first();
        }

        // Priority 3: Subdomain
        $host = $request->getHost();
        $parts = explode('.', $host);
        
        if (count($parts) >= 3) {
            $subdomain = $parts[0];
            
            // Skip common subdomains
            if (!in_array($subdomain, ['www', 'api', 'admin', 'localhost'])) {
                return Operator::where('slug', $subdomain)->first();
            }
        }

        // Priority 4: Custom domain
        return Operator::where('domain', $host)->first();
    }
}
