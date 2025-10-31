<?php

namespace App\Services;

use App\Services\DatabaseService;

class AdminService
{
    private $db;
    
    public function __construct(DatabaseService $db)
    {
        $this->db = $db;
    }
    
    /**
     * Get dashboard statistics
     */
    public function getDashboardStats(): array
    {
        $stats = [];
        
        try {
            // Total users
            $stats['total_users'] = $this->db->queryOne("SELECT COUNT(*) as count FROM users")['count'] ?? 0;
            
            // Total jobs
            $stats['total_jobs'] = $this->db->queryOne("SELECT COUNT(*) as count FROM jobs")['count'] ?? 0;
            
            // Active jobs
            $stats['active_jobs'] = $this->db->queryOne("SELECT COUNT(*) as count FROM jobs WHERE status = 'active'")['count'] ?? 0;
            
            // Total companies
            $stats['total_companies'] = $this->db->queryOne("SELECT COUNT(*) as count FROM companies")['count'] ?? 0;
            
            // Total applications
            $stats['total_applications'] = $this->db->queryOne("SELECT COUNT(*) as count FROM applications")['count'] ?? 0;
            
            // Pending job moderation
            $stats['pending_moderation'] = $this->db->queryOne("SELECT COUNT(*) as count FROM job_moderation_queue WHERE status = 'pending'")['count'] ?? 0;
            
            // Pending user reports
            $stats['pending_reports'] = $this->db->queryOne("SELECT COUNT(*) as count FROM user_reports WHERE status = 'pending'")['count'] ?? 0;
            
            // Recent activity (last 24 hours)
            $stats['recent_activity'] = $this->db->queryOne("
                SELECT COUNT(*) as count 
                FROM admin_activity_logs 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ")['count'] ?? 0;
            
            // New users today
            $stats['new_users_today'] = $this->db->queryOne("
                SELECT COUNT(*) as count 
                FROM users 
                WHERE DATE(created_at) = CURDATE()
            ")['count'] ?? 0;
            
            // New jobs today
            $stats['new_jobs_today'] = $this->db->queryOne("
                SELECT COUNT(*) as count 
                FROM jobs 
                WHERE DATE(created_at) = CURDATE()
            ")['count'] ?? 0;
            
        } catch (\Exception $e) {
            error_log("Admin dashboard stats error: " . $e->getMessage());
        }
        
        return $stats;
    }
    
    /**
     * Get recent activity logs
     */
    public function getRecentActivity(int $limit = 20): array
    {
        try {
            return $this->db->query("
                SELECT 
                    aal.*,
                    au.username,
                    au.first_name,
                    au.last_name
                FROM admin_activity_logs aal
                LEFT JOIN admin_users au ON aal.admin_id = au.id
                ORDER BY aal.created_at DESC
                LIMIT ?
            ", [$limit]);
        } catch (\Exception $e) {
            error_log("Recent activity error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get system health metrics
     */
    public function getSystemHealth(): array
    {
        $health = [
            'database' => 'healthy',
            'disk_space' => 'healthy',
            'memory_usage' => 'healthy',
            'api_response_time' => 'healthy'
        ];
        
        try {
            // Check database connection
            $this->db->queryOne("SELECT 1");
            
            // Check disk space (simplified)
            $freeSpace = disk_free_space('.');
            $totalSpace = disk_total_space('.');
            $usedPercent = (($totalSpace - $freeSpace) / $totalSpace) * 100;
            
            if ($usedPercent > 90) {
                $health['disk_space'] = 'critical';
            } elseif ($usedPercent > 80) {
                $health['disk_space'] = 'warning';
            }
            
            // Check memory usage
            $memoryUsage = memory_get_usage(true);
            $memoryLimit = ini_get('memory_limit');
            $memoryLimitBytes = $this->parseMemoryLimit($memoryLimit);
            
            if ($memoryUsage / $memoryLimitBytes > 0.9) {
                $health['memory_usage'] = 'critical';
            } elseif ($memoryUsage / $memoryLimitBytes > 0.8) {
                $health['memory_usage'] = 'warning';
            }
            
        } catch (\Exception $e) {
            $health['database'] = 'error';
            error_log("System health check error: " . $e->getMessage());
        }
        
        return $health;
    }
    
    /**
     * Get user statistics by role
     */
    public function getUserStatsByRole(): array
    {
        try {
            return $this->db->query("
                SELECT 
                    role,
                    COUNT(*) as count,
                    COUNT(CASE WHEN status = 'active' THEN 1 END) as active_count
                FROM users 
                GROUP BY role
                ORDER BY count DESC
            ");
        } catch (\Exception $e) {
            error_log("User stats by role error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get job statistics by status
     */
    public function getJobStatsByStatus(): array
    {
        try {
            return $this->db->query("
                SELECT 
                    status,
                    COUNT(*) as count
                FROM jobs 
                GROUP BY status
                ORDER BY count DESC
            ");
        } catch (\Exception $e) {
            error_log("Job stats by status error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get job statistics by category
     */
    public function getJobStatsByCategory(): array
    {
        try {
            return $this->db->query("
                SELECT 
                    jc.name as category_name,
                    COUNT(j.id) as job_count
                FROM job_categories jc
                LEFT JOIN jobs j ON jc.id = j.category_id
                GROUP BY jc.id, jc.name
                ORDER BY job_count DESC
            ");
        } catch (\Exception $e) {
            error_log("Job stats by category error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get monthly statistics
     */
    public function getMonthlyStats(int $months = 12): array
    {
        try {
            return $this->db->query("
                SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    COUNT(*) as count
                FROM (
                    SELECT created_at FROM users
                    UNION ALL
                    SELECT created_at FROM jobs
                ) as combined
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month DESC
            ", [$months]);
        } catch (\Exception $e) {
            error_log("Monthly stats error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get pending moderation items
     */
    public function getPendingModeration(): array
    {
        try {
            return $this->db->query("
                SELECT 
                    jmq.*,
                    j.title as job_title,
                    j.description as job_description,
                    c.name as company_name,
                    u.first_name as employer_name,
                    u.last_name as employer_last_name
                FROM job_moderation_queue jmq
                LEFT JOIN jobs j ON jmq.job_id = j.id
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN users u ON j.created_by = u.id
                WHERE jmq.status = 'pending'
                ORDER BY jmq.created_at ASC
            ");
        } catch (\Exception $e) {
            error_log("Pending moderation error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get pending user reports
     */
    public function getPendingReports(): array
    {
        try {
            return $this->db->query("
                SELECT 
                    ur.*,
                    reporter.first_name as reporter_first_name,
                    reporter.last_name as reporter_last_name,
                    reported.first_name as reported_first_name,
                    reported.last_name as reported_last_name,
                    j.title as job_title
                FROM user_reports ur
                LEFT JOIN users reporter ON ur.reporter_id = reporter.id
                LEFT JOIN users reported ON ur.reported_user_id = reported.id
                LEFT JOIN jobs j ON ur.reported_job_id = j.id
                WHERE ur.status = 'pending'
                ORDER BY ur.created_at ASC
            ");
        } catch (\Exception $e) {
            error_log("Pending reports error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Log admin activity
     */
    public function logActivity(int $adminId, string $action, string $tableName = null, int $recordId = null, array $oldValues = null, array $newValues = null): bool
    {
        try {
            return $this->db->execute("
                INSERT INTO admin_activity_logs 
                (admin_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $adminId,
                $action,
                $tableName,
                $recordId,
                $oldValues ? json_encode($oldValues) : null,
                $newValues ? json_encode($newValues) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        } catch (\Exception $e) {
            error_log("Activity logging error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get system settings
     */
    public function getSystemSettings(): array
    {
        try {
            $settings = $this->db->query("SELECT * FROM system_settings ORDER BY setting_key");
            $result = [];
            
            foreach ($settings as $setting) {
                $value = $setting['setting_value'];
                
                // Convert value based on type
                switch ($setting['setting_type']) {
                    case 'integer':
                        $value = (int) $value;
                        break;
                    case 'boolean':
                        $value = (bool) $value;
                        break;
                    case 'json':
                        $value = json_decode($value, true);
                        break;
                }
                
                $result[$setting['setting_key']] = $value;
            }
            
            return $result;
        } catch (\Exception $e) {
            error_log("System settings error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Update system setting
     */
    public function updateSystemSetting(string $key, $value, string $type = 'string'): bool
    {
        try {
            // Convert value based on type
            switch ($type) {
                case 'json':
                    $value = json_encode($value);
                    break;
                case 'boolean':
                    $value = $value ? '1' : '0';
                    break;
                default:
                    $value = (string) $value;
            }
            
            return $this->db->execute("
                INSERT INTO system_settings (setting_key, setting_value, setting_type)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                setting_type = VALUES(setting_type),
                updated_at = CURRENT_TIMESTAMP
            ", [$key, $value, $type]);
        } catch (\Exception $e) {
            error_log("Update system setting error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get total users count
     */
    public function getTotalUsers(): int
    {
        try {
            $result = $this->db->queryOne("SELECT COUNT(*) as count FROM users");
            return (int) ($result['count'] ?? 0);
        } catch (\Exception $e) {
            error_log("Total users error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get total companies count
     */
    public function getTotalCompanies(): int
    {
        try {
            $result = $this->db->queryOne("SELECT COUNT(*) as count FROM companies");
            return (int) ($result['count'] ?? 0);
        } catch (\Exception $e) {
            error_log("Total companies error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get total jobs count
     */
    public function getTotalJobs(): int
    {
        try {
            $result = $this->db->queryOne("SELECT COUNT(*) as count FROM jobs");
            return (int) ($result['count'] ?? 0);
        } catch (\Exception $e) {
            error_log("Total jobs error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Parse memory limit string to bytes
     */
    private function parseMemoryLimit(string $memoryLimit): int
    {
        $memoryLimit = trim($memoryLimit);
        $last = strtolower($memoryLimit[strlen($memoryLimit) - 1]);
        $memoryLimit = (int) $memoryLimit;
        
        switch ($last) {
            case 'g':
                $memoryLimit *= 1024;
            case 'm':
                $memoryLimit *= 1024;
            case 'k':
                $memoryLimit *= 1024;
        }
        
        return $memoryLimit;
    }
}
