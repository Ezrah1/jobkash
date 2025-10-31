<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Company Service
 * 
 * Handles business logic for company-related operations.
 */
class CompanyService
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
     * Get all companies with pagination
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
     * Find company by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM companies WHERE id = :id";
        return $this->db->queryOne($sql, ['id' => $id]);
    }

    /**
     * Find company by slug
     */
    public function findBySlug(string $slug): ?array
    {
        $sql = "SELECT * FROM companies WHERE slug = :slug";
        return $this->db->queryOne($sql, ['slug' => $slug]);
    }

    /**
     * Create new company
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO companies (
                    name, slug, description, logo, website, industry,
                    company_size, founded_year, headquarters, remote_policy,
                    benefits, social_links, verified, created_by
                ) VALUES (
                    :name, :slug, :description, :logo, :website, :industry,
                    :company_size, :founded_year, :headquarters, :remote_policy,
                    :benefits, :social_links, :verified, :created_by
                )";

        $this->db->execute($sql, [
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'logo' => $data['logo'] ?? null,
            'website' => $data['website'] ?? null,
            'industry' => $data['industry'] ?? null,
            'company_size' => $data['company_size'] ?? null,
            'founded_year' => $data['founded_year'] ?? null,
            'headquarters' => $data['headquarters'] ?? null,
            'remote_policy' => $data['remote_policy'] ?? null,
            'benefits' => json_encode($data['benefits'] ?? []),
            'social_links' => json_encode($data['social_links'] ?? []),
            'verified' => $data['verified'] ?? false,
            'created_by' => $data['created_by']
        ]);

        return $this->db->lastInsertId();
    }

    /**
     * Update company
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE companies SET 
                    name = :name, slug = :slug, description = :description,
                    logo = :logo, website = :website, industry = :industry,
                    company_size = :company_size, founded_year = :founded_year,
                    headquarters = :headquarters, remote_policy = :remote_policy,
                    benefits = :benefits, social_links = :social_links,
                    verified = :verified, updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";

        return $this->db->execute($sql, [
            'id' => $id,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'logo' => $data['logo'] ?? null,
            'website' => $data['website'] ?? null,
            'industry' => $data['industry'] ?? null,
            'company_size' => $data['company_size'] ?? null,
            'founded_year' => $data['founded_year'] ?? null,
            'headquarters' => $data['headquarters'] ?? null,
            'remote_policy' => $data['remote_policy'] ?? null,
            'benefits' => json_encode($data['benefits'] ?? []),
            'social_links' => json_encode($data['social_links'] ?? []),
            'verified' => $data['verified'] ?? false
        ]);
    }

    /**
     * Delete company
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM companies WHERE id = :id";
        return $this->db->execute($sql, ['id' => $id]);
    }

    /**
     * Search companies
     */
    public function search(string $query, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $searchTerm = "%{$query}%";

        $sql = "SELECT c.*, COUNT(j.id) as job_count
                FROM companies c
                LEFT JOIN jobs j ON c.id = j.company_id AND j.status = 'active'
                WHERE c.name LIKE :search OR c.description LIKE :search OR c.industry LIKE :search
                GROUP BY c.id
                ORDER BY c.created_at DESC
                LIMIT :limit OFFSET :offset";

        return $this->db->query($sql, [
            'search' => $searchTerm,
            'limit' => $perPage,
            'offset' => $offset
        ]);
    }

    /**
     * Check if slug exists
     */
    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as count FROM companies WHERE slug = :slug";
        $params = ['slug' => $slug];

        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $result = $this->db->queryOne($sql, $params);
        return $result['count'] > 0;
    }

    /**
     * Get jobs by company
     */
    public function getJobsByCompany(int $companyId, int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT j.*, c.name as company_name
                FROM jobs j
                JOIN companies c ON j.company_id = c.id
                WHERE j.company_id = :company_id AND j.status = 'active'
                ORDER BY j.created_at DESC
                LIMIT :limit OFFSET :offset";

        return $this->db->query($sql, [
            'company_id' => $companyId,
            'limit' => $perPage,
            'offset' => $offset
        ]);
    }

    /**
     * Get total count of companies
     */
    public function getTotalCount(): int
    {
        $result = $this->db->queryOne("SELECT COUNT(*) as count FROM companies");
        return (int)$result['count'];
    }

    /**
     * Get company statistics
     */
    public function getStatistics(): array
    {
        $totalCompanies = $this->db->queryOne("SELECT COUNT(*) as count FROM companies")['count'];
        $verifiedCompanies = $this->db->queryOne("SELECT COUNT(*) as count FROM companies WHERE verified = 1")['count'];
        $totalJobs = $this->db->queryOne("SELECT COUNT(*) as count FROM jobs WHERE status = 'active'")['count'];

        return [
            'total_companies' => $totalCompanies,
            'verified_companies' => $verifiedCompanies,
            'total_jobs' => $totalJobs
        ];
    }

    /**
     * Get dashboard data for company engagement analytics
     */
    public function getDashboardData(int $companyId): array
    {
        try {
            $data = [];

            // Get company's active jobs count
            $result = $this->db->queryOne(
                "SELECT COUNT(*) as count FROM jobs WHERE company_id = ? AND status = 'active'",
                [$companyId]
            );
            $data['active_jobs'] = $result['count'] ?? 0;

            // Get total applications for company's jobs
            $result = $this->db->queryOne(
                "SELECT COUNT(a.id) as count 
                 FROM applications a 
                 JOIN jobs j ON a.job_id = j.id 
                 WHERE j.company_id = ?",
                [$companyId]
            );
            $data['total_applications'] = $result['count'] ?? 0;

            // Mock data for engagement metrics (these would come from actual tables in a real implementation)
            $data['stats'] = [
                'total_followers' => rand(10, 100),
                'profile_views' => rand(50, 200),
                'active_jobs' => $data['active_jobs'],
                'total_updates' => rand(0, 5)
            ];

            // Mock analytics data
            $data['analytics'] = [
                'profile_views_trend' => [
                    ['date' => '2024-01-01', 'views' => rand(10, 50)],
                    ['date' => '2024-01-02', 'views' => rand(15, 60)],
                    ['date' => '2024-01-03', 'views' => rand(20, 70)],
                    ['date' => '2024-01-04', 'views' => rand(25, 80)],
                    ['date' => '2024-01-05', 'views' => rand(30, 90)]
                ],
                'job_performance' => [
                    ['job_title' => 'Software Engineer', 'views' => rand(100, 500), 'applications' => rand(10, 50)],
                    ['job_title' => 'Data Analyst', 'views' => rand(80, 400), 'applications' => rand(8, 40)],
                    ['job_title' => 'Product Manager', 'views' => rand(60, 300), 'applications' => rand(5, 30)]
                ]
            ];

            // Mock recent updates
            $data['recent_updates'] = [
                [
                    'id' => 1,
                    'title' => 'We\'re hiring Data Analysts!',
                    'content' => 'Join our growing team of data experts.',
                    'created_at' => '2024-01-15',
                    'featured' => true,
                    'hiring' => true
                ],
                [
                    'id' => 2,
                    'title' => 'Meet our new team members',
                    'content' => 'Welcome to our latest additions!',
                    'created_at' => '2024-01-10',
                    'featured' => false,
                    'hiring' => false
                ]
            ];

            // Mock recent followers
            $data['recent_followers'] = [
                [
                    'id' => 1,
                    'name' => 'John Doe',
                    'title' => 'Software Engineer',
                    'followed_at' => '2024-01-15'
                ],
                [
                    'id' => 2,
                    'name' => 'Jane Smith',
                    'title' => 'Data Scientist',
                    'followed_at' => '2024-01-14'
                ]
            ];

            return $data;

        } catch (Exception $e) {
            // Return empty data structure if database fails
            return [
                'stats' => [
                    'total_followers' => 0,
                    'profile_views' => 0,
                    'active_jobs' => 0,
                    'total_updates' => 0
                ],
                'analytics' => [],
                'recent_updates' => [],
                'recent_followers' => []
            ];
        }
    }
}