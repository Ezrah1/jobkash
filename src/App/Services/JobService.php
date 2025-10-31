<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Job Service
 * 
 * Handles business logic for job-related operations.
 */
class JobService
{
    private DatabaseService $db;

    public function __construct(DatabaseService $db)
    {
        $this->db = $db;
    }

    /**
     * Get featured jobs
     */
    public function getFeatured(int $limit = 6): array
    {
        $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, cat.name as category_name
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories cat ON j.category_id = cat.id
                WHERE j.status = 'active' AND j.featured = 1
                ORDER BY j.created_at DESC
                LIMIT :limit";

        return $this->db->query($sql, ['limit' => $limit]);
    }

    /**
     * Get recent jobs
     */
    public function getRecent(int $limit = 8): array
    {
        $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, cat.name as category_name
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories cat ON j.category_id = cat.id
                WHERE j.status = 'active'
                ORDER BY j.created_at DESC
                LIMIT :limit";

        return $this->db->query($sql, ['limit' => $limit]);
    }

    /**
     * Get all jobs with pagination
     */
    public function getAll(int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, cat.name as category_name
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories cat ON j.category_id = cat.id
                WHERE j.status = 'active'
                ORDER BY j.created_at DESC
                LIMIT :limit OFFSET :offset";

        return $this->db->query($sql, [
            'limit' => $perPage,
            'offset' => $offset
        ]);
    }

    /**
     * Get job by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, c.description as company_description,
                       cat.name as category_name
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories cat ON j.category_id = cat.id
                WHERE j.id = :id AND j.status = 'active'";

        return $this->db->queryOne($sql, ['id' => $id]);
    }

    /**
     * Search jobs
     */
    public function search(array $filters, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $where = ["j.status = 'active'"];
        $params = [];

        // Keyword search
        if (!empty($filters['q'])) {
            $where[] = "(j.title LIKE :keyword OR j.description LIKE :keyword)";
            $params['keyword'] = '%' . $filters['q'] . '%';
        }

        // Location filter
        if (!empty($filters['location'])) {
            $where[] = "j.location LIKE :location";
            $params['location'] = '%' . $filters['location'] . '%';
        }

        // Job type filter
        if (!empty($filters['job_type'])) {
            $where[] = "j.job_type = :job_type";
            $params['job_type'] = $filters['job_type'];
        }

        // Category filter
        if (!empty($filters['category'])) {
            $where[] = "j.category_id = :category_id";
            $params['category_id'] = $filters['category'];
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, cat.name as category_name
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories cat ON j.category_id = cat.id
                WHERE {$whereClause}
                ORDER BY j.created_at DESC
                LIMIT :limit OFFSET :offset";

        $params['limit'] = $perPage;
        $params['offset'] = $offset;

        return $this->db->query($sql, $params);
    }

    /**
     * Get total job count
     */
    public function getTotalCount(): int
    {
        $sql = "SELECT COUNT(*) as count FROM jobs WHERE status = 'active'";
        $result = $this->db->queryOne($sql);
        return (int) $result['count'];
    }

    /**
     * Increment job views
     */
    public function incrementViews(int $id): void
    {
        $sql = "UPDATE jobs SET views_count = views_count + 1 WHERE id = :id";
        $this->db->execute($sql, ['id' => $id]);
    }
}