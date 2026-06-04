<?php

namespace App\Services;

use App\Services\DatabaseService;
use App\Services\WhatJobsApiService;

/**
 * Centralized Search Manager
 * Coordinates all search-related functionality including local search, WhatJobs API, and location handling
 */
class SearchManager
{
    private $db;
    private $whatJobsApi;
    private $locationManager;
    
    public function __construct(DatabaseService $db)
    {
        if (!class_exists('App\\Services\\WhatJobsApiService')) {
            require_once __DIR__ . '/WhatJobsApiService.php';
        }
        $this->db = $db;
        $this->whatJobsApi = new WhatJobsApiService();
        $this->locationManager = new LocationManager();
    }
    
    /**
     * Perform comprehensive job search with intelligent location handling
     */
    public function searchJobs(array $filters, int $page = 1, int $perPage = 15): array
    {
        $keyword = trim($filters['q'] ?? '');
        $location = trim($filters['location'] ?? '');
        $jobType = $filters['job_type'] ?? '';
        $category = $filters['category'] ?? '';
        
        // Get local jobs with intelligent matching
        $localJobs = $this->searchLocalJobs($keyword, $location, $jobType, $category, $page, $perPage);
        
        // Get WhatJobs results if keyword or location is provided
        $whatJobsResults = [];
        if (!empty($keyword) || !empty($location)) {
            $whatJobsResults = $this->searchWhatJobs($keyword, $location, $perPage);
        }
        
        // Merge and deduplicate results
        $mergedJobs = $this->mergeAndDeduplicateResults($localJobs, $whatJobsResults);
        
        // Sort by relevance score
        $sortedJobs = $this->sortByRelevance($mergedJobs, $keyword, $location);
        
        // Apply pagination
        $totalJobs = count($sortedJobs);
        $paginatedJobs = array_slice($sortedJobs, ($page - 1) * $perPage, $perPage);
        
        return [
            'jobs' => $paginatedJobs,
            'total' => $totalJobs,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($totalJobs / $perPage),
            'has_more' => $page < ceil($totalJobs / $perPage)
        ];
    }
    
    /**
     * Get search suggestions with intelligent location handling
     */
    public function getSearchSuggestions(string $query, int $limit = 10, string $type = 'keyword'): array
    {
        $suggestions = [];
        
        try {
            if ($type === 'location') {
                // Get location-specific suggestions with abbreviation support
                $suggestions = $this->locationManager->getLocationSuggestions($query, $limit);
            } else {
                // Get keyword-specific suggestions (job titles, companies, skills)
                $suggestions = $this->getKeywordSuggestions($query, $limit);
            }
            
        } catch (\Exception $e) {
            error_log("Search suggestions error: " . $e->getMessage());
        }
        
        return $suggestions;
    }
    
    /**
     * Search local jobs with intelligent location matching
     */
    private function searchLocalJobs(string $keyword, string $location, string $jobType, string $category, int $page, int $perPage): array
    {
        $jobs = [];
        
        try {
            // Build dynamic query with intelligent matching
            $query = "SELECT j.*, c.name as company_name, cat.name as category_name 
                     FROM jobs j 
                     LEFT JOIN companies c ON j.company_id = c.id 
                     LEFT JOIN job_categories cat ON j.category_id = cat.id 
                     WHERE j.status = 'active'";
            
            $params = [];
            
            // Keyword matching with case-insensitive search
            if (!empty($keyword)) {
                $query .= " AND (
                    LOWER(j.title) LIKE LOWER(?) OR 
                    LOWER(j.description) LIKE LOWER(?) OR
                    LOWER(c.name) LIKE LOWER(?) OR
                    LOWER(j.location) LIKE LOWER(?)
                )";
                $keywordPattern = "%{$keyword}%";
                $params = array_merge($params, [$keywordPattern, $keywordPattern, $keywordPattern, $keywordPattern]);
            }
            
            // Location matching with intelligent abbreviation support
            if (!empty($location)) {
                $locationPatterns = $this->locationManager->getLocationSearchPatterns($location);
                $query .= " AND (" . implode(' OR ', array_fill(0, count($locationPatterns), 'LOWER(j.location) LIKE LOWER(?)')) . ")";
                $params = array_merge($params, $locationPatterns);
            }
            
            // Job type filtering
            if (!empty($jobType)) {
                $query .= " AND j.job_type = ?";
                $params[] = $jobType;
            }
            
            // Category filtering
            if (!empty($category)) {
                $query .= " AND j.category_id = ?";
                $params[] = $category;
            }
            
            $query .= " ORDER BY 
                CASE 
                    WHEN LOWER(j.title) LIKE LOWER(?) THEN 1
                    WHEN LOWER(j.description) LIKE LOWER(?) THEN 2
                    WHEN LOWER(c.name) LIKE LOWER(?) THEN 3
                    ELSE 4
                END,
                j.featured DESC,
                j.created_at DESC";
            
            if (!empty($keyword)) {
                $keywordPattern = "%{$keyword}%";
                $params = array_merge($params, [$keywordPattern, $keywordPattern, $keywordPattern]);
            } else {
                $params = array_merge($params, ['', '', '']);
            }
            
            $jobs = $this->db->query($query, $params);
            
            // If no exact matches found, try fuzzy matching
            if (empty($jobs) && (!empty($keyword) || !empty($location))) {
                $jobs = $this->getFuzzyMatches($keyword, $location, $jobType, $category);
            }
            
        } catch (\Exception $e) {
            error_log("Local job search error: " . $e->getMessage());
        }
        
        return $jobs;
    }
    
    /**
     * Search WhatJobs with intelligent location handling
     */
    private function searchWhatJobs(string $keyword, string $location, int $limit): array
    {
        try {
            // Get all possible location variations for WhatJobs API
            $locationVariations = $this->locationManager->getLocationVariations($location);
            if (empty($locationVariations)) {
                // Allow keyword-only searches to hit the API once
                $locationVariations = [''];
            }
            $allJobs = [];
            
            foreach ($locationVariations as $loc) {
                if (empty($loc) && empty($keyword)) {
                    continue;
                }
                
                $results = $this->whatJobsApi->searchJobs([
                    'keyword' => $keyword,
                    'location' => $loc,
                    'limit' => $limit,
                    'country_code' => 'US'
                ]);
                
                if ($results['success'] && !empty($results['jobs'])) {
                    // Store WhatJobs results in database
                    $this->whatJobsApi->storeJobs($results['jobs']);
                    $allJobs = array_merge($allJobs, $results['jobs']);
                }
            }
            
            // Remove duplicates based on WhatJobs ID
            $uniqueJobs = [];
            $seenIds = [];
            foreach ($allJobs as $job) {
                $id = $job['whatjobs_id'] ?? '';
                if (!empty($id) && !in_array($id, $seenIds)) {
                    $seenIds[] = $id;
                    $uniqueJobs[] = $job;
                }
            }
            
            return array_slice($uniqueJobs, 0, $limit);
            
        } catch (\Exception $e) {
            error_log("WhatJobs search error: " . $e->getMessage());
        }
        
        return [];
    }
    
    /**
     * Get keyword suggestions
     */
    private function getKeywordSuggestions(string $query, int $limit): array
    {
        $suggestions = [];
        
        try {
            // Get job title suggestions
            $titles = $this->db->query("
                SELECT DISTINCT title 
                FROM jobs 
                WHERE status = 'active' AND title LIKE ? 
                ORDER BY title 
                LIMIT ?
            ", ["%{$query}%", $limit]);
            $titles = array_column($titles, 'title');
            
            // Get company suggestions
            $companies = $this->db->query("
                SELECT DISTINCT c.name 
                FROM companies c 
                JOIN jobs j ON c.id = j.company_id 
                WHERE j.status = 'active' AND c.name LIKE ? 
                ORDER BY c.name 
                LIMIT ?
            ", ["%{$query}%", $limit]);
            $companies = array_column($companies, 'name');
            
            // Get category suggestions
            $categories = $this->db->query("
                SELECT DISTINCT cat.name 
                FROM job_categories cat 
                JOIN jobs j ON cat.id = j.category_id 
                WHERE j.status = 'active' AND cat.name LIKE ? 
                ORDER BY cat.name 
                LIMIT ?
            ", ["%{$query}%", $limit]);
            $categories = array_column($categories, 'name');
            
            $suggestions = array_merge($titles, $companies, $categories);
            $suggestions = array_unique($suggestions);
            $suggestions = array_slice($suggestions, 0, $limit);
            
            // Add common job titles if not enough results
            if (count($suggestions) < $limit) {
                $commonTitles = [
                    'Software Engineer', 'Data Scientist', 'Product Manager', 'Marketing Manager',
                    'Sales Representative', 'Accountant', 'Nurse', 'Teacher', 'Designer',
                    'Developer', 'Analyst', 'Consultant', 'Manager', 'Director', 'Coordinator',
                    'Specialist', 'Assistant', 'Administrator', 'Supervisor', 'Lead',
                    'Senior', 'Junior', 'Entry Level', 'Remote', 'Full Time', 'Part Time'
                ];
                
                foreach ($commonTitles as $title) {
                    if (stripos($title, $query) !== false && !in_array($title, $suggestions)) {
                        $suggestions[] = $title;
                        if (count($suggestions) >= $limit) break;
                    }
                }
            }
            
        } catch (\Exception $e) {
            error_log("Keyword suggestions error: " . $e->getMessage());
        }
        
        return $suggestions;
    }
    
    /**
     * Get fuzzy matches when exact matches fail
     */
    private function getFuzzyMatches(string $keyword, string $location, string $jobType, string $category): array
    {
        $jobs = [];
        
        try {
            // Try category-based matching
            if (!empty($keyword)) {
                $query = "SELECT j.*, c.name as company_name, cat.name as category_name 
                         FROM jobs j 
                         LEFT JOIN companies c ON j.company_id = c.id 
                         LEFT JOIN job_categories cat ON j.category_id = cat.id 
                         WHERE j.status = 'active' AND cat.name LIKE ?";
                
                $categoryJobs = $this->db->query($query, ["%{$keyword}%"]);
                $jobs = array_merge($jobs, $categoryJobs);
            }
            
            // Try location-based matching (nearby cities)
            if (!empty($location) && count($jobs) < 10) {
                $nearbyLocations = $this->locationManager->getNearbyLocations($location);
                if (!empty($nearbyLocations)) {
                    $placeholders = str_repeat('?,', count($nearbyLocations) - 1) . '?';
                    $query = "SELECT j.*, c.name as company_name, cat.name as category_name 
                             FROM jobs j 
                             LEFT JOIN companies c ON j.company_id = c.id 
                             LEFT JOIN job_categories cat ON j.category_id = cat.id 
                             WHERE j.status = 'active' AND j.location IN ({$placeholders})
                             LIMIT 10";
                    
                    $locationJobs = $this->db->query($query, $nearbyLocations);
                    $jobs = array_merge($jobs, $locationJobs);
                }
            }
            
            // If still no results, get recent jobs
            if (empty($jobs)) {
                $query = "SELECT j.*, c.name as company_name, cat.name as category_name 
                         FROM jobs j 
                         LEFT JOIN companies c ON j.company_id = c.id 
                         LEFT JOIN job_categories cat ON j.category_id = cat.id 
                         WHERE j.status = 'active' 
                         ORDER BY j.created_at DESC 
                         LIMIT 10";
                
                $jobs = $this->db->query($query);
            }
            
        } catch (\Exception $e) {
            error_log("Fuzzy matching error: " . $e->getMessage());
        }
        
        return $jobs;
    }
    
    /**
     * Merge and deduplicate results from local and WhatJobs
     */
    private function mergeAndDeduplicateResults(array $localJobs, array $whatJobs): array
    {
        $mergedJobs = [];
        $seenUrls = [];
        $seenTitles = [];
        
        // Add local jobs first
        foreach ($localJobs as $job) {
            $source = $job['source'] ?? 'local';
            if ($source === 'whatjobs_api') {
                $job['source'] = 'whatjobs';
                $job['whatjobs_url'] = $job['external_url'] ?? $job['application_url'] ?? '';
                $job['whatjobs_id'] = $job['external_id'] ?? '';
                $job['whatjobs_company'] = $job['company_name'] ?? 'WhatJobs';
                $job['whatjobs_onmousedown'] = '';
            }

            $url = $job['url'] ?? ($job['external_url'] ?? '');
            $title = strtolower(trim($job['title'] ?? ''));
            
            if (!empty($url) && !in_array($url, $seenUrls)) {
                $seenUrls[] = $url;
                $seenTitles[] = $title;
                if (($job['source'] ?? 'local') !== 'whatjobs') {
                    $job['source'] = 'local';
                }
                $job['relevance_score'] = $this->calculateRelevanceScore($job, '', '');
                $mergedJobs[] = $job;
            } elseif (!empty($title) && !in_array($title, $seenTitles)) {
                $seenTitles[] = $title;
                if (($job['source'] ?? 'local') !== 'whatjobs') {
                    $job['source'] = 'local';
                }
                $job['relevance_score'] = $this->calculateRelevanceScore($job, '', '');
                $mergedJobs[] = $job;
            }
        }
        
        // Add WhatJobs results
        foreach ($whatJobs as $job) {
            $url = $job['whatjobs_url'] ?? '';
            $title = strtolower(trim($job['title'] ?? ''));
            
            if (!empty($url) && !in_array($url, $seenUrls)) {
                $seenUrls[] = $url;
                $seenTitles[] = $title;
                
                // Convert WhatJobs format to local format
                $convertedJob = [
                    'id' => 'wj_' . $job['whatjobs_id'],
                    'title' => $job['title'],
                    'description' => $job['whatjobs_snippet'] ?? '',
                    'location' => $job['location'],
                    'salary_min' => $job['salary_min'],
                    'salary_max' => $job['salary_max'],
                    'salary_currency' => $job['salary_currency'],
                    'job_type' => $job['whatjobs_job_type'] ?? $job['job_type'],
                    'experience_level' => $job['experience_level'],
                    'company_name' => $job['whatjobs_company'],
                    'source' => 'whatjobs',
                    'whatjobs_url' => $job['whatjobs_url'],
                    'whatjobs_id' => $job['whatjobs_id'],
                    'whatjobs_onmousedown' => $job['whatjobs_onmousedown'],
                    'created_at' => $job['created_at'],
                    'relevance_score' => $this->calculateRelevanceScore($job, '', '')
                ];
                
                $mergedJobs[] = $convertedJob;
            }
        }
        
        return $mergedJobs;
    }
    
    /**
     * Sort jobs by relevance score
     */
    private function sortByRelevance(array $jobs, string $keyword, string $location): array
    {
        // Calculate relevance scores
        foreach ($jobs as &$job) {
            $job['relevance_score'] = $this->calculateRelevanceScore($job, $keyword, $location);
        }
        
        // Sort by relevance score (higher is better)
        usort($jobs, function($a, $b) {
            if ($a['relevance_score'] == $b['relevance_score']) {
                // If same relevance, prioritize featured jobs, then by date
                $aFeatured = isset($a['featured']) ? $a['featured'] : 0;
                $bFeatured = isset($b['featured']) ? $b['featured'] : 0;
                
                if ($aFeatured == $bFeatured) {
                    return strtotime($b['created_at']) - strtotime($a['created_at']);
                }
                return $bFeatured - $aFeatured;
            }
            return $b['relevance_score'] - $a['relevance_score'];
        });
        
        return $jobs;
    }
    
    /**
     * Calculate relevance score for a job
     */
    private function calculateRelevanceScore(array $job, string $keyword, string $location): int
    {
        $score = 0;
        
        // Keyword matching
        if (!empty($keyword)) {
            $keyword = strtolower($keyword);
            $title = strtolower($job['title'] ?? '');
            $description = strtolower($job['description'] ?? '');
            $company = strtolower($job['company_name'] ?? '');
            
            // Exact title match (highest priority)
            if ($title === $keyword) {
                $score += 100;
            }
            // Title contains keyword
            elseif (strpos($title, $keyword) !== false) {
                $score += 80;
            }
            // Description contains keyword
            elseif (strpos($description, $keyword) !== false) {
                $score += 60;
            }
            // Company contains keyword
            elseif (strpos($company, $keyword) !== false) {
                $score += 40;
            }
        }
        
        // Location matching
        if (!empty($location)) {
            $jobLocation = strtolower($job['location'] ?? '');
            $location = strtolower($location);
            
            // Exact location match
            if ($jobLocation === $location) {
                $score += 50;
            }
            // Location contains search term
            elseif (strpos($jobLocation, $location) !== false) {
                $score += 30;
            }
        }
        
        // Featured job bonus
        if (!empty($job['featured']) && $job['featured']) {
            $score += 20;
        }
        
        // Recent job bonus
        if (!empty($job['created_at'])) {
            $daysOld = (time() - strtotime($job['created_at'])) / (24 * 60 * 60);
            if ($daysOld < 7) {
                $score += 10;
            } elseif ($daysOld < 30) {
                $score += 5;
            }
        }
        
        return $score;
    }
}
