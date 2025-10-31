<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\DatabaseService;

/**
 * Category Repository
 * 
 * Handles database operations for job categories.
 */
class CategoryRepository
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
     * Get all categories
     */
    public function getAll(): array
    {
        $sql = "SELECT c.*, COUNT(j.id) as job_count
                FROM job_categories c
                LEFT JOIN jobs j ON c.id = j.category_id AND j.status = 'active'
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

        $result = $this->db->query($sql, ['id' => $id]);
        return $result[0] ?? null;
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

        $result = $this->db->query($sql, ['slug' => $slug]);
        return $result[0] ?? null;
    }

    /**
     * Create a new category
     */
    public function create(array $data): array
    {
        $sql = "INSERT INTO job_categories (
                    name, slug, description, parent_id, icon, color,
                    sort_order, is_active, created_at, updated_at
                ) VALUES (
                    :name, :slug, :description, :parent_id, :icon, :color,
                    :sort_order, :is_active, :created_at, :updated_at
                )";

        $this->db->execute($sql, $data);

        $id = $this->db->lastInsertId();
        return $this->findById($id);
    }

    /**
     * Update a category
     */
    public function update(int $id, array $data): array
    {
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[] = "{$key} = :{$key}";
        }

        $sql = "UPDATE job_categories SET " . implode(', ', $fields) . " WHERE id = :id";
        $data['id'] = $id;

        $this->db->execute($sql, $data);
        return $this->findById($id);
    }

    /**
     * Delete a category
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM job_categories WHERE id = :id";
        return $this->db->execute($sql, ['id' => $id]);
    }

    /**
     * Check if slug exists
     */
    public function slugExists(string $slug): bool
    {
        $sql = "SELECT COUNT(*) as count FROM job_categories WHERE slug = :slug";
        $result = $this->db->query($sql, ['slug' => $slug]);
        return $result[0]['count'] > 0;
    }

    /**
     * Get category statistics
     */
    public function getStatistics(): array
    {
        $sql = "SELECT 
                    COUNT(*) as total_categories,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_categories,
                    (SELECT COUNT(*) FROM jobs WHERE status = 'active') as total_jobs
                FROM job_categories";

        $result = $this->db->query($sql);
        return $result[0] ?? [
            'total_categories' => 0,
            'active_categories' => 0,
            'total_jobs' => 0,
        ];
    }
}
