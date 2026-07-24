<?php

namespace App\Services;

use App\Helpers\JobCategoryMatcher;
use App\Helpers\JobDescriptionFormatter;
use App\Services\MarketingShareService;
use Exception;

class WhatJobsApiService
{
    private $db;
    private $baseUrl = 'https://api.whatjobs.com/api/v1/jobs.json';
    private $widgetBaseUrl = 'https://api.whatjobs.com/api/v1/jobinjector.js';
    private $cacheDir;
    private $cacheTimeout = 3600; // 1 hour
    private ?array $jobsTableColumns = null;
    private ?array $companiesTableColumns = null;
    private ?string $lastStoreError = null;

    public function __construct()
    {
        $this->db = new DatabaseService();
        $this->cacheDir = dirname(__DIR__, 3) . '/storage/cache/whatjobs/';
        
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
            if (!empty($result['publisher_id'])) {
                return $result['publisher_id'];
            }
        } catch (Exception $e) {
            error_log("WhatJobs API: Error getting publisher ID for {$countryCode}: " . $e->getMessage());
        }

        // Fall back to system_settings (admin settings)
        $countryCode = strtoupper($countryCode);
        $countrySettingKey = $this->getCountryPublisherSettingKey($countryCode);
        if ($countrySettingKey) {
            $countryPublisherId = $this->getSystemSetting($countrySettingKey);
            if (!empty($countryPublisherId)) {
                return $countryPublisherId;
            }
        }

        $defaultPublisherId = $this->getSystemSetting('whatjobs_publisher_id');
        if (!empty($defaultPublisherId)) {
            return $defaultPublisherId;
        }

        $envDefault = $_ENV['WHATJOBS_DEFAULT_PUBLISHER_ID'] ?? getenv('WHATJOBS_DEFAULT_PUBLISHER_ID');
        if (!empty($envDefault)) {
            return (string) $envDefault;
        }

        return '3359'; // Final fallback
    }

    /**
     * Map country code to system_settings key
     */
    private function getCountryPublisherSettingKey(string $countryCode): ?string
    {
        $map = [
            'US' => 'publisher_usa',
            'USA' => 'publisher_usa',
            'UK' => 'publisher_uk',
            'GB' => 'publisher_uk',
            'CA' => 'publisher_canada',
            'AU' => 'publisher_australia',
            'DE' => 'publisher_germany',
            'FR' => 'publisher_france',
            'NL' => 'publisher_netherlands',
            'ES' => 'publisher_spain',
            'IT' => 'publisher_italy'
        ];

        return $map[$countryCode] ?? null;
    }

    /**
     * Get a system setting from database
     */
    private function getSystemSetting(string $key): ?string
    {
        try {
            $result = $this->db->queryOne(
                "SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1",
                [$key]
            );

            return $result ? (string) $result['setting_value'] : null;
        } catch (Exception $e) {
            error_log("WhatJobs API: Error reading system setting {$key}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Upsert a row in system_settings (table uses manual id, not AUTO_INCREMENT).
     */
    private function upsertSystemSetting(string $key, string $value): void
    {
        $existing = $this->db->queryOne(
            "SELECT id FROM system_settings WHERE setting_key = ? LIMIT 1",
            [$key]
        );

        if ($existing) {
            $this->db->execute(
                "UPDATE system_settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?",
                [$value, $key]
            );
            return;
        }

        $maxRow = $this->db->queryOne("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM system_settings");
        $nextId = (int) ($maxRow['next_id'] ?? 1);
        $this->db->execute(
            "INSERT INTO system_settings (id, setting_key, setting_value, setting_type) VALUES (?, ?, ?, 'string')",
            [$nextId, $key, $value]
        );
    }

    /**
     * Persist last import run metadata for the admin settings panel.
     *
     * @param string $source  auto (cron), manual (admin button), or cli
     * @param string $status  success, skipped, or failed
     */
    public function recordImportRun(string $source, string $status, int $imported, ?string $message = null): void
    {
        $settings = [
            'whatjobs_last_import_at' => date('Y-m-d H:i:s'),
            'whatjobs_last_import_jobs' => (string) max(0, $imported),
            'whatjobs_last_import_source' => $source,
            'whatjobs_last_import_status' => $status,
        ];
        if ($message !== null && $message !== '') {
            $settings['whatjobs_last_import_message'] = $message;
        }

        foreach ($settings as $key => $value) {
            try {
                $this->upsertSystemSetting($key, $value);
            } catch (Exception $e) {
                error_log("WhatJobs import metadata save failed ({$key}): " . $e->getMessage());
            }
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
            $useWidgetFallback = false;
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
                    if (empty($data['data'])) {
                        $useWidgetFallback = true;
                    }
                    break;
                    
                case 422:
                    throw new Exception('WhatJobs API: Invalid parameters (422)');
                    
                case 503:
                    throw new Exception('WhatJobs API: Service unavailable (503)');
                    
                default:
                    throw new Exception("WhatJobs API: HTTP error {$httpCode}");
            }

            if ($useWidgetFallback) {
                $widgetData = $this->searchJobsFromWidget($apiParams, $params);
                if ($widgetData !== null) {
                    $this->setCachedData($cacheKey, $widgetData);
                    return $widgetData;
                }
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
     * Fallback search using WhatJobs widget endpoint
     */
    private function searchJobsFromWidget(array $apiParams, array $params): ?array
    {
        try {
            $widgetParams = [
                'publisher' => $apiParams['publisher'],
                'keyword' => $apiParams['keyword'],
                'location' => $apiParams['location'],
                'limit' => $apiParams['limit'],
                'radius' => 25,
                'el' => 'whatjobs-server'
            ];

            $url = $this->widgetBaseUrl . '?' . http_build_query($widgetParams, '', '&', PHP_QUERY_RFC3986);
            $result = $this->makeHttpRequest($url);
            if ($result['http_code'] !== 200) {
                return null;
            }

            $jobs = $this->parseWidgetJobs($result['response'], $apiParams['location']);
            if (empty($jobs)) {
                return null;
            }

            $data = ['data' => $jobs];
            return $this->processApiResponse($data, $params['country_code']);
        } catch (Exception $e) {
            error_log("WhatJobs widget fallback error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Parse jobinjector.js response into structured jobs
     */
    private function parseWidgetJobs(string $response, string $location): array
    {
        if (!preg_match("/jobsCallback\\('[^']*',\\s*'(.*)'\\);/s", $response, $matches)) {
            return [];
        }

        $html = stripcslashes($matches[1]);
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<div>' . $html . '</div>');
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $jobs = [];
        $nodes = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' pnp-job ')]");
        foreach ($nodes as $node) {
            $anchor = $xpath->query(".//a", $node)->item(0);
            $span = $xpath->query(".//span", $node)->item(0);

            $title = $anchor ? trim($anchor->textContent) : '';
            $url = $anchor ? $anchor->getAttribute('href') : '';
            $onmousedown = $anchor ? $anchor->getAttribute('onmousedown') : '';
            $snippet = $span ? trim($span->textContent) : '';

            $company = '';
            $jobLocation = $location;
            if (!empty($location) && stripos($snippet, $location) !== false) {
                $parts = preg_split('/\b' . preg_quote($location, '/') . '\b/i', $snippet, 2);
                $company = trim($parts[0] ?? '');
                $jobLocation = $location;
            } elseif (!empty($snippet)) {
                $parts = preg_split('/\s{2,}|\s-\s|\s\|\s/', $snippet, 2);
                $company = trim($parts[0] ?? '');
            }

            $jobs[] = [
                'title' => $title,
                'company' => $company,
                'location' => $jobLocation,
                'snippet' => $snippet,
                'url' => $url,
                'onmousedown' => $onmousedown
            ];
        }

        return $jobs;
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
                
                $rawCompany = $this->cleanText($job['company'] ?? '');
                $snippet = $this->cleanText($job['snippet'] ?? '');
                $parsedCompany = JobDescriptionFormatter::extractWhatJobsCompanyName($rawCompany);
                $descriptionSource = $this->resolveWhatJobsDescription($rawCompany, $snippet);

                $processedJob = [
                    'whatjobs_id' => $whatjobsId,
                    'title' => $this->cleanText($job['title'] ?? ''),
                    'whatjobs_company' => $parsedCompany,
                    'location' => $this->cleanText($job['location'] ?? ''),
                    'whatjobs_postcode' => $job['postcode'] ?? null,
                    'whatjobs_snippet' => $snippet,
                    'whatjobs_url' => $job['url'] ?? '',
                    'whatjobs_job_type' => $job['job_type'] ?? null,
                    'whatjobs_salary' => $job['salary'] ?? null,
                    'whatjobs_logo' => $job['logo'] ?? null,
                    'whatjobs_age' => $job['age'] ?? null,
                    'whatjobs_onmousedown' => $job['onmousedown'] ?? "pnpClick(this,'{$whatjobsId}');",
                    'country_code' => strtoupper($countryCode),
                    'source' => 'whatjobs_api',
                    'status' => 'active',
                    'whatjobs_fetched_at' => date('Y-m-d H:i:s')
                ];

                // Generate slug for local compatibility
                $processedJob['slug'] = $this->generateSlug($processedJob['title'], $whatjobsId);
                
                // Set company_id to null for WhatJobs jobs (we'll handle this in display)
                $processedJob['company_id'] = null;
                $processedJob['external_id'] = $processedJob['whatjobs_id'];
                $processedJob['external_url'] = $processedJob['whatjobs_url'];
                
                // Set default values for required fields
                $processedJob['description'] = JobDescriptionFormatter::normalizeWhatJobsText(
                    $descriptionSource,
                    $parsedCompany,
                    $processedJob['location']
                );
                $processedJob['salary_min'] = $this->extractSalaryMin($processedJob['whatjobs_salary']);
                $processedJob['salary_max'] = $this->extractSalaryMax($processedJob['whatjobs_salary']);
                if (($processedJob['salary_min'] ?? 0) <= 0) {
                    $processedJob['salary_min'] = null;
                }
                if (($processedJob['salary_max'] ?? 0) <= 0) {
                    $processedJob['salary_max'] = null;
                }
                $processedJob['salary_currency'] = 'USD';
                $processedJob['salary_period'] = 'yearly';
                $processedJob['job_type'] = $processedJob['whatjobs_job_type'] ?: 'full_time';
                $processedJob['experience_level'] = 'mid';
                $processedJob['location_type'] = 'onsite';
                $processedJob['featured'] = 0;
                $processedJob['category_id'] = JobCategoryMatcher::resolveCategoryId(
                    $this->db,
                    $processedJob['title'],
                    $processedJob['description']
                );
                $processedJob['created_by'] = 1; // Admin user
                $processedJob['created_at'] = $this->resolveImportCreatedAt($job['age'] ?? null);
                $processedJob['updated_at'] = date('Y-m-d H:i:s');

                if (JobDescriptionFormatter::isBrokenJobRecord($processedJob)) {
                    continue;
                }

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
     * Prefer the longest usable description from WhatJobs company/snippet fields.
     */
    private function resolveWhatJobsDescription(string $rawCompany, string $snippet): string
    {
        $embedded = '';
        if (preg_match('/Job\s*Description\s*(.*)$/is', $rawCompany, $matches)) {
            $embedded = trim($matches[1] ?? '');
            $embedded = preg_replace('/^Job\s*Description\s*/i', '', $embedded) ?? $embedded;
            $embedded = trim($embedded);
        }

        if ($embedded !== '' && strlen($embedded) > strlen($snippet)) {
            return $embedded;
        }

        if ($snippet !== '') {
            return $snippet;
        }

        return $embedded;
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

    private function resolveImportCreatedAt(mixed $age): string
    {
        if (is_string($age) && $age !== '') {
            $timestamp = JobDescriptionFormatter::parseWhatJobsAge($age);
            if ($timestamp !== null) {
                return date('Y-m-d H:i:s', $timestamp);
            }
        }

        return date('Y-m-d H:i:s');
    }

    /**
     * Generate URL slug
     */
    private function generateSlug(string $title, string $suffix = ''): string
    {
        $slug = strtolower($title);
        $slug = preg_replace('/[^a-z0-9\s\-]/', '', $slug);
        $slug = preg_replace('/\s+/', '-', $slug);
        $slug = trim($slug, '-');

        if ($suffix !== '') {
            $slug .= '-' . substr($suffix, 0, 8);
        }

        return $slug !== '' ? $slug : 'whatjobs-' . substr(md5($title . $suffix), 0, 8);
    }

    /**
     * Extract minimum salary from salary string
     */
    private function extractSalaryMin(?string $salary): ?int
    {
        $parsed = $this->parsePartnerSalary($salary);

        return $parsed['min'] ?? null;
    }

    /**
     * Extract maximum salary from salary string
     */
    private function extractSalaryMax(?string $salary): ?int
    {
        $parsed = $this->parsePartnerSalary($salary);

        return $parsed['max'] ?? null;
    }

    /** @return array{min:?int,max:?int} */
    private function parsePartnerSalary(?string $salary): array
    {
        if (!$salary) {
            return ['min' => null, 'max' => null];
        }

        $fromFormatter = JobDescriptionFormatter::extractSalaryFromJobText(['whatjobs_salary' => $salary]);
        if ($fromFormatter !== null) {
            return [
                'min' => ($fromFormatter['min'] ?? 0) > 0 ? $fromFormatter['min'] : null,
                'max' => ($fromFormatter['max'] ?? 0) > 0 ? $fromFormatter['max'] : null,
            ];
        }

        preg_match_all('/[\d,]+/', $salary, $matches);
        if (empty($matches[0])) {
            return ['min' => null, 'max' => null];
        }

        $numbers = array_map(static fn($num) => (int)str_replace(',', '', $num), $matches[0]);
        $isHourly = (bool)preg_match('/\b(?:hour|hourly|\/hr|per\s+hr)\b/i', $salary);
        if (!$isHourly) {
            $numbers = array_map(function (int $n) use ($salary) {
                if ($n >= 30 && $n <= 999 && !str_contains($salary, ',')) {
                    return $n * 1000;
                }

                return $n;
            }, $numbers);
        }

        return ['min' => min($numbers), 'max' => max($numbers)];
    }

    /**
     * Store WhatJobs jobs in database
     */
    public function storeJobs(array $jobs): int
    {
        $stored = 0;
        $this->lastStoreError = null;
        
        foreach ($jobs as $job) {
            try {
                if (JobDescriptionFormatter::isBrokenJobRecord($job)) {
                    continue;
                }

                $externalId = $job['external_id'] ?? $job['whatjobs_id'] ?? null;
                $externalUrl = $job['external_url'] ?? $job['whatjobs_url'] ?? null;
                $companyId = $job['company_id'] ?? null;

                if (empty($companyId)) {
                    $rawCompany = $job['whatjobs_company'] ?? $job['company_name'] ?? 'WhatJobs';
                    $companyName = JobDescriptionFormatter::extractWhatJobsCompanyName((string)$rawCompany);
                    $companyId = $this->getOrCreateCompanyId($companyName);
                }

                $sourceValue = ($this->hasJobsColumn('external_id') && $this->hasJobsColumn('source'))
                    ? 'whatjobs_api'
                    : 'whatjobs';
                $slug = $job['slug'] ?? $this->generateSlug($job['title'] ?? '', (string)$externalId);

                // Check if job already exists
                $existing = null;
                if ($this->hasJobsColumn('external_id') && $externalId) {
                    $existing = $this->db->queryOne(
                        "SELECT id FROM jobs WHERE external_id = ?",
                        [$externalId]
                    );
                } elseif ($this->hasJobsColumn('whatjobs_id') && $externalId) {
                    $existing = $this->db->queryOne(
                        "SELECT id FROM jobs WHERE whatjobs_id = ?",
                        [$externalId]
                    );
                }
                
                if ($existing) {
                    $updateData = [
                        'title' => $job['title'],
                        'slug' => $slug,
                        'company_id' => $companyId,
                        'category_id' => $job['category_id'] ?? JobCategoryMatcher::resolveCategoryId(
                            $this->db,
                            (string)($job['title'] ?? ''),
                            (string)($job['description'] ?? '')
                        ),
                        'description' => $job['description'],
                        'location' => $job['location'],
                        'location_type' => $job['location_type'],
                        'salary_min' => $job['salary_min'],
                        'salary_max' => $job['salary_max'],
                        'salary_currency' => $job['salary_currency'],
                        'salary_period' => $job['salary_period'],
                        'job_type' => $job['job_type'],
                        'experience_level' => $job['experience_level'],
                        'status' => $job['status'],
                        'featured' => $job['featured'],
                        'source' => $sourceValue,
                        'external_id' => $externalId,
                        'external_url' => $externalUrl,
                        'whatjobs_id' => $job['whatjobs_id'] ?? null,
                        'whatjobs_company' => $job['whatjobs_company'] ?? null,
                        'whatjobs_snippet' => $job['whatjobs_snippet'] ?? null,
                        'whatjobs_url' => $job['whatjobs_url'] ?? null,
                        'whatjobs_job_type' => $job['whatjobs_job_type'] ?? null,
                        'whatjobs_salary' => $job['whatjobs_salary'] ?? null,
                        'whatjobs_logo' => $job['whatjobs_logo'] ?? null,
                        'whatjobs_age' => $job['whatjobs_age'] ?? null,
                        'whatjobs_postcode' => $job['whatjobs_postcode'] ?? null,
                        'country_code' => $job['country_code'] ?? null,
                        'whatjobs_fetched_at' => $job['whatjobs_fetched_at'] ?? null,
                        'updated_at' => date('Y-m-d H:i:s')
                    ];

                    $updateData = $this->filterJobsColumns($updateData);
                    $setParts = [];
                    $params = [];
                    foreach ($updateData as $column => $value) {
                        $setParts[] = "{$column} = ?";
                        $params[] = $value;
                    }
                    if (!empty($setParts)) {
                        $params[] = $existing['id'];
                        $sql = "UPDATE jobs SET " . implode(', ', $setParts) . " WHERE id = ?";
                        $this->db->query($sql, $params);
                    }
                } else {
                    $insertData = [
                        'id' => null,
                        'title' => $job['title'],
                        'slug' => $slug,
                        'company_id' => $companyId,
                        'description' => $job['description'],
                        'location' => $job['location'],
                        'location_type' => $job['location_type'],
                        'salary_min' => $job['salary_min'],
                        'salary_max' => $job['salary_max'],
                        'salary_currency' => $job['salary_currency'],
                        'salary_period' => $job['salary_period'],
                        'job_type' => $job['job_type'],
                        'experience_level' => $job['experience_level'],
                        'category_id' => $job['category_id'] ?? JobCategoryMatcher::resolveCategoryId(
                            $this->db,
                            (string)($job['title'] ?? ''),
                            (string)($job['description'] ?? '')
                        ),
                        'status' => $job['status'],
                        'featured' => $job['featured'],
                        'source' => $sourceValue,
                        'external_id' => $externalId,
                        'external_url' => $externalUrl,
                        'whatjobs_id' => $job['whatjobs_id'] ?? null,
                        'whatjobs_company' => $job['whatjobs_company'] ?? null,
                        'whatjobs_snippet' => $job['whatjobs_snippet'] ?? null,
                        'whatjobs_url' => $job['whatjobs_url'] ?? null,
                        'whatjobs_job_type' => $job['whatjobs_job_type'] ?? null,
                        'whatjobs_salary' => $job['whatjobs_salary'] ?? null,
                        'whatjobs_logo' => $job['whatjobs_logo'] ?? null,
                        'whatjobs_age' => $job['whatjobs_age'] ?? null,
                        'whatjobs_postcode' => $job['whatjobs_postcode'] ?? null,
                        'country_code' => $job['country_code'] ?? null,
                        'whatjobs_fetched_at' => $job['whatjobs_fetched_at'] ?? null,
                        'created_by' => $job['created_by'],
                        'created_at' => $job['created_at'],
                        'updated_at' => $job['updated_at']
                    ];

                    $insertData = $this->filterJobsColumns($insertData);
                    if (array_key_exists('id', $insertData) && $insertData['id'] === null) {
                        // Let the database auto-generate if possible
                        $insertData = array_filter($insertData, function ($key) {
                            return $key !== 'id';
                        }, ARRAY_FILTER_USE_KEY);
                    }

                    try {
                        $columns = array_keys($insertData);
                        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
                        $sql = "INSERT INTO jobs (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
                        $this->db->query($sql, array_values($insertData));
                    } catch (Exception $e) {
                        // Fallback for schemas without auto-increment on id
                        if (strpos($e->getMessage(), "Field 'id' doesn't have a default value") !== false && $this->hasJobsColumn('id')) {
                            $insertData['id'] = $this->getNextJobId();
                            $columns = array_keys($insertData);
                            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
                            $sql = "INSERT INTO jobs (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
                            $this->db->query($sql, array_values($insertData));
                        } else {
                            throw $e;
                        }
                    }

                    $newJobId = (int)$this->db->lastInsertId();
                    if ($newJobId > 0) {
                        try {
                            (new MarketingShareService($this->db))->enqueueForJob($newJobId, 'job_new', 30);
                        } catch (Exception $marketingError) {
                            error_log('Marketing enqueue on import: ' . $marketingError->getMessage());
                        }
                        try {
                            $aiService = new JobDescriptionAiService($this->db);
                            if ($aiService->isEnabled()) {
                                $aiService->markJobPending($newJobId);
                            }
                        } catch (Exception $aiError) {
                            error_log('Gemini queue on import: ' . $aiError->getMessage());
                        }
                    }
                }
                
                $stored++;
                
            } catch (Exception $e) {
                $this->lastStoreError = $e->getMessage();
                error_log("Error storing WhatJobs job: " . $e->getMessage());
            }
        }
        
        return $stored;
    }

    /**
     * Get last store error message
     */
    public function getLastStoreError(): ?string
    {
        return $this->lastStoreError;
    }

    /**
     * Get jobs table column map (cached)
     */
    private function getJobsTableColumns(): array
    {
        if ($this->jobsTableColumns !== null) {
            return $this->jobsTableColumns;
        }

        $columns = [];
        try {
            $results = $this->db->query("SHOW COLUMNS FROM jobs");
            foreach ($results as $row) {
                $field = strtolower($row['Field'] ?? '');
                if ($field !== '') {
                    $columns[$field] = true;
                }
            }
        } catch (Exception $e) {
            $columns = [];
        }

        $this->jobsTableColumns = $columns;
        return $columns;
    }

    /**
     * Check if jobs table has a column
     */
    private function hasJobsColumn(string $column): bool
    {
        $columns = $this->getJobsTableColumns();
        return isset($columns[strtolower($column)]);
    }

    /**
     * Filter data to existing jobs columns
     */
    private function filterJobsColumns(array $data): array
    {
        $filtered = [];
        foreach ($data as $key => $value) {
            if ($this->hasJobsColumn($key)) {
                $filtered[$key] = $value;
            }
        }
        return $filtered;
    }

    /**
     * Get companies table column map (cached)
     */
    private function getCompaniesTableColumns(): array
    {
        if ($this->companiesTableColumns !== null) {
            return $this->companiesTableColumns;
        }

        $columns = [];
        try {
            $results = $this->db->query("SHOW COLUMNS FROM companies");
            foreach ($results as $row) {
                $field = strtolower($row['Field'] ?? '');
                if ($field !== '') {
                    $columns[$field] = true;
                }
            }
        } catch (Exception $e) {
            $columns = [];
        }

        $this->companiesTableColumns = $columns;
        return $columns;
    }

    /**
     * Check if companies table has a column
     */
    private function hasCompaniesColumn(string $column): bool
    {
        $columns = $this->getCompaniesTableColumns();
        return isset($columns[strtolower($column)]);
    }

    /**
     * Filter data to existing companies columns
     */
    private function filterCompaniesColumns(array $data): array
    {
        $filtered = [];
        foreach ($data as $key => $value) {
            if ($this->hasCompaniesColumn($key)) {
                $filtered[$key] = $value;
            }
        }
        return $filtered;
    }

    /**
     * Get next company ID when auto-increment is not available
     */
    private function getNextCompanyId(): int
    {
        try {
            $result = $this->db->queryOne("SELECT MAX(id) as max_id FROM companies");
            $maxId = (int)($result['max_id'] ?? 0);
            return $maxId + 1;
        } catch (Exception $e) {
            return (int)time();
        }
    }

    /**
     * Get next job ID when auto-increment is not available
     */
    private function getNextJobId(): int
    {
        try {
            $result = $this->db->queryOne("SELECT MAX(id) as max_id FROM jobs");
            $maxId = (int)($result['max_id'] ?? 0);
            return $maxId + 1;
        } catch (Exception $e) {
            return (int)time();
        }
    }

    /**
     * Get or create a company ID by name
     */
    private function getOrCreateCompanyId(string $companyName): int
    {
        $companyName = trim($companyName);
        if ($companyName === '') {
            $companyName = 'WhatJobs';
        }

        $slug = $this->generateSlug($companyName);

        $existing = $this->db->queryOne(
            "SELECT id FROM companies WHERE slug = ? OR name = ? LIMIT 1",
            [$slug, $companyName]
        );

        if ($existing) {
            return (int)$existing['id'];
        }

        $insertData = [
            'id' => null,
            'name' => $companyName,
            'slug' => $slug,
            'created_by' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $insertData = $this->filterCompaniesColumns($insertData);
        if (array_key_exists('id', $insertData) && $insertData['id'] === null) {
            $insertData = array_filter($insertData, function ($key) {
                return $key !== 'id';
            }, ARRAY_FILTER_USE_KEY);
        }

        try {
            $columns = array_keys($insertData);
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $sql = "INSERT INTO companies (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
            $this->db->query($sql, array_values($insertData));
        } catch (Exception $e) {
            if (strpos($e->getMessage(), "Field 'id' doesn't have a default value") !== false && $this->hasCompaniesColumn('id')) {
                $insertData['id'] = $this->getNextCompanyId();
                $columns = array_keys($insertData);
                $placeholders = implode(', ', array_fill(0, count($columns), '?'));
                $sql = "INSERT INTO companies (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
                $this->db->query($sql, array_values($insertData));
            } else {
                throw $e;
            }
        }

        return (int)$this->db->lastInsertId();
    }

    /**
     * Re-categorize imported jobs using title/description keyword matching.
     *
     * @return array{processed:int,updated:int,has_more:bool,offset:int}
     */
    public function backfillImportedCategories(int $limit = 250, int $offset = 0): array
    {
        $limit = max(1, min(500, $limit));
        $offset = max(0, $offset);

        $rows = $this->db->query(
            "SELECT id, title, description, whatjobs_snippet, category_id
             FROM jobs
             WHERE source IN ('whatjobs_api', 'whatjobs')
             ORDER BY id ASC
             LIMIT {$limit} OFFSET {$offset}"
        );

        $updated = 0;
        foreach ($rows as $row) {
            $description = trim((string)($row['description'] ?? ''));
            if ($description === '') {
                $description = trim((string)($row['whatjobs_snippet'] ?? ''));
            }

            $categoryId = JobCategoryMatcher::resolveCategoryId(
                $this->db,
                (string)($row['title'] ?? ''),
                $description
            );

            if ((int)($row['category_id'] ?? 0) === $categoryId) {
                continue;
            }

            $this->db->query(
                'UPDATE jobs SET category_id = ?, updated_at = NOW() WHERE id = ?',
                [$categoryId, (int)$row['id']]
            );
            $updated++;
        }

        $processed = count($rows);

        return [
            'processed' => $processed,
            'updated' => $updated,
            'has_more' => $processed === $limit,
            'offset' => $offset + $processed,
        ];
    }

    /**
     * Deactivate active jobs with placeholder/broken titles already in the database.
     *
     * @return array{deactivated:int,ids:array<int,int>}
     */
    public function deactivateBrokenJobs(): array
    {
        $rows = $this->db->query(
            "SELECT id, title FROM jobs WHERE status = 'active'"
        );

        $ids = [];
        foreach ($rows as $row) {
            if (JobDescriptionFormatter::isBrokenJobTitle((string)($row['title'] ?? ''))) {
                $ids[] = (int)$row['id'];
            }
        }

        if ($ids === []) {
            return ['deactivated' => 0, 'ids' => []];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $this->db->query(
            "UPDATE jobs SET status = 'inactive', updated_at = NOW() WHERE id IN ({$placeholders})",
            $ids
        );

        return ['deactivated' => count($ids), 'ids' => $ids];
    }

    /**
     * Import random WhatJobs jobs for backfill
     */
    public function importRandomJobs(int $targetCount = 50, string $countryCode = 'US', int $maxAttempts = 8): array
    {
        $seedQueries = [
            ['engineer', 'Miami'],
            ['developer', 'New York'],
            ['nurse', 'Los Angeles'],
            ['analyst', 'Chicago'],
            ['manager', 'Houston'],
            ['designer', 'San Francisco'],
            ['sales', 'Dallas'],
            ['marketing', 'Atlanta'],
            ['accountant', 'Seattle'],
            ['technician', 'Phoenix'],
            ['product', 'Boston'],
            ['data', 'Austin'],
            ['security', 'Washington'],
            ['consultant', 'Charlotte'],
            ['assistant', 'Orlando'],
            ['specialist', 'Denver'],
            ['engineer', ''],
            ['developer', ''],
            ['nurse', ''],
            ['sales', '']
        ];

        $attempts = 0;
        $maxAttempts = max(1, $maxAttempts);
        $imported = 0;
        $fetched = 0;
        $lastError = null;
        $seenIds = [];

        $this->clearCache();

        shuffle($seedQueries);

        while ($imported < $targetCount && $attempts < $maxAttempts) {
            $attempts++;
            $query = $seedQueries[($attempts - 1) % count($seedQueries)];
            $keyword = $query[0];
            $location = $query[1];
            $page = random_int(1, 3);
            $limit = min(25, $targetCount - $imported);

            $results = $this->searchJobs([
                'keyword' => $keyword,
                'location' => $location,
                'limit' => $limit,
                'page' => $page,
                'country_code' => $countryCode
            ]);

            if (!$results['success'] || empty($results['jobs'])) {
                if (!empty($results['error'])) {
                    $lastError = $results['error'];
                }
                continue;
            }

            $uniqueJobs = [];
            foreach ($results['jobs'] as $job) {
                $id = $job['whatjobs_id'] ?? null;
                if (!$id || isset($seenIds[$id])) {
                    continue;
                }
                $seenIds[$id] = true;
                $uniqueJobs[] = $job;
            }

            $fetched += count($uniqueJobs);
            if (!empty($uniqueJobs)) {
                $imported += $this->storeJobs($uniqueJobs);
                if ($this->getLastStoreError()) {
                    $lastError = $this->getLastStoreError();
                }
            }
        }

        return [
            'success' => true,
            'imported' => $imported,
            'fetched' => $fetched,
            'attempts' => $attempts,
            'target' => $targetCount,
            'last_error' => $lastError
        ];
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
     * Re-normalize descriptions and company names for imported jobs already in the database.
     *
     * @return array{updated: int, processed: int, has_more: bool}
     */
    public function backfillImportedDescriptions(int $batchSize = 200, int $offset = 0): array
    {
        $batchSize = max(1, min(1000, $batchSize));
        $offset = max(0, $offset);

        $jobs = $this->db->query(
            "SELECT id, description, whatjobs_company, whatjobs_snippet, location, source
             FROM jobs
             WHERE source IN ('whatjobs_api', 'whatjobs')
             ORDER BY id ASC
             LIMIT {$batchSize} OFFSET {$offset}"
        );

        $updated = 0;
        foreach ($jobs as $job) {
            $parsedCompany = JobDescriptionFormatter::extractWhatJobsCompanyName(
                (string)($job['whatjobs_company'] ?? '')
            );
            $descriptionSource = trim((string)($job['description'] ?? ''));
            if ($descriptionSource === '') {
                $descriptionSource = trim((string)($job['whatjobs_snippet'] ?? ''));
            }

            $normalized = JobDescriptionFormatter::normalizeWhatJobsText(
                $descriptionSource,
                $parsedCompany,
                (string)($job['location'] ?? '')
            );

            $this->db->query(
                "UPDATE jobs SET whatjobs_company = ?, description = ?, updated_at = NOW() WHERE id = ?",
                [$parsedCompany, $normalized, $job['id']]
            );
            $updated++;
        }

        return [
            'updated' => $updated,
            'processed' => count($jobs),
            'has_more' => count($jobs) === $batchSize,
        ];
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
