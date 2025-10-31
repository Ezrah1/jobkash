<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

/**
 * CSRF Middleware
 * 
 * Handles CSRF token generation and validation.
 */
class CsrfMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        // Generate CSRF token if not exists
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        // Skip CSRF validation for GET requests
        if ($request->method() === 'GET') {
            return $next($request);
        }

        // Skip CSRF validation for API requests
        if (strpos($request->path(), '/api/') === 0) {
            return $next($request);
        }

        // Validate CSRF token for POST requests
        $token = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');
        
        if (!$token || !hash_equals($_SESSION['csrf_token'], $token)) {
            if ($request->expectsJson()) {
                return new Response([
                    'error' => 'CSRF token mismatch'
                ], 419, ['Content-Type' => 'application/json']);
            }

            // For web requests, redirect back with error
            $_SESSION['error'] = 'Security token mismatch. Please try again.';
            $referer = $_SERVER['HTTP_REFERER'] ?? '/';
            header("Location: {$referer}");
            exit;
        }

        return $next($request);
    }
}
