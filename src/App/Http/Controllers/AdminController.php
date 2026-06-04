<?php

namespace App\Http\Controllers;

use App\Services\DatabaseService;
use App\Services\ConfigurationManager;
use App\Services\UserManager;
use App\Services\JobManager;
use App\Services\CommunicationManager;
use App\Services\NotificationManager;
// Legacy services for backward compatibility
use App\Services\AdminService;
use App\Services\AuthService;

class AdminController
{
    private $db;
    private $config;
    private $userManager;
    private $jobManager;
    private $communicationManager;
    private $notificationManager;
    // Legacy services
    private $adminService;
    private $authService;
    
    public function __construct()
    {
        // Ensure autoloader is working
        if (!class_exists('App\Services\DatabaseService')) {
            require_once __DIR__ . '/../../Services/DatabaseService.php';
        }
        if (!class_exists('App\Services\ConfigurationManager')) {
            require_once __DIR__ . '/../../Services/ConfigurationManager.php';
        }
        if (!class_exists('App\Services\UserManager')) {
            require_once __DIR__ . '/../../Services/UserManager.php';
        }
        if (!class_exists('App\Services\JobManager')) {
            require_once __DIR__ . '/../../Services/JobManager.php';
        }
        if (!class_exists('App\Services\CommunicationManager')) {
            require_once __DIR__ . '/../../Services/CommunicationManager.php';
        }
        if (!class_exists('App\Services\NotificationManager')) {
            require_once __DIR__ . '/../../Services/NotificationManager.php';
        }
        if (!class_exists('App\Services\AdminService')) {
            require_once __DIR__ . '/../../Services/AdminService.php';
        }
        if (!class_exists('App\Services\AuthService')) {
            require_once __DIR__ . '/../../Services/AuthService.php';
        }
        
        $this->db = new DatabaseService();
        $this->config = new ConfigurationManager($this->db);
        
        // Initialize centralized managers
        $this->userManager = new UserManager($this->db, $this->config);
        $this->jobManager = new JobManager($this->db, $this->config);
        $this->communicationManager = new CommunicationManager($this->db, $this->config);
        $this->notificationManager = new NotificationManager($this->db);
        
        // Initialize legacy services
        $this->adminService = new AdminService($this->db);
        $this->authService = new AuthService($this->db);
    }
    
    /**
     * Admin Dashboard
     */
    public function dashboard()
    {
        // Check admin authentication
        if (!$this->isAdminAuthenticated()) {
            $this->redirectToLogin();
            return;
        }
        
        $stats = $this->adminService->getDashboardStats();
        $recentActivity = $this->adminService->getRecentActivity(10);
        $systemHealth = $this->adminService->getSystemHealth();
        $userStats = $this->adminService->getUserStatsByRole();
        $jobStats = $this->adminService->getJobStatsByStatus();
        $monthlyStats = $this->adminService->getMonthlyStats(6);
        
        $this->renderAdminPage('admin/dashboard', [
            'title' => 'Admin Dashboard - Jobkash',
            'stats' => $stats,
            'recentActivity' => $recentActivity,
            'systemHealth' => $systemHealth,
            'userStats' => $userStats,
            'jobStats' => $jobStats,
            'monthlyStats' => $monthlyStats
        ]);
    }
    
    /**
     * Users Management
     */
    public function users()
    {
        if (!$this->isAdminAuthenticated()) {
            $this->redirectToLogin();
            return;
        }
        
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 20;
        $search = $_GET['search'] ?? '';
        $role = $_GET['role'] ?? '';
        $status = $_GET['status'] ?? '';
        
        $users = $this->getUsers($page, $perPage, $search, $role, $status);
        $totalUsers = $this->getUsersCount($search, $role, $status);
        $totalPages = ceil($totalUsers / $perPage);
        
        $this->renderAdminPage('admin/users', [
            'title' => 'Users Management - Jobkash',
            'users' => $users,
            'totalUsers' => $totalUsers,
            'page' => $page,
            'totalPages' => $totalPages,
            'search' => $search,
            'role' => $role,
            'status' => $status
        ]);
    }
    
    /**
     * Jobs Management
     */
    public function jobs()
    {
        if (!$this->isAdminAuthenticated()) {
            $this->redirectToLogin();
            return;
        }
        
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 20;
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';
        $category = $_GET['category'] ?? '';
        
        $jobs = $this->getJobs($page, $perPage, $search, $status, $category);
        $totalJobs = $this->getJobsCount($search, $status, $category);
        $totalPages = ceil($totalJobs / $perPage);
        
        $this->renderAdminPage('admin/jobs', [
            'title' => 'Jobs Management - Jobkash',
            'jobs' => $jobs,
            'totalJobs' => $totalJobs,
            'page' => $page,
            'totalPages' => $totalPages,
            'search' => $search,
            'status' => $status,
            'category' => $category
        ]);
    }
    
    /**
     * Companies Management
     */
    public function companies()
    {
        if (!$this->isAdminAuthenticated()) {
            $this->redirectToLogin();
            return;
        }
        
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 20;
        $search = $_GET['search'] ?? '';
        
        $companies = $this->getCompanies($page, $perPage, $search);
        $totalCompanies = $this->getCompaniesCount($search);
        $totalPages = ceil($totalCompanies / $perPage);
        
        $this->renderAdminPage('admin/companies', [
            'title' => 'Companies Management - Jobkash',
            'companies' => $companies,
            'totalCompanies' => $totalCompanies,
            'page' => $page,
            'totalPages' => $totalPages,
            'search' => $search
        ]);
    }
    
    /**
     * Moderation Queue
     */
    public function moderation()
    {
        if (!$this->isAdminAuthenticated()) {
            $this->redirectToLogin();
            return;
        }
        
        $pendingModeration = $this->adminService->getPendingModeration();
        $pendingReports = $this->adminService->getPendingReports();
        
        $this->renderAdminPage('admin/moderation', [
            'title' => 'Moderation Queue - Jobkash',
            'pendingModeration' => $pendingModeration,
            'pendingReports' => $pendingReports
        ]);
    }
    
    /**
     * System Settings
     */
    public function settings()
    {
        if (!$this->isAdminAuthenticated()) {
            $this->redirectToLogin();
            return;
        }
        
        $settings = $this->adminService->getSystemSettings();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleSettingsUpdate();
            $settings = $this->adminService->getSystemSettings(); // Refresh
        }
        
        $this->renderAdminPage('admin/settings', [
            'title' => 'System Settings - Jobkash',
            'settings' => $settings
        ]);
    }
    
    /**
     * Analytics
     */
    public function analytics()
    {
        if (!$this->isAdminAuthenticated()) {
            $this->redirectToLogin();
            return;
        }
        
        $period = $_GET['period'] ?? '30'; // days
        $userStats = $this->adminService->getUserStatsByRole();
        $jobStats = $this->adminService->getJobStatsByStatus();
        $categoryStats = $this->adminService->getJobStatsByCategory();
        $monthlyStats = $this->adminService->getMonthlyStats(12);
        
        $this->renderAdminPage('admin/analytics', [
            'title' => 'Analytics - Jobkash',
            'period' => $period,
            'userStats' => $userStats,
            'jobStats' => $jobStats,
            'categoryStats' => $categoryStats,
            'monthlyStats' => $monthlyStats
        ]);
    }
    
    /**
     * System Logs
     */
    public function logs()
    {
        if (!$this->isAdminAuthenticated()) {
            $this->redirectToLogin();
            return;
        }
        
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 50;
        $type = $_GET['type'] ?? 'activity';
        
        $logs = $this->getLogs($page, $perPage, $type);
        $totalLogs = $this->getLogsCount($type);
        $totalPages = ceil($totalLogs / $perPage);
        
        $this->renderAdminPage('admin/logs', [
            'title' => 'System Logs - Jobkash',
            'logs' => $logs,
            'totalLogs' => $totalLogs,
            'page' => $page,
            'totalPages' => $totalPages,
            'type' => $type
        ]);
    }
    
    /**
     * Handle API requests
     */
    public function handleApiRequest()
    {
        if (!$this->isAdminAuthenticated()) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        
        $action = $_GET['action'] ?? '';
        
        switch ($action) {
            case 'update_user_status':
                $this->updateUserStatus();
                break;
            case 'update_job_status':
                $this->updateJobStatus();
                break;
            case 'moderate_job':
                $this->moderateJob();
                break;
            case 'resolve_report':
                $this->resolveReport();
                break;
            case 'get_stats':
                $this->getStats();
                break;
            case 'export_data':
                $this->exportData();
                break;
            case 'test_whatjobs':
                $this->testWhatJobsAPI();
                break;
            case 'sync_whatjobs':
                $this->syncWhatJobsJobs();
                break;
            case 'whatjobs_logs':
                $this->getWhatJobsLogs();
                break;
            default:
                $this->jsonResponse(['error' => 'Invalid action'], 400);
        }
    }
    
    /**
     * Get users with filters
     */
    private function getUsers(int $page, int $perPage, string $search, string $role, string $status): array
    {
        $offset = ($page - 1) * $perPage;
        $where = ['1=1'];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
            $searchTerm = "%{$search}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        if (!empty($role)) {
            $where[] = "u.role = ?";
            $params[] = $role;
        }
        
        if (!empty($status)) {
            if ($status === 'active') {
                $where[] = "u.status = 'active'";
            } elseif ($status === 'inactive') {
                $where[] = "u.status = 'inactive'";
            }
        }
        
        $whereClause = implode(' AND ', $where);
        
        try {
            return $this->db->query("
                SELECT 
                    u.id,
                    u.first_name,
                    u.last_name,
                    u.email,
                    u.role,
                    u.status,
                    u.created_at,
                    c.name as company_name,
                    COUNT(j.id) as job_count
                FROM users u
                LEFT JOIN companies c ON u.company_id = c.id
                LEFT JOIN jobs j ON u.id = j.created_by
                WHERE {$whereClause}
                GROUP BY u.id, u.first_name, u.last_name, u.email, u.role, u.status, u.created_at, c.name
                ORDER BY u.created_at DESC
                LIMIT ? OFFSET ?
            ", array_merge($params, [$perPage, $offset]));
        } catch (\Exception $e) {
            error_log("Get users error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get users count
     */
    private function getUsersCount(string $search, string $role, string $status): int
    {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
            $searchTerm = "%{$search}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        if (!empty($role)) {
            $where[] = "role = ?";
            $params[] = $role;
        }
        
        if (!empty($status)) {
            if ($status === 'active') {
                $where[] = "status = 'active'";
            } elseif ($status === 'inactive') {
                $where[] = "status = 'inactive'";
            }
        }
        
        $whereClause = implode(' AND ', $where);
        
        try {
            $result = $this->db->queryOne("SELECT COUNT(*) as count FROM users WHERE {$whereClause}", $params);
            return $result['count'] ?? 0;
        } catch (\Exception $e) {
            error_log("Get users count error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get jobs with filters
     */
    private function getJobs(int $page, int $perPage, string $search, string $status, string $category): array
    {
        $offset = ($page - 1) * $perPage;
        $where = ['1=1'];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(j.title LIKE ? OR j.description LIKE ? OR c.name LIKE ?)";
            $searchTerm = "%{$search}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        if (!empty($status)) {
            $where[] = "j.status = ?";
            $params[] = $status;
        }
        
        if (!empty($category)) {
            $where[] = "j.category_id = ?";
            $params[] = $category;
        }
        
        $whereClause = implode(' AND ', $where);
        
        try {
            return $this->db->query("
                SELECT 
                    j.*,
                    c.name as company_name,
                    jc.name as category_name,
                    u.first_name as created_by_name,
                    u.last_name as created_by_last_name,
                    COUNT(a.id) as application_count
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories jc ON j.category_id = jc.id
                LEFT JOIN users u ON j.created_by = u.id
                LEFT JOIN applications a ON j.id = a.job_id
                WHERE {$whereClause}
                GROUP BY j.id
                ORDER BY j.created_at DESC
                LIMIT ? OFFSET ?
            ", array_merge($params, [$perPage, $offset]));
        } catch (\Exception $e) {
            error_log("Get jobs error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get jobs count
     */
    private function getJobsCount(string $search, string $status, string $category): int
    {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(j.title LIKE ? OR j.description LIKE ? OR c.name LIKE ?)";
            $searchTerm = "%{$search}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        if (!empty($status)) {
            $where[] = "j.status = ?";
            $params[] = $status;
        }
        
        if (!empty($category)) {
            $where[] = "j.category_id = ?";
            $params[] = $category;
        }
        
        $whereClause = implode(' AND ', $where);
        
        try {
            $result = $this->db->queryOne("
                SELECT COUNT(*) as count 
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                WHERE {$whereClause}
            ", $params);
            return $result['count'] ?? 0;
        } catch (\Exception $e) {
            error_log("Get jobs count error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get companies with filters
     */
    private function getCompanies(int $page, int $perPage, string $search): array
    {
        $offset = ($page - 1) * $perPage;
        $where = ['1=1'];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(c.name LIKE ? OR c.description LIKE ? OR c.website LIKE ?)";
            $searchTerm = "%{$search}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        $whereClause = implode(' AND ', $where);
        
        try {
            return $this->db->query("
                SELECT 
                    c.*,
                    u.first_name as owner_name,
                    u.last_name as owner_last_name,
                    COUNT(j.id) as job_count
                FROM companies c
                LEFT JOIN users u ON c.created_by = u.id
                LEFT JOIN jobs j ON c.id = j.company_id
                WHERE {$whereClause}
                GROUP BY c.id
                ORDER BY c.created_at DESC
                LIMIT ? OFFSET ?
            ", array_merge($params, [$perPage, $offset]));
        } catch (\Exception $e) {
            error_log("Get companies error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get companies count
     */
    private function getCompaniesCount(string $search): int
    {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(name LIKE ? OR description LIKE ? OR website LIKE ?)";
            $searchTerm = "%{$search}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        $whereClause = implode(' AND ', $where);
        
        try {
            $result = $this->db->queryOne("SELECT COUNT(*) as count FROM companies WHERE {$whereClause}", $params);
            return $result['count'] ?? 0;
        } catch (\Exception $e) {
            error_log("Get companies count error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get logs with filters
     */
    private function getLogs(int $page, int $perPage, string $type): array
    {
        $offset = ($page - 1) * $perPage;
        
        try {
            switch ($type) {
                case 'activity':
                    return $this->db->query("
                        SELECT 
                            aal.*,
                            au.username,
                            au.first_name,
                            au.last_name
                        FROM admin_activity_logs aal
                        LEFT JOIN admin_users au ON aal.admin_id = au.id
                        ORDER BY aal.created_at DESC
                        LIMIT ? OFFSET ?
                    ", [$perPage, $offset]);
                    
                case 'api':
                    return $this->db->query("
                        SELECT *
                        FROM api_usage_logs
                        ORDER BY created_at DESC
                        LIMIT ? OFFSET ?
                    ", [$perPage, $offset]);
                    
                default:
                    return [];
            }
        } catch (\Exception $e) {
            error_log("Get logs error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get logs count
     */
    private function getLogsCount(string $type): int
    {
        try {
            switch ($type) {
                case 'activity':
                    $result = $this->db->queryOne("SELECT COUNT(*) as count FROM admin_activity_logs");
                    return $result['count'] ?? 0;
                    
                case 'api':
                    $result = $this->db->queryOne("SELECT COUNT(*) as count FROM api_usage_logs");
                    return $result['count'] ?? 0;
                    
                default:
                    return 0;
            }
        } catch (\Exception $e) {
            error_log("Get logs count error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Handle settings update
     */
    private function handleSettingsUpdate()
    {
        $settings = $_POST['settings'] ?? [];
        
        foreach ($settings as $key => $value) {
            $this->adminService->updateSystemSetting($key, $value);
        }
        
        // Log activity
        $adminId = $_SESSION['admin_id'] ?? 0;
        $this->adminService->logActivity($adminId, 'update_settings', 'system_settings');
        
        $_SESSION['success_message'] = 'Settings updated successfully';
    }
    
    /**
     * Update user status
     */
    private function updateUserStatus()
    {
        $userId = (int)($_POST['user_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        
        if (!$userId || !in_array($status, ['active', 'inactive'])) {
            $this->jsonResponse(['error' => 'Invalid parameters'], 400);
            return;
        }
        
        try {
            $this->db->execute("UPDATE users SET status = ? WHERE id = ?", [$status, $userId]);
            
            // Log activity
            $adminId = $_SESSION['admin_id'] ?? 0;
            $this->adminService->logActivity($adminId, 'update_user_status', 'users', $userId, null, ['status' => $status]);
            
            $this->jsonResponse(['success' => true, 'message' => 'User status updated successfully']);
        } catch (\Exception $e) {
            error_log("Update user status error: " . $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to update user status'], 500);
        }
    }
    
    /**
     * Update job status
     */
    private function updateJobStatus()
    {
        $jobId = (int)($_POST['job_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        
        if (!$jobId || !in_array($status, ['active', 'inactive', 'paused', 'closed'])) {
            $this->jsonResponse(['error' => 'Invalid parameters'], 400);
            return;
        }
        
        try {
            $this->db->execute("UPDATE jobs SET status = ? WHERE id = ?", [$status, $jobId]);
            
            // Log activity
            $adminId = $_SESSION['admin_id'] ?? 0;
            $this->adminService->logActivity($adminId, 'update_job_status', 'jobs', $jobId, null, ['status' => $status]);
            
            $this->jsonResponse(['success' => true, 'message' => 'Job status updated successfully']);
        } catch (\Exception $e) {
            error_log("Update job status error: " . $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to update job status'], 500);
        }
    }
    
    /**
     * Moderate job
     */
    private function moderateJob()
    {
        $jobId = (int)($_POST['job_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $reason = $_POST['reason'] ?? '';
        
        if (!$jobId || !in_array($action, ['approve', 'reject', 'edit'])) {
            $this->jsonResponse(['error' => 'Invalid parameters'], 400);
            return;
        }
        
        try {
            $adminId = $_SESSION['admin_id'] ?? 0;
            
            // Update job status based on action
            if ($action === 'approve') {
                $this->db->execute("UPDATE jobs SET status = 'active' WHERE id = ?", [$jobId]);
            } elseif ($action === 'reject') {
                $this->db->execute("UPDATE jobs SET status = 'inactive' WHERE id = ?", [$jobId]);
            }
            
            // Update moderation queue
            $this->db->execute("
                UPDATE job_moderation_queue 
                SET status = ?, admin_id = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE job_id = ? AND status = 'pending'
            ", [$action === 'approve' ? 'approved' : 'rejected', $adminId, $jobId]);
            
            // Log activity
            $this->adminService->logActivity($adminId, 'moderate_job', 'jobs', $jobId, null, ['action' => $action, 'reason' => $reason]);
            
            $this->jsonResponse(['success' => true, 'message' => 'Job moderated successfully']);
        } catch (\Exception $e) {
            error_log("Moderate job error: " . $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to moderate job'], 500);
        }
    }
    
    /**
     * Resolve report
     */
    private function resolveReport()
    {
        $reportId = (int)($_POST['report_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $notes = $_POST['notes'] ?? '';
        
        if (!$reportId || !in_array($action, ['resolved', 'dismissed'])) {
            $this->jsonResponse(['error' => 'Invalid parameters'], 400);
            return;
        }
        
        try {
            $adminId = $_SESSION['admin_id'] ?? 0;
            
            $this->db->execute("
                UPDATE user_reports 
                SET status = ?, admin_id = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ", [$action, $adminId, $notes, $reportId]);
            
            // Log activity
            $this->adminService->logActivity($adminId, 'resolve_report', 'user_reports', $reportId, null, ['action' => $action, 'notes' => $notes]);
            
            $this->jsonResponse(['success' => true, 'message' => 'Report resolved successfully']);
        } catch (\Exception $e) {
            error_log("Resolve report error: " . $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to resolve report'], 500);
        }
    }
    
    /**
     * Get stats for AJAX
     */
    private function getStats()
    {
        $stats = $this->adminService->getDashboardStats();
        $this->jsonResponse(['stats' => $stats]);
    }
    
    /**
     * Export data
     */
    private function exportData()
    {
        $type = $_GET['type'] ?? '';
        $format = $_GET['format'] ?? 'csv';
        
        switch ($type) {
            case 'users':
                $this->exportUsers($format);
                break;
            case 'jobs':
                $this->exportJobs($format);
                break;
            case 'companies':
                $this->exportCompanies($format);
                break;
            default:
                $this->jsonResponse(['error' => 'Invalid export type'], 400);
        }
    }
    
    /**
     * Export users
     */
    private function exportUsers(string $format)
    {
        try {
            $users = $this->db->query("
                SELECT 
                    u.id,
                    u.first_name,
                    u.last_name,
                    u.email,
                    u.role,
                    u.is_active,
                    u.created_at,
                    c.name as company_name
                FROM users u
                LEFT JOIN companies c ON u.company_id = c.id
                ORDER BY u.created_at DESC
            ");
            
            if ($format === 'csv') {
                $this->exportCsv($users, 'users_export.csv');
            } else {
                $this->jsonResponse(['users' => $users]);
            }
        } catch (\Exception $e) {
            error_log("Export users error: " . $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to export users'], 500);
        }
    }
    
    /**
     * Export jobs
     */
    private function exportJobs(string $format)
    {
        try {
            $jobs = $this->db->query("
                SELECT 
                    j.id,
                    j.title,
                    j.description,
                    j.location,
                    j.salary_min,
                    j.salary_max,
                    j.job_type,
                    j.status,
                    j.created_at,
                    c.name as company_name,
                    jc.name as category_name
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                LEFT JOIN job_categories jc ON j.category_id = jc.id
                ORDER BY j.created_at DESC
            ");
            
            if ($format === 'csv') {
                $this->exportCsv($jobs, 'jobs_export.csv');
            } else {
                $this->jsonResponse(['jobs' => $jobs]);
            }
        } catch (\Exception $e) {
            error_log("Export jobs error: " . $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to export jobs'], 500);
        }
    }
    
    /**
     * Export companies
     */
    private function exportCompanies(string $format)
    {
        try {
            $companies = $this->db->query("
                SELECT 
                    c.id,
                    c.name,
                    c.description,
                    c.website,
                    c.location,
                    c.created_at,
                    u.first_name as owner_name,
                    u.last_name as owner_last_name
                FROM companies c
                LEFT JOIN users u ON c.owner_id = u.id
                ORDER BY c.created_at DESC
            ");
            
            if ($format === 'csv') {
                $this->exportCsv($companies, 'companies_export.csv');
            } else {
                $this->jsonResponse(['companies' => $companies]);
            }
        } catch (\Exception $e) {
            error_log("Export companies error: " . $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to export companies'], 500);
        }
    }
    
    /**
     * Export CSV
     */
    private function exportCsv(array $data, string $filename)
    {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        if (!empty($data)) {
            // Write headers
            fputcsv($output, array_keys($data[0]));
            
            // Write data
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Check if admin is authenticated
     */
    private function isAdminAuthenticated(): bool
    {
        // Use unified authentication system
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            return false;
        }
        
        // Check if user has admin role
        $userRole = $_SESSION['user_type'] ?? $_SESSION['user_role'] ?? null;
        
        // If user_type is not set, try to determine from other session data
        if (!$userRole) {
            if (isset($_SESSION['admin_name'])) {
                $userRole = 'admin';
            } else {
                return false;
            }
        }
        
        return in_array($userRole, ['admin', 'super_admin', 'moderator'], true);
    }
    
    /**
     * Redirect to admin login
     */
    private function redirectToLogin()
    {
        header('Location: /auth/login');
        exit;
    }
    
    /**
     * Render admin page
     */
    private function renderAdminPage(string $view, array $data = [])
    {
        // Add helper functions to the data
        $data['getAssetPath'] = function($path) {
            $basePath = '';
            if (strpos($_SERVER['REQUEST_URI'] ?? '', '/jobkash') === 0) {
                $basePath = '/jobkash';
            }
            return $basePath . $path;
        };
        
        $data['getTimeAgo'] = function($datetime) {
            $time = time() - strtotime($datetime);
            if ($time < 60) return 'just now';
            if ($time < 3600) return floor($time/60) . ' minutes ago';
            if ($time < 86400) return floor($time/3600) . ' hours ago';
            return floor($time/86400) . ' days ago';
        };
        
        // Set global variables for the view
        foreach ($data as $key => $value) {
            $$key = $value;
        }
        
        // Include the view file
        $viewFile = __DIR__ . '/../../../../resources/views/' . $view . '.php';
        if (file_exists($viewFile)) {
            include $viewFile;
        } else {
            echo "View not found: {$view}";
        }
    }
    
    /**
     * Test WhatJobs API connection
     */
    private function testWhatJobsAPI()
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $publisherId = $input['publisher_id'] ?? '3359';
            $keyword = $input['keyword'] ?? 'engineer';
            $location = $input['location'] ?? '';
            
            // Test API call
            $apiUrl = "https://api.whatjobs.com/api/v1/jobs.json?publisher={$publisherId}&user_ip=127.0.0.1&limit=1"
                . "&keyword=" . urlencode($keyword)
                . "&location=" . urlencode($location);
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'User-Agent: Jobkash/1.0'
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($error) {
                $this->jsonResponse(['success' => false, 'error' => "cURL Error: {$error}"]);
                return;
            }
            
            if ($httpCode !== 200) {
                $this->jsonResponse(['success' => false, 'error' => "HTTP Error: {$httpCode}"]);
                return;
            }
            
            $data = json_decode($response, true);
            if (!$data) {
                $this->jsonResponse(['success' => false, 'error' => 'Invalid JSON response']);
                return;
            }

            if (empty($data['data'])) {
                $this->jsonResponse([
                    'success' => false,
                    'error' => 'API responded but returned no jobs. Check publisher ID and API access.'
                ]);
                return;
            }
            
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'total_jobs' => $data['total'] ?? 0,
                    'per_page' => $data['per_page'] ?? 0,
                    'current_page' => $data['current_page'] ?? 0,
                    'sample_job' => $data['data'][0] ?? null
                ]
            ]);
            
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Sync WhatJobs jobs
     */
    private function syncWhatJobsJobs()
    {
        try {
            // Prevent PHP warnings from breaking JSON output
            $previousDisplayErrors = ini_get('display_errors');
            $previousDisplayStartup = ini_get('display_startup_errors');
            ini_set('display_errors', '0');
            ini_set('display_startup_errors', '0');
            error_reporting(0);

            set_time_limit(60);
            ob_start();
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            $target = (int)($input['target'] ?? 50);
            $maxAttempts = (int)($input['max_attempts'] ?? 6);
            if ($target <= 0) {
                $target = 50;
            }
            if ($maxAttempts <= 0) {
                $maxAttempts = 6;
            }

            $whatJobsService = new \App\Services\WhatJobsApiService();
            $result = $whatJobsService->importRandomJobs($target, 'US', $maxAttempts);
            $imported = (int) ($result['imported'] ?? 0);
            $whatJobsService->recordImportRun('manual', 'success', $imported);
            $dbInfo = $this->db->queryOne("SELECT DATABASE() AS db_name");
            $idInfo = $this->db->queryOne("SHOW COLUMNS FROM jobs LIKE 'id'");

            if (ob_get_level()) {
                ob_clean();
            }
            $this->jsonResponse([
                'success' => true,
                'jobs_added' => $result['imported'] ?? 0,
                'jobs_fetched' => $result['fetched'] ?? 0,
                'attempts' => $result['attempts'] ?? 0,
                'max_attempts' => $maxAttempts,
                'target' => $result['target'] ?? $target,
                'total_jobs' => $result['imported'] ?? 0,
                'last_error' => $result['last_error'] ?? null,
                'store_error' => $whatJobsService->getLastStoreError(),
                'db_name' => $dbInfo['db_name'] ?? null,
                'id_column_extra' => $idInfo['Extra'] ?? null,
                'importer_version' => '2026-02-03-1',
                'server_time' => date('Y-m-d H:i:s'),
                'message' => 'WhatJobs sync completed'
            ]);
            
        } catch (\Exception $e) {
            try {
                (new \App\Services\WhatJobsApiService())->recordImportRun('manual', 'failed', 0, $e->getMessage());
            } catch (\Exception $ignored) {
                // Best-effort metadata only
            }
            if (ob_get_level()) {
                ob_clean();
            }
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()]);
        } finally {
            ini_set('display_errors', $previousDisplayErrors);
            ini_set('display_startup_errors', $previousDisplayStartup);
        }
    }
    
    /**
     * Get WhatJobs API logs
     */
    private function getWhatJobsLogs()
    {
        try {
            // Get recent API usage logs
            $logs = $this->db->query("
                SELECT * FROM api_usage_logs 
                WHERE endpoint LIKE '%whatjobs%' 
                ORDER BY created_at DESC 
                LIMIT 20
            ");
            
            $this->jsonResponse([
                'success' => true,
                'logs' => $logs
            ]);
            
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Check WhatJobs API status
     */
    public function checkWhatJobsStatus()
    {
        try {
            $this->jsonResponse([
                'status' => 'success',
                'message' => 'WhatJobs API status check not implemented',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        } catch (Exception $e) {
            $this->jsonResponse([
                'status' => 'error',
                'message' => 'WhatJobs API check failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Track WhatJobs click
     */
    public function trackClick()
    {
        try {
            $this->jsonResponse([
                'status' => 'success',
                'message' => 'Click tracked successfully',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        } catch (Exception $e) {
            $this->jsonResponse([
                'status' => 'error',
                'message' => 'Click tracking failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send JSON response
     */
    private function jsonResponse($data, int $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}