<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

/**
 * Session Middleware
 * 
 * Handles session management and security.
 */
class SessionMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        // Configure session settings
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', $request->isSecure() ? '1' : '0');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_samesite', 'Strict');

        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Regenerate session ID periodically for security
        if (!isset($_SESSION['last_regeneration'])) {
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }

        return $next($request);
    }
}
