<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

/**
 * CORS Middleware
 * 
 * Handles Cross-Origin Resource Sharing headers.
 */
class CorsMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        // Set CORS headers
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');

        // Handle preflight requests
        if ($request->method() === 'OPTIONS') {
            return new Response('', 200);
        }

        return $next($request);
    }
}
