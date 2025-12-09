<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class DynamicCors
{
    /**
     * Handle an incoming request with dynamic CORS based on operator domains.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $origin = $request->header('Origin');
        
        // Handle preflight requests
        if ($request->isMethod('OPTIONS')) {
            return $this->handlePreflightRequest($origin);
        }

        $response = $next($request);

        // Add CORS headers if origin is allowed
        if ($origin && $this->isAllowedOrigin($origin)) {
            $this->addCorsHeaders($response, $origin);
        }

        return $response;
    }

    /**
     * Handle preflight OPTIONS request
     */
    protected function handlePreflightRequest(?string $origin): Response
    {
        $response = response('', 204);

        if ($origin && $this->isAllowedOrigin($origin)) {
            $this->addCorsHeaders($response, $origin);
            $response->header('Access-Control-Max-Age', 86400); // 24 hours
        }

        return $response;
    }

    /**
     * Check if the origin is allowed (static or dynamic operator domain)
     */
    protected function isAllowedOrigin(string $origin): bool
    {
        // Parse the origin to get the host
        $parsedOrigin = parse_url($origin);
        $host = $parsedOrigin['host'] ?? '';

        // Check static allowed origins first (from config)
        $staticOrigins = $this->getStaticAllowedOrigins();
        if (in_array($origin, $staticOrigins)) {
            return true;
        }

        // Check if it matches any static origin pattern
        foreach ($staticOrigins as $allowedOrigin) {
            $parsedAllowed = parse_url($allowedOrigin);
            if (($parsedAllowed['host'] ?? '') === $host) {
                return true;
            }
        }

        // Check subdomain pattern (*.ferryfast.net)
        if ($this->isSubdomainOrigin($host)) {
            return true;
        }

        // Check against operator custom domains (cached)
        return $this->isOperatorDomain($host);
    }

    /**
     * Get static allowed origins from config
     */
    protected function getStaticAllowedOrigins(): array
    {
        return [
            'http://localhost:3000',
            'http://localhost:3001',
            'http://127.0.0.1:3000',
            'http://127.0.0.1:3001',
            'http://192.168.0.250:3000',
            'http://192.168.0.250:3001',
            config('app.frontend_url', 'http://localhost:3001'),
            // Add any additional static origins from env
            ...array_filter(explode(',', config('cors.additional_origins', ''))),
        ];
    }

    /**
     * Check if host is a valid subdomain of our platform domains
     */
    protected function isSubdomainOrigin(string $host): bool
    {
        $platformDomains = [
            'ferryfast.net',
            config('app.platform_domain', 'ferryfast.net'),
        ];

        foreach ($platformDomains as $domain) {
            // Match *.domain.com pattern
            if (str_ends_with($host, '.' . $domain)) {
                return true;
            }
            // Also match the main domain itself
            if ($host === $domain || $host === 'www.' . $domain) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if host is a registered operator custom domain
     */
    protected function isOperatorDomain(string $host): bool
    {
        // Cache operator domains for 5 minutes
        $operatorDomains = Cache::remember('operator_domains', 300, function () {
            return Operator::where('status', 'active')
                ->whereNotNull('domain')
                ->pluck('domain')
                ->toArray();
        });

        return in_array($host, $operatorDomains);
    }

    /**
     * Add CORS headers to response
     */
    protected function addCorsHeaders(Response $response, string $origin): void
    {
        $response->headers->set('Access-Control-Allow-Origin', $origin);
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, X-XSRF-TOKEN, X-Operator-ID, Accept, Origin');
        $response->headers->set('Access-Control-Allow-Credentials', 'true');
        $response->headers->set('Access-Control-Expose-Headers', 'Content-Disposition');
    }

    /**
     * Clear the operator domains cache (call this when operator domains are updated)
     */
    public static function clearOperatorDomainsCache(): void
    {
        Cache::forget('operator_domains');
    }
}
