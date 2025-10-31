<?php

namespace App\Services;

use Exception;

class WhatJobsApiService
{
    private $db;
    private $baseUrl = 'https://api.whatjobs.com/api/v1/jobs.json';
    private $cacheDir;
    private $cacheTimeout = 3600; // 1 hour

    public function __construct()
    {
        $this->db = new DatabaseService();
        $this->cacheDir = __DIR__ . '/../../storage/cache/whatjobs/';
        
        // Create cache directory if it doesn't exist
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * Get publisher ID for a specific country
     */
    public function getPublisherId(string $countryCode = 'US'): string
    {
        try {
            $result = $this->db->queryOne(
                "SELECT publisher_id FROM publisher_settings WHERE country_code = ? AND is_active = 1",
                [strtoupper($countryCode)]
            );
            
            return $result ? $result['publisher_id'] : '3359'; // Default USA Publisher ID
        } catch (Exception $e) {
            error_log("WhatJobs API: Error getting publisher ID for {$countryCode}: " . $e->getMessage());
            return '3359';
        }
    }

    /**
     * Get user's IP address
     */
    private function getUserIp(): string
    {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return '127.0.0.1'; // Fallback for local development
    }

    /**
     * Get user agent
     */
    private function getUserAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? 'Jobkash/1.0';
    }

    /**
     * Generate cache key for search parameters
     */
    private function getCacheKey(array $params): string
    {
        return 'whatjobs_' . md5(serialize($params));
    }

    /**
     * Get cached data
     */
    private function getCachedData(string $cacheKey): ?array
    {
        $cacheFile = $this->cacheDir . $cacheKey . '.json';
        
        if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $this->cacheTimeout) {
            $data = json_decode(file_get_contents($cacheFile), true);
            if ($data !== null) {
                return $data;
            }
        }
        
        return null;
    }

    /**
     * Cache data
     */
    private function setCachedData(string $cacheKey, array $data): void
    {
        $cacheFile = $this->cacheDir . $cacheKey . '.json';
        file_put_contents($cacheFile, json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Check if we're in a local development environment
     */
    private function isLocalEnvironment(): bool
    {
        // Check for localhost in server name
        $serverName = $_SERVER['SERVER_NAME'] ?? '';
        $isLocalhost = in_array($serverName, ['localhost', '127.0.0.1', '::1']);
        
        // Check for APP_ENV environment variable
        $appEnv = $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production';
        $isLocalEnv = ($appEnv === 'local' || $appEnv === 'development');
        
        // Check for XAMPP indicators
        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $isXampp = strpos($documentRoot, 'xampp') !== false || strpos($documentRoot, 'htdocs') !== false;
        
        // Check for Windows localhost patterns
        $httpHost = $_SERVER['HTTP_HOST'] ?? '';
        $isWindowsLocal = strpos($httpHost, 'localhost') !== false || strpos($httpHost, '127.0.0.1') !== false;
        
        // Check for common development ports
        $serverPort = $_SERVER['SERVER_PORT'] ?? '';
        $isDevPort = in_array($serverPort, ['8000', '3000', '8080', '8081']);
        
        // Check if running from command line (CLI)
        $isCli = php_sapi_name() === 'cli';
        
        $isLocal = $isLocalhost || $isLocalEnv || $isXampp || $isWindowsLocal || $isDevPort || $isCli;
        
        // Log environment detection for debugging
        error_log("WhatJobs Environment Check: localhost={$isLocalhost}, env={$isLocalEnv}, xampp={$isXampp}, windows={$isWindowsLocal}, devport={$isDevPort}, cli={$isCli}, result={$isLocal}");
        
        return $isLocal;
    }

    /**
     * Make HTTP request with environment-appropriate SSL settings
     */
    private function makeHttpRequest(string $url, array $headers = [], int $redirectCount = 0): array
    {
        $isLocal = $this->isLocalEnvironment();
        
        // Prevent infinite redirects
        if ($redirectCount > 10) {
            throw new Exception("Too many redirects (>10)");
        }
        
        // Use cURL for better SSL control
        $ch = curl_init();
        
        // Basic cURL options
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_USERAGENT => $this->getUserAgent(),
            CURLOPT_HTTPHEADER => array_merge([
                'Accept: application/json',
                'Accept-Encoding: gzip, deflate',
                'Connection: keep-alive'
            ], $headers)
        ]);
        
        // SSL settings based on environment
        if ($isLocal) {
            // Disable SSL verification for local development
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            
            error_log("WhatJobs API: SSL verification disabled for local development");
        } else {
            // Enable SSL verification for production
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        }
        
        // Note: SSL verification is controlled by environment detection above
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        $redirectCount = curl_getinfo($ch, CURLINFO_REDIRECT_COUNT);
        
        // Debug logging
        error_log("WhatJobs API Request - URL: $url, Final URL: $finalUrl, Redirects: $redirectCount, HTTP Code: $httpCode");
        
        if ($response === false) {
            curl_close($ch);
            error_log("WhatJobs API cURL Error: $error");
            throw new Exception("cURL error: " . $error);
        }
        
        // Handle gzip decompression
        if (strpos($response, "\x1f\x8b") === 0) {
            $response = gzdecode($response);
            if ($response === false) {
                curl_close($ch);
                throw new Exception("Failed to decompress gzip response");
            }
        }
        
        curl_close($ch);
        
        return [
            'response' => $response,
            'http_code' => $httpCode
        ];
    }

    /**
     * Search jobs from WhatJobs API
     */
    public function searchJobs(array $params = []): array
    {
        $defaultParams = [
            'keyword' => '',
            'location' => '',
            'limit' => 20,
            'page' => 1,
            'country_code' => 'US'
        ];

        $params = array_merge($defaultParams, $params);
        
        // Get publisher ID for the country
        $publisherId = $this->getPublisherId($params['country_code']);
        
        // Build API parameters
        $apiParams = [
            'publisher' => $publisherId,
            'user_ip' => $this->getUserIp(),
            'user_agent' => $this->getUserAgent(),
            'keyword' => $params['keyword'],
            'location' => $params['location'],
            'limit' => min($params['limit'], 50), // WhatJobs max limit
            'page' => max($params['page'], 1)
        ];

        // Generate cache key
        $cacheKey = $this->getCacheKey($apiParams);
        
        // Try to get cached data
        $cachedData = $this->getCachedData($cacheKey);
        if ($cachedData !== null) {
            return $cachedData;
        }

        try {
            // Build URL with encoded parameters
            $url = $this->baseUrl . '?' . http_build_query($apiParams, '', '&', PHP_QUERY_RFC3986);
            
            // Make API request with environment-appropriate SSL settings
            $result = $this->makeHttpRequest($url);
            $response = $result['response'];
            $httpCode = $result['http_code'];

            // Handle different response codes
            switch ($httpCode) {
                case 200:
                    // Log response for debugging
                    error_log("WhatJobs API Response (first 500 chars): " . substr($response, 0, 500));
                    
                    $data = json_decode($response, true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        error_log("WhatJobs API JSON Error: " . json_last_error_msg());
                        error_log("WhatJobs API Response: " . $response);
                        throw new Exception('Invalid JSON response from WhatJobs API: ' . json_last_error_msg());
                    }
                    break;
                    
                case 422:
                    throw new Exception('WhatJobs API: Invalid parameters (422)');
                    
                case 503:
                    throw new Exception('WhatJobs API: Service unavailable (503)');
                    
                default:
                    throw new Exception("WhatJobs API: HTTP error {$httpCode}");
            }

            // Process and normalize the data
            $processedData = $this->processApiResponse($data, $params['country_code']);
            
            // Cache the results
            $this->setCachedData($cacheKey, $processedData);
            
            return $processedData;

        } catch (Exception $e) {
            error_log("WhatJobs API Error: " . $e->getMessage());
            
            // Return empty result on error
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'jobs' => [],
                'total' => 0,
                'page' => $params['page'],
                'limit' => $params['limit']
            ];
        }
    }

    /**
     * Process and normalize WhatJobs API response
     */
    private function processApiResponse(array $data, string $countryCode): array
    {
        $jobs = [];
        
        // WhatJobs API returns jobs in 'data' array
        $jobsData = $data['data'] ?? $data['jobs'] ?? [];
        
        if (is_array($jobsData)) {
            foreach ($jobsData as $job) {
                // Extract job ID from onmousedown attribute or URL
                $whatjobsId = $this->extractJobId($job);
                
                $processedJob = [
                    'whatjobs_id' => $whatjobsId,
                    'title' => $this->cleanText($job['title'] ?? ''),
                    'whatjobs_company' => $this->cleanText($job['company'] ?? ''),
                    'location' => $this->cleanText($job['location'] ?? ''),
                    'whatjobs_postcode' => $job['postcode'] ?? null,
                    'whatjobs_snippet' => $this->cleanText($job['snippet'] ?? ''),
                    'whatjobs_url' => $job['url'] ?? '',
                    'whatjobs_job_type' => $job['job_type'] ?? null,
                    'whatjobs_salary' => $job['salary'] ?? null,
                    'whatjobs_logo' => $job['logo'] ?? null,
                    'whatjobs_age' => $job['age'] ?? null,
                    'whatjobs_onmousedown' => $job['onmousedown'] ?? "pnpClick(this,'{$whatjobsId}');",
                    'country_code' => strtoupper($countryCode),
                    'source' => 'whatjobs',
                    'status' => 'active',
                    'whatjobs_fetched_at' => date('Y-m-d H:i:s')
                ];

                // Generate slug for local compatibility
                $processedJob['slug'] = $this->generateSlug($processedJob['title']);
                
                // Set company_id to null for WhatJobs jobs (we'll handle this in display)
                $processedJob['company_id'] = null;
                
                // Set default values for required fields
                $processedJob['description'] = $processedJob['whatjobs_snippet'];
                $processedJob['salary_min'] = $this->extractSalaryMin($processedJob['whatjobs_salary']);
                $processedJob['salary_max'] = $this->extractSalaryMax($processedJob['whatjobs_salary']);
                $processedJob['salary_currency'] = 'USD';
                $processedJob['salary_period'] = 'yearly';
                $processedJob['job_type'] = $processedJob['whatjobs_job_type'] ?: 'full_time';
                $processedJob['experience_level'] = 'mid';
                $processedJob['location_type'] = 'onsite';
                $processedJob['featured'] = 0;
                $processedJob['created_by'] = 1; // Admin user
                $processedJob['created_at'] = date('Y-m-d H:i:s');
                $processedJob['updated_at'] = date('Y-m-d H:i:s');

                $jobs[] = $processedJob;
            }
        }

        return [
            'success' => true,
            'jobs' => $jobs,
            'total' => count($jobs),
            'page' => $data['page'] ?? 1,
            'limit' => $data['limit'] ?? 20,
            'country_code' => $countryCode,
            'publisher_id' => $this->getPublisherId($countryCode)
        ];
    }

    /**
     * Extract job ID from WhatJobs response
     */
    private function extractJobId(array $job): string
    {
        // Try to extract from onmousedown attribute
        if (!empty($job['onmousedown'])) {
            if (preg_match("/pnpClick\(this,'([^']+)'\)/", $job['onmousedown'], $matches)) {
                return $matches[1];
            }
        }
        
        // Try to extract from URL
        if (!empty($job['url'])) {
            if (preg_match('/[\/\-_]([a-f0-9]{13,})[\/\-_]/', $job['url'], $matches)) {
                return $matches[1];
            }
        }
        
        // Fallback to URL hash
        return md5($job['url'] ?? $job['title'] ?? uniqid());
    }

    /**
     * Clean and normalize text
     */
    private function cleanText(string $text): string
    {
        // Remove HTML tags and decode entities
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Normalize whitespace
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        return $text;
    }

    /**
     * Generate URL slug
     */
    private function generateSlug(string $title): string
    {
        $slug = strtolower($title);
        $slug = preg_replace('/[^a-z0-9\s\-]/', '', $slug);
        $slug = preg_replace('/\s+/', '-', $slug);
        $slug = trim($slug, '-');
        
        return $slug;
    }

    /**
     * Extract minimum salary from salary string
     */
    private function extractSalaryMin(?string $salary): ?int
    {
        if (!$salary) return null;
        
        // Extract numbers from salary string
        preg_match_all('/[\d,]+/', $salary, $matches);
        if (!empty($matches[0])) {
            $numbers = array_map(function($num) {
                return (int)str_replace(',', '', $num);
            }, $matches[0]);
            
            return min($numbers);
        }
        
        return null;
    }

    /**
     * Extract maximum salary from salary string
     */
    private function extractSalaryMax(?string $salary): ?int
    {
        if (!$salary) return null;
        
        // Extract numbers from salary string
        preg_match_all('/[\d,]+/', $salary, $matches);
        if (!empty($matches[0])) {
            $numbers = array_map(function($num) {
                return (int)str_replace(',', '', $num);
            }, $matches[0]);
            
            return max($numbers);
        }
        
        return null;
    }

    /**
     * Store WhatJobs jobs in database
     */
    public function storeJobs(array $jobs): int
    {
        $stored = 0;
        
        foreach ($jobs as $job) {
            try {
                // Check if job already exists
                $existing = $this->db->queryOne(
                    "SELECT id FROM jobs WHERE whatjobs_id = ? AND source = 'whatjobs'",
                    [$job['whatjobs_id']]
                );
                
                if ($existing) {
                    // Update existing job
                    $this->db->query(
                        "UPDATE jobs SET 
                         title = ?, whatjobs_company = ?, location = ?, whatjobs_postcode = ?, 
                         whatjobs_snippet = ?, whatjobs_url = ?, whatjobs_job_type = ?, 
                         whatjobs_salary = ?, whatjobs_logo = ?, whatjobs_age = ?, 
                         country_code = ?, whatjobs_fetched_at = ?, updated_at = NOW()
                         WHERE whatjobs_id = ? AND source = 'whatjobs'",
                        [
                            $job['title'], $job['whatjobs_company'], $job['location'], 
                            $job['whatjobs_postcode'], $job['whatjobs_snippet'], $job['whatjobs_url'], 
                            $job['whatjobs_job_type'], $job['whatjobs_salary'], $job['whatjobs_logo'], 
                            $job['whatjobs_age'], $job['country_code'], $job['whatjobs_fetched_at'], 
                            $job['whatjobs_id']
                        ]
                    );
                } else {
                    // Insert new job
                    $this->db->query(
                        "INSERT INTO jobs (
                            whatjobs_id, title, slug, company_id, description, location, 
                            location_type, salary_min, salary_max, salary_currency, salary_period, 
                            job_type, experience_level, category_id, status, featured, source, 
                            whatjobs_company, whatjobs_snippet, whatjobs_url, whatjobs_job_type, 
                            whatjobs_salary, whatjobs_logo, whatjobs_age, whatjobs_postcode, 
                            country_code, whatjobs_fetched_at, created_by, created_at, updated_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [
                            $job['whatjobs_id'], $job['title'], $job['slug'], $job['company_id'], 
                            $job['description'], $job['location'], $job['location_type'], 
                            $job['salary_min'], $job['salary_max'], $job['salary_currency'], 
                            $job['salary_period'], $job['job_type'], $job['experience_level'], 
                            1, // Default category ID
                            $job['status'], $job['featured'], $job['source'], 
                            $job['whatjobs_company'], $job['whatjobs_snippet'], $job['whatjobs_url'], 
                            $job['whatjobs_job_type'], $job['whatjobs_salary'], $job['whatjobs_logo'], 
                            $job['whatjobs_age'], $job['whatjobs_postcode'], $job['country_code'], 
                            $job['whatjobs_fetched_at'], $job['created_by'], $job['created_at'], $job['updated_at']
                        ]
                    );
                }
                
                $stored++;
                
            } catch (Exception $e) {
                error_log("Error storing WhatJobs job: " . $e->getMessage());
            }
        }
        
        return $stored;
    }

    /**
     * Get all active countries with their publisher IDs
     */
    public function getActiveCountries(): array
    {
        try {
            return $this->db->query(
                "SELECT * FROM publisher_settings WHERE is_active = 1 ORDER BY country_name ASC"
            );
        } catch (Exception $e) {
            error_log("Error getting active countries: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Update publisher ID for a country
     */
    public function updatePublisherId(string $countryCode, string $publisherId): bool
    {
        try {
            $this->db->query(
                "UPDATE publisher_settings SET publisher_id = ?, updated_at = NOW() WHERE country_code = ?",
                [$publisherId, strtoupper($countryCode)]
            );
            return true;
        } catch (Exception $e) {
            error_log("Error updating publisher ID: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Clear cache for a specific country or all cache
     */
    public function clearCache(string $countryCode = null): bool
    {
        try {
            if ($countryCode) {
                // Clear cache for specific country
                $pattern = $this->cacheDir . 'whatjobs_' . md5(serialize(['country_code' => $countryCode])) . '*';
                foreach (glob($pattern) as $file) {
                    unlink($file);
                }
            } else {
                // Clear all cache
                $files = glob($this->cacheDir . 'whatjobs_*.json');
                foreach ($files as $file) {
                    unlink($file);
                }
            }
            return true;
        } catch (Exception $e) {
            error_log("Error clearing cache: " . $e->getMessage());
            return false;
        }
    }
}
