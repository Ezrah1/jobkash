<?php

namespace App\Services;

use App\Services\DatabaseService;

class AdvancedJobFilterService
{
    private $db;

    public function __construct(DatabaseService $db)
    {
        $this->db = $db;
    }

    /**
     * Apply advanced filters to job search
     */
    public function filterJobs(array $filters, int $limit = 20, int $offset = 0): array
    {
        try {
            $whereConditions = ["j.status = 'active'"];
            $params = [];
            $orderBy = "j.created_at DESC";

            // Build base query
            $baseQuery = "
                SELECT j.*, c.company_name, c.company_size, c.industry, c.logo_url,
                       j.required_skills, j.experience_level, j.job_type,
                       j.salary_min, j.salary_max, j.location, j.remote_allowed,
                       j.benefits, j.work_schedule, j.travel_required
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
            ";

            // Keyword search
            if (!empty($filters['keyword'])) {
                $whereConditions[] = "
                    (j.title LIKE ? OR j.description LIKE ? OR j.required_skills LIKE ? 
                     OR c.company_name LIKE ? OR j.tags LIKE ?)
                ";
                $keyword = "%{$filters['keyword']}%";
                $params = array_merge($params, [$keyword, $keyword, $keyword, $keyword, $keyword]);
            }

            // Location filter with radius
            if (!empty($filters['location'])) {
                if (!empty($filters['radius']) && is_numeric($filters['radius'])) {
                    // For now, use LIKE for location matching
                    // In production, you'd use geospatial queries
                    $whereConditions[] = "(j.location LIKE ? OR j.remote_allowed = 1)";
                    $params[] = "%{$filters['location']}%";
                } else {
                    $whereConditions[] = "(j.location LIKE ? OR j.remote_allowed = 1)";
                    $params[] = "%{$filters['location']}%";
                }
            }

            // Remote work filter
            if (isset($filters['remote_only']) && $filters['remote_only']) {
                $whereConditions[] = "j.remote_allowed = 1";
            }

            // Job type filter
            if (!empty($filters['job_type'])) {
                if (is_array($filters['job_type'])) {
                    $placeholders = str_repeat('?,', count($filters['job_type']) - 1) . '?';
                    $whereConditions[] = "j.job_type IN ($placeholders)";
                    $params = array_merge($params, $filters['job_type']);
                } else {
                    $whereConditions[] = "j.job_type = ?";
                    $params[] = $filters['job_type'];
                }
            }

            // Experience level filter
            if (!empty($filters['experience_level'])) {
                if (is_array($filters['experience_level'])) {
                    $placeholders = str_repeat('?,', count($filters['experience_level']) - 1) . '?';
                    $whereConditions[] = "j.experience_level IN ($placeholders)";
                    $params = array_merge($params, $filters['experience_level']);
                } else {
                    $whereConditions[] = "j.experience_level = ?";
                    $params[] = $filters['experience_level'];
                }
            }

            // Salary range filter
            if (!empty($filters['salary_min'])) {
                $whereConditions[] = "j.salary_max >= ?";
                $params[] = $filters['salary_min'];
            }

            if (!empty($filters['salary_max'])) {
                $whereConditions[] = "j.salary_min <= ?";
                $params[] = $filters['salary_max'];
            }

            // Company size filter
            if (!empty($filters['company_size'])) {
                if (is_array($filters['company_size'])) {
                    $placeholders = str_repeat('?,', count($filters['company_size']) - 1) . '?';
                    $whereConditions[] = "c.company_size IN ($placeholders)";
                    $params = array_merge($params, $filters['company_size']);
                } else {
                    $whereConditions[] = "c.company_size = ?";
                    $params[] = $filters['company_size'];
                }
            }

            // Industry filter
            if (!empty($filters['industry'])) {
                if (is_array($filters['industry'])) {
                    $placeholders = str_repeat('?,', count($filters['industry']) - 1) . '?';
                    $whereConditions[] = "c.industry IN ($placeholders)";
                    $params = array_merge($params, $filters['industry']);
                } else {
                    $whereConditions[] = "c.industry = ?";
                    $params[] = $filters['industry'];
                }
            }

            // Work schedule filter
            if (!empty($filters['work_schedule'])) {
                if (is_array($filters['work_schedule'])) {
                    $placeholders = str_repeat('?,', count($filters['work_schedule']) - 1) . '?';
                    $whereConditions[] = "j.work_schedule IN ($placeholders)";
                    $params = array_merge($params, $filters['work_schedule']);
                } else {
                    $whereConditions[] = "j.work_schedule = ?";
                    $params[] = $filters['work_schedule'];
                }
            }

            // Benefits filter
            if (!empty($filters['benefits'])) {
                $benefitConditions = [];
                foreach ($filters['benefits'] as $benefit) {
                    $benefitConditions[] = "j.benefits LIKE ?";
                    $params[] = "%\"$benefit\"%";
                }
                if (!empty($benefitConditions)) {
                    $whereConditions[] = "(" . implode(' OR ', $benefitConditions) . ")";
                }
            }

            // Skills filter
            if (!empty($filters['skills'])) {
                $skillConditions = [];
                foreach ($filters['skills'] as $skill) {
                    $skillConditions[] = "j.required_skills LIKE ?";
                    $params[] = "%\"$skill\"%";
                }
                if (!empty($skillConditions)) {
                    $whereConditions[] = "(" . implode(' OR ', $skillConditions) . ")";
                }
            }

            // Date posted filter
            if (!empty($filters['date_posted'])) {
                $dateCondition = $this->getDateFilterCondition($filters['date_posted']);
                if ($dateCondition) {
                    $whereConditions[] = $dateCondition;
                }
            }

            // Sort order
            if (!empty($filters['sort_by'])) {
                $orderBy = $this->getSortOrder($filters['sort_by']);
            }

            // Build final query
            $whereClause = implode(' AND ', $whereConditions);
            
            $countQuery = "SELECT COUNT(*) as total FROM ($baseQuery) j WHERE $whereClause";
            $totalResult = $this->db->queryOne($countQuery, $params);
            $total = $totalResult['total'];

            $dataQuery = "
                SELECT * FROM ($baseQuery) j
                WHERE $whereClause
                ORDER BY $orderBy
                LIMIT ? OFFSET ?
            ";

            $params[] = $limit;
            $params[] = $offset;

            $jobs = $this->db->queryAll($dataQuery, $params);

            return [
                'success' => true,
                'jobs' => $jobs,
                'total' => $total,
                'page' => floor($offset / $limit) + 1,
                'per_page' => $limit,
                'total_pages' => ceil($total / $limit)
            ];

        } catch (\Exception $e) {
            error_log("Advanced job filter error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to filter jobs'];
        }
    }

    /**
     * Get available filter options
     */
    public function getFilterOptions(): array
    {
        try {
            $options = [];

            // Job types
            $options['job_types'] = $this->db->queryAll(
                "SELECT DISTINCT job_type FROM jobs WHERE status = 'active' AND job_type IS NOT NULL ORDER BY job_type"
            );

            // Experience levels
            $options['experience_levels'] = $this->db->queryAll(
                "SELECT DISTINCT experience_level FROM jobs WHERE status = 'active' AND experience_level IS NOT NULL ORDER BY experience_level"
            );

            // Company sizes
            $options['company_sizes'] = $this->db->queryAll(
                "SELECT DISTINCT company_size FROM companies WHERE company_size IS NOT NULL ORDER BY company_size"
            );

            // Industries
            $options['industries'] = $this->db->queryAll(
                "SELECT DISTINCT industry FROM companies WHERE industry IS NOT NULL ORDER BY industry"
            );

            // Work schedules
            $options['work_schedules'] = $this->db->queryAll(
                "SELECT DISTINCT work_schedule FROM jobs WHERE status = 'active' AND work_schedule IS NOT NULL ORDER BY work_schedule"
            );

            // Salary ranges
            $salaryRanges = $this->db->queryOne(
                "SELECT MIN(salary_min) as min_salary, MAX(salary_max) as max_salary 
                 FROM jobs WHERE status = 'active' AND salary_min IS NOT NULL AND salary_max IS NOT NULL"
            );

            $options['salary_range'] = [
                'min' => $salaryRanges['min_salary'] ?? 0,
                'max' => $salaryRanges['max_salary'] ?? 200000
            ];

            // Popular skills
            $options['popular_skills'] = $this->getPopularSkills();

            return [
                'success' => true,
                'options' => $options
            ];

        } catch (\Exception $e) {
            error_log("Filter options error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get filter options'];
        }
    }

    /**
     * Get popular skills from job postings
     */
    private function getPopularSkills(): array
    {
        $skills = $this->db->queryAll(
            "SELECT required_skills FROM jobs 
             WHERE status = 'active' AND required_skills IS NOT NULL AND required_skills != ''"
        );

        $skillCounts = [];
        foreach ($skills as $job) {
            $jobSkills = json_decode($job['required_skills'], true);
            if ($jobSkills) {
                foreach ($jobSkills as $skill) {
                    $skillCounts[$skill] = ($skillCounts[$skill] ?? 0) + 1;
                }
            }
        }

        arsort($skillCounts);
        return array_slice(array_keys($skillCounts), 0, 20);
    }

    /**
     * Get date filter condition
     */
    private function getDateFilterCondition(string $dateFilter): ?string
    {
        switch ($dateFilter) {
            case 'today':
                return "DATE(j.created_at) = CURDATE()";
            case '3_days':
                return "j.created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)";
            case 'week':
                return "j.created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
            case 'month':
                return "j.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
            default:
                return null;
        }
    }

    /**
     * Get sort order
     */
    private function getSortOrder(string $sortBy): string
    {
        switch ($sortBy) {
            case 'relevance':
                return "j.created_at DESC";
            case 'date_newest':
                return "j.created_at DESC";
            case 'date_oldest':
                return "j.created_at ASC";
            case 'salary_high':
                return "j.salary_max DESC, j.salary_min DESC";
            case 'salary_low':
                return "j.salary_min ASC, j.salary_max ASC";
            case 'company_name':
                return "c.company_name ASC";
            default:
                return "j.created_at DESC";
        }
    }

    /**
     * Save user's search preferences
     */
    public function saveSearchPreferences(int $userId, array $preferences): bool
    {
        try {
            $this->db->execute(
                "INSERT INTO user_search_preferences (user_id, preferences, updated_at) 
                 VALUES (?, ?, NOW())
                 ON DUPLICATE KEY UPDATE preferences = VALUES(preferences), updated_at = NOW()",
                [$userId, json_encode($preferences)]
            );
            return true;
        } catch (\Exception $e) {
            error_log("Save search preferences error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get user's saved search preferences
     */
    public function getSearchPreferences(int $userId): array
    {
        try {
            $preferences = $this->db->queryOne(
                "SELECT preferences FROM user_search_preferences WHERE user_id = ?",
                [$userId]
            );

            return $preferences ? json_decode($preferences['preferences'], true) : [];
        } catch (\Exception $e) {
            error_log("Get search preferences error: " . $e->getMessage());
            return [];
        }
    }
}
