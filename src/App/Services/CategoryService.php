<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Category Service
 * 
 * Handles business logic for job category operations.
 */
class CategoryService
{
    private DatabaseService $db;

    public function __construct(DatabaseService $db)
    {
        $this->db = $db;
    }

    /**
     * Get active categories
     */
    public function getActive(): array
    {
        $sql = "SELECT c.*, COUNT(j.id) as job_count
                FROM job_categories c
                LEFT JOIN jobs j ON c.id = j.category_id AND j.status = 'active'
                WHERE c.is_active = 1
                GROUP BY c.id
                ORDER BY c.sort_order ASC, c.name ASC";

        return $this->db->query($sql);
    }

    /**
     * Get category by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT c.*, COUNT(j.id) as job_count
                FROM job_categories c
                LEFT JOIN jobs j ON c.id = j.category_id AND j.status = 'active'
                WHERE c.id = :id
                GROUP BY c.id";

        return $this->db->queryOne($sql, ['id' => $id]);
    }

    /**
     * Get category by slug
     */
    public function findBySlug(string $slug): ?array
    {
        $sql = "SELECT c.*, COUNT(j.id) as job_count
                FROM job_categories c
                LEFT JOIN jobs j ON c.id = j.category_id AND j.status = 'active'
                WHERE c.slug = :slug
                GROUP BY c.id";

        return $this->db->queryOne($sql, ['slug' => $slug]);
    }

    /**
     * Get jobs by category
     */
    public function getJobsByCategory(int $categoryId, int $page = 1, int $perPage = 15): array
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
}