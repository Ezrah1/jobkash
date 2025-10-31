<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\DatabaseService;

/**
 * Job Repository
 * 
 * Handles database operations for jobs.
 */
class JobRepository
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
     * Get jobs by category
     */
    public function getByCategory(int $categoryId, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, cat.name as category_name
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories cat ON j.category_id = cat.id
                WHERE j.status = 'active' AND j.category_id = :category_id
                ORDER BY j.created_at DESC
                LIMIT :limit OFFSET :offset";

        return $this->db->query($sql, [
            'category_id' => $categoryId,
            'limit' => $perPage,
            'offset' => $offset
        ]);
    }

    /**
     * Get jobs by company
     */
    public function getByCompany(int $companyId, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, cat.name as category_name
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories cat ON j.category_id = cat.id
                WHERE j.status = 'active' AND j.company_id = :company_id
                ORDER BY j.created_at DESC
                LIMIT :limit OFFSET :offset";

        return $this->db->query($sql, [
            'company_id' => $companyId,
            'limit' => $perPage,
            'offset' => $offset
        ]);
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

        // Salary filter
        if (!empty($filters['salary_min'])) {
            $where[] = "j.salary_min >= :salary_min";
            $params['salary_min'] = $filters['salary_min'];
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
     * Get job by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, c.description as company_description,
                       cat.name as category_name
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories cat ON j.category_id = cat.id
                WHERE j.id = :id";

        $result = $this->db->query($sql, ['id' => $id]);
        return $result[0] ?? null;
    }

    /**
     * Get job by slug
     */
    public function findBySlug(string $slug): ?array
    {
        $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, c.description as company_description,
                       cat.name as category_name
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories cat ON j.category_id = cat.id
                WHERE j.slug = :slug";

        $result = $this->db->query($sql, ['slug' => $slug]);
        return $result[0] ?? null;
    }

    /**
     * Create a new job
     */
    public function create(array $data): array
    {
        $sql = "INSERT INTO jobs (
                    title, slug, company_id, description, requirements, benefits,
                    location, location_type, salary_min, salary_max, salary_currency,
                    salary_period, job_type, experience_level, category_id, tags,
                    application_url, application_email, source, external_id, external_url,
                    status, featured, urgent, created_by, created_at, updated_at
                ) VALUES (
                    :title, :slug, :company_id, :description, :requirements, :benefits,
                    :location, :location_type, :salary_min, :salary_max, :salary_currency,
                    :salary_period, :job_type, :experience_level, :category_id, :tags,
                    :application_url, :application_email, :source, :external_id, :external_url,
                    :status, :featured, :urgent, :created_by, :created_at, :updated_at
                )";

        $this->db->execute($sql, $data);

        $id = $this->db->lastInsertId();
        return $this->findById($id);
    }

    /**
     * Update a job
     */
    public function update(int $id, array $data): array
    {
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[] = "{$key} = :{$key}";
        }

        $sql = "UPDATE jobs SET " . implode(', ', $fields) . " WHERE id = :id";
        $data['id'] = $id;

        $this->db->execute($sql, $data);
        return $this->findById($id);
    }

    /**
     * Delete a job
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM jobs WHERE id = :id";
        return $this->db->execute($sql, ['id' => $id]);
    }

    /**
     * Increment job views
     */
    public function incrementViews(int $id): void
    {
        $sql = "UPDATE jobs SET views_count = views_count + 1 WHERE id = :id";
        $this->db->execute($sql, ['id' => $id]);
    }

    /**
     * Check if slug exists
     */
    public function slugExists(string $slug): bool
    {
        $sql = "SELECT COUNT(*) as count FROM jobs WHERE slug = :slug";
        $result = $this->db->query($sql, ['slug' => $slug]);
        return $result[0]['count'] > 0;
    }

    /**
     * Get job statistics
     */
    public function getStatistics(): array
    {
        $sql = "SELECT 
                    COUNT(*) as total_jobs,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_jobs,
                    SUM(CASE WHEN featured = 1 THEN 1 ELSE 0 END) as featured_jobs,
                    SUM(views_count) as total_views
                FROM jobs";

        $result = $this->db->query($sql);
        return $result[0] ?? [
            'total_jobs' => 0,
            'active_jobs' => 0,
            'featured_jobs' => 0,
            'total_views' => 0,
        ];
    }
}
