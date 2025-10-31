<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\DatabaseService;

/**
 * Company Repository
 * 
 * Handles database operations for companies.
 */
class CompanyRepository
{
    private DatabaseService $db;

    public function __construct(DatabaseService $db)
    {
        $this->db = $db;
    }

    /**
     * Get top companies
     */
    public function getTopCompanies(int $limit = 6): array
    {
        $sql = "SELECT c.*, COUNT(j.id) as job_count
                FROM companies c
                LEFT JOIN jobs j ON c.id = j.company_id AND j.status = 'active'
                WHERE c.verified = 1
                GROUP BY c.id
                ORDER BY job_count DESC, c.created_at DESC
                LIMIT :limit";

        return $this->db->query($sql, ['limit' => $limit]);
    }

    /**
     * Get all companies
     */
    public function getAll(int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT c.*, COUNT(j.id) as job_count
                FROM companies c
                LEFT JOIN jobs j ON c.id = j.company_id AND j.status = 'active'
                GROUP BY c.id
                ORDER BY c.created_at DESC
                LIMIT :limit OFFSET :offset";

        return $this->db->query($sql, [
            'limit' => $perPage,
            'offset' => $offset
        ]);
    }

    /**
     * Get company by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT c.*, COUNT(j.id) as job_count
                FROM companies c
                LEFT JOIN jobs j ON c.id = j.company_id AND j.status = 'active'
                WHERE c.id = :id
                GROUP BY c.id";

        $result = $this->db->query($sql, ['id' => $id]);
        return $result[0] ?? null;
    }

    /**
     * Get company by slug
     */
    public function findBySlug(string $slug): ?array
    {
        $sql = "SELECT c.*, COUNT(j.id) as job_count
                FROM companies c
                LEFT JOIN jobs j ON c.id = j.company_id AND j.status = 'active'
                WHERE c.slug = :slug
                GROUP BY c.id";

        $result = $this->db->query($sql, ['slug' => $slug]);
        return $result[0] ?? null;
    }

    /**
     * Create a new company
     */
    public function create(array $data): array
    {
        $sql = "INSERT INTO companies (
                    name, slug, description, logo, website, industry,
                    company_size, founded_year, headquarters, remote_policy,
                    benefits, social_links, verified, created_by, created_at, updated_at
                ) VALUES (
                    :name, :slug, :description, :logo, :website, :industry,
                    :company_size, :founded_year, :headquarters, :remote_policy,
                    :benefits, :social_links, :verified, :created_by, :created_at, :updated_at
                )";

        $this->db->execute($sql, $data);

        $id = $this->db->lastInsertId();
        return $this->findById($id);
    }

    /**
     * Update a company
     */
    public function update(int $id, array $data): array
    {
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[] = "{$key} = :{$key}";
        }

        $sql = "UPDATE companies SET " . implode(', ', $fields) . " WHERE id = :id";
        $data['id'] = $id;

        $this->db->execute($sql, $data);
        return $this->findById($id);
    }

    /**
     * Delete a company
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM companies WHERE id = :id";
        return $this->db->execute($sql, ['id' => $id]);
    }

    /**
     * Search companies
     */
    public function search(array $filters, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $where = [];
        $params = [];

        // Keyword search
        if (!empty($filters['q'])) {
            $where[] = "(c.name LIKE :keyword OR c.description LIKE :keyword)";
            $params['keyword'] = '%' . $filters['q'] . '%';
        }

        // Industry filter
        if (!empty($filters['industry'])) {
            $where[] = "c.industry = :industry";
            $params['industry'] = $filters['industry'];
        }

        // Company size filter
        if (!empty($filters['company_size'])) {
            $where[] = "c.company_size = :company_size";
            $params['company_size'] = $filters['company_size'];
        }

        // Location filter
        if (!empty($filters['location'])) {
            $where[] = "c.headquarters LIKE :location";
            $params['location'] = '%' . $filters['location'] . '%';
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT c.*, COUNT(j.id) as job_count
                FROM companies c
                LEFT JOIN jobs j ON c.id = j.company_id AND j.status = 'active'
                {$whereClause}
                GROUP BY c.id
                ORDER BY c.created_at DESC
                LIMIT :limit OFFSET :offset";

        $params['limit'] = $perPage;
        $params['offset'] = $offset;

        return $this->db->query($sql, $params);
    }

    /**
     * Check if slug exists
     */
    public function slugExists(string $slug): bool
    {
        $sql = "SELECT COUNT(*) as count FROM companies WHERE slug = :slug";
        $result = $this->db->query($sql, ['slug' => $slug]);
        return $result[0]['count'] > 0;
    }

    /**
     * Get company statistics
     */
    public function getStatistics(): array
    {
        $sql = "SELECT 
                    COUNT(*) as total_companies,
                    SUM(CASE WHEN verified = 1 THEN 1 ELSE 0 END) as verified_companies,
                    (SELECT COUNT(*) FROM jobs WHERE status = 'active') as total_jobs
                FROM companies";

        $result = $this->db->query($sql);
        return $result[0] ?? [
            'total_companies' => 0,
            'verified_companies' => 0,
            'total_jobs' => 0,
        ];
    }
}
