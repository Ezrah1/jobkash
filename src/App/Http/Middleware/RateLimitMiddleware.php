<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

/**
 * Rate Limiting Middleware
 * 
 * Implements basic rate limiting to prevent abuse.
 */
class RateLimitMiddleware
{
    private array $requests = [];
    private int $maxRequests;
    private int $windowSeconds;

    public function __construct()
    {
        $this->maxRequests = (int) ($_ENV['RATE_LIMIT_REQUESTS'] ?? 100);
        $this->windowSeconds = (int) ($_ENV['RATE_LIMIT_WINDOW'] ?? 60);
    }

    public function handle(Request $request, callable $next): Response
    {
        if (!($_ENV['RATE_LIMIT_ENABLED'] ?? true)) {
            return $next($request);
        }

        $ip = $request->ip();
        $now = time();

        // Clean old requests
        $this->cleanOldRequests($now);

        // Check if IP has exceeded rate limit
        if ($this->hasExceededRateLimit($ip, $now)) {
            return new Response([
                'error' => 'Rate limit exceeded. Please try again later.',
                'retry_after' => $this->windowSeconds
            ], 429, ['Content-Type' => 'application/json']);
        }

        // Record this request
        $this->recordRequest($ip, $now);

        return $next($request);
    }

    /**
     * Clean old requests from memory
     */
    private function cleanOldRequests(int $now): void
    {
        $cutoff = $now - $this->windowSeconds;
        $this->requests = array_filter($this->requests, function ($timestamp) use ($cutoff) {
            return $timestamp > $cutoff;
        });
    }

    /**
     * Check if IP has exceeded rate limit
     */
    private function hasExceededRateLimit(string $ip, int $now): bool
    {
        $ipRequests = array_filter($this->requests, function ($timestamp) use ($now) {
            return $timestamp > ($now - $this->windowSeconds);
        });

        return count($ipRequests) >= $this->maxRequests;
    }

    /**
     * Record a request
     */
    private function recordRequest(string $ip, int $now): void
    {
        $this->requests[] = $now;
    }
}
