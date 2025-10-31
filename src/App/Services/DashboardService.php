<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Dashboard Service
 * 
 * Provides dynamic data for all dashboard types (admin, employer, job seeker)
 */
class DashboardService
{
    private DatabaseService $db;

    public function __construct(DatabaseService $db)
    {
        $this->db = $db;
    }

    /**
     * Get admin dashboard statistics
     */
    public function getAdminStats(int $userId = 1): array
    {
        try {
            $stats = [];

            // Get admin user information
            $user = $this->db->queryOne("SELECT first_name, last_name FROM users WHERE id = ?", [$userId]);
            $stats['user_name'] = $user ? ($user['first_name'] . ' ' . $user['last_name']) : 'Admin';

            // Total Users
            $result = $this->db->queryOne("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
            $stats['total_users'] = $result['count'] ?? 0;

            // Total Jobs
            $result = $this->db->queryOne("SELECT COUNT(*) as count FROM jobs WHERE status = 'active'");
            $stats['total_jobs'] = $result['count'] ?? 0;

            // Total Companies
            $result = $this->db->queryOne("SELECT COUNT(*) as count FROM companies");
            $stats['total_companies'] = $result['count'] ?? 0;

            // Total Applications
            $result = $this->db->queryOne("SELECT COUNT(*) as count FROM applications");
            $stats['total_applications'] = $result['count'] ?? 0;

            // Recent Activity
            $stats['recent_activity'] = $this->getRecentActivity();

            return $stats;
        } catch (Exception $e) {
            // Return default stats if database fails
            return [
                'user_name' => 'Admin',
                'total_users' => 0,
                'total_jobs' => 0,
                'total_companies' => 0,
                'total_applications' => 0,
                'recent_activity' => []
            ];
        }
    }

    /**
     * Get employer dashboard data
     */
    public function getEmployerDashboardData(int $companyId): array
    {
        try {
            $data = [];

            // Company's active jobs
            $data['active_jobs'] = $this->db->query(
                "SELECT COUNT(*) as count FROM jobs WHERE company_id = ? AND status = 'active'",
                [$companyId]
            )[0]['count'] ?? 0;

            // Total applications for company's jobs
            $result = $this->db->queryOne(
                "SELECT COUNT(a.id) as count 
                 FROM applications a 
                 JOIN jobs j ON a.job_id = j.id 
                 WHERE j.company_id = ?",
                [$companyId]
            );
            $data['total_applications'] = $result['count'] ?? 0;

            // New applications (last 7 days)
            $result = $this->db->queryOne(
                "SELECT COUNT(a.id) as count 
                 FROM applications a 
                 JOIN jobs j ON a.job_id = j.id 
                 WHERE j.company_id = ? AND a.applied_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)",
                [$companyId]
            );
            $data['new_applications'] = $result['count'] ?? 0;

            // Company profile views (mock for now)
            $data['company_views'] = rand(500, 2000);

            // Company Engagement Data
            $data['company_followers'] = rand(10, 100); // Mock data for now
            $data['recent_updates'] = rand(0, 5); // Mock data for now
            $data['company_profile_views'] = rand(50, 200); // Mock data for now

            // Get company name, slug, and ID
            $company = $this->db->queryOne("SELECT name, slug, id FROM companies WHERE id = ?", [$companyId]);
            $data['company_name'] = $company['name'] ?? 'Jobkash Employer';
            $data['company_slug'] = $company['slug'] ?? 'your-company';
            $data['company_id'] = $company['id'] ?? $companyId;
            
            // Get user information (assuming company_id 1 has user_id 1 for demo)
            $user = $this->db->queryOne("SELECT first_name, last_name FROM users WHERE id = 1");
            $data['user_name'] = $user ? ($user['first_name'] . ' ' . $user['last_name']) : 'Employer';

            // Profile completion percentage (mock for now)
            $data['profile_completion'] = rand(60, 95);

            // Recent applications
            $data['recent_applications'] = $this->getEmployerRecentApplications($companyId);

            // Company's jobs
            $data['jobs'] = $this->getEmployerJobs($companyId);

            return $data;
        } catch (Exception $e) {
            return $this->getDefaultEmployerData();
        }
    }

    /**
     * Get job seeker dashboard data
     */
    public function getJobSeekerDashboardData(int $userId): array
    {
        try {
            $data = [];

            // User's applications
            $result = $this->db->queryOne(
                "SELECT COUNT(*) as count FROM applications WHERE user_id = ?",
                [$userId]
            );
            $data['applications_sent'] = $result['count'] ?? 0;

            // Saved jobs
            $result = $this->db->queryOne(
                "SELECT COUNT(*) as count FROM saved_jobs WHERE user_id = ?",
                [$userId]
            );
            $data['saved_jobs'] = $result['count'] ?? 0;

            // Job alerts
            $result = $this->db->queryOne(
                "SELECT COUNT(*) as count FROM job_alerts WHERE user_id = ? AND is_active = 1",
                [$userId]
            );
            $data['job_alerts'] = $result['count'] ?? 0;

            // Profile views (mock for now)
            $data['profile_views'] = rand(10, 100);

            // Recent applications
            $data['recent_applications'] = $this->getJobSeekerRecentApplications($userId);

            // Recommended jobs
            $data['recommended_jobs'] = $this->getRecommendedJobs($userId);

            // Get user name
            $user = $this->db->queryOne("SELECT first_name, last_name FROM users WHERE id = ?", [$userId]);
            $data['user_name'] = $user ? ($user['first_name'] . ' ' . $user['last_name']) : 'Job Seeker';

            return $data;
        } catch (Exception $e) {
            return $this->getDefaultJobSeekerData();
        }
    }

    /**
     * Get recent activity for admin dashboard
     */
    private function getRecentActivity(): array
    {
        try {
            $activities = [];

            // Recent company registrations
            $companies = $this->db->query(
                "SELECT name, created_at FROM companies 
                 ORDER BY created_at DESC LIMIT 3"
            );

            foreach ($companies as $company) {
                $activities[] = [
                    'type' => 'company_registration',
                    'message' => "New company \"{$company['name']}\" registered",
                    'time' => $this->getTimeAgo($company['created_at'])
                ];
            }

            // Recent job postings
            $jobs = $this->db->query(
                "SELECT j.title, c.name as company_name, j.created_at 
                 FROM jobs j 
                 JOIN companies c ON j.company_id = c.id 
                 WHERE j.status = 'active' 
                 ORDER BY j.created_at DESC LIMIT 3"
            );

            foreach ($jobs as $job) {
                $activities[] = [
                    'type' => 'job_posting',
                    'message' => "New job \"{$job['title']}\" posted by {$job['company_name']}",
                    'time' => $this->getTimeAgo($job['created_at'])
                ];
            }

            return $activities;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get recent applications for employer
     */
    private function getEmployerRecentApplications(int $companyId): array
    {
        try {
            return $this->db->query(
                "SELECT a.id, a.status, a.applied_at, a.cover_letter,
                        u.first_name, u.last_name, u.email,
                        j.title as job_title
                 FROM applications a
                 JOIN users u ON a.user_id = u.id
                 JOIN jobs j ON a.job_id = j.id
                 WHERE j.company_id = ?
                 ORDER BY a.applied_at DESC
                 LIMIT 10",
                [$companyId]
            );
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get employer's jobs
     */
    private function getEmployerJobs(int $companyId): array
    {
        try {
            return $this->db->query(
                "SELECT j.id, j.title, j.status, j.featured, j.created_at, j.location, j.job_type, 
                        j.salary_min, j.salary_max, j.salary_currency, j.salary_period,
                        COUNT(a.id) as applications_count
                 FROM jobs j
                 LEFT JOIN applications a ON j.id = a.job_id
                 WHERE j.company_id = ?
                 GROUP BY j.id
                 ORDER BY j.created_at DESC",
                [$companyId]
            );
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get job seeker's recent applications
     */
    public function getJobSeekerRecentApplications(int $userId): array
    {
        try {
            return $this->db->query(
                "SELECT a.id, a.status, a.applied_at,
                        j.title as job_title, j.location,
                        c.name as company_name
                 FROM applications a
                 JOIN jobs j ON a.job_id = j.id
                 JOIN companies c ON j.company_id = c.id
                 WHERE a.user_id = ?
                 ORDER BY a.applied_at DESC
                 LIMIT 5",
                [$userId]
            );
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get recommended jobs for job seeker
     */
    private function getRecommendedJobs(int $userId): array
    {
        try {
            // Simple recommendation based on recent job views and categories
            return $this->db->query(
                "SELECT j.id, j.title, j.location, j.job_type, 
                        j.salary_min, j.salary_max, j.salary_currency, j.salary_period,
                        c.name as company_name
                 FROM jobs j
                 JOIN companies c ON j.company_id = c.id
                 WHERE j.status = 'active'
                 ORDER BY j.created_at DESC
                 LIMIT 5"
            );
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get all applications for employer
     */
    public function getAllApplications(int $companyId): array
    {
        try {
            return $this->db->query(
                "SELECT a.id, a.status, a.applied_at, a.cover_letter,
                        u.first_name, u.last_name, u.email,
                        j.title as job_title
                 FROM applications a
                 JOIN users u ON a.user_id = u.id
                 JOIN jobs j ON a.job_id = j.id
                 WHERE j.company_id = ?
                 ORDER BY a.applied_at DESC",
                [$companyId]
            );
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get time ago string
     */
    private function getTimeAgo(string $datetime): string
    {
        $time = time() - strtotime($datetime);
        
        if ($time < 60) return 'just now';
        if ($time < 3600) return floor($time/60) . ' minutes ago';
        if ($time < 86400) return floor($time/3600) . ' hours ago';
        if ($time < 2592000) return floor($time/86400) . ' days ago';
        
        return date('M j, Y', strtotime($datetime));
    }

    /**
     * Default employer data when database fails
     */
    private function getDefaultEmployerData(): array
    {
        return [
            'active_jobs' => 0,
            'total_applications' => 0,
            'new_applications' => 0,
            'company_views' => 0,
            'company_name' => 'Jobkash Employer',
            'user_name' => 'Employer',
            'recent_applications' => [],
            'jobs' => []
        ];
    }

    /**
     * Default job seeker data when database fails
     */
    private function getDefaultJobSeekerData(): array
    {
        return [
            'applications_sent' => 0,
            'saved_jobs' => 0,
            'job_alerts' => 0,
            'profile_views' => 0,
            'recent_applications' => [],
            'recommended_jobs' => [],
            'user_name' => 'Job Seeker'
        ];
    }
}
