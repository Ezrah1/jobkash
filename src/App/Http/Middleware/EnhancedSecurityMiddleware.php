<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

/**
 * Enhanced Security Middleware
 * 
 * Implements comprehensive security measures including:
 * - HTTPS enforcement
 * - Security headers
 * - CSRF protection
 * - Input validation
 * - Rate limiting
 * - XSS protection
 */
class EnhancedSecurityMiddleware
{
    private array $config;
    private array $rateLimits = [];
    private string $rateLimitFile;

    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'force_https' => true,
            'security_headers' => true,
            'csrf_protection' => true,
            'rate_limiting' => true,
            'xss_protection' => true,
            'content_security_policy' => true,
            'max_request_size' => 10485760, // 10MB
            'allowed_file_types' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'],
            'max_file_size' => 5242880, // 5MB
        ], $config);

        $this->rateLimitFile = __DIR__ . '/../../../../storage/cache/rate_limits.json';
        $this->loadRateLimits();
    }

    /**
     * Handle the request with enhanced security measures
     */
    public function handle(Request $request, callable $next): Response
    {
        // 1. HTTPS Enforcement
        if ($this->config['force_https'] && !$this->isSecure($request)) {
            return $this->redirectToHttps($request);
        }

        // 2. Request size validation
        if (!$this->validateRequestSize($request)) {
            return $this->createErrorResponse(413, 'Request too large');
        }

        // 3. Rate limiting
        if ($this->config['rate_limiting'] && !$this->checkRateLimit($request)) {
            return $this->createErrorResponse(429, 'Too many requests');
        }

        // 4. CSRF Protection
        if ($this->config['csrf_protection'] && !$this->validateCsrfToken($request)) {
            return $this->createErrorResponse(403, 'CSRF token mismatch');
        }

        // 5. Input validation and sanitization
        $this->sanitizeInput($request);

        // 6. Process the request
        $response = $next($request);

        // 7. Add security headers
        if ($this->config['security_headers']) {
            $this->addSecurityHeaders($response);
        }

        // 8. Update rate limiting
        $this->updateRateLimit($request);

        return $response;
    }

    /**
     * Check if the request is secure (HTTPS)
     */
    private function isSecure(Request $request): bool
    {
        $headers = $request->getHeaders();
        
        // Check for HTTPS header
        if (isset($headers['HTTPS']) && $headers['HTTPS'] === 'on') {
            return true;
        }

        // Check for X-Forwarded-Proto header (for load balancers)
        if (isset($headers['HTTP_X_FORWARDED_PROTO']) && $headers['HTTP_X_FORWARDED_PROTO'] === 'https') {
            return true;
        }

        // Check for X-Forwarded-Ssl header
        if (isset($headers['HTTP_X_FORWARDED_SSL']) && $headers['HTTP_X_FORWARDED_SSL'] === 'on') {
            return true;
        }

        return false;
    }

    /**
     * Redirect to HTTPS
     */
    private function redirectToHttps(Request $request): Response
    {
        $url = 'https://' . $request->getHost() . $request->getPath();
        return new Response('', 301, ['Location' => $url]);
    }

    /**
     * Validate request size
     */
    private function validateRequestSize(Request $request): bool
    {
        $contentLength = (int) ($request->getHeaders()['CONTENT_LENGTH'] ?? 0);
        return $contentLength <= $this->config['max_request_size'];
    }

    /**
     * Check rate limiting
     */
    private function checkRateLimit(Request $request): bool
    {
        $ip = $this->getClientIp($request);
        $path = $request->getPath();
        $key = md5($ip . $path);

        if (!isset($this->rateLimits[$key])) {
            return true;
        }

        $limit = $this->rateLimits[$key];
        $now = time();

        // Clean old entries
        $limit['requests'] = array_filter($limit['requests'], function($timestamp) use ($now) {
            return ($now - $timestamp) < 3600; // 1 hour window
        });

        // Check if limit exceeded
        $maxRequests = $this->getRateLimitForPath($path);
        return count($limit['requests']) < $maxRequests;
    }

    /**
     * Get rate limit for specific path
     */
    private function getRateLimitForPath(string $path): int
    {
        $limits = [
            '/auth/login' => 5,      // 5 attempts per hour
            '/auth/register' => 3,     // 3 registrations per hour
            '/api/' => 100,           // 100 API calls per hour
            '/jobs/search' => 50,     // 50 searches per hour
            '/' => 200,               // 200 page views per hour
        ];

        foreach ($limits as $pattern => $limit) {
            if (strpos($path, $pattern) === 0) {
                return $limit;
            }
        }

        return 100; // Default limit
    }

    /**
     * Validate CSRF token
     */
    private function validateCsrfToken(Request $request): bool
    {
        // Skip CSRF for GET requests
        if ($request->getMethod() === 'GET') {
            return true;
        }

        // Skip CSRF for API endpoints
        if (strpos($request->getPath(), '/api/') === 0) {
            return true;
        }

        $token = $request->getInput('_token') ?? $request->getHeaders()['HTTP_X_CSRF_TOKEN'] ?? null;
        
        if (!$token) {
            return false;
        }

        return $this->verifyCsrfToken($token);
    }

    /**
     * Verify CSRF token
     */
    private function verifyCsrfToken(string $token): bool
    {
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Generate CSRF token
     */
    public function generateCsrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Sanitize input data
     */
    private function sanitizeInput(Request $request): void
    {
        $input = $request->getInput();
        
        foreach ($input as $key => $value) {
            if (is_string($value)) {
                // Remove potential XSS
                $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                
                // Remove null bytes
                $value = str_replace("\0", '', $value);
                
                $input[$key] = $value;
            }
        }
        
        $request->setInput($input);
    }

    /**
     * Add security headers
     */
    private function addSecurityHeaders(Response $response): void
    {
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'X-XSS-Protection' => '1; mode=block',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
        ];

        if ($this->config['content_security_policy']) {
            $headers['Content-Security-Policy'] = $this->getCspHeader();
        }

        foreach ($headers as $name => $value) {
            $response->setHeader($name, $value);
        }
    }

    /**
     * Get Content Security Policy header
     */
    private function getCspHeader(): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://unpkg.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data: https:",
            "connect-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'"
        ]);
    }

    /**
     * Get client IP address
     */
    private function getClientIp(Request $request): string
    {
        $headers = $request->getHeaders();
        
        $ipKeys = [
            'HTTP_CF_CONNECTING_IP',     // Cloudflare
            'HTTP_X_FORWARDED_FOR',       // Load balancer
            'HTTP_X_FORWARDED',           // Proxy
            'HTTP_X_CLUSTER_CLIENT_IP',   // Cluster
            'HTTP_FORWARDED_FOR',         // Forwarded
            'HTTP_FORWARDED',             // Forwarded
            'REMOTE_ADDR'                 // Standard
        ];

        foreach ($ipKeys as $key) {
            if (isset($headers[$key]) && !empty($headers[$key])) {
                $ip = trim(explode(',', $headers[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return $headers['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    /**
     * Update rate limiting
     */
    private function updateRateLimit(Request $request): void
    {
        $ip = $this->getClientIp($request);
        $path = $request->getPath();
        $key = md5($ip . $path);

        if (!isset($this->rateLimits[$key])) {
            $this->rateLimits[$key] = [
                'ip' => $ip,
                'path' => $path,
                'requests' => []
            ];
        }

        $this->rateLimits[$key]['requests'][] = time();
        $this->saveRateLimits();
    }

    /**
     * Load rate limits from file
     */
    private function loadRateLimits(): void
    {
        if (file_exists($this->rateLimitFile)) {
            $data = json_decode(file_get_contents($this->rateLimitFile), true);
            $this->rateLimits = $data ?: [];
        }
    }

    /**
     * Save rate limits to file
     */
    private function saveRateLimits(): void
    {
        $dir = dirname($this->rateLimitFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($this->rateLimitFile, json_encode($this->rateLimits));
    }

    /**
     * Create error response
     */
    private function createErrorResponse(int $statusCode, string $message): Response
    {
        $response = new Response('', $statusCode);
        $response->setHeader('Content-Type', 'application/json');
        
        $body = json_encode([
            'error' => true,
            'message' => $message,
            'status' => $statusCode
        ]);
        
        $response->setBody($body);
        return $response;
    }

    /**
     * Validate file upload
     */
    public function validateFileUpload(array $file): array
    {
        $errors = [];

        // Check file size
        if ($file['size'] > $this->config['max_file_size']) {
            $errors[] = 'File size exceeds maximum allowed size';
        }

        // Check file type
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->config['allowed_file_types'])) {
            $errors[] = 'File type not allowed';
        }

        // Check MIME type
        $allowedMimes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (isset($allowedMimes[$extension]) && $mimeType !== $allowedMimes[$extension]) {
            $errors[] = 'File MIME type does not match extension';
        }

        return $errors;
    }

    /**
     * Sanitize filename
     */
    public function sanitizeFilename(string $filename): string
    {
        // Remove path traversal attempts
        $filename = basename($filename);
        
        // Remove special characters
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
        
        // Ensure it's not empty
        if (empty($filename)) {
            $filename = 'file_' . time();
        }
        
        return $filename;
    }
}
