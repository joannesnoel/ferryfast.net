<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use App\Providers\OperatorServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveOperator
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $operator = $this->resolveOperator($request);

        if (!$operator) {
            return response()->json([
                'message' => 'Operator not found',
                'error' => 'invalid_operator',
            ], 404);
        }

        if ($operator->status !== 'active') {
            return response()->json([
                'message' => 'Operator is not active',
                'error' => 'operator_inactive',
            ], 403);
        }

        OperatorServiceProvider::setOperator($operator);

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
        
        if (count($parts) >= 2) {
            $subdomain = $parts[0];
            
            // Skip common subdomains
            if (!in_array($subdomain, ['www', 'api', 'admin', 'localhost'])) {
                // First try exact match
                $operator = Operator::where('slug', $subdomain)->first();
                if ($operator) {
                    return $operator;
                }
                
                // Then try slug starting with subdomain (e.g., 'ocean' matches 'ocean-ferries')
                return Operator::where('slug', 'like', $subdomain . '%')->first();
            }
        }

        // Priority 4: Custom domain
        return Operator::where('domain', $host)->first();
    }
}
