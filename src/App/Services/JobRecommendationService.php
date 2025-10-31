<?php

namespace App\Services;

use App\Services\DatabaseService;

class JobRecommendationService
{
    private $db;
    private $profileManager;
    private $searchManager;

    public function __construct(DatabaseService $db, ProfileManager $profileManager, SearchManager $searchManager)
    {
        $this->db = $db;
        $this->profileManager = $profileManager;
        $this->searchManager = $searchManager;
    }

    /**
     * Get personalized job recommendations for a user
     */
    public function getRecommendations(int $userId, array $filters = [], int $limit = 20): array
    {
        try {
            // Always try to get user profile data, but don't fail if it doesn't exist
            $profile = $this->profileManager ? $this->profileManager->getProfileByUserId($userId) : null;
            
            // If no profile exists, create default recommendations based on user data
            if (!$profile) {
                return $this->getDefaultUserRecommendations($userId, $filters, $limit);
            }

            // Extract user preferences and skills
            $userSkills = $this->getUserSkills($userId);
            $userLocation = $profile['user_location'] ?? '';
            $userExperience = $this->getUserExperienceLevel($userId);
            $userPreferences = $this->getUserJobPreferences($userId);

            // Build recommendation query
            $recommendations = $this->buildRecommendationQuery($userSkills, $userLocation, $userExperience, $userPreferences, $filters, $limit);

            // If no personalized recommendations, use default
            if (empty($recommendations)) {
                return $this->getDefaultUserRecommendations($userId, $filters, $limit);
            }

            // Add engagement scores
            $recommendations = $this->addEngagementScores($recommendations, $userId);

            // Sort by recommendation score
            usort($recommendations, function($a, $b) {
                return $b['recommendation_score'] <=> $a['recommendation_score'];
            });

            return [
                'success' => true,
                'recommendations' => $recommendations,
                'total' => count($recommendations)
            ];

        } catch (\Exception $e) {
            error_log("Job recommendation error: " . $e->getMessage());
            
            // Return fallback recommendations instead of failing
            try {
                $fallbackJobs = $this->getFallbackRecommendations($limit, 0);
                return [
                    'success' => true,
                    'recommendations' => $fallbackJobs,
                    'total' => count($fallbackJobs),
                    'fallback' => true
                ];
            } catch (\Exception $fallbackError) {
                error_log("Fallback recommendation error: " . $fallbackError->getMessage());
                return ['success' => false, 'message' => 'Failed to get recommendations'];
            }
        }
    }

    /**
     * Get user skills for matching
     */
    private function getUserSkills(int $userId): array
    {
        $skills = $this->db->query(
            "SELECT skill_name, proficiency_level FROM skills WHERE user_id = ?",
            [$userId]
        );
        return array_column($skills, 'skill_name');
    }

    /**
     * Determine user experience level based on work history
     */
    private function getUserExperienceLevel(int $userId): string
    {
        $experience = $this->db->queryOne(
            "SELECT COUNT(*) as exp_count, 
                    MIN(start_date) as earliest_start,
                    MAX(end_date) as latest_end
             FROM work_experience 
             WHERE user_id = ? AND current_employee = 0",
            [$userId]
        );

        if (!$experience || $experience['exp_count'] == 0) {
            return 'entry';
        }

        $yearsExperience = $this->calculateYearsExperience($experience['earliest_start'], $experience['latest_end']);
        
        if ($yearsExperience < 2) return 'entry';
        if ($yearsExperience < 5) return 'mid';
        if ($yearsExperience < 10) return 'senior';
        return 'executive';
    }

    /**
     * Get user job preferences
     */
    private function getUserJobPreferences(int $userId): array
    {
        $preferences = $this->db->queryOne(
            "SELECT preferred_job_types, preferred_locations, salary_expectation, 
                    remote_preference, company_size_preference
             FROM user_job_preferences 
             WHERE user_id = ?",
            [$userId]
        );

        return $preferences ?: [
            'preferred_job_types' => [],
            'preferred_locations' => [],
            'salary_expectation' => null,
            'remote_preference' => 'any',
            'company_size_preference' => 'any'
        ];
    }

    /**
     * Build recommendation query with scoring
     */
    private function buildRecommendationQuery(array $userSkills, string $userLocation, string $userExperience, array $userPreferences, array $filters, int $limit): array
    {
        $whereConditions = ["j.status = 'active'"];
        $params = [];
        $scoreParts = [];

        // Base job query
        $baseQuery = "
            SELECT j.*, c.company_name, c.company_size, c.industry,
                   j.required_skills, j.experience_level, j.job_type,
                   j.salary_min, j.salary_max, j.location, j.remote_allowed
            FROM jobs j
            LEFT JOIN companies c ON j.company_id = c.id
        ";

        // Skill matching score
        if (!empty($userSkills)) {
            $skillPlaceholders = str_repeat('?,', count($userSkills) - 1) . '?';
            $scoreParts[] = "
                (CASE 
                    WHEN j.required_skills IS NOT NULL AND j.required_skills != '' THEN
                        (SELECT COUNT(*) FROM (
                            SELECT 1 FROM JSON_TABLE(j.required_skills, '$[*]' COLUMNS (skill VARCHAR(255) PATH '$')) t
                            WHERE t.skill IN ($skillPlaceholders)
                        ) skill_matches) * 10
                    ELSE 0
                END) as skill_score
            ";
            $params = array_merge($params, $userSkills);
        } else {
            $scoreParts[] = "0 as skill_score";
        }

        // Experience level matching
        $experienceScore = $this->getExperienceScore($userExperience);
        $scoreParts[] = "($experienceScore) as experience_score";

        // Location matching
        if ($userLocation) {
            $scoreParts[] = "
                (CASE 
                    WHEN j.location LIKE ? THEN 15
                    WHEN j.remote_allowed = 1 THEN 10
                    ELSE 0
                END) as location_score
            ";
            $params[] = "%$userLocation%";
        } else {
            $scoreParts[] = "0 as location_score";
        }

        // Job type preference
        if (!empty($userPreferences['preferred_job_types'])) {
            $jobTypePlaceholders = str_repeat('?,', count($userPreferences['preferred_job_types']) - 1) . '?';
            $scoreParts[] = "
                (CASE 
                    WHEN j.job_type IN ($jobTypePlaceholders) THEN 5
                    ELSE 0
                END) as job_type_score
            ";
            $params = array_merge($params, $userPreferences['preferred_job_types']);
        } else {
            $scoreParts[] = "0 as job_type_score";
        }

        // Salary expectation matching
        if ($userPreferences['salary_expectation']) {
            $scoreParts[] = "
                (CASE 
                    WHEN j.salary_min IS NOT NULL AND j.salary_min >= ? THEN 8
                    WHEN j.salary_max IS NOT NULL AND j.salary_max >= ? THEN 5
                    ELSE 0
                END) as salary_score
            ";
            $params[] = $userPreferences['salary_expectation'];
            $params[] = $userPreferences['salary_expectation'];
        } else {
            $scoreParts[] = "0 as salary_score";
        }

        // Remote preference
        if ($userPreferences['remote_preference'] === 'remote_only') {
            $whereConditions[] = "j.remote_allowed = 1";
        } elseif ($userPreferences['remote_preference'] === 'no_remote') {
            $whereConditions[] = "j.remote_allowed = 0";
        }

        // Apply additional filters
        if (!empty($filters['job_type'])) {
            $whereConditions[] = "j.job_type = ?";
            $params[] = $filters['job_type'];
        }

        if (!empty($filters['location'])) {
            $whereConditions[] = "(j.location LIKE ? OR j.remote_allowed = 1)";
            $params[] = "%{$filters['location']}%";
        }

        if (!empty($filters['salary_min'])) {
            $whereConditions[] = "j.salary_max >= ?";
            $params[] = $filters['salary_min'];
        }

        if (!empty($filters['experience_level'])) {
            $whereConditions[] = "j.experience_level = ?";
            $params[] = $filters['experience_level'];
        }

        if (!empty($filters['remote_only'])) {
            $whereConditions[] = "j.remote_allowed = 1";
        }

        if (!empty($filters['company_size'])) {
            $whereConditions[] = "c.company_size = ?";
            $params[] = $filters['company_size'];
        }

        // Build final query
        $whereClause = implode(' AND ', $whereConditions);
        $scoreExpression = implode(' + ', $scoreParts);

        $query = "
            SELECT *, ($scoreExpression) as recommendation_score
            FROM ($baseQuery) j
            WHERE $whereClause
            ORDER BY recommendation_score DESC, j.created_at DESC
            LIMIT ?
        ";

        $params[] = $limit;

        return $this->db->query($query, $params);
    }

    /**
     * Get experience level score
     */
    private function getExperienceScore(string $userExperience): string
    {
        return "
            CASE 
                WHEN j.experience_level = '$userExperience' THEN 15
                WHEN j.experience_level = 'entry' AND '$userExperience' IN ('mid', 'senior', 'executive') THEN 10
                WHEN j.experience_level = 'mid' AND '$userExperience' IN ('senior', 'executive') THEN 8
                WHEN j.experience_level = 'senior' AND '$userExperience' = 'executive' THEN 5
                ELSE 0
            END
        ";
    }

    /**
     * Add engagement scores to recommendations
     */
    private function addEngagementScores(array $jobs, int $userId): array
    {
        if (empty($jobs)) return $jobs;

        $jobIds = array_column($jobs, 'id');
        $placeholders = str_repeat('?,', count($jobIds) - 1) . '?';

        // Get user engagement data
        $engagement = $this->db->query(
            "SELECT job_id, 
                    SUM(CASE WHEN action = 'view' THEN 1 ELSE 0 END) as views,
                    SUM(CASE WHEN action = 'save' THEN 1 ELSE 0 END) as saves,
                    SUM(CASE WHEN action = 'apply' THEN 1 ELSE 0 END) as applications
             FROM user_job_engagement 
             WHERE user_id = ? AND job_id IN ($placeholders)
             GROUP BY job_id",
            array_merge([$userId], $jobIds)
        );

        $engagementMap = [];
        foreach ($engagement as $eng) {
            $engagementMap[$eng['job_id']] = $eng;
        }

        // Add engagement scores
        foreach ($jobs as &$job) {
            $eng = $engagementMap[$job['id']] ?? ['views' => 0, 'saves' => 0, 'applications' => 0];
            
            $engagementScore = ($eng['views'] * 1) + ($eng['saves'] * 3) + ($eng['applications'] * 5);
            $job['engagement_score'] = $engagementScore;
            $job['recommendation_score'] += $engagementScore;
            
            $job['user_engagement'] = $eng;
        }

        return $jobs;
    }

    /**
     * Track user engagement with a job
     */
    public function trackEngagement(int $userId, int $jobId, string $action): bool
    {
        try {
            $this->db->execute(
                "INSERT INTO user_job_engagement (user_id, job_id, action, created_at) 
                 VALUES (?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE action = VALUES(action), created_at = NOW()",
                [$userId, $jobId, $action]
            );
            return true;
        } catch (\Exception $e) {
            error_log("Engagement tracking error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get similar jobs based on a specific job
     */
    public function getSimilarJobs(int $jobId, int $limit = 10): array
    {
        try {
            $job = $this->db->queryOne(
                "SELECT * FROM jobs WHERE id = ? AND status = 'active'",
                [$jobId]
            );

            if (!$job) {
                return ['success' => false, 'message' => 'Job not found'];
            }

            $whereConditions = ["j.status = 'active'", "j.id != ?"];
            $params = [$jobId];

            // Match by required skills
            if ($job['required_skills']) {
                $skills = json_decode($job['required_skills'], true);
                if ($skills) {
                    $skillPlaceholders = str_repeat('?,', count($skills) - 1) . '?';
                    $whereConditions[] = "
                        j.required_skills IS NOT NULL AND j.required_skills != '' AND
                        (SELECT COUNT(*) FROM (
                            SELECT 1 FROM JSON_TABLE(j.required_skills, '$[*]' COLUMNS (skill VARCHAR(255) PATH '$')) t
                            WHERE t.skill IN ($skillPlaceholders)
                        ) skill_matches) > 0
                    ";
                    $params = array_merge($params, $skills);
                }
            }

            // Match by job type
            if ($job['job_type']) {
                $whereConditions[] = "j.job_type = ?";
                $params[] = $job['job_type'];
            }

            // Match by experience level
            if ($job['experience_level']) {
                $whereConditions[] = "j.experience_level = ?";
                $params[] = $job['experience_level'];
            }

            $whereClause = implode(' AND ', $whereConditions);

            $similarJobs = $this->db->query(
                "SELECT j.*, c.company_name, c.company_size
                 FROM jobs j
                 LEFT JOIN companies c ON j.company_id = c.id
                 WHERE $whereClause
                 ORDER BY j.created_at DESC
                 LIMIT ?",
                array_merge($params, [$limit])
            );

            return [
                'success' => true,
                'similar_jobs' => $similarJobs
            ];

        } catch (\Exception $e) {
            error_log("Similar jobs error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get similar jobs'];
        }
    }

    /**
     * Calculate years of experience
     */
    private function calculateYearsExperience(string $startDate, string $endDate): int
    {
        $start = new \DateTime($startDate);
        $end = $endDate ? new \DateTime($endDate) : new \DateTime();
        
        $interval = $start->diff($end);
        return $interval->y;
    }

    /**
     * Get default recommendations based on user data
     */
    private function getDefaultUserRecommendations(int $userId, array $filters = [], int $limit = 20): array
    {
        try {
            // Get basic user information
            $user = $this->db->queryOne(
                "SELECT id, email, user_type, created_at FROM users WHERE id = ?",
                [$userId]
            );
            
            if (!$user) {
                return $this->getFallbackRecommendations($limit, 0);
            }

            // Build query with basic user-based preferences
            $whereConditions = ["j.status = 'active'"];
            $params = [];
            $scoreParts = [];

            // Base query
            $baseQuery = "
                SELECT j.*, c.name as company_name, c.company_size, c.industry,
                       j.salary_min, j.salary_max, j.location, j.job_type, j.experience_level
                FROM jobs j
                JOIN companies c ON j.company_id = c.id
            ";

            // Add basic scoring based on job popularity and recency
            $scoreParts[] = "
                (CASE 
                    WHEN j.views_count > 20 THEN 10
                    WHEN j.views_count > 10 THEN 5
                    WHEN j.views_count > 0 THEN 2
                    ELSE 1
                END) as popularity_score
            ";

            $scoreParts[] = "
                (CASE 
                    WHEN j.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 5
                    WHEN j.created_at > DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 3
                    ELSE 1
                END) as recency_score
            ";

            // Apply filters
            if (!empty($filters['location'])) {
                $whereConditions[] = "(j.location LIKE ? OR j.remote_allowed = 1)";
                $params[] = "%{$filters['location']}%";
            }

            if (!empty($filters['job_type'])) {
                if (is_array($filters['job_type'])) {
                    $jobTypePlaceholders = str_repeat('?,', count($filters['job_type']) - 1) . '?';
                    $whereConditions[] = "j.job_type IN ($jobTypePlaceholders)";
                    $params = array_merge($params, $filters['job_type']);
                } else {
                    $whereConditions[] = "j.job_type = ?";
                    $params[] = $filters['job_type'];
                }
            }

            if (!empty($filters['remote_only'])) {
                $whereConditions[] = "j.remote_allowed = 1";
            }

            if (!empty($filters['salary_min'])) {
                $whereConditions[] = "j.salary_min >= ?";
                $params[] = $filters['salary_min'];
            }

            if (!empty($filters['experience_level'])) {
                $whereConditions[] = "j.experience_level = ?";
                $params[] = $filters['experience_level'];
            }

            // Build final query
            $whereClause = implode(' AND ', $whereConditions);
            $scoreExpression = implode(' + ', $scoreParts);

            $query = "
                SELECT *, ($scoreExpression) as recommendation_score
                FROM ($baseQuery) j
                WHERE $whereClause
                ORDER BY recommendation_score DESC, j.created_at DESC
                LIMIT ?
            ";

            $params[] = $limit;

            $recommendations = $this->db->query($query, $params);

            return [
                'success' => true,
                'recommendations' => $recommendations,
                'total' => count($recommendations),
                'default' => true
            ];

        } catch (\Exception $e) {
            error_log("Default recommendations error: " . $e->getMessage());
            return $this->getFallbackRecommendations($limit, 0);
        }
    }

    /**
     * Get fallback recommendations when personalized ones fail
     */
    private function getFallbackRecommendations(int $limit, int $offset): array
    {
        return $this->db->query(
            "SELECT j.*, c.name as company_name, c.company_size, c.industry,
                    0 as recommendation_score
             FROM jobs j
             JOIN companies c ON j.company_id = c.id
             WHERE j.status = 'active'
             ORDER BY j.created_at DESC
             LIMIT ? OFFSET ?",
            [$limit, $offset]
        );
    }
}
