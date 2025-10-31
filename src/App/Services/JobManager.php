<?php

namespace App\Services;

use App\Services\DatabaseService;
use App\Services\ConfigurationManager;
use App\Services\CommunicationManager;

/**
 * Centralized Job Manager
 * Handles all job-related functionality including job posting, management, and operations
 */
class JobManager
{
    private $db;
    private $config;
    private $communicationManager;
    
    public function __construct(DatabaseService $db, ConfigurationManager $config = null)
    {
        $this->db = $db;
        $this->config = $config ?? new ConfigurationManager($db);
        $this->communicationManager = new CommunicationManager($db, $this->config);
    }
    
    /**
     * Create a new job
     */
    public function createJob(array $jobData): array
    {
        try {
            // Validate required fields
            $requiredFields = ['title', 'description', 'company_id', 'location', 'job_type'];
            foreach ($requiredFields as $field) {
                if (empty($jobData[$field])) {
                    throw new \Exception("Field {$field} is required");
                }
            }
            
            // Prepare job data
            $jobData['status'] = 'active';
            $jobData['created_at'] = date('Y-m-d H:i:s');
            $jobData['updated_at'] = date('Y-m-d H:i:s');
            $jobData['featured'] = $jobData['featured'] ?? 0;
            
            // Insert job
            $sql = "INSERT INTO jobs (title, description, company_id, location, job_type, salary_min, salary_max, salary_currency, experience_level, category_id, requirements, benefits, featured, status, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $jobData['title'],
                $jobData['description'],
                $jobData['company_id'],
                $jobData['location'],
                $jobData['job_type'],
                $jobData['salary_min'] ?? null,
                $jobData['salary_max'] ?? null,
                $jobData['salary_currency'] ?? 'USD',
                $jobData['experience_level'] ?? null,
                $jobData['category_id'] ?? null,
                $jobData['requirements'] ?? null,
                $jobData['benefits'] ?? null,
                $jobData['featured'],
                $jobData['status'],
                $jobData['created_at'],
                $jobData['updated_at']
            ];
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                $jobId = $this->db->getLastInsertId();
                
                // Send job creation notification to company
                $company = $this->getCompanyById($jobData['company_id']);
                if ($company) {
                    $this->communicationManager->sendSystemNotification(
                        $company['user_id'],
                        'Job Posted',
                        "Your job '{$jobData['title']}' has been posted successfully.",
                        'success'
                    );
                }
                
                return [
                    'success' => true,
                    'job_id' => $jobId,
                    'message' => 'Job created successfully'
                ];
            } else {
                throw new \Exception("Failed to create job");
            }
            
        } catch (\Exception $e) {
            error_log("Create job error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update job
     */
    public function updateJob(int $jobId, array $jobData): array
    {
        try {
            // Get current job
            $currentJob = $this->getJobById($jobId);
            if (!$currentJob) {
                throw new \Exception("Job not found");
            }
            
            // Prepare update data
            $updateFields = [];
            $params = [];
            
            $allowedFields = ['title', 'description', 'location', 'job_type', 'salary_min', 'salary_max', 'salary_currency', 'experience_level', 'category_id', 'requirements', 'benefits', 'featured'];
            
            foreach ($allowedFields as $field) {
                if (isset($jobData[$field])) {
                    $updateFields[] = "{$field} = ?";
                    $params[] = $jobData[$field];
                }
            }
            
            if (empty($updateFields)) {
                throw new \Exception("No valid fields to update");
            }
            
            $updateFields[] = "updated_at = NOW()";
            $params[] = $jobId;
            
            $sql = "UPDATE jobs SET " . implode(', ', $updateFields) . " WHERE id = ?";
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                // Send job update notification
                $company = $this->getCompanyById($currentJob['company_id']);
                if ($company) {
                    $this->communicationManager->sendSystemNotification(
                        $company['user_id'],
                        'Job Updated',
                        "Your job '{$currentJob['title']}' has been updated.",
                        'info'
                    );
                }
                
                return [
                    'success' => true,
                    'message' => 'Job updated successfully'
                ];
            } else {
                throw new \Exception("Failed to update job");
            }
            
        } catch (\Exception $e) {
            error_log("Update job error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update job status
     */
    public function updateJobStatus(int $jobId, string $status): array
    {
        try {
            // Validate status
            $validStatuses = ['active', 'paused', 'closed', 'expired'];
            if (!in_array($status, $validStatuses)) {
                throw new \Exception("Invalid status. Must be one of: " . implode(', ', $validStatuses));
            }
            
            // Get current job
            $currentJob = $this->getJobById($jobId);
            if (!$currentJob) {
                throw new \Exception("Job not found");
            }
            
            // Update status
            $sql = "UPDATE jobs SET status = ?, updated_at = NOW() WHERE id = ?";
            $success = $this->db->execute($sql, [$status, $jobId]);
            
            if ($success) {
                // Send status update notification
                $company = $this->getCompanyById($currentJob['company_id']);
                if ($company) {
                    $this->communicationManager->sendSystemNotification(
                        $company['user_id'],
                        'Job Status Updated',
                        "Your job '{$currentJob['title']}' status has been updated to {$status}.",
                        'info'
                    );
                }
                
                return [
                    'success' => true,
                    'message' => 'Job status updated successfully'
                ];
            } else {
                throw new \Exception("Failed to update job status");
            }
            
        } catch (\Exception $e) {
            error_log("Update job status error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete job
     */
    public function deleteJob(int $jobId): array
    {
        try {
            // Get current job
            $currentJob = $this->getJobById($jobId);
            if (!$currentJob) {
                throw new \Exception("Job not found");
            }
            
            // Soft delete (set status to deleted)
            $sql = "UPDATE jobs SET status = 'deleted', updated_at = NOW() WHERE id = ?";
            $success = $this->db->execute($sql, [$jobId]);
            
            if ($success) {
                // Send deletion notification
                $company = $this->getCompanyById($currentJob['company_id']);
                if ($company) {
                    $this->communicationManager->sendSystemNotification(
                        $company['user_id'],
                        'Job Deleted',
                        "Your job '{$currentJob['title']}' has been deleted.",
                        'warning'
                    );
                }
                
                return [
                    'success' => true,
                    'message' => 'Job deleted successfully'
                ];
            } else {
                throw new \Exception("Failed to delete job");
            }
            
        } catch (\Exception $e) {
            error_log("Delete job error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get job by ID
     */
    public function getJobById(int $jobId): ?array
    {
        try {
            $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, cat.name as category_name 
                    FROM jobs j 
                    LEFT JOIN companies c ON j.company_id = c.id 
                    LEFT JOIN job_categories cat ON j.category_id = cat.id 
                    WHERE j.id = ? AND j.status != 'deleted'";
            
            $jobs = $this->db->query($sql, [$jobId]);
            return $jobs[0] ?? null;
            
        } catch (\Exception $e) {
            error_log("Get job by ID error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get jobs by company
     */
    public function getJobsByCompany(int $companyId, int $limit = 20, int $offset = 0): array
    {
        try {
            $sql = "SELECT j.*, c.name as company_name, cat.name as category_name 
                    FROM jobs j 
                    LEFT JOIN companies c ON j.company_id = c.id 
                    LEFT JOIN job_categories cat ON j.category_id = cat.id 
                    WHERE j.company_id = ? AND j.status != 'deleted' 
                    ORDER BY j.created_at DESC LIMIT ? OFFSET ?";
            
            return $this->db->query($sql, [$companyId, $limit, $offset]);
            
        } catch (\Exception $e) {
            error_log("Get jobs by company error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get jobs by category
     */
    public function getJobsByCategory(int $categoryId, int $limit = 20, int $offset = 0): array
    {
        try {
            $sql = "SELECT j.*, c.name as company_name, cat.name as category_name 
                    FROM jobs j 
                    LEFT JOIN companies c ON j.company_id = c.id 
                    LEFT JOIN job_categories cat ON j.category_id = cat.id 
                    WHERE j.category_id = ? AND j.status = 'active' 
                    ORDER BY j.featured DESC, j.created_at DESC LIMIT ? OFFSET ?";
            
            return $this->db->query($sql, [$categoryId, $limit, $offset]);
            
        } catch (\Exception $e) {
            error_log("Get jobs by category error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get featured jobs
     */
    public function getFeaturedJobs(int $limit = 10): array
    {
        try {
            $sql = "SELECT j.*, c.name as company_name, cat.name as category_name 
                    FROM jobs j 
                    LEFT JOIN companies c ON j.company_id = c.id 
                    LEFT JOIN job_categories cat ON j.category_id = cat.id 
                    WHERE j.featured = 1 AND j.status = 'active' 
                    ORDER BY j.created_at DESC LIMIT ?";
            
            return $this->db->query($sql, [$limit]);
            
        } catch (\Exception $e) {
            error_log("Get featured jobs error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get recent jobs
     */
    public function getRecentJobs(int $limit = 10): array
    {
        try {
            $sql = "SELECT j.*, c.name as company_name, cat.name as category_name 
                    FROM jobs j 
                    LEFT JOIN companies c ON j.company_id = c.id 
                    LEFT JOIN job_categories cat ON j.category_id = cat.id 
                    WHERE j.status = 'active' 
                    ORDER BY j.created_at DESC LIMIT ?";
            
            return $this->db->query($sql, [$limit]);
            
        } catch (\Exception $e) {
            error_log("Get recent jobs error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get all active jobs
     */
    public function getAllActiveJobs(int $limit = 20, int $offset = 0): array
    {
        try {
            $sql = "SELECT j.*, c.name as company_name, cat.name as category_name 
                    FROM jobs j 
                    LEFT JOIN companies c ON j.company_id = c.id 
                    LEFT JOIN job_categories cat ON j.category_id = cat.id 
                    WHERE j.status = 'active' 
                    ORDER BY j.featured DESC, j.created_at DESC LIMIT ? OFFSET ?";
            
            return $this->db->query($sql, [$limit, $offset]);
            
        } catch (\Exception $e) {
            error_log("Get all active jobs error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Search jobs
     */
    public function searchJobs(array $filters, int $limit = 20, int $offset = 0): array
    {
        try {
            $sql = "SELECT j.*, c.name as company_name, cat.name as category_name 
                    FROM jobs j 
                    LEFT JOIN companies c ON j.company_id = c.id 
                    LEFT JOIN job_categories cat ON j.category_id = cat.id 
                    WHERE j.status = 'active'";
            
            $params = [];
            
            // Keyword search
            if (!empty($filters['q'])) {
                $sql .= " AND (
                    j.title LIKE ? OR 
                    j.description LIKE ? OR
                    c.name LIKE ? OR
                    j.location LIKE ?
                )";
                $keywordPattern = "%{$filters['q']}%";
                $params = array_merge($params, [$keywordPattern, $keywordPattern, $keywordPattern, $keywordPattern]);
            }
            
            // Location filter
            if (!empty($filters['location'])) {
                $sql .= " AND j.location LIKE ?";
                $params[] = "%{$filters['location']}%";
            }
            
            // Job type filter
            if (!empty($filters['job_type'])) {
                $sql .= " AND j.job_type = ?";
                $params[] = $filters['job_type'];
            }
            
            // Category filter
            if (!empty($filters['category'])) {
                $sql .= " AND j.category_id = ?";
                $params[] = $filters['category'];
            }
            
            // Salary filter
            if (!empty($filters['salary_min'])) {
                $sql .= " AND j.salary_min >= ?";
                $params[] = $filters['salary_min'];
            }
            
            // Experience level filter
            if (!empty($filters['experience_level'])) {
                $sql .= " AND j.experience_level = ?";
                $params[] = $filters['experience_level'];
            }
            
            $sql .= " ORDER BY j.featured DESC, j.created_at DESC LIMIT ? OFFSET ?";
            $params = array_merge($params, [$limit, $offset]);
            
            return $this->db->query($sql, $params);
            
        } catch (\Exception $e) {
            error_log("Search jobs error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get job statistics
     */
    public function getJobStats(): array
    {
        try {
            $stats = [];
            
            // Total jobs
            $totalResult = $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE status != 'deleted'");
            $stats['total'] = $totalResult[0]['count'] ?? 0;
            
            // Active jobs
            $activeResult = $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE status = 'active'");
            $stats['active'] = $activeResult[0]['count'] ?? 0;
            
            // Paused jobs
            $pausedResult = $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE status = 'paused'");
            $stats['paused'] = $pausedResult[0]['count'] ?? 0;
            
            // Closed jobs
            $closedResult = $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE status = 'closed'");
            $stats['closed'] = $closedResult[0]['count'] ?? 0;
            
            // Featured jobs
            $featuredResult = $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE featured = 1 AND status = 'active'");
            $stats['featured'] = $featuredResult[0]['count'] ?? 0;
            
            // Jobs by type
            $typeResult = $this->db->query("SELECT job_type, COUNT(*) as count FROM jobs WHERE status = 'active' GROUP BY job_type");
            $stats['by_type'] = [];
            foreach ($typeResult as $row) {
                $stats['by_type'][$row['job_type']] = $row['count'];
            }
            
            // Jobs by category
            $categoryResult = $this->db->query("SELECT cat.name, COUNT(*) as count FROM jobs j LEFT JOIN job_categories cat ON j.category_id = cat.id WHERE j.status = 'active' GROUP BY cat.name");
            $stats['by_category'] = [];
            foreach ($categoryResult as $row) {
                $stats['by_category'][$row['name']] = $row['count'];
            }
            
            // New jobs this month
            $monthResult = $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE status = 'active' AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)");
            $stats['new_this_month'] = $monthResult[0]['count'] ?? 0;
            
            return $stats;
            
        } catch (\Exception $e) {
            error_log("Get job stats error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get job types
     */
    public function getJobTypes(): array
    {
        return [
            'full_time' => 'Full Time',
            'part_time' => 'Part Time',
            'contract' => 'Contract',
            'freelance' => 'Freelance',
            'internship' => 'Internship',
            'remote' => 'Remote',
            'hybrid' => 'Hybrid'
        ];
    }
    
    /**
     * Get experience levels
     */
    public function getExperienceLevels(): array
    {
        return [
            'entry' => 'Entry Level',
            'mid' => 'Mid Level',
            'senior' => 'Senior Level',
            'executive' => 'Executive Level'
        ];
    }
    
    /**
     * Get company by ID
     */
    private function getCompanyById(int $companyId): ?array
    {
        try {
            $sql = "SELECT * FROM companies WHERE id = ?";
            $companies = $this->db->query($sql, [$companyId]);
            return $companies[0] ?? null;
            
        } catch (\Exception $e) {
            error_log("Get company by ID error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get job categories
     */
    public function getJobCategories(): array
    {
        try {
            $sql = "SELECT * FROM job_categories ORDER BY name";
            return $this->db->query($sql);
            
        } catch (\Exception $e) {
            error_log("Get job categories error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get job by slug
     */
    public function getJobBySlug(string $slug): ?array
    {
        try {
            $sql = "SELECT j.*, c.name as company_name, c.logo as company_logo, cat.name as category_name 
                    FROM jobs j 
                    LEFT JOIN companies c ON j.company_id = c.id 
                    LEFT JOIN job_categories cat ON j.category_id = cat.id 
                    WHERE j.slug = ? AND j.status = 'active'";
            
            $jobs = $this->db->query($sql, [$slug]);
            return $jobs[0] ?? null;
            
        } catch (\Exception $e) {
            error_log("Get job by slug error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Generate job slug
     */
    public function generateJobSlug(string $title, int $companyId): string
    {
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        
        // Add company ID to make it unique
        $slug .= '-' . $companyId;
        
        return $slug;
    }
    
    /**
     * Get related jobs
     */
    public function getRelatedJobs(int $jobId, int $limit = 5): array
    {
        try {
            $sql = "SELECT j.*, c.name as company_name, cat.name as category_name 
                    FROM jobs j 
                    LEFT JOIN companies c ON j.company_id = c.id 
                    LEFT JOIN job_categories cat ON j.category_id = cat.id 
                    WHERE j.id != ? AND j.status = 'active' AND (
                        j.category_id = (SELECT category_id FROM jobs WHERE id = ?) OR
                        j.company_id = (SELECT company_id FROM jobs WHERE id = ?) OR
                        j.location = (SELECT location FROM jobs WHERE id = ?)
                    ) 
                    ORDER BY j.featured DESC, j.created_at DESC LIMIT ?";
            
            return $this->db->query($sql, [$jobId, $jobId, $jobId, $jobId, $limit]);
            
        } catch (\Exception $e) {
            error_log("Get related jobs error: " . $e->getMessage());
            return [];
        }
    }
}
