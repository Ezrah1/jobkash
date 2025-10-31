<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;

/**
 * Advanced Search Service
 * 
 * Provides comprehensive search functionality including:
 * - Advanced filters (salary, experience, company size, etc.)
 * - Saved searches
 * - Search analytics
 * - AI-powered job matching
 * - Search suggestions
 */
class AdvancedSearchService
{
    private PDO $db;
    private SearchManager $searchManager;
    private array $config;

    public function __construct(PDO $db, SearchManager $searchManager, array $config = [])
    {
        $this->db = $db;
        $this->searchManager = $searchManager;
        $this->config = array_merge([
            'max_results' => 100,
            'default_page_size' => 20,
            'enable_analytics' => true,
            'enable_suggestions' => true,
            'enable_ai_matching' => false
        ], $config);
    }

    /**
     * Perform advanced job search with filters
     */
    public function searchJobs(array $criteria): array
    {
        try {
            $userId = $_SESSION['user_id'] ?? null;
            
            // Build search query
            $query = $this->buildSearchQuery($criteria);
            $params = $query['params'];
            
            // Execute search
            $stmt = $this->db->prepare($query['sql']);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Apply AI matching if enabled
            if ($this->config['enable_ai_matching'] && $userId) {
                $results = $this->applyAiMatching($results, $userId);
            }
            
            // Log search analytics
            if ($this->config['enable_analytics']) {
                $this->logSearchAnalytics($criteria, count($results), $userId);
            }
            
            // Format results
            $formattedResults = $this->formatSearchResults($results);
            
            return [
                'success' => true,
                'results' => $formattedResults,
                'total' => count($formattedResults),
                'filters_applied' => $this->getAppliedFilters($criteria),
                'search_id' => $this->generateSearchId($criteria)
            ];
            
        } catch (PDOException $e) {
            error_log("Advanced search error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Search failed. Please try again.',
                'results' => [],
                'total' => 0
            ];
        }
    }

    /**
     * Build search query with filters
     */
    private function buildSearchQuery(array $criteria): array
    {
        $baseQuery = "
            SELECT DISTINCT 
                j.id, j.title, j.description, j.location, j.job_type, j.salary_min, j.salary_max,
                j.experience_level, j.education_level, j.remote_allowed, j.featured, j.urgent,
                j.created_at, j.updated_at, j.status,
                c.name as company_name, c.logo as company_logo, c.size as company_size,
                cat.name as category_name, cat.slug as category_slug
            FROM jobs j
            LEFT JOIN companies c ON j.company_id = c.id
            LEFT JOIN job_categories cat ON j.category_id = cat.id
            WHERE j.status = 'active' AND j.deleted_at IS NULL
        ";
        
        $conditions = [];
        $params = [];
        
        // Keyword search
        if (!empty($criteria['keywords'])) {
            $keywords = $criteria['keywords'];
            $conditions[] = "(
                j.title LIKE :keywords OR 
                j.description LIKE :keywords OR 
                j.requirements LIKE :keywords OR
                c.name LIKE :keywords OR
                cat.name LIKE :keywords
            )";
            $params['keywords'] = "%{$keywords}%";
        }
        
        // Location filter
        if (!empty($criteria['location'])) {
            $location = $criteria['location'];
            $conditions[] = "(
                j.location LIKE :location OR 
                j.location = 'Remote' OR
                (:location = 'Remote' AND j.remote_allowed = 1)
            )";
            $params['location'] = "%{$location}%";
        }
        
        // Job type filter
        if (!empty($criteria['job_type'])) {
            $conditions[] = "j.job_type = :job_type";
            $params['job_type'] = $criteria['job_type'];
        }
        
        // Category filter
        if (!empty($criteria['category'])) {
            $conditions[] = "cat.slug = :category";
            $params['category'] = $criteria['category'];
        }
        
        // Salary range filter
        if (!empty($criteria['salary_min']) || !empty($criteria['salary_max'])) {
            if (!empty($criteria['salary_min'])) {
                $conditions[] = "j.salary_max >= :salary_min";
                $params['salary_min'] = (int)$criteria['salary_min'];
            }
            if (!empty($criteria['salary_max'])) {
                $conditions[] = "j.salary_min <= :salary_max";
                $params['salary_max'] = (int)$criteria['salary_max'];
            }
        }
        
        // Experience level filter
        if (!empty($criteria['experience_level'])) {
            $conditions[] = "j.experience_level = :experience_level";
            $params['experience_level'] = $criteria['experience_level'];
        }
        
        // Education level filter
        if (!empty($criteria['education_level'])) {
            $conditions[] = "j.education_level = :education_level";
            $params['education_level'] = $criteria['education_level'];
        }
        
        // Company size filter
        if (!empty($criteria['company_size'])) {
            $conditions[] = "c.size = :company_size";
            $params['company_size'] = $criteria['company_size'];
        }
        
        // Remote work filter
        if (isset($criteria['remote_only']) && $criteria['remote_only']) {
            $conditions[] = "j.remote_allowed = 1";
        }
        
        // Featured jobs filter
        if (isset($criteria['featured_only']) && $criteria['featured_only']) {
            $conditions[] = "j.featured = 1";
        }
        
        // Urgent jobs filter
        if (isset($criteria['urgent_only']) && $criteria['urgent_only']) {
            $conditions[] = "j.urgent = 1";
        }
        
        // Date posted filter
        if (!empty($criteria['date_posted'])) {
            $dateCondition = $this->getDatePostedCondition($criteria['date_posted']);
            if ($dateCondition) {
                $conditions[] = $dateCondition;
            }
        }
        
        // Add conditions to query
        if (!empty($conditions)) {
            $baseQuery .= " AND " . implode(" AND ", $conditions);
        }
        
        // Add sorting
        $sortBy = $criteria['sort_by'] ?? 'created_at';
        $sortOrder = $criteria['sort_order'] ?? 'DESC';
        
        $validSortFields = [
            'created_at' => 'j.created_at',
            'title' => 'j.title',
            'salary_min' => 'j.salary_min',
            'salary_max' => 'j.salary_max',
            'company_name' => 'c.name',
            'relevance' => 'j.featured DESC, j.urgent DESC, j.created_at DESC'
        ];
        
        if (isset($validSortFields[$sortBy])) {
            $baseQuery .= " ORDER BY {$validSortFields[$sortBy]} {$sortOrder}";
        } else {
            $baseQuery .= " ORDER BY j.featured DESC, j.urgent DESC, j.created_at DESC";
        }
        
        // Add pagination
        $page = (int)($criteria['page'] ?? 1);
        $limit = (int)($criteria['limit'] ?? $this->config['default_page_size']);
        $offset = ($page - 1) * $limit;
        
        $baseQuery .= " LIMIT {$limit} OFFSET {$offset}";
        
        return [
            'sql' => $baseQuery,
            'params' => $params
        ];
    }

    /**
     * Get date posted condition
     */
    private function getDatePostedCondition(string $datePosted): ?string
    {
        $conditions = [
            'today' => "DATE(j.created_at) = CURDATE()",
            'yesterday' => "DATE(j.created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)",
            'week' => "j.created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)",
            'month' => "j.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)",
            '3months' => "j.created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)",
            '6months' => "j.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)",
            'year' => "j.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)"
        ];
        
        return $conditions[$datePosted] ?? null;
    }

    /**
     * Apply AI matching to results
     */
    private function applyAiMatching(array $results, int $userId): array
    {
        try {
            // Get user profile for matching
            $userProfile = $this->getUserProfile($userId);
            if (!$userProfile) {
                return $results;
            }
            
            // Calculate match scores
            foreach ($results as &$job) {
                $job['match_score'] = $this->calculateMatchScore($job, $userProfile);
            }
            
            // Sort by match score
            usort($results, function($a, $b) {
                return $b['match_score'] <=> $a['match_score'];
            });
            
            return $results;
            
        } catch (Exception $e) {
            error_log("AI matching error: " . $e->getMessage());
            return $results;
        }
    }

    /**
     * Calculate match score between job and user profile
     */
    private function calculateMatchScore(array $job, array $userProfile): float
    {
        $score = 0;
        $maxScore = 100;
        
        // Skills matching (40% weight)
        if (!empty($userProfile['skills']) && !empty($job['description'])) {
            $userSkills = explode(',', $userProfile['skills']);
            $jobSkills = $this->extractSkillsFromDescription($job['description']);
            
            $matchingSkills = array_intersect($userSkills, $jobSkills);
            $skillScore = (count($matchingSkills) / max(count($userSkills), 1)) * 40;
            $score += $skillScore;
        }
        
        // Experience level matching (20% weight)
        if (!empty($userProfile['experience_level']) && !empty($job['experience_level'])) {
            $experienceMatch = $this->matchExperienceLevel($userProfile['experience_level'], $job['experience_level']);
            $score += $experienceMatch * 20;
        }
        
        // Education level matching (15% weight)
        if (!empty($userProfile['education_level']) && !empty($job['education_level'])) {
            $educationMatch = $this->matchEducationLevel($userProfile['education_level'], $job['education_level']);
            $score += $educationMatch * 15;
        }
        
        // Location matching (15% weight)
        if (!empty($userProfile['location']) && !empty($job['location'])) {
            $locationMatch = $this->matchLocation($userProfile['location'], $job['location']);
            $score += $locationMatch * 15;
        }
        
        // Job type preference (10% weight)
        if (!empty($userProfile['preferred_job_type']) && !empty($job['job_type'])) {
            if ($userProfile['preferred_job_type'] === $job['job_type']) {
                $score += 10;
            }
        }
        
        return min($score, $maxScore);
    }

    /**
     * Extract skills from job description
     */
    private function extractSkillsFromDescription(string $description): array
    {
        // Common tech skills
        $techSkills = [
            'PHP', 'JavaScript', 'Python', 'Java', 'C++', 'C#', 'Ruby', 'Go', 'Rust',
            'React', 'Vue', 'Angular', 'Node.js', 'Laravel', 'Symfony', 'Django', 'Flask',
            'MySQL', 'PostgreSQL', 'MongoDB', 'Redis', 'Elasticsearch',
            'AWS', 'Azure', 'Docker', 'Kubernetes', 'Git', 'Linux'
        ];
        
        $foundSkills = [];
        foreach ($techSkills as $skill) {
            if (stripos($description, $skill) !== false) {
                $foundSkills[] = strtolower($skill);
            }
        }
        
        return $foundSkills;
    }

    /**
     * Match experience levels
     */
    private function matchExperienceLevel(string $userLevel, string $jobLevel): float
    {
        $levels = ['entry' => 1, 'mid' => 2, 'senior' => 3, 'executive' => 4];
        
        $userScore = $levels[$userLevel] ?? 2;
        $jobScore = $levels[$jobLevel] ?? 2;
        
        // Perfect match
        if ($userScore === $jobScore) {
            return 1.0;
        }
        
        // User has more experience than required
        if ($userScore > $jobScore) {
            return 0.8;
        }
        
        // User has less experience than required
        $difference = $jobScore - $userScore;
        return max(0.2, 1.0 - ($difference * 0.3));
    }

    /**
     * Match education levels
     */
    private function matchEducationLevel(string $userLevel, string $jobLevel): float
    {
        $levels = [
            'high_school' => 1,
            'associate' => 2,
            'bachelor' => 3,
            'master' => 4,
            'doctorate' => 5
        ];
        
        $userScore = $levels[$userLevel] ?? 3;
        $jobScore = $levels[$jobLevel] ?? 3;
        
        // Perfect match or user has higher education
        if ($userScore >= $jobScore) {
            return 1.0;
        }
        
        // User has lower education than required
        $difference = $jobScore - $userScore;
        return max(0.3, 1.0 - ($difference * 0.2));
    }

    /**
     * Match locations
     */
    private function matchLocation(string $userLocation, string $jobLocation): float
    {
        // Exact match
        if (strcasecmp($userLocation, $jobLocation) === 0) {
            return 1.0;
        }
        
        // Remote work
        if (stripos($jobLocation, 'remote') !== false) {
            return 0.9;
        }
        
        // Same city/state
        $userParts = explode(',', $userLocation);
        $jobParts = explode(',', $jobLocation);
        
        if (count($userParts) >= 2 && count($jobParts) >= 2) {
            if (strcasecmp(trim($userParts[1]), trim($jobParts[1])) === 0) {
                return 0.8; // Same state
            }
        }
        
        // Same city
        if (strcasecmp(trim($userParts[0]), trim($jobParts[0])) === 0) {
            return 0.9;
        }
        
        return 0.3; // Different location
    }

    /**
     * Get user profile for matching
     */
    private function getUserProfile(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT skills, experience_level, education_level, location, preferences
                FROM users 
                WHERE id = ? AND deleted_at IS NULL
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                $preferences = json_decode($result['preferences'] ?? '{}', true);
                $result['preferred_job_type'] = $preferences['job_type'] ?? null;
            }
            
            return $result ?: null;
            
        } catch (PDOException $e) {
            error_log("Get user profile error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Format search results
     */
    private function formatSearchResults(array $results): array
    {
        return array_map(function($job) {
            return [
                'id' => $job['id'],
                'title' => $job['title'],
                'description' => $this->truncateText($job['description'], 200),
                'location' => $job['location'],
                'job_type' => $job['job_type'],
                'salary_range' => $this->formatSalaryRange($job['salary_min'], $job['salary_max']),
                'experience_level' => $job['experience_level'],
                'education_level' => $job['education_level'],
                'remote_allowed' => (bool)$job['remote_allowed'],
                'featured' => (bool)$job['featured'],
                'urgent' => (bool)$job['urgent'],
                'created_at' => $job['created_at'],
                'company' => [
                    'name' => $job['company_name'],
                    'logo' => $job['company_logo'],
                    'size' => $job['company_size']
                ],
                'category' => [
                    'name' => $job['category_name'],
                    'slug' => $job['category_slug']
                ],
                'match_score' => $job['match_score'] ?? null,
                'url' => "/jobs/{$job['id']}"
            ];
        }, $results);
    }

    /**
     * Format salary range
     */
    private function formatSalaryRange(?int $min, ?int $max): ?string
    {
        if (!$min && !$max) {
            return null;
        }
        
        if ($min && $max) {
            return "$" . number_format($min) . " - $" . number_format($max);
        }
        
        if ($min) {
            return "$" . number_format($min) . "+";
        }
        
        if ($max) {
            return "Up to $" . number_format($max);
        }
        
        return null;
    }

    /**
     * Truncate text
     */
    private function truncateText(string $text, int $length): string
    {
        if (strlen($text) <= $length) {
            return $text;
        }
        
        return substr($text, 0, $length) . '...';
    }

    /**
     * Get applied filters
     */
    private function getAppliedFilters(array $criteria): array
    {
        $filters = [];
        
        if (!empty($criteria['keywords'])) {
            $filters['keywords'] = $criteria['keywords'];
        }
        
        if (!empty($criteria['location'])) {
            $filters['location'] = $criteria['location'];
        }
        
        if (!empty($criteria['job_type'])) {
            $filters['job_type'] = $criteria['job_type'];
        }
        
        if (!empty($criteria['category'])) {
            $filters['category'] = $criteria['category'];
        }
        
        if (!empty($criteria['salary_min']) || !empty($criteria['salary_max'])) {
            $filters['salary'] = [
                'min' => $criteria['salary_min'] ?? null,
                'max' => $criteria['salary_max'] ?? null
            ];
        }
        
        if (!empty($criteria['experience_level'])) {
            $filters['experience_level'] = $criteria['experience_level'];
        }
        
        if (!empty($criteria['education_level'])) {
            $filters['education_level'] = $criteria['education_level'];
        }
        
        if (!empty($criteria['company_size'])) {
            $filters['company_size'] = $criteria['company_size'];
        }
        
        if (isset($criteria['remote_only']) && $criteria['remote_only']) {
            $filters['remote_only'] = true;
        }
        
        if (isset($criteria['featured_only']) && $criteria['featured_only']) {
            $filters['featured_only'] = true;
        }
        
        if (isset($criteria['urgent_only']) && $criteria['urgent_only']) {
            $filters['urgent_only'] = true;
        }
        
        if (!empty($criteria['date_posted'])) {
            $filters['date_posted'] = $criteria['date_posted'];
        }
        
        return $filters;
    }

    /**
     * Generate search ID
     */
    private function generateSearchId(array $criteria): string
    {
        return md5(serialize($criteria) . time());
    }

    /**
     * Log search analytics
     */
    private function logSearchAnalytics(array $criteria, int $resultCount, ?int $userId): void
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO search_analytics (
                    user_id, search_criteria, result_count, ip_address, user_agent, created_at
                ) VALUES (?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $userId,
                json_encode($criteria),
                $resultCount,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
            
        } catch (PDOException $e) {
            error_log("Search analytics error: " . $e->getMessage());
        }
    }

    /**
     * Save search for user
     */
    public function saveSearch(int $userId, array $criteria, string $name): array
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO saved_searches (user_id, name, criteria, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $userId,
                $name,
                json_encode($criteria)
            ]);
            
            return [
                'success' => true,
                'message' => 'Search saved successfully',
                'search_id' => $this->db->lastInsertId()
            ];
            
        } catch (PDOException $e) {
            error_log("Save search error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to save search'
            ];
        }
    }

    /**
     * Get saved searches for user
     */
    public function getSavedSearches(int $userId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT id, name, criteria, created_at, last_run_at
                FROM saved_searches 
                WHERE user_id = ? 
                ORDER BY created_at DESC
            ");
            
            $stmt->execute([$userId]);
            $searches = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return array_map(function($search) {
                $search['criteria'] = json_decode($search['criteria'], true);
                return $search;
            }, $searches);
            
        } catch (PDOException $e) {
            error_log("Get saved searches error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Delete saved search
     */
    public function deleteSavedSearch(int $searchId, int $userId): array
    {
        try {
            $stmt = $this->db->prepare("
                DELETE FROM saved_searches 
                WHERE id = ? AND user_id = ?
            ");
            
            $stmt->execute([$searchId, $userId]);
            
            return [
                'success' => true,
                'message' => 'Search deleted successfully'
            ];
            
        } catch (PDOException $e) {
            error_log("Delete saved search error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to delete search'
            ];
        }
    }

    /**
     * Get search suggestions
     */
    public function getSearchSuggestions(string $query, int $limit = 10): array
    {
        try {
            $suggestions = [];
            
            // Job title suggestions
            $stmt = $this->db->prepare("
                SELECT DISTINCT title, COUNT(*) as count
                FROM jobs 
                WHERE title LIKE ? AND status = 'active'
                GROUP BY title
                ORDER BY count DESC, title ASC
                LIMIT ?
            ");
            $stmt->execute(["%{$query}%", $limit]);
            $jobTitles = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($jobTitles as $title) {
                $suggestions[] = [
                    'type' => 'job_title',
                    'text' => $title['title'],
                    'count' => $title['count']
                ];
            }
            
            // Company suggestions
            $stmt = $this->db->prepare("
                SELECT DISTINCT c.name, COUNT(*) as count
                FROM companies c
                JOIN jobs j ON c.id = j.company_id
                WHERE c.name LIKE ? AND j.status = 'active'
                GROUP BY c.name
                ORDER BY count DESC, c.name ASC
                LIMIT ?
            ");
            $stmt->execute(["%{$query}%", $limit]);
            $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($companies as $company) {
                $suggestions[] = [
                    'type' => 'company',
                    'text' => $company['name'],
                    'count' => $company['count']
                ];
            }
            
            // Location suggestions
            $stmt = $this->db->prepare("
                SELECT DISTINCT location, COUNT(*) as count
                FROM jobs 
                WHERE location LIKE ? AND status = 'active'
                GROUP BY location
                ORDER BY count DESC, location ASC
                LIMIT ?
            ");
            $stmt->execute(["%{$query}%", $limit]);
            $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($locations as $location) {
                $suggestions[] = [
                    'type' => 'location',
                    'text' => $location['location'],
                    'count' => $location['count']
                ];
            }
            
            return $suggestions;
            
        } catch (PDOException $e) {
            error_log("Search suggestions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get search analytics
     */
    public function getSearchAnalytics(int $days = 30): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    DATE(created_at) as date,
                    COUNT(*) as total_searches,
                    COUNT(DISTINCT user_id) as unique_users,
                    AVG(result_count) as avg_results,
                    COUNT(CASE WHEN result_count = 0 THEN 1 END) as zero_result_searches
                FROM search_analytics 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY DATE(created_at)
                ORDER BY date DESC
            ");
            
            $stmt->execute([$days]);
            $analytics = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get top search terms
            $stmt = $this->db->prepare("
                SELECT 
                    JSON_EXTRACT(search_criteria, '$.keywords') as keywords,
                    COUNT(*) as count
                FROM search_analytics 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                AND JSON_EXTRACT(search_criteria, '$.keywords') IS NOT NULL
                GROUP BY keywords
                ORDER BY count DESC
                LIMIT 20
            ");
            
            $stmt->execute([$days]);
            $topTerms = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'daily_analytics' => $analytics,
                'top_search_terms' => $topTerms
            ];
            
        } catch (PDOException $e) {
            error_log("Search analytics error: " . $e->getMessage());
            return [
                'daily_analytics' => [],
                'top_search_terms' => []
            ];
        }
    }
}
