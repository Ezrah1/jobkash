<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

/**
 * Authentication Middleware
 * 
 * Ensures user is authenticated before accessing protected routes.
 */
class AuthMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
            if ($request->expectsJson()) {
                return new Response([
                    'error' => 'Authentication required'
                ], 401, ['Content-Type' => 'application/json']);
            }

            // Redirect to login page
            return new Response('', 302, ['Location' => '/auth/login']);
        }

        return $next($request);
    }
}
