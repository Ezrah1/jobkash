<?php

declare(strict_types=1);

/**
 * Jobkash - Modern Job Board Application
 * 
 * This is the main entry point for the application.
 */

// Start output buffering to prevent redirect issues
ob_start();

// Start session
session_start();

// Set error reporting (errors are always logged; on-screen display is enabled
// only for non-production environments — see APP_ENV check after .env loads)
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Define application constants
define('APP_ROOT', __DIR__);
define('APP_START', microtime(true));

// Simple autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/src/App/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Load environment variables manually.
// Prefer a .env stored OUTSIDE the public web root (production hardening),
// then fall back to one inside the project root (local development).
$envCandidates = [
    dirname(__DIR__) . '/private/.env', // outside web root (HestiaCP private dir, within open_basedir)
    __DIR__ . '/.env',                  // project root (local/dev fallback)
];
foreach ($envCandidates as $envPath) {
    if (is_file($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($key, $value) = explode('=', $line, 2);
                $_ENV[trim($key)] = trim($value);
            }
        }
        break;
    }
}

// Show errors on screen only outside production (prevents leaking stack
// traces, file paths and SQL to visitors on the live site)
if (($_ENV['APP_ENV'] ?? 'production') !== 'production') {
    ini_set('display_errors', '1');
}

// Set timezone
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

// Simple application class
class SimpleApplication {
    private $db;
    private $config;
    private $userManager;
    private $jobManager;
    private $communicationManager;
    private $notificationManager;
    private $searchManager;
    private $locationManager;
    private $profileManager;
    // Legacy services for backward compatibility
    private $jobService;
    private $companyService;
    private $categoryService;
    private $authService;
    private $dashboardService;
    
    // Unified authentication services
    private $unifiedAuthService;
    private $sessionValidator;

    public function __construct() {
        // Validate session on every request
        $this->validateSession();
        
        try {
            if (!class_exists('App\\Services\\SearchManager')) {
                require_once __DIR__ . '/src/App/Services/SearchManager.php';
            }
            $this->db = new App\Services\DatabaseService();
            $this->config = new App\Services\ConfigurationManager($this->db);
            
            // Initialize centralized managers
            $this->userManager = new App\Services\UserManager($this->db, $this->config);
            $this->jobManager = new App\Services\JobManager($this->db, $this->config);
            $this->communicationManager = new App\Services\CommunicationManager($this->db, $this->config);
            $this->notificationManager = new App\Services\NotificationManager($this->db);
            $this->searchManager = new App\Services\SearchManager($this->db);
            $this->locationManager = new App\Services\LocationManager($this->db);
            $this->profileManager = new App\Services\ProfileManager($this->db, $this->config);
            
            // Initialize legacy services for backward compatibility
            $this->jobService = new App\Services\JobService($this->db);
            $this->companyService = new App\Services\CompanyService($this->db);
            $this->categoryService = new App\Services\CategoryService($this->db);
            $this->authService = new App\Services\AuthService($this->db);
            $this->dashboardService = new App\Services\DashboardService($this->db);
            
            // Initialize unified authentication services
            $this->unifiedAuthService = new App\Services\UnifiedAuthService($this->db);
            $this->sessionValidator = new App\Services\SessionValidator($this->unifiedAuthService);
        } catch (Exception $e) {
            // Log the error but still try to initialize services
            error_log("Database initialization error: " . $e->getMessage());
            $this->db = null;
            // Try to initialize services anyway
            try {
                $this->db = new App\Services\DatabaseService();
                $this->config = new App\Services\ConfigurationManager($this->db);
                
                // Initialize centralized managers
                $this->userManager = new App\Services\UserManager($this->db, $this->config);
                $this->jobManager = new App\Services\JobManager($this->db, $this->config);
                $this->communicationManager = new App\Services\CommunicationManager($this->db, $this->config);
                $this->notificationManager = new App\Services\NotificationManager($this->db);
                $this->searchManager = new App\Services\SearchManager($this->db);
                $this->locationManager = new App\Services\LocationManager($this->db);
                $this->profileManager = new App\Services\ProfileManager($this->db, $this->config);
                
                // Initialize legacy services
                $this->jobService = new App\Services\JobService($this->db);
                $this->companyService = new App\Services\CompanyService($this->db);
                $this->categoryService = new App\Services\CategoryService($this->db);
                $this->authService = new App\Services\AuthService($this->db);
                $this->dashboardService = new App\Services\DashboardService($this->db);
            } catch (Exception $e2) {
                error_log("Second attempt failed: " . $e2->getMessage());
            }
        }
    }

    public function run() {
        try {
            $this->handleRequest();
        } catch (Throwable $e) {
            $this->handleError($e);
        }
    }
    
    private function handleRequest() {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($requestUri, PHP_URL_PATH);
        $httpHost = $_SERVER['HTTP_HOST'] ?? '';
        $isLocal = (stripos($httpHost, 'localhost') !== false)
            || (strpos($httpHost, '127.0.0.1') !== false);
        
        // Remove /jobkash prefix if present (for XAMPP) - case insensitive
        if (stripos($path, '/jobkash') === 0) {
            $path = substr($path, 8); // Remove '/jobkash' (case insensitive)
            if (empty($path)) {
                $path = '/';
            }
            // In production the /Jobkash prefix must never appear in the address
            // bar. Permanently redirect stray/bookmarked prefixed URLs to the
            // clean path so the local folder structure is not exposed.
            if (!$isLocal) {
                $query = parse_url($requestUri, PHP_URL_QUERY);
                header('Location: ' . $path . ($query ? ('?' . $query) : ''), true, 301);
                exit;
            }
        }
        
        // Route handling
        if ($path === '/' || $path === '') {
            $this->showHomePage();
        } elseif ($path === '/test') {
            $this->showTestPage();
        } elseif ($path === '/jobs') {
            $this->showJobsPage();
        } elseif ($path === '/jobs/search') {
            $this->showJobSearch();
        } elseif ($path === '/jobs/advanced-search') {
            $this->showAdvancedSearch();
        } elseif (preg_match('/^\/jobs\/(\d+)$/', $path, $matches)) {
            $this->showJobDetail((int)$matches[1]);
        } elseif (preg_match('/^\/jobs\/category\/([^\/]+)$/', $path, $matches)) {
            $this->showJobsByCategory($matches[1]);
        } elseif ($path === '/jobs/recommendations') {
            $this->showJobRecommendations();
        } elseif ($path === '/companies') {
            $this->showCompaniesPage();
        } elseif (preg_match('/^\/companies\/(\d+)$/', $path, $matches)) {
            $this->showCompanyDetail((int)$matches[1]);
        } elseif ($path === '/about') {
            $this->showAboutPage();
        } elseif ($path === '/contact') {
            $this->showContactPage();
        } elseif ($path === '/privacy') {
            $this->showPrivacyPage();
        } elseif ($path === '/terms') {
            $this->showTermsPage();
        } elseif ($path === '/sitemap.xml') {
            $this->showSitemap();
        } elseif ($path === '/auth/login') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handleLogin();
            } else {
                $this->showLoginPage();
            }
        } elseif ($path === '/auth/register') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handleRegister();
            } else {
                $this->showRegisterPage();
            }
        } elseif ($path === '/auth/forgot-password') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handleForgotPassword();
            } else {
                $this->showForgotPassword();
            }
        } elseif ($path === '/auth/reset-password') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handleResetPassword();
            } else {
                $this->showResetPassword();
            }
        } elseif ($path === '/auth/logout') {
            $this->handleLogout();
        } elseif ($path === '/admin/logout') {
            $this->handleLogout();
        } elseif ($path === '/admin/dashboard') {
            $this->showAdminDashboard();
        } elseif ($path === '/admin/users') {
            $this->showAdminUsers();
        } elseif ($path === '/admin/jobs') {
            $this->showAdminJobs();
        } elseif ($path === '/admin/companies') {
            $this->showAdminCompanies();
        } elseif ($path === '/admin/moderation') {
            $this->showAdminModeration();
        } elseif ($path === '/admin/analytics') {
            $this->showAdminAnalytics();
        } elseif ($path === '/admin/settings') {
            $this->showAdminSettings();
        } elseif ($path === '/admin/logs') {
            $this->showAdminLogs();
        } elseif ($path === '/admin/country-settings') {
            $this->showAdminCountrySettings();
        } elseif ($path === '/employer/dashboard') {
            $this->showEmployerDashboard();
        } elseif ($path === '/employer/applications') {
            $this->showApplications();
        } elseif ($path === '/employer/company-updates') {
            $this->showCompanyUpdatesPage();
        } elseif ($path === '/employer/analytics-dashboard') {
            $this->showAnalyticsDashboard();
        } elseif (preg_match('/^\/c\/([^\/]+)$/', $path, $matches)) {
            $this->showPublicCompanyProfile($matches[1]);
        } elseif ($path === '/jobseeker/dashboard') {
            $this->showJobSeekerDashboard();
        } elseif ($path === '/mfa-setup') {
            $this->showMfaSetup();
        } elseif (preg_match('/^\/apply\/(\d+)$/', $path, $matches)) {
            $this->showApplyJob((int)$matches[1]);
        } elseif (preg_match('/^\/apply-standard\/(\d+)$/', $path, $matches)) {
            $this->showStandardApplyJob((int)$matches[1]);
        } elseif (preg_match('/^\/u\/([a-zA-Z0-9_-]+)$/', $path, $matches)) {
            $this->showPublicProfile($matches[1]);
        } elseif ($path === '/profile/edit') {
            $this->showProfileEdit();
        } elseif ($path === '/api/profile/update') {
            $this->handleProfileUpdate();
        } elseif ($path === '/api/profile/upload-photo') {
            $this->handleProfilePhotoUpload();
        } elseif ($path === '/api/profile/add-experience') {
            $this->handleAddExperience();
        } elseif ($path === '/api/profile/add-education') {
            $this->handleAddEducation();
        } elseif ($path === '/api/profile/add-skill') {
            $this->handleAddSkill();
        } elseif ($path === '/api/profile/add-portfolio') {
            $this->handleAddPortfolio();
        } elseif ($path === '/api/profile/experience') {
            $this->handleGetExperience();
        } elseif ($path === '/api/profile/education') {
            $this->handleGetEducation();
        } elseif ($path === '/api/profile/skills') {
            $this->handleGetSkills();
        } elseif ($path === '/api/profile/portfolio') {
            $this->handleGetPortfolio();
        } elseif ($path === '/api/profile/upload-photo') {
            $this->handleUploadPhoto();
        } elseif ($path === '/api/profile/upload-resume') {
            $this->handleUploadResume();
        } elseif ($path === '/api/profile/generate-resume') {
            $this->handleGenerateResume();
        } elseif ($path === '/api/profile/download-resume') {
            $this->handleDownloadResume();
        } elseif ($path === '/api/profile/stats') {
            $this->handleProfileStats();
        } elseif ($path === '/api/profile/check-username') {
            $this->handleCheckUsername();
        } elseif ($path === '/api/profile/delete-experience') {
            $this->handleDeleteExperience();
        } elseif ($path === '/api/profile/delete-education') {
            $this->handleDeleteEducation();
        } elseif ($path === '/api/profile/delete-skill') {
            $this->handleDeleteSkill();
        } elseif ($path === '/api/profile/delete-portfolio') {
            $this->handleDeletePortfolio();
        } elseif ($path === '/api/profile/get-education') {
            $this->handleGetEducationById();
        } elseif ($path === '/api/profile/update-education') {
            $this->handleUpdateEducation();
        } elseif ($path === '/api/profile/get-experience') {
            $this->handleGetExperienceById();
        } elseif ($path === '/api/profile/update-experience') {
            $this->handleUpdateExperience();
        } elseif ($path === '/api/profile/get-portfolio') {
            $this->handleGetPortfolioById();
        } elseif ($path === '/api/profile/update-portfolio') {
            $this->handleUpdatePortfolio();
        } elseif ($path === '/applications') {
            $this->showJobSeekerApplications();
        } elseif ($path === '/saved-jobs') {
            $this->showSavedJobs();
        } elseif ($path === '/job-alerts') {
            $this->showJobAlerts();
        } elseif ($path === '/company-profile') {
            $this->showCompanyProfile();
        } elseif ($path === '/create-job') {
            $this->showCreateJob();
        } elseif ($path === '/manage-jobs') {
            $this->showManageJobs();
        } elseif ($path === '/api/update-application-status') {
            $this->handleUpdateApplicationStatus();
        } elseif ($path === '/api/update-job-status') {
            $this->handleUpdateJobStatus();
        } elseif ($path === '/edit-job') {
            $this->showEditJob();
        } elseif ($path === '/api/create-job') {
            $this->handleCreateJob();
        } elseif ($path === '/api/update-job') {
            $this->handleUpdateJob();
        } elseif ($path === '/api/check-session') {
            $this->handleCheckSession();
        } elseif ($path === '/api/apply-job') {
            $this->handleApplyJob();
        } elseif ($path === '/api/save-job') {
            $this->handleSaveJob();
        } elseif ($path === '/api/unsave-job') {
            $this->handleUnsaveJob();
        } elseif ($path === '/api/saved-jobs') {
            $this->handleGetSavedJobs();
        } elseif ($path === '/api/applications') {
            $this->handleGetApplications();
        } elseif ($path === '/api/save-job-alert') {
            $this->handleSaveJobAlert();
        } elseif ($path === '/api/job-alerts') {
            $this->handleGetJobAlerts();
        } elseif ($path === '/api/toggle-job-alert') {
            $this->handleToggleJobAlert();
        } elseif ($path === '/api/delete-job-alert') {
            $this->handleDeleteJobAlert();
        } elseif ($path === '/api/update-profile') {
            $this->handleUpdateProfile();
        } elseif ($path === '/api/search/quick') {
            $this->handleQuickSearch();
        } elseif ($path === '/api/search/jobs') {
            $this->handleJobSearch();
        } elseif ($path === '/api/search/suggestions') {
            $this->handleSearchSuggestions();
        } elseif ($path === '/api/search/stats') {
            $this->handleSearchStats();
        } elseif ($path === '/api/search/advanced') {
            $this->handleAdvancedSearch();
        } elseif ($path === '/api/search/save') {
            $this->handleSaveSearch();
        } elseif ($path === '/api/mfa/generate') {
            $this->handleMfaGenerate();
        } elseif ($path === '/api/mfa/verify') {
            $this->handleMfaVerify();
        } elseif ($path === '/api/mfa/status') {
            $this->handleMfaStatus();
        } elseif ($path === '/api/mfa/backup-codes') {
            $this->handleMfaBackupCodes();
        } elseif ($path === '/api/mfa/disable') {
            $this->handleMfaDisable();
        } elseif ($path === '/api/applications/submit') {
            $this->handleApplicationSubmit();
        } elseif ($path === '/api/applications/easy-apply') {
            $this->handleEasyApply();
        } elseif ($path === '/api/applications/standard') {
            $this->handleStandardApply();
        } elseif ($path === '/api/applications') {
            $this->handleApplications();
        } elseif (preg_match('/^\/api\/applications\/(\d+)$/', $path, $matches)) {
            $this->handleGetApplication((int)$matches[1]);
        } elseif (preg_match('/^\/api\/applications\/(\d+)\/status$/', $path, $matches)) {
            $this->handleUpdateApplicationStatus((int)$matches[1]);
        } elseif (preg_match('/^\/api\/applications\/(\d+)\/analytics$/', $path, $matches)) {
            $this->handleApplicationAnalytics((int)$matches[1]);
        } elseif ($path === '/api/applications/save-draft') {
            $this->handleSaveDraft();
        } elseif (preg_match('/^\/api\/applications\/(\d+)\/schedule-interview$/', $path, $matches)) {
            $this->handleScheduleInterview((int)$matches[1]);
        } elseif ($path === '/api/applications/analytics') {
            $this->handleApplicationAnalytics();
        } elseif ($path === '/api/cover-letter-templates') {
            $this->handleGetCoverLetterTemplates();
        } elseif ($path === '/api/user/profile-for-apply') {
            $this->handleGetUserProfileForApply();
        } elseif ($path === '/api/job-recommendations') {
            require_once 'src/App/Http/Controllers/JobRecommendationController.php';
            $controller = new \App\Http\Controllers\JobRecommendationController();
            $controller->getRecommendations();
        } elseif ($path === '/api/job-recommendations/track-engagement') {
            require_once 'src/App/Http/Controllers/JobRecommendationController.php';
            $controller = new \App\Http\Controllers\JobRecommendationController();
            $controller->trackEngagement();
        } elseif ($path === '/api/job-recommendations/similar') {
            require_once 'src/App/Http/Controllers/JobRecommendationController.php';
            $controller = new \App\Http\Controllers\JobRecommendationController();
            $controller->getSimilarJobs();
        } elseif ($path === '/api/job-recommendations/filter') {
            require_once 'src/App/Http/Controllers/JobRecommendationController.php';
            $controller = new \App\Http\Controllers\JobRecommendationController();
            $controller->filterJobs();
        } elseif ($path === '/api/job-recommendations/filter-options') {
            require_once 'src/App/Http/Controllers/JobRecommendationController.php';
            $controller = new \App\Http\Controllers\JobRecommendationController();
            $controller->getFilterOptions();
        } elseif ($path === '/api/job-recommendations/save-preferences') {
            require_once 'src/App/Http/Controllers/JobRecommendationController.php';
            $controller = new \App\Http\Controllers\JobRecommendationController();
            $controller->saveSearchPreferences();
        } elseif ($path === '/api/job-recommendations/preferences') {
            require_once 'src/App/Http/Controllers/JobRecommendationController.php';
            $controller = new \App\Http\Controllers\JobRecommendationController();
            $controller->getSearchPreferences();
        } elseif ($path === '/api/job-recommendations/homepage') {
            require_once 'src/App/Http/Controllers/JobRecommendationController.php';
            $controller = new \App\Http\Controllers\JobRecommendationController();
            $controller->getHomepageRecommendations();
        } elseif ($path === '/api/admin/country-settings') {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->handleCountrySettings();
    } elseif ($path === '/api/admin/test-country') {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->testCountry();
    } elseif ($path === '/api/admin/refresh-all-jobs') {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->refreshAllJobs();
    } elseif ($path === '/api/admin/clear-cache') {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->clearCache();
    } elseif ($path === '/api/admin/export-country-settings') {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->exportSettings();
    } elseif ($path === '/api/whatjobs/status') {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->checkWhatJobsStatus();
    } elseif ($path === '/api/track/whatjobs-click') {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->trackClick();
    } elseif ($path === '/admin/api') {
        $this->handleAdminApi();
    } else {
        $this->show404();
    }
    }
    
    private function showHomePage() {
        try {
            $featuredJobs = $this->jobService ? $this->jobService->getFeatured(6) : $this->getFeaturedJobs();
            $categories = $this->categoryService ? $this->categoryService->getActive() : $this->getCategories();
            $recentJobs = $this->jobService ? $this->jobService->getRecent(8) : $this->getRecentJobs();
        } catch (Exception $e) {
            // Fallback to mock data
            $featuredJobs = $this->getFeaturedJobs();
            $categories = $this->getCategories();
            $recentJobs = $this->getRecentJobs();
        }

        // Check if user is logged in
        $isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
        $user = null;
        $userRole = null;
        
        if ($isLoggedIn) {
            $user = [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'] ?? 'User',
                'email' => $_SESSION['user_email'] ?? '',
                'role' => $_SESSION['user_role'] ?? null
            ];
            $userRole = $user['role'];
        }

        $this->renderPage('home', [
            'title' => 'Find Your Dream Job - Jobkash',
            'description' => 'Discover thousands of job opportunities from top companies.',
            'featuredJobs' => $featuredJobs,
            'categories' => $categories,
            'recentJobs' => $recentJobs,
            'isLoggedIn' => $isLoggedIn,
            'user' => $user,
            'userRole' => $userRole
        ]);
    }
    
    private function showTestPage() {
        echo "<h1>Jobkash Test Page</h1>";
        echo "<p>PHP Version: " . phpversion() . "</p>";
        echo "<p>Current time: " . date('Y-m-d H:i:s') . "</p>";
        
        // Test database connection
        try {
            $host = $_ENV['DB_HOST'] ?? 'localhost';
            $dbname = $_ENV['DB_DATABASE'] ?? 'jobkash';
            $username = $_ENV['DB_USERNAME'] ?? 'root';
            $password = $_ENV['DB_PASSWORD'] ?? '';
            
            $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $username, $password);
            echo "<p>✅ Database connection successful</p>";
            
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            echo "<p>Tables: " . implode(', ', $tables) . "</p>";
            
        } catch (PDOException $e) {
            echo "<p>❌ Database connection failed: " . $e->getMessage() . "</p>";
        }
    }
    
    private function showJobsPage() {
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 15;
        
        try {
            $jobs = $this->jobService ? $this->jobService->getAll($page, $perPage) : $this->getAllJobs();
            $totalJobs = $this->jobService ? $this->jobService->getTotalCount() : count($this->getAllJobs());
        } catch (Exception $e) {
            $jobs = $this->getAllJobs();
            $totalJobs = count($jobs);
        }

        // Check if user is logged in
        $isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
        $user = null;
        $userRole = null;
        
        if ($isLoggedIn) {
            $user = [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'] ?? 'User',
                'email' => $_SESSION['user_email'] ?? '',
                'role' => $_SESSION['user_role'] ?? null
            ];
            $userRole = $user['role'];
        }

        $this->renderPage('jobs/index', [
            'title' => 'Find Jobs - Jobkash',
            'description' => 'Find your next career opportunity from thousands of job listings.',
            'jobs' => $jobs,
            'currentPage' => $page,
            'totalJobs' => $totalJobs,
            'perPage' => $perPage,
            'totalPages' => ceil($totalJobs / $perPage),
            'isLoggedIn' => $isLoggedIn,
            'user' => $user,
            'userRole' => $userRole
        ]);
    }
    
    private function showJobSearch() {
        $filters = [
            'q' => $_GET['q'] ?? '',
            'location' => $_GET['location'] ?? '',
            'job_type' => $_GET['job_type'] ?? '',
            'category' => $_GET['category'] ?? ''
        ];
        
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 15;
        
        try {
            // Use centralized search manager for intelligent matching
            $searchResults = $this->searchManager->searchJobs($filters, $page, $perPage);
            
            $jobs = $searchResults['jobs'];
            $totalJobs = $searchResults['total'];
            $totalPages = $searchResults['total_pages'];
            $hasMore = $searchResults['has_more'];
            
        } catch (Exception $e) {
            error_log("Centralized job search error: " . $e->getMessage());
            
            // Fallback to simple search
            $jobs = $this->getAllJobs();
            $totalJobs = count($jobs);
            $totalPages = 1;
            $hasMore = false;
        }

        $this->renderPage('jobs/search', [
            'title' => 'Search Jobs - Jobkash',
            'description' => 'Search for your next career opportunity.',
            'jobs' => $jobs,
            'filters' => $filters,
            'currentPage' => $page,
            'totalJobs' => $totalJobs,
            'perPage' => $perPage,
            'totalPages' => ceil($totalJobs / $perPage)
        ]);
    }
    
    private function showAdvancedSearch() {
        $this->renderPage('jobs/advanced-search', [
            'title' => 'Advanced Job Search - Jobkash',
            'description' => 'Find your perfect job with advanced filters and AI-powered matching.'
        ]);
    }
    
    private function showJobDetail(int $id) {
        try {
            $job = $this->jobManager ? $this->jobManager->getJobById($id) : null;
            if ($job) {
                // Increment views (this would need to be implemented in JobManager)
                // For now, we'll use the legacy service for view increment
                if ($this->jobService) {
                    $this->jobService->incrementViews($id);
                }
            }
        } catch (Exception $e) {
            $job = null;
        }

        if (!$job) {
            $this->show404();
            return;
        }

        $this->renderPage('jobs/detail', [
            'title' => $job['title'] . ' at ' . $job['company_name'] . ' in ' . $job['location'] . ' | Jobkash',
            'description' => 'Apply for ' . $job['title'] . ' position at ' . $job['company_name'] . ' in ' . $job['location'] . '. ' . substr(strip_tags($job['description']), 0, 120) . ' View job details and apply now on Jobkash.',
            'job' => $job
        ]);
    }
    
    private function showJobsByCategory(string $slug) {
        try {
            $category = $this->categoryService ? $this->categoryService->findBySlug($slug) : null;
            if (!$category) {
                $this->show404();
                return;
            }
            
            $page = (int)($_GET['page'] ?? 1);
            $perPage = 15;
            $jobs = $this->categoryService->getJobsByCategory($category['id'], $page, $perPage);
        } catch (Exception $e) {
            $this->show404();
            return;
        }

        $this->renderPage('jobs/category', [
            'title' => $category['name'] . ' Jobs - Jobkash',
            'description' => 'Find ' . $category['name'] . ' jobs and career opportunities.',
            'category' => $category,
            'jobs' => $jobs,
            'currentPage' => $page,
            'perPage' => $perPage
        ]);
    }

    private function showJobRecommendations() {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header('Location: /auth/login?redirect=' . urlencode('/jobs/recommendations'));
            exit;
        }

        $userId = $_SESSION['user_id'];
        $profile = $this->profileManager ? $this->profileManager->getProfileByUserId($userId) : null;

        $this->renderPage('jobs/recommendations', [
            'title' => 'Recommended Jobs - Jobkash',
            'description' => 'Discover personalized job recommendations based on your profile and preferences.',
            'profile' => $profile
        ]);
    }
    
    private function showCompaniesPage() {
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 15;
        
        try {
            $companies = $this->companyService ? $this->companyService->getAll($page, $perPage) : $this->getAllCompanies();
            $totalCompanies = $this->companyService ? $this->companyService->getTotalCount() : count($this->getAllCompanies());
        } catch (Exception $e) {
            $companies = $this->getAllCompanies();
            $totalCompanies = count($companies);
        }

        $this->renderPage('companies', [
            'title' => 'Companies - Jobkash',
            'description' => 'Discover top companies and their job opportunities.',
            'companies' => $companies,
            'currentPage' => $page,
            'totalCompanies' => $totalCompanies,
            'perPage' => $perPage,
            'totalPages' => ceil($totalCompanies / $perPage)
        ]);
    }
    
    private function showCompanyDetail(int $id) {
        try {
            $company = $this->companyService ? $this->companyService->findById($id) : null;
            if (!$company) {
                $this->show404();
                return;
            }
            
            $page = (int)($_GET['page'] ?? 1);
            $perPage = 15;
            $jobs = $this->companyService->getJobsByCompany($id, $page, $perPage);
        } catch (Exception $e) {
            $this->show404();
            return;
        }

        $this->renderPage('companies/detail', [
            'title' => $company['name'] . ' - Company Profile - Jobkash',
            'description' => $company['description'] ? substr(strip_tags($company['description']), 0, 160) : 'View jobs at ' . $company['name'],
            'company' => $company,
            'jobs' => $jobs,
            'currentPage' => $page,
            'perPage' => $perPage
        ]);
    }
    
    private function showAboutPage() {
        $this->renderPage('about', [
            'title' => 'About Us - Jobkash',
            'description' => 'Learn about Jobkash and our mission to connect talent with opportunity.'
        ]);
    }
    
    private function showContactPage() {
        $this->renderPage('contact', [
            'title' => 'Contact Us - Jobkash',
            'description' => 'Get in touch with our team for support and inquiries.'
        ]);
    }

    private function handleCompanyFollow(int $companyId) {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['error' => 'Authentication required']);
            return;
        }

        try {
            $userId = $_SESSION['user_id'];
            $isFollowing = $this->companyService->isFollowing($companyId, $userId);
            
            if ($isFollowing) {
                $success = $this->companyService->unfollowCompany($companyId, $userId);
                $action = 'unfollowed';
            } else {
                $success = $this->companyService->followCompany($companyId, $userId);
                $action = 'followed';
            }

            if ($success) {
                echo json_encode([
                    'success' => true,
                    'action' => $action,
                    'message' => 'Company ' . $action . ' successfully'
                ]);
            } else {
                echo json_encode(['error' => 'Failed to update follow status']);
            }
        } catch (Exception $e) {
            echo json_encode(['error' => 'An error occurred']);
        }
    }

    private function handleCreateCompanyUpdate(int $companyId) {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['error' => 'Authentication required']);
            return;
        }

        try {
            $userId = $_SESSION['user_id'];
            $company = $this->companyService->findById($companyId);
            
            if (!$company || $company['created_by'] !== $userId) {
                echo json_encode(['error' => 'Unauthorized']);
                return;
            }

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['title']) || empty($input['content'])) {
                echo json_encode(['error' => 'Title and content are required']);
                return;
            }

            $updateData = [
                'title' => $input['title'],
                'content' => $input['content'],
                'type' => $input['type'] ?? 'general',
                'image_url' => $input['image_url'] ?? null,
                'is_featured' => $input['is_featured'] ?? false,
                'status' => $input['status'] ?? 'published'
            ];

            $update = $this->companyService->createUpdate($companyId, $userId, $updateData);

            if ($update) {
                echo json_encode([
                    'success' => true,
                    'update' => $update,
                    'message' => 'Update created successfully'
                ]);
            } else {
                echo json_encode(['error' => 'Failed to create update']);
            }
        } catch (Exception $e) {
            echo json_encode(['error' => 'An error occurred']);
        }
    }

    private function handleGetCompanyUpdates(int $companyId) {
        header('Content-Type: application/json');
        
        try {
            $page = (int)($_GET['page'] ?? 1);
            $updates = $this->companyService->getCompanyUpdates($companyId, $page, 10);

            echo json_encode([
                'success' => true,
                'updates' => $updates,
                'page' => $page
            ]);
        } catch (Exception $e) {
            echo json_encode(['error' => 'An error occurred']);
        }
    }

    private function handleUpdateCompanyUpdate(int $companyId, int $updateId) {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['error' => 'Authentication required']);
            return;
        }

        try {
            $userId = $_SESSION['user_id'];
            $company = $this->companyService->findById($companyId);
            
            if (!$company || $company['created_by'] !== $userId) {
                echo json_encode(['error' => 'Unauthorized']);
                return;
            }

            $input = json_decode(file_get_contents('php://input'), true);
            
            // Update logic would go here - for now just return success
            echo json_encode([
                'success' => true,
                'message' => 'Update updated successfully'
            ]);
        } catch (Exception $e) {
            echo json_encode(['error' => 'An error occurred']);
        }
    }

    private function handleDeleteCompanyUpdate(int $companyId, int $updateId) {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['error' => 'Authentication required']);
            return;
        }

        try {
            $userId = $_SESSION['user_id'];
            $company = $this->companyService->findById($companyId);
            
            if (!$company || $company['created_by'] !== $userId) {
                echo json_encode(['error' => 'Unauthorized']);
                return;
            }

            // Delete logic would go here - for now just return success
            echo json_encode([
                'success' => true,
                'message' => 'Update deleted successfully'
            ]);
        } catch (Exception $e) {
            echo json_encode(['error' => 'An error occurred']);
        }
    }

    private function handleGetCompanyAnalytics(int $companyId) {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['error' => 'Authentication required']);
            return;
        }

        try {
            $userId = $_SESSION['user_id'];
            $company = $this->companyService->findById($companyId);
            
            if (!$company || $company['created_by'] !== $userId) {
                echo json_encode(['error' => 'Unauthorized']);
                return;
            }

            $period = $_GET['period'] ?? '30d';
            $analytics = $this->companyService->getCompanyAnalytics($companyId, $period);

            echo json_encode([
                'success' => true,
                'analytics' => $analytics,
                'period' => $period
            ]);
        } catch (Exception $e) {
            echo json_encode(['error' => 'An error occurred']);
        }
    }

    private function showFollowedCompanies() {
        // Get current user ID from session
        $userId = $_SESSION['user_id'] ?? 1;
        
        try {
            $page = (int)($_GET['page'] ?? 1);
            $companies = $this->companyService->getFollowedCompanies($userId, $page, 20);
        } catch (Exception $e) {
            $companies = [];
        }

        $this->renderPage('jobseeker/followed-companies', [
            'title' => 'Followed Companies - Jobkash',
            'description' => 'Manage companies you follow and stay updated with their latest news and job openings.',
            'companies' => $companies,
            'page' => $page
        ]);
    }

    private function showCompanyUpdatesPage() {
        // Get current user's company ID from session
        $userId = $_SESSION['user_id'] ?? 1;
        
        // Get company ID from user's company_id field
        $companyId = 1; // Default fallback
        if ($this->db) {
            try {
                $user = $this->db->queryOne("SELECT company_id FROM users WHERE id = ?", [$userId]);
                $companyId = $user['company_id'] ?? 1;
            } catch (Exception $e) {
                // Use default company ID if database fails
            }
        }
        
        try {
            $company = $this->companyService->findById($companyId);
        } catch (Exception $e) {
            $company = ['id' => 1, 'name' => 'Your Company'];
        }

        $this->renderPage('employer/company-updates', [
            'title' => 'Company Updates - Jobkash',
            'description' => 'Create and manage company updates to engage with your followers.',
            'company' => $company
        ]);
    }

    private function showAnalyticsDashboard() {
        // Get current user's company ID from session
        $userId = $_SESSION['user_id'] ?? 1;
        
        // Get company ID from user's company_id field
        $companyId = 1; // Default fallback
        if ($this->db) {
            try {
                $user = $this->db->queryOne("SELECT company_id FROM users WHERE id = ?", [$userId]);
                $companyId = $user['company_id'] ?? 1;
            } catch (Exception $e) {
                // Use default company ID if database fails
            }
        }
        
        try {
            $dashboardData = $this->companyService->getDashboardData($companyId);
            $company = $this->companyService->findById($companyId);
        } catch (Exception $e) {
            $dashboardData = [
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
            $company = ['id' => 1, 'name' => 'Your Company'];
        }

        $this->renderPage('employer/analytics-dashboard', [
            'title' => 'Company Analytics - Jobkash',
            'description' => 'Track your company\'s performance and engagement metrics.',
            'dashboard_data' => $dashboardData,
            'company' => $company
        ]);
    }

    private function showPublicCompanyProfile(string $slug) {
        try {
            // Get company by slug
            $company = $this->companyService->findBySlug($slug);
            
            if (!$company) {
                // Company not found, show 404
                $this->renderPage('404', [
                    'title' => 'Company Not Found - Jobkash',
                    'description' => 'The company you are looking for does not exist.'
                ]);
                return;
            }
            
            // Get company's jobs
            $jobs = $this->companyService->getJobsByCompany($company['id']);
            
            // Get company updates (mock data for now)
            $updates = [
                [
                    'id' => 1,
                    'title' => 'We\'re hiring Data Analysts!',
                    'content' => 'Join our growing team of data experts and help us build amazing products.',
                    'created_at' => '2024-01-15',
                    'featured' => true,
                    'hiring' => true
                ],
                [
                    'id' => 2,
                    'title' => 'Meet our new team members',
                    'content' => 'Welcome to our latest additions to the Jobkash family!',
                    'created_at' => '2024-01-10',
                    'featured' => false,
                    'hiring' => false
                ]
            ];
            
            $this->renderPage('companies/detail', [
                'title' => $company['name'] . ' - Jobkash',
                'description' => 'Learn more about ' . $company['name'] . ' and explore career opportunities.',
                'company' => $company,
                'jobs' => $jobs,
                'updates' => $updates
            ]);
            
        } catch (Exception $e) {
            // Error occurred, show 404
            $this->renderPage('404', [
                'title' => 'Company Not Found - Jobkash',
                'description' => 'The company you are looking for does not exist.'
            ]);
        }
    }

    private function handleGetJobTags() {
        header('Content-Type: application/json');
        
        try {
            // Initialize JobTagsService
            $jobTagsService = new App\Services\JobTagsService($this->db);
            $tags = $jobTagsService->getAllTags();

            echo json_encode([
                'success' => true,
                'tags' => $tags
            ]);
        } catch (Exception $e) {
            echo json_encode(['error' => 'An error occurred']);
        }
    }
    
    private function showPrivacyPage() {
        $this->renderPage('privacy', [
            'title' => 'Privacy Policy - Jobkash',
            'description' => 'Read our privacy policy to understand how we protect your data.'
        ]);
    }
    
    private function showTermsPage() {
        $this->renderPage('terms', [
            'title' => 'Terms of Service - Jobkash',
            'description' => 'Read our terms of service and user agreement.'
        ]);
    }

    private function showSitemap() {
        header('Content-Type: application/xml; charset=UTF-8');

        $baseUrl = $_ENV['APP_URL'] ?? getenv('APP_URL') ?: 'https://jobkash.com';
        $baseUrl = rtrim($baseUrl, '/');

        $urls = [
            ['loc' => $baseUrl . '/', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => $baseUrl . '/jobs', 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => $baseUrl . '/companies', 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => $baseUrl . '/about', 'changefreq' => 'monthly', 'priority' => '0.3'],
            ['loc' => $baseUrl . '/contact', 'changefreq' => 'monthly', 'priority' => '0.3'],
            ['loc' => $baseUrl . '/privacy', 'changefreq' => 'yearly', 'priority' => '0.2'],
            ['loc' => $baseUrl . '/terms', 'changefreq' => 'yearly', 'priority' => '0.2']
        ];

        if ($this->db) {
            try {
                $jobs = $this->db->query("SELECT id, updated_at FROM jobs WHERE status = 'active' ORDER BY updated_at DESC LIMIT 5000");
                foreach ($jobs as $job) {
                    $urls[] = [
                        'loc' => $baseUrl . '/jobs/' . $job['id'],
                        'lastmod' => !empty($job['updated_at']) ? date('Y-m-d', strtotime($job['updated_at'])) : null,
                        'changefreq' => 'weekly',
                        'priority' => '0.8'
                    ];
                }

                $companies = $this->db->query("SELECT id, updated_at FROM companies ORDER BY updated_at DESC LIMIT 2000");
                foreach ($companies as $company) {
                    $urls[] = [
                        'loc' => $baseUrl . '/companies/' . $company['id'],
                        'lastmod' => !empty($company['updated_at']) ? date('Y-m-d', strtotime($company['updated_at'])) : null,
                        'changefreq' => 'monthly',
                        'priority' => '0.5'
                    ];
                }
            } catch (Exception $e) {
                // Fail quietly - keep static URLs only
            }
        }

        echo $this->renderSitemapXml($urls);
        exit;
    }

    private function renderSitemapXml(array $urls): string {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($url['loc'], ENT_QUOTES | ENT_XML1, 'UTF-8') . "</loc>\n";
            if (!empty($url['lastmod'])) {
                $xml .= "    <lastmod>" . htmlspecialchars($url['lastmod'], ENT_QUOTES | ENT_XML1, 'UTF-8') . "</lastmod>\n";
            }
            if (!empty($url['changefreq'])) {
                $xml .= "    <changefreq>" . $url['changefreq'] . "</changefreq>\n";
            }
            if (!empty($url['priority'])) {
                $xml .= "    <priority>" . $url['priority'] . "</priority>\n";
            }
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';
        return $xml;
    }

    
    private function showLoginPage($data = []) {
        $this->renderPage('auth/login', array_merge([
            'title' => 'Login - Jobkash',
            'description' => 'Sign in to your Jobkash account.'
        ], $data));
    }
    
    private function showRegisterPage($data = []) {
        $this->renderPage('auth/register', array_merge([
            'title' => 'Sign Up - Jobkash',
            'description' => 'Create your Jobkash account to start your job search.'
        ], $data));
    }

    private function showForgotPassword($data = []) {
        $this->renderPage('auth/forgot-password', array_merge([
            'title' => 'Forgot Password - Jobkash',
            'description' => 'Reset your Jobkash password.'
        ], $data));
    }

    private function showResetPassword($data = []) {
        $token = $_GET['token'] ?? '';
        $this->renderPage('auth/reset-password', array_merge([
            'title' => 'Reset Password - Jobkash',
            'description' => 'Set a new password for your account.',
            'token' => $token
        ], $data));
    }
    
    
    private function showAdminDashboard() {
        // Use unified session validation
        $sessionData = $this->sessionValidator->validateSession();
        
        // Check if user is logged in and has admin role
        if (!$sessionData['is_logged_in'] || !in_array($sessionData['user_role'], ['admin', 'super_admin', 'moderator'], true)) {
            header('Location: ' . $this->getAssetPath('/auth/login'));
            exit;
        }
        
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->dashboard();
    }
    
    private function showAdminUsers() {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->users();
    }
    
    private function showAdminJobs() {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->jobs();
    }
    
    private function showAdminCompanies() {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->companies();
    }
    
    private function showAdminModeration() {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->moderation();
    }
    
    private function showAdminAnalytics() {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->analytics();
    }
    
    private function showAdminSettings() {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->settings();
    }
    
    private function showAdminLogs() {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->logs();
    }
    
    private function handleAdminApi() {
        require_once 'src/App/Http/Controllers/AdminController.php';
        $controller = new \App\Http\Controllers\AdminController();
        $controller->handleApiRequest();
    }

    private function showAdminCountrySettings() {
        // Check if user is admin
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            header("Location: " . $this->getAssetPath('/auth/login'));
            exit;
        }
        
        $this->renderPage('admin/country-settings', [
            'title' => 'Country Settings - Jobkash Admin',
            'description' => 'Manage WhatJobs Publisher IDs for different countries.',
            'db' => $this->db
        ]);
    }
    
    private function showEmployerDashboard() {
        // Get current user's company ID from session
        $userId = $_SESSION['user_id'] ?? 1;
        
        // Get company ID from user's company_id field
        $companyId = 1; // Default fallback
        if ($this->db) {
            try {
                $user = $this->db->queryOne("SELECT company_id FROM users WHERE id = ?", [$userId]);
                $companyId = $user['company_id'] ?? 1;
            } catch (Exception $e) {
                // Use default company ID if database fails
            }
        }
        
        // Get dynamic employer data using centralized managers
        $dashboardData = $this->getEmployerDashboardData($userId, $companyId);
        
        // Override user_name with session data if available
        if (isset($_SESSION['user_name'])) {
            $dashboardData['user_name'] = $_SESSION['user_name'];
        }
        if (isset($_SESSION['company_name'])) {
            $dashboardData['company_name'] = $_SESSION['company_name'];
        }
        
        $this->renderPage('employer/dashboard', [
            'title' => 'Employer Dashboard - Jobkash',
            'description' => 'Manage your job postings and applications.',
            'dashboardData' => $dashboardData
        ]);
    }
    
    private function showJobSeekerDashboard() {
        // Get current user ID from session
        $userId = $_SESSION['user_id'] ?? 1;
        
        // Get dynamic job seeker data using centralized managers
        $dashboardData = $this->getJobSeekerDashboardData($userId);
        
        // Override user_name with session data if available
        if (isset($_SESSION['user_name'])) {
            $dashboardData['user_name'] = $_SESSION['user_name'];
        }
        
        $this->renderPage('jobseeker/dashboard', [
            'title' => 'Job Seeker Dashboard - Jobkash',
            'description' => 'Your personal job search dashboard.',
            'dashboardData' => $dashboardData
        ]);
    }
    
    private function showMfaSetup() {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header("Location: " . $this->getAssetPath('/auth/login'));
            exit;
        }
        
        $userId = $_SESSION['user_id'];
        $userName = $_SESSION['user_name'] ?? 'User';
        
        $this->renderPage('jobseeker/mfa-setup', [
            'title' => 'Two-Factor Authentication Setup - Jobkash',
            'description' => 'Set up two-factor authentication for enhanced security.',
            'userName' => $userName,
            'userId' => $userId
        ]);
    }

    private function showApplyJob(int $jobId) {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header("Location: " . $this->getAssetPath('/auth/login'));
            exit;
        }

        try {
            // Get job details
            $job = $this->db->queryOne("
                SELECT j.*, c.name as company_name, c.logo as company_logo
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                WHERE j.id = ? AND j.status = 'active'
            ", [$jobId]);

            if (!$job) {
                $this->show404();
                return;
            }

            // Get company details
            $company = [
                'name' => $job['company_name'],
                'logo' => $job['company_logo']
            ];

            $this->renderPage('jobseeker/apply-job', [
                'title' => "Apply for {$job['title']} - Jobkash",
                'description' => "Apply for the {$job['title']} position at {$company['name']}.",
                'job' => $job,
                'company' => $company
            ]);

        } catch (Exception $e) {
            error_log("Show apply job error: " . $e->getMessage());
            $this->show404();
        }
    }

    private function showStandardApplyJob(int $jobId) {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header("Location: " . $this->getAssetPath('/auth/login'));
            exit;
        }

        try {
            // Get job details
            $job = $this->db->queryOne("
                SELECT j.*, c.name as company_name, c.logo as company_logo
                FROM jobs j
                LEFT JOIN companies c ON j.company_id = c.id
                WHERE j.id = ? AND j.status = 'active'
            ", [$jobId]);

            if (!$job) {
                $this->show404();
                return;
            }

            // Get company details
            $company = [
                'name' => $job['company_name'],
                'logo' => $job['company_logo']
            ];

            $this->renderPage('jobseeker/apply-standard', [
                'title' => "Apply for {$job['title']} - Jobkash",
                'description' => "Apply for the {$job['title']} position at {$company['name']}.",
                'job' => $job,
                'company' => $company,
                'db' => $this->db
            ]);

        } catch (Exception $e) {
            error_log("Show standard apply job error: " . $e->getMessage());
            $this->show404();
        }
    }
    
    private function showJobSeekerApplications() {
        // Get current user ID from session
        $userId = $_SESSION['user_id'] ?? 1;
        
        // Get user name for display
        $userName = $_SESSION['user_name'] ?? 'Job Seeker';
        
        // Get applications for this user
        $applications = [];
        if ($this->db) {
            try {
                $applications = $this->db->query(
                    "SELECT a.*, j.title, j.location, j.salary_min, j.salary_max, c.name as company_name, a.applied_at, a.status
                     FROM applications a 
                     JOIN jobs j ON a.job_id = j.id 
                     JOIN companies c ON j.company_id = c.id 
                     WHERE a.user_id = ? 
                     ORDER BY a.applied_at DESC",
                    [$userId]
                );
            } catch (Exception $e) {
                $applications = [];
            }
        }
        
        $this->renderPage('jobseeker/applications', [
            'title' => 'My Applications - Jobkash',
            'description' => 'View and manage your job applications.',
            'userName' => $userName,
            'applications' => $applications
        ]);
    }
    
    private function showSavedJobs() {
        // Get current user ID from session
        $userId = $_SESSION['user_id'] ?? 1;
        
        // Get user name for display
        $userName = $_SESSION['user_name'] ?? 'Job Seeker';
        
        // Get saved jobs for this user
        $savedJobs = [];
        if ($this->db) {
            try {
                $savedJobs = $this->db->query(
                    "SELECT j.*, c.name as company_name, sj.created_at as saved_at 
                     FROM saved_jobs sj 
                     JOIN jobs j ON sj.job_id = j.id 
                     JOIN companies c ON j.company_id = c.id 
                     WHERE sj.user_id = ? 
                     ORDER BY sj.created_at DESC",
                    [$userId]
                );
            } catch (Exception $e) {
                $savedJobs = [];
            }
        }
        
        $this->renderPage('jobseeker/saved-jobs', [
            'title' => 'Saved Jobs - Jobkash',
            'description' => 'Jobs you\'ve saved for later review.',
            'userName' => $userName,
            'savedJobs' => $savedJobs
        ]);
    }
    
    private function showJobAlerts() {
        // Get current user ID from session
        $userId = $_SESSION['user_id'] ?? 1;
        
        // Get user name for display
        $userName = $_SESSION['user_name'] ?? 'Job Seeker';
        
        // Get job alerts for this user
        $jobAlerts = [];
        if ($this->db) {
            try {
                $jobAlerts = $this->db->query(
                    "SELECT * FROM job_alerts WHERE user_id = ? ORDER BY created_at DESC",
                    [$userId]
                );
            } catch (Exception $e) {
                $jobAlerts = [];
            }
        }
        
        $this->renderPage('jobseeker/job-alerts', [
            'title' => 'Job Alerts - Jobkash',
            'description' => 'Manage your job search notifications.',
            'userName' => $userName,
            'jobAlerts' => $jobAlerts
        ]);
    }
    
    private function showCompanyProfile() {
        // Get current user's company ID (for demo, using company ID 1)
        $companyId = 1; // In real app, get from session
        
        // Get company name
        $dashboardData = $this->dashboardService ? $this->dashboardService->getEmployerDashboardData($companyId) : $this->getDefaultEmployerData();
        
        $this->renderPage('employer/company-profile', [
            'title' => 'Company Profile - Jobkash',
            'description' => 'Manage your company profile and information.',
            'companyName' => $dashboardData['company_name'] ?? 'Jobkash Employer',
            'userName' => $dashboardData['user_name'] ?? 'Employer'
        ]);
    }
    
    private function showApplications() {
        // Get current user's company ID from session
        $userId = $_SESSION['user_id'] ?? 1;
        
        // Get company ID from user's company_id field
        $companyId = 1; // Default fallback
        if ($this->db) {
            try {
                $user = $this->db->queryOne("SELECT company_id FROM users WHERE id = ?", [$userId]);
                $companyId = $user['company_id'] ?? 1;
            } catch (Exception $e) {
                // Use default company ID if database fails
            }
        }
        
        // Get dynamic applications data
        $applications = $this->dashboardService ? $this->dashboardService->getAllApplications($companyId) : $this->getApplicationsData();
        
        // Get company name
        $dashboardData = $this->dashboardService ? $this->dashboardService->getEmployerDashboardData($companyId) : $this->getDefaultEmployerData();
        
        $this->renderPage('employer/applications', [
            'title' => 'Job Applications - Jobkash',
            'description' => 'Manage and review job applications.',
            'applications' => $applications,
            'companyName' => $dashboardData['company_name'] ?? 'Jobkash Employer',
            'userName' => $dashboardData['user_name'] ?? 'Employer'
        ]);
    }
    
    private function showCreateJob() {
        // Get current user's company ID (for demo, using company ID 1)
        $companyId = 1; // In real app, get from session
        
        // Get company name
        $dashboardData = $this->dashboardService ? $this->dashboardService->getEmployerDashboardData($companyId) : $this->getDefaultEmployerData();
        
        $this->renderPage('employer/create-job', [
            'title' => 'Create Job Posting - Jobkash',
            'description' => 'Post a new job opening on Jobkash.',
            'companyName' => $dashboardData['company_name'] ?? 'Jobkash Employer',
            'userName' => $dashboardData['user_name'] ?? 'Employer'
        ]);
    }
    
    private function showEditJob() {
        // Get current user's company ID (for demo, using company ID 1)
        $companyId = 1; // In real app, get from session
        
        // Get job ID from query parameter
        $jobId = (int)($_GET['id'] ?? 0);
        
        if (!$jobId) {
            $this->show404();
            return;
        }
        
        // Get job data
        $job = null;
        if ($this->db) {
            $job = $this->db->queryOne(
                "SELECT * FROM jobs WHERE id = ? AND company_id = ?",
                [$jobId, $companyId]
            );
        }
        
        if (!$job) {
            $this->show404();
            return;
        }
        
        // Get company name
        $dashboardData = $this->dashboardService ? $this->dashboardService->getEmployerDashboardData($companyId) : $this->getDefaultEmployerData();
        
        $this->renderPage('employer/edit-job', [
            'title' => 'Edit Job Posting - Jobkash',
            'description' => 'Edit your job posting.',
            'companyName' => $dashboardData['company_name'] ?? 'Jobkash Employer',
            'userName' => $dashboardData['user_name'] ?? 'Employer',
            'job' => $job
        ]);
    }
    
    private function showManageJobs() {
        // Get current user's company ID (for demo, using company ID 1)
        $companyId = 1; // In real app, get from session
        
        // Get dynamic jobs data
        $dashboardData = $this->dashboardService ? $this->dashboardService->getEmployerDashboardData($companyId) : $this->getDefaultEmployerData();
        $jobs = $dashboardData['jobs'] ?? $this->getEmployerJobsData();
        
        $this->renderPage('employer/manage-jobs', [
            'title' => 'Manage Jobs - Jobkash',
            'description' => 'Manage your job postings and track applications.',
            'jobs' => $jobs,
            'companyName' => $dashboardData['company_name'] ?? 'Jobkash Employer',
            'userName' => $dashboardData['user_name'] ?? 'Employer'
        ]);
    }
    
    private function handleLogin() {
        try {
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $remember = isset($_POST['remember-me']);
            $csrfToken = $_POST['csrf_token'] ?? null;
            
            if (empty($email) || empty($password)) {
                $this->showLoginPage(['error' => 'Please fill in all fields']);
                return;
            }
            
            // Use unified authentication service
            if ($this->unifiedAuthService) {
                $result = $this->unifiedAuthService->authenticate($email, $password, $remember, $csrfToken);
                
                if ($result['success']) {
                    // Clear any output buffer to prevent redirect issues
                    if (ob_get_level()) {
                        ob_end_clean();
                    }
                    
                    // Redirect to appropriate dashboard
                    header("Location: " . $this->getAssetPath($result['redirect_url']));
                    exit;
                } else {
                    $this->showLoginPage(['error' => $result['error']]);
                    return;
                }
            } else {
                // Fallback to legacy authentication for demo
                if ($email === 'admin@techcorp.com' && $password === 'password') {
                    $_SESSION['user_id'] = 1;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_name'] = 'Admin User';
                    $_SESSION['user_role'] = 'admin';
                    $_SESSION['last_activity'] = time();
                    header("Location: " . $this->getAssetPath('/admin/dashboard'));
                    exit;
                } elseif ($email === 'employer@techcorp.com' && $password === 'password') {
                    $_SESSION['user_id'] = 1;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_name'] = 'John Smith';
                    $_SESSION['user_role'] = 'employer';
                    $_SESSION['company_name'] = 'Tech Corp';
                    $_SESSION['last_activity'] = time();
                    header("Location: " . $this->getAssetPath('/employer/dashboard'));
                    exit;
                } elseif ($email === 'jobseeker@example.com' && $password === 'password') {
                    $_SESSION['user_id'] = 2;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_name'] = 'Jane Doe';
                    $_SESSION['user_role'] = 'job_seeker';
                    $_SESSION['last_activity'] = time();
                    header("Location: " . $this->getAssetPath('/jobseeker/dashboard'));
                    exit;
                } else {
                    $this->showLoginPage(['error' => 'Invalid email or password']);
                    return;
                }
            }
        } catch (Exception $e) {
            $this->showLoginPage(['error' => 'Login failed. Please try again.']);
        }
    }
    
    private function handleRegister() {
        try {
            $data = [
                'email' => $_POST['email'] ?? '',
                'password' => $_POST['password'] ?? '',
                'first_name' => $_POST['first_name'] ?? '',
                'last_name' => $_POST['last_name'] ?? '',
                'user_type' => $_POST['role'] ?? 'job_seeker',
                'phone' => $_POST['phone'] ?? '',
                'location' => $_POST['location'] ?? '',
                'bio' => $_POST['bio'] ?? '',
                'skills' => $_POST['skills'] ?? '',
                'experience_level' => $_POST['experience_level'] ?? ''
            ];
            
            $csrfToken = $_POST['csrf_token'] ?? null;
            
            // Validate required fields
            $required = ['email', 'password', 'first_name', 'last_name'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    $this->showRegisterPage(['error' => 'Please fill in all required fields']);
                    return;
                }
            }
            
            // Validate password confirmation
            if ($data['password'] !== ($_POST['password_confirmation'] ?? '')) {
                $this->showRegisterPage(['error' => 'Passwords do not match']);
                return;
            }
            
            // Use unified authentication service
            if ($this->unifiedAuthService) {
                $result = $this->unifiedAuthService->register($data);
                
                if ($result['success']) {
                    $this->showLoginPage(['success' => $result['message']]);
                    return;
                } else {
                    $this->showRegisterPage(['error' => $result['error']]);
                    return;
                }
            }
            
            if ($this->userManager) {
                $result = $this->userManager->createUser($data);
                
                if ($result['success']) {
                    // Set session data
                    $_SESSION['user_id'] = $result['user_id'];
                    $_SESSION['user_type'] = $data['user_type'];
                    $_SESSION['user_name'] = $data['first_name'] . ' ' . $data['last_name'];
                    $_SESSION['user_email'] = $data['email'];
                    
                    // Redirect to appropriate dashboard based on role
                    $redirect = match($data['user_type']) {
                        'admin' => '/admin/dashboard',
                        'employer' => '/employer/dashboard',
                        'jobseeker' => '/jobseeker/dashboard',
                        default => '/'
                    };
                    header("Location: " . $this->getAssetPath($redirect));
                    exit;
                } else {
                    $this->showRegisterPage(['error' => $result['message']]);
                    return;
                }
            } else {
                $this->showRegisterPage(['error' => 'Registration is currently unavailable. Please try again later.']);
            }
        } catch (Exception $e) {
            $this->showRegisterPage(['error' => $e->getMessage()]);
        }
    }
    
    private function validateSession() {
        // Check if user is logged in
        if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
            // Check if session has expired (24 hours)
            if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 86400)) {
                $this->clearSession();
                return;
            }
            
            // Update last activity time
            $_SESSION['last_activity'] = time();
        }
    }
    
    private function clearSession() {
        // Clear all session data
        $_SESSION = array();
        
        // Destroy the session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destroy the session
        session_destroy();
        
        // Start a new session
        session_start();
    }
    
    /**
     * Get the appropriate dashboard URL based on user role
     */
    private function getDashboardUrl(): string {
        $userRole = $_SESSION['user_role'] ?? null;
        return match($userRole) {
            'employer' => '/employer/dashboard',
            'admin' => '/admin/dashboard',
            'job_seeker' => '/jobseeker/dashboard',
            default => '/jobseeker/dashboard' // Default fallback
        };
    }
    
    /**
     * Unified session validation and role detection
     * Returns array with validation status and user role
     */
    public function validateUserSession(): array {
        // Check if user is logged in
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            return [
                'is_logged_in' => false,
                'user_role' => null,
                'redirect_url' => $this->getAssetPath('/auth/login')
            ];
        }
        
        // Get user role with fallback detection
        $userRole = $_SESSION['user_role'] ?? null;
        
        // If user_role is not set, try to determine from other session data
        if (!$userRole) {
            if (isset($_SESSION['company_name']) && !empty($_SESSION['company_name'])) {
                $userRole = 'employer';
            } elseif (isset($_SESSION['admin_name']) && !empty($_SESSION['admin_name'])) {
                $userRole = 'admin';
            } else {
                $userRole = 'job_seeker';
            }
        }
        
        // Determine appropriate dashboard URL
        $dashboardUrl = match($userRole) {
            'employer' => $this->getAssetPath('/employer/dashboard'),
            'admin' => $this->getAssetPath('/admin/dashboard'),
            'job_seeker' => $this->getAssetPath('/jobseeker/dashboard'),
            default => $this->getAssetPath('/auth/login')
        };
        
        return [
            'is_logged_in' => true,
            'user_role' => $userRole,
            'user_id' => $_SESSION['user_id'],
            'user_name' => $_SESSION['user_name'] ?? 'User',
            'user_email' => $_SESSION['user_email'] ?? '',
            'company_name' => $_SESSION['company_name'] ?? null,
            'dashboard_url' => $dashboardUrl
        ];
    }
    
    /**
     * Global function for session validation (accessible in views)
     * @deprecated Use SessionValidator instead
     */
    public static function getSessionData(): array {
        // Check if user is logged in
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            return [
                'is_logged_in' => false,
                'user_role' => null,
                'redirect_url' => '/auth/login'
            ];
        }
        
        // Get user role with fallback detection
        $userRole = $_SESSION['user_type'] ?? $_SESSION['user_role'] ?? null;
        
        // If user_role is not set, try to determine from other session data
        if (!$userRole) {
            if (isset($_SESSION['company_name']) && !empty($_SESSION['company_name'])) {
                $userRole = 'employer';
            } elseif (isset($_SESSION['admin_name']) && !empty($_SESSION['admin_name'])) {
                $userRole = 'admin';
            } else {
                $userRole = 'job_seeker';
            }
        }
        
        // Determine appropriate dashboard URL
        $dashboardUrl = match($userRole) {
            'employer' => '/employer/dashboard',
            'admin' => '/admin/dashboard',
            'job_seeker' => '/jobseeker/dashboard',
            default => '/jobseeker/dashboard'
        };
        
        return [
            'is_logged_in' => true,
            'user_role' => $userRole,
            'user_id' => $_SESSION['user_id'],
            'user_name' => $_SESSION['user_name'] ?? 'User',
            'user_email' => $_SESSION['user_email'] ?? '',
            'company_name' => $_SESSION['company_name'] ?? null,
            'admin_name' => $_SESSION['admin_name'] ?? null,
            'dashboard_url' => $dashboardUrl
        ];
    }
    
    private function handleCheckSession() {
        // Set JSON response header
        header('Content-Type: application/json');
        
        $isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
        
        $userRole = $_SESSION['user_role'] ?? $_SESSION['user_type'] ?? null;

        echo json_encode([
            'logged_in' => $isLoggedIn,
            'user_id' => $_SESSION['user_id'] ?? null,
            'user_role' => $userRole,
            'company_name' => $_SESSION['company_name'] ?? null
        ]);
        
        exit;
    }

    private function handleForgotPassword() {
        $email = trim($_POST['email'] ?? '');

        if (empty($email)) {
            $this->showForgotPassword(['error' => 'Please enter your email address.']);
            return;
        }

        if ($this->unifiedAuthService) {
            $result = $this->unifiedAuthService->requestPasswordReset($email);
            if (!$result['success']) {
                $this->showForgotPassword(['error' => $result['error'] ?? 'Failed to request reset.']);
                return;
            }

            $resetLink = null;
            $emailSent = false;
            if (!empty($result['token'])) {
                $resetLink = $this->getAssetPath('/auth/reset-password?token=' . $result['token']);
                if ($this->communicationManager) {
                    $emailSent = $this->communicationManager->sendPasswordResetEmail($email, $result['token']);
                }
            }

            $data = [
                'success' => 'If the email exists, a reset link has been sent.'
            ];

            if (!$emailSent && $this->isLocalEnvironment() && $resetLink) {
                $data['reset_link'] = $resetLink;
                $data['success'] = 'Email is not configured. Use the reset link below.';
            }

            $this->showForgotPassword($data);
            return;
        }

        $this->showForgotPassword(['error' => 'Password reset is not available.']);
    }

    private function handleResetPassword() {
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirmation'] ?? '';

        if (empty($token)) {
            $this->showResetPassword(['error' => 'Reset token is missing.']);
            return;
        }

        if (empty($password) || empty($passwordConfirm)) {
            $this->showResetPassword(['error' => 'Please fill in all fields.', 'token' => $token]);
            return;
        }

        if ($password !== $passwordConfirm) {
            $this->showResetPassword(['error' => 'Passwords do not match.', 'token' => $token]);
            return;
        }

        if ($this->unifiedAuthService) {
            $result = $this->unifiedAuthService->resetPassword($token, $password);
            if ($result['success']) {
                $this->showLoginPage(['success' => 'Password reset successful. Please log in.']);
                return;
            }

            $this->showResetPassword(['error' => $result['error'] ?? 'Reset failed.', 'token' => $token]);
            return;
        }

        $this->showResetPassword(['error' => 'Password reset is not available.', 'token' => $token]);
    }
    
    // Job Seeker API Handlers
    private function handleApplyJob() {
        $controller = new \App\Http\Controllers\JobSeekerController();
        $controller->applyToJob();
    }
    
    private function handleSaveJob() {
        $controller = new \App\Http\Controllers\JobSeekerController();
        $controller->saveJob();
    }
    
    private function handleUnsaveJob() {
        $controller = new \App\Http\Controllers\JobSeekerController();
        $controller->unsaveJob();
    }
    
    private function handleGetSavedJobs() {
        $controller = new \App\Http\Controllers\JobSeekerController();
        $controller->getSavedJobs();
    }
    
    private function handleSaveJobAlert() {
        $controller = new \App\Http\Controllers\JobSeekerController();
        $controller->createJobAlert();
    }
    
    private function handleGetJobAlerts() {
        $controller = new \App\Http\Controllers\JobSeekerController();
        $controller->getJobAlerts();
    }
    
    private function handleToggleJobAlert() {
        $controller = new \App\Http\Controllers\JobSeekerController();
        $controller->toggleJobAlert();
    }
    
    private function handleDeleteJobAlert() {
        $controller = new \App\Http\Controllers\JobSeekerController();
        $controller->deleteJobAlert();
    }
    
    private function handleUpdateProfile() {
        $controller = new \App\Http\Controllers\JobSeekerController();
        $controller->updateProfile();
    }
    
    private function handleLogout() {
        // Use unified authentication service for logout
        if ($this->unifiedAuthService) {
            $this->unifiedAuthService->logout();
        } else {
            $this->clearSession();
        }
        
        header("Location: " . $this->getAssetPath('/'));
        exit;
    }
    
    private function show404() {
        header("Location: " . $this->getAssetPath('/jobs'));
        exit;
    }
    
    private function getAssetPath($path) {
        $basePath = '';
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $httpHost = $_SERVER['HTTP_HOST'] ?? '';

        // The "/Jobkash" subdirectory prefix is ONLY used for local XAMPP
        // development (http://localhost/Jobkash/...). In production the app is
        // served from the domain root, so the base path must always stay empty.
        // Otherwise, landing on a stray /Jobkash/* URL would make every
        // generated link keep the prefix and leak the local folder structure.
        $isLocal = (stripos($httpHost, 'localhost') !== false)
            || (strpos($httpHost, '127.0.0.1') !== false);

        if ($isLocal) {
            if (stripos($requestUri, '/jobkash') === 0) {
                $basePath = '/Jobkash';
            } elseif (strpos(__FILE__, 'Jobkash') !== false) {
                // Direct localhost access routed from the root .htaccess
                $basePath = '/Jobkash';
            }
        }

        return $basePath . $path;
    }
    
    private function renderPage($view, $data = []) {
        // Add helper functions to the data
        $data['getAssetPath'] = function($path) {
            return $this->getAssetPath($path);
        };
        
        $data['getTimeAgo'] = function($datetime) {
            return $this->getTimeAgo($datetime);
        };
        
        extract($data);
        
        $viewFile = __DIR__ . "/resources/views/{$view}.php";
        if (file_exists($viewFile)) {
            include $viewFile;
        } else {
            echo "<h1>View not found: {$view}</h1>";
        }
    }
    
    private function getTimeAgo(string $datetime): string
    {
        if (empty($datetime)) return 'Unknown';
        
        $time = time() - strtotime($datetime);
        
        if ($time < 60) return 'just now';
        if ($time < 3600) return floor($time/60) . ' minutes ago';
        if ($time < 86400) return floor($time/3600) . ' hours ago';
        if ($time < 2592000) return floor($time/86400) . ' days ago';
        
        return date('M j, Y', strtotime($datetime));
    }

    private function isLocalEnvironment(): bool
    {
        $serverName = $_SERVER['SERVER_NAME'] ?? '';
        $httpHost = $_SERVER['HTTP_HOST'] ?? '';
        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $appEnv = $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production';

        $isLocalhost = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true);
        $isWindowsLocal = strpos($httpHost, 'localhost') !== false || strpos($httpHost, '127.0.0.1') !== false;
        $isXampp = stripos($documentRoot, 'xampp') !== false || stripos($documentRoot, 'htdocs') !== false;
        $isLocalEnv = in_array($appEnv, ['local', 'development'], true);

        return $isLocalhost || $isWindowsLocal || $isXampp || $isLocalEnv;
    }
    
    private function generateSlug(string $title): string
    {
        // Convert to lowercase and replace spaces with hyphens
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = preg_replace('/[\s-]+/', '-', $slug);
        $slug = trim($slug, '-');
        
        // Add timestamp to ensure uniqueness
        $slug .= '-' . time();
        
        return $slug;
    }
    
    private function getFeaturedJobs() {
        // Mock data with new featured jobs
        return [
            [
                'id' => 13,
                'title' => 'Senior Frontend Developer',
                'company_name' => 'Tech Corp',
                'location' => 'San Francisco, CA',
                'job_type' => 'full_time',
                'description' => 'We are looking for a Senior Frontend Developer to join our team. You will be responsible for building user-facing features and ensuring the best user experience.',
                'featured' => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
            ],
            [
                'id' => 15,
                'title' => 'Data Scientist',
                'company_name' => 'Tech Corp',
                'location' => 'Seattle, WA',
                'job_type' => 'full_time',
                'description' => 'We are seeking a Data Scientist to analyze complex data and provide insights to drive business decisions.',
                'featured' => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 days'))
            ],
            [
                'id' => 1,
                'title' => 'Senior PHP Developer',
                'company_name' => 'Tech Corp',
                'location' => 'New York, NY',
                'job_type' => 'full_time',
                'description' => 'We are looking for an experienced PHP developer to join our team...',
                'featured' => 1,
                'created_at' => date('Y-m-d H:i:s')
            ]
        ];
    }
    
    private function getCategories() {
        // Updated categories based on actual jobs in database
        return [
            ['name' => 'Technology', 'slug' => 'technology', 'job_count' => 2],
            ['name' => 'Marketing', 'slug' => 'marketing', 'job_count' => 1],
            ['name' => 'Design', 'slug' => 'design', 'job_count' => 1],
            ['name' => 'Sales', 'slug' => 'sales', 'job_count' => 1],
            ['name' => 'Finance', 'slug' => 'finance', 'job_count' => 0],
            ['name' => 'Healthcare', 'slug' => 'healthcare', 'job_count' => 0]
        ];
    }
    
    private function getRecentJobs() {
        // Mock data with some of the new jobs we added
        return [
            [
                'id' => 13,
                'title' => 'Senior Frontend Developer',
                'company_name' => 'Tech Corp',
                'location' => 'San Francisco, CA',
                'job_type' => 'full_time',
                'description' => 'We are looking for a Senior Frontend Developer to join our team. You will be responsible for building user-facing features and ensuring the best user experience.',
                'featured' => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
            ],
            [
                'id' => 14,
                'title' => 'Marketing Manager',
                'company_name' => 'Tech Corp',
                'location' => 'New York, NY',
                'job_type' => 'full_time',
                'description' => 'Join our marketing team as a Marketing Manager. You will develop and execute marketing strategies to drive growth and brand awareness.',
                'featured' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 days'))
            ],
            [
                'id' => 15,
                'title' => 'Data Scientist',
                'company_name' => 'Tech Corp',
                'location' => 'Seattle, WA',
                'job_type' => 'full_time',
                'description' => 'We are seeking a Data Scientist to analyze complex data and provide insights to drive business decisions.',
                'featured' => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 days'))
            ],
            [
                'id' => 16,
                'title' => 'UX Designer',
                'company_name' => 'Tech Corp',
                'location' => 'Austin, TX',
                'job_type' => 'full_time',
                'description' => 'Looking for a creative UX Designer to design intuitive and engaging user experiences for our products.',
                'featured' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-4 days'))
            ],
            [
                'id' => 17,
                'title' => 'DevOps Engineer',
                'company_name' => 'Tech Corp',
                'location' => 'Remote',
                'job_type' => 'full_time',
                'description' => 'Join our DevOps team to build and maintain our cloud infrastructure and deployment pipelines.',
                'featured' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-5 days'))
            ],
            [
                'id' => 18,
                'title' => 'Content Writer',
                'company_name' => 'Tech Corp',
                'location' => 'Chicago, IL',
                'job_type' => 'part_time',
                'description' => 'Join our content team as a Content Writer to create engaging content for our marketing and product teams.',
                'featured' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-6 days'))
            ],
            [
                'id' => 19,
                'title' => 'Sales Representative',
                'company_name' => 'Tech Corp',
                'location' => 'Miami, FL',
                'job_type' => 'full_time',
                'description' => 'We are seeking a Sales Representative to drive sales growth and build relationships with clients.',
                'featured' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-7 days'))
            ]
        ];
    }
    
    private function getAllJobs() {
        // Combine featured and recent jobs for now
        return array_merge($this->getFeaturedJobs(), $this->getRecentJobs());
    }
    
    private function getApplicationsData() {
        // Mock applications data
        return [
            [
                'id' => 1,
                'candidate_name' => 'John Smith',
                'job_title' => 'Senior PHP Developer',
                'applied_at' => '2 hours ago',
                'status' => 'new',
                'experience' => '5 years experience',
                'location' => 'New York, NY',
                'education' => 'Bachelor\'s in Computer Science',
                'cover_letter' => 'I am excited about the opportunity to join Tech Corp as a Senior PHP Developer. With 5 years of experience in PHP development and a strong background in Laravel, I believe I can contribute significantly to your team...',
                'resume_url' => '#'
            ],
            [
                'id' => 2,
                'candidate_name' => 'Sarah Johnson',
                'job_title' => 'Frontend Developer',
                'applied_at' => '1 day ago',
                'status' => 'under_review',
                'experience' => '3 years experience',
                'location' => 'San Francisco, CA',
                'education' => 'Master\'s in Web Development',
                'cover_letter' => 'I am passionate about creating beautiful and functional user interfaces. My experience with React, Vue.js, and modern CSS frameworks makes me a strong candidate for this position...',
                'resume_url' => '#'
            ],
            [
                'id' => 3,
                'candidate_name' => 'Mike Chen',
                'job_title' => 'DevOps Engineer',
                'applied_at' => '3 days ago',
                'status' => 'interview_scheduled',
                'experience' => '4 years experience',
                'location' => 'Austin, TX',
                'education' => 'Bachelor\'s in Engineering',
                'cover_letter' => 'I have extensive experience with AWS, Docker, and Kubernetes. I\'m excited about the opportunity to help scale your infrastructure and improve deployment processes...',
                'resume_url' => '#'
            ],
            [
                'id' => 4,
                'candidate_name' => 'Alex Lee',
                'job_title' => 'Full Stack Developer',
                'applied_at' => '1 week ago',
                'status' => 'rejected',
                'experience' => '6 years experience',
                'location' => 'Seattle, WA',
                'education' => 'Bachelor\'s in Software Engineering',
                'cover_letter' => 'I am a full-stack developer with experience in both frontend and backend technologies. I\'m looking for a challenging role where I can grow and contribute to meaningful projects...',
                'resume_url' => '#'
            ],
            [
                'id' => 5,
                'candidate_name' => 'Emily Davis',
                'job_title' => 'UI/UX Designer',
                'applied_at' => '2 days ago',
                'status' => 'new',
                'experience' => '4 years experience',
                'location' => 'Los Angeles, CA',
                'education' => 'Bachelor\'s in Design',
                'cover_letter' => 'I am a creative designer with a passion for user-centered design. My experience includes working with startups and enterprise companies to create intuitive and engaging user experiences...',
                'resume_url' => '#'
            ],
            [
                'id' => 6,
                'candidate_name' => 'David Wilson',
                'job_title' => 'Backend Developer',
                'applied_at' => '4 days ago',
                'status' => 'under_review',
                'experience' => '7 years experience',
                'location' => 'Boston, MA',
                'education' => 'Master\'s in Computer Science',
                'cover_letter' => 'I specialize in backend development with expertise in Node.js, Python, and database design. I\'m excited about the opportunity to work on scalable systems...',
                'resume_url' => '#'
            ]
        ];
    }
    
    private function getEmployerJobsData() {
        // Mock employer jobs data
        return [
            [
                'id' => 1,
                'title' => 'Senior PHP Developer',
                'status' => 'active',
                'featured' => true,
                'posted_at' => '5 days ago',
                'applications_count' => 12,
                'location' => 'New York, NY',
                'job_type' => 'Full Time',
                'salary_range' => '$80,000 - $120,000'
            ],
            [
                'id' => 2,
                'title' => 'Frontend Developer',
                'status' => 'active',
                'featured' => false,
                'posted_at' => '1 week ago',
                'applications_count' => 8,
                'location' => 'San Francisco, CA',
                'job_type' => 'Full Time',
                'salary_range' => '$70,000 - $100,000'
            ],
            [
                'id' => 3,
                'title' => 'DevOps Engineer',
                'status' => 'active',
                'featured' => false,
                'posted_at' => '3 days ago',
                'applications_count' => 15,
                'location' => 'Austin, TX',
                'job_type' => 'Full Time',
                'salary_range' => '$90,000 - $130,000'
            ],
            [
                'id' => 4,
                'title' => 'UI/UX Designer',
                'status' => 'paused',
                'featured' => false,
                'posted_at' => '2 weeks ago',
                'applications_count' => 6,
                'location' => 'Remote',
                'job_type' => 'Contract',
                'salary_range' => '$60,000 - $80,000'
            ],
            [
                'id' => 5,
                'title' => 'Marketing Manager',
                'status' => 'closed',
                'featured' => false,
                'posted_at' => '1 month ago',
                'applications_count' => 25,
                'location' => 'Chicago, IL',
                'job_type' => 'Full Time',
                'salary_range' => '$65,000 - $85,000'
            ],
            [
                'id' => 6,
                'title' => 'Data Scientist',
                'status' => 'active',
                'featured' => true,
                'posted_at' => '1 day ago',
                'applications_count' => 3,
                'location' => 'Seattle, WA',
                'job_type' => 'Full Time',
                'salary_range' => '$100,000 - $150,000'
            ]
        ];
    }
    
    private function getDefaultAdminStats() {
        return [
            'total_users' => 0,
            'total_jobs' => 0,
            'total_companies' => 0,
            'total_applications' => 0,
            'recent_activity' => []
        ];
    }
    
    private function getDefaultEmployerData() {
        return [
            'active_jobs' => 0,
            'total_applications' => 0,
            'new_applications' => 0,
            'company_views' => 0,
            'recent_applications' => [],
            'jobs' => []
        ];
    }
    
    private function getDefaultJobSeekerData() {
        return [
            'applications_sent' => 0,
            'saved_jobs' => 0,
            'job_alerts' => 0,
            'profile_views' => 0,
            'recent_applications' => [],
            'recommended_jobs' => []
        ];
    }
    
    private function handleUpdateJobStatus() {
        // Set JSON response header
        header('Content-Type: application/json');
        
        try {
            // Check if it's a POST request
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Method not allowed');
            }
            
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['job_id']) || !isset($input['status'])) {
                throw new Exception('Invalid input data');
            }
            
            $jobId = (int)$input['job_id'];
            $status = $input['status'];
            
            // Validate status and map to database values
            $statusMap = [
                'active' => 'active',
                'paused' => 'inactive', 
                'closed' => 'inactive',
                'filled' => 'filled'
            ];
            
            if (!isset($statusMap[$status])) {
                throw new Exception('Invalid status');
            }
            
            $dbStatus = $statusMap[$status];
            
            // Update job status in database
            if ($this->db) {
                $result = $this->db->execute(
                    "UPDATE jobs SET status = ?, updated_at = NOW() WHERE id = ?",
                    [$dbStatus, $jobId]
                );
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Job status updated successfully'
                    ]);
                } else {
                    throw new Exception('Failed to update job status');
                }
            } else {
                // Mock response for demo
                echo json_encode([
                    'success' => true,
                    'message' => 'Job status updated successfully (demo mode)'
                ]);
            }
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        
        exit;
    }
    
    private function handleCreateJob() {
        // Set JSON response header
        header('Content-Type: application/json');
        
        try {
            // Check if it's a POST request
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Method not allowed');
            }
            
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['title']) || !isset($input['description'])) {
                throw new Exception('Title and description are required');
            }
            
            // Get current user's company ID (for demo, using company ID 1)
            $companyId = 1; // In real app, get from session
            
            // Prepare job data
            $jobData = [
                'title' => $input['title'],
                'slug' => $this->generateSlug($input['title']),
                'description' => $input['description'],
                'requirements' => $input['requirements'] ?? null,
                'benefits' => $input['benefits'] ?? null,
                'location' => $input['location'],
                'job_type' => $input['job_type'],
                'category' => $input['category'] ?? 'other',
                'salary_min' => !empty($input['salary_min']) ? (float)$input['salary_min'] : null,
                'salary_max' => !empty($input['salary_max']) ? (float)$input['salary_max'] : null,
                'salary_period' => $input['salary_period'] ?? 'yearly',
                'experience_level' => $input['experience_level'] ?? null,
                'status' => $input['status'] === 'paused' ? 'inactive' : ($input['status'] ?? 'active'),
                'featured' => isset($input['featured']) ? 1 : 0,
                'company_id' => $companyId,
                'created_by' => 1 // In real app, get from session
            ];
            
            // Create job in database
            if ($this->db) {
                $sql = "INSERT INTO jobs (title, slug, description, requirements, benefits, location, job_type, 
                        category, salary_min, salary_max, salary_period, experience_level, status, featured, 
                        company_id, created_by, created_at, updated_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
                
                $result = $this->db->execute($sql, [
                    $jobData['title'], $jobData['slug'], $jobData['description'], $jobData['requirements'], 
                    $jobData['benefits'], $jobData['location'], $jobData['job_type'], $jobData['category'],
                    $jobData['salary_min'], $jobData['salary_max'], $jobData['salary_period'],
                    $jobData['experience_level'], $jobData['status'], $jobData['featured'],
                    $jobData['company_id'], $jobData['created_by']
                ]);
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Job created successfully',
                        'job_id' => $this->db->getConnection()->lastInsertId()
                    ]);
                } else {
                    throw new Exception('Failed to create job');
                }
            } else {
                // Mock response for demo
                echo json_encode([
                    'success' => true,
                    'message' => 'Job created successfully (demo mode)',
                    'job_id' => rand(1000, 9999)
                ]);
            }
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        
        exit;
    }
    
    private function handleUpdateJob() {
        // Set JSON response header
        header('Content-Type: application/json');
        
        try {
            // Check if it's a POST request
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Method not allowed');
            }
            
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['job_id']) || !isset($input['title']) || !isset($input['description'])) {
                throw new Exception('Job ID, title and description are required');
            }
            
            $jobId = (int)$input['job_id'];
            $companyId = 1; // In real app, get from session
            
            // Prepare job data
            $jobData = [
                'title' => $input['title'],
                'description' => $input['description'],
                'requirements' => $input['requirements'] ?? null,
                'benefits' => $input['benefits'] ?? null,
                'location' => $input['location'],
                'job_type' => $input['job_type'],
                'category' => $input['category'] ?? 'other',
                'salary_min' => !empty($input['salary_min']) ? (float)$input['salary_min'] : null,
                'salary_max' => !empty($input['salary_max']) ? (float)$input['salary_max'] : null,
                'salary_period' => $input['salary_period'] ?? 'yearly',
                'experience_level' => $input['experience_level'] ?? null,
                'status' => $input['status'] === 'paused' ? 'inactive' : ($input['status'] ?? 'active'),
                'featured' => isset($input['featured']) ? 1 : 0
            ];
            
            // Update job in database
            if ($this->db) {
                $sql = "UPDATE jobs SET title = ?, description = ?, requirements = ?, benefits = ?, 
                        location = ?, job_type = ?, category = ?, salary_min = ?, salary_max = ?, salary_period = ?, 
                        experience_level = ?, status = ?, featured = ?, updated_at = NOW() 
                        WHERE id = ? AND company_id = ?";
                
                $result = $this->db->execute($sql, [
                    $jobData['title'], $jobData['description'], $jobData['requirements'], 
                    $jobData['benefits'], $jobData['location'], $jobData['job_type'], $jobData['category'],
                    $jobData['salary_min'], $jobData['salary_max'], $jobData['salary_period'],
                    $jobData['experience_level'], $jobData['status'], $jobData['featured'],
                    $jobId, $companyId
                ]);
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Job updated successfully'
                    ]);
                } else {
                    throw new Exception('Failed to update job');
                }
            } else {
                // Mock response for demo
                echo json_encode([
                    'success' => true,
                    'message' => 'Job updated successfully (demo mode)'
                ]);
            }
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        
        exit;
    }
    
    private function getAllCompanies() {
        // Mock data for companies
        return [
            [
                'id' => 1,
                'name' => 'Tech Corp',
                'description' => 'Leading technology company specializing in innovative solutions.',
                'location' => 'New York, NY',
                'job_count' => 15
            ],
            [
                'id' => 2,
                'name' => 'Web Solutions',
                'description' => 'Full-service web development and digital marketing agency.',
                'location' => 'San Francisco, CA',
                'job_count' => 8
            ],
            [
                'id' => 3,
                'name' => 'Cloud Systems',
                'description' => 'Cloud infrastructure and DevOps solutions provider.',
                'location' => 'Austin, TX',
                'job_count' => 12
            ],
            [
                'id' => 4,
                'name' => 'Innovation Labs',
                'description' => 'Research and development company focused on emerging technologies.',
                'location' => 'Seattle, WA',
                'job_count' => 6
            ]
        ];
    }
    
    // Search API handlers
    private function handleQuickSearch() {
        require_once 'src/App/Http/Controllers/SearchController.php';
        $controller = new \App\Http\Controllers\SearchController();
        $controller->quickSearch();
    }
    
    private function handleJobSearch() {
        require_once 'src/App/Http/Controllers/SearchController.php';
        $controller = new \App\Http\Controllers\SearchController();
        $controller->searchJobs();
    }
    
    private function handleSearchSuggestions() {
        require_once 'src/App/Http/Controllers/SearchController.php';
        $controller = new \App\Http\Controllers\SearchController();
        $controller->getSuggestions();
    }
    
    private function handleSearchStats() {
        require_once 'src/App/Http/Controllers/SearchController.php';
        $controller = new \App\Http\Controllers\SearchController();
        $controller->getStats();
    }
    
    /**
     * Get employer dashboard data using centralized managers
     */
    private function getEmployerDashboardData(int $userId, int $companyId): array
    {
        try {
            // Get user information
            $user = $this->userManager ? $this->userManager->getUserById($userId) : null;
            
            // Get profile information
            $profile = $this->profileManager ? $this->profileManager->getProfileByUserId($userId) : null;
            $profileStats = $this->profileManager ? $this->profileManager->getProfileStats($userId) : [];
            
            // Get company information
            $company = null;
            if ($this->db) {
                $companies = $this->db->query("SELECT * FROM companies WHERE id = ?", [$companyId]);
                $company = $companies[0] ?? null;
            }
            
            // Get job statistics using JobManager
            $jobStats = $this->jobManager ? $this->jobManager->getJobStats() : [];
            
            // Get company-specific jobs
            $companyJobs = $this->jobManager ? $this->jobManager->getJobsByCompany($companyId, 10, 0) : [];
            
            // Get recent applications
            $recentApplications = [];
            if ($this->db) {
                $recentApplications = $this->db->query(
                    "SELECT a.*, j.title as job_title, u.first_name, u.last_name, u.email 
                     FROM applications a 
                     LEFT JOIN jobs j ON a.job_id = j.id 
                     LEFT JOIN users u ON a.user_id = u.id 
                     WHERE j.company_id = ? 
                     ORDER BY a.created_at DESC 
                     LIMIT 10",
                    [$companyId]
                );
            }
            
            // Get notification count
            $notificationCount = $this->notificationManager ? $this->notificationManager->getUnreadCount($userId) : 0;
            
            return [
                'user_name' => $user['first_name'] . ' ' . $user['last_name'] ?? 'Employer',
                'company_name' => $company['name'] ?? 'Your Company',
                'company_id' => $companyId,
                'total_jobs' => count($companyJobs),
                'active_jobs' => count(array_filter($companyJobs, fn($job) => $job['status'] === 'active')),
                'paused_jobs' => count(array_filter($companyJobs, fn($job) => $job['status'] === 'paused')),
                'closed_jobs' => count(array_filter($companyJobs, fn($job) => $job['status'] === 'closed')),
                'total_applications' => count($recentApplications),
                'recent_applications' => $recentApplications,
                'company_jobs' => $companyJobs,
                'notification_count' => $notificationCount,
                'job_stats' => $jobStats,
                'profile_completion' => $profileStats['profile_completion'] ?? 0,
                'profile_views' => $profileStats['views_count'] ?? 0,
                'profile_slug' => $profile['slug'] ?? null,
                'profile_url' => $profile ? $this->getAssetPath('/u/' . $profile['slug']) : null
            ];
            
        } catch (Exception $e) {
            error_log("Employer dashboard data error: " . $e->getMessage());
            return $this->getDefaultEmployerData();
        }
    }
    
    /**
     * Get job seeker dashboard data using centralized managers
     */
    private function getJobSeekerDashboardData(int $userId): array
    {
        try {
            // Get user information
            $user = $this->userManager ? $this->userManager->getUserById($userId) : null;
            
            // Get profile information
            $profile = $this->profileManager ? $this->profileManager->getProfileByUserId($userId) : null;
            $profileStats = $this->profileManager ? $this->profileManager->getProfileStats($userId) : [];
            
            // Get user's applications
            $applications = [];
            if ($this->db) {
                $applications = $this->db->query(
                    "SELECT a.*, j.title as job_title, j.location, c.name as company_name, j.status as job_status
                     FROM applications a 
                     LEFT JOIN jobs j ON a.job_id = j.id 
                     LEFT JOIN companies c ON j.company_id = c.id 
                     WHERE a.user_id = ? 
                     ORDER BY a.created_at DESC",
                    [$userId]
                );
            }
            
            // Get saved jobs
            $savedJobs = [];
            if ($this->db) {
                $savedJobs = $this->db->query(
                    "SELECT sj.*, j.title, j.location, j.job_type, c.name as company_name
                     FROM saved_jobs sj 
                     LEFT JOIN jobs j ON sj.job_id = j.id 
                     LEFT JOIN companies c ON j.company_id = c.id 
                     WHERE sj.user_id = ? 
                     ORDER BY sj.created_at DESC",
                    [$userId]
                );
            }
            
            // Get job recommendations using SearchManager
            $recommendations = [];
            if ($this->userManager && $this->searchManager) {
                $userData = $this->userManager->getUserById($userId);
                if ($userData) {
                    $filters = [
                        'location' => $userData['location'] ?? '',
                        'experience_level' => $userData['experience_level'] ?? ''
                    ];
                    $searchResults = $this->searchManager->searchJobs($filters, 1, 5);
                    $recommendations = $searchResults['jobs'] ?? [];
                }
            }
            
            // Get notification count
            $notificationCount = $this->notificationManager ? $this->notificationManager->getUnreadCount($userId) : 0;
            
            // Get user's notifications
            $notifications = $this->notificationManager ? $this->notificationManager->getUserNotifications($userId, 5, 0) : [];
            
            return [
                'user_name' => $user['first_name'] . ' ' . $user['last_name'] ?? 'Job Seeker',
                'applications_sent' => count($applications),
                'saved_jobs' => count($savedJobs),
                'job_recommendations' => count($recommendations),
                'profile_completion' => $profileStats['profile_completion'] ?? 0,
                'profile_views' => $profileStats['views_count'] ?? 0,
                'profile_slug' => $profile['slug'] ?? null,
                'profile_url' => $profile ? $this->getAssetPath('/u/' . $profile['slug']) : null,
                'recent_applications' => array_slice($applications, 0, 5),
                'saved_jobs_list' => array_slice($savedJobs, 0, 5),
                'recommendations' => $recommendations,
                'notification_count' => $notificationCount,
                'notifications' => $notifications,
                'user_data' => $user
            ];
            
        } catch (Exception $e) {
            error_log("Job seeker dashboard data error: " . $e->getMessage());
            return $this->getDefaultJobSeekerData();
        }
    }
    
    /**
     * Calculate profile completion percentage
     */
    private function calculateProfileCompletion(?array $user): int
    {
        if (!$user) return 0;
        
        $fields = ['first_name', 'last_name', 'email', 'phone', 'location', 'bio', 'skills', 'experience_level'];
        $completed = 0;
        
        foreach ($fields as $field) {
            if (!empty($user[$field])) {
                $completed++;
            }
        }
        
        return round(($completed / count($fields)) * 100);
    }
    
    /**
     * Show public profile page
     */
    private function showPublicProfile(string $slug)
    {
        try {
            $profile = $this->profileManager ? $this->profileManager->getCompleteProfile($slug) : null;
            
            if (!$profile) {
                $this->renderPage('error-404', [
                    'title' => 'Profile Not Found - Jobkash',
                    'description' => 'The requested profile could not be found.'
                ]);
                return;
            }
            
            // Record view if not the profile owner
            $viewerUserId = $_SESSION['user_id'] ?? null;
            if ($viewerUserId !== $profile['user_id']) {
                $this->profileManager->recordProfileView($profile['user_id'], $viewerUserId);
            }
            
            $this->renderPage('profile/public', [
                'title' => $profile['headline'] . ' - ' . $profile['first_name'] . ' ' . $profile['last_name'] . ' - Jobkash',
                'description' => $profile['about'] ? substr(strip_tags($profile['about']), 0, 160) : 'View ' . $profile['first_name'] . ' ' . $profile['last_name'] . '\'s professional profile on Jobkash',
                'profile' => $profile,
                'og_image' => $profile['profile_photo'] ?? '/assets/images/jobkash-og.jpg',
                'og_url' => $this->getAssetPath('/u/' . $profile['slug'])
            ]);
            
        } catch (Exception $e) {
            error_log("Show public profile error: " . $e->getMessage());
            $this->renderPage('error-500', [
                'title' => 'Error - Jobkash',
                'description' => 'An error occurred while loading the profile.'
            ]);
        }
    }
    
    /**
     * Show profile edit page
     */
    private function showProfileEdit()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            header('Location: ' . $this->getAssetPath('/auth/login'));
            exit;
        }
        
        try {
            $profile = $this->profileManager ? $this->profileManager->getProfileByUserId($userId) : null;
            $stats = $this->profileManager ? $this->profileManager->getProfileStats($userId) : [];
            
            $this->renderPage('profile/edit', [
                'title' => 'Edit Profile - Jobkash',
                'description' => 'Edit your professional profile',
                'profile' => $profile,
                'stats' => $stats
            ]);
            
        } catch (Exception $e) {
            error_log("Show profile edit error: " . $e->getMessage());
            $this->renderPage('error-500', [
                'title' => 'Error - Jobkash',
                'description' => 'An error occurred while loading the profile editor.'
            ]);
        }
    }
    
    /**
     * Handle profile update
     */
    private function handleProfileUpdate()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->updateProfile();
            
        } catch (Exception $e) {
            error_log("Handle profile update error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update profile']);
        }
    }
    
    /**
     * Handle profile photo upload
     */
    private function handleProfilePhotoUpload()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->uploadProfilePhoto();
            
        } catch (Exception $e) {
            error_log("Handle profile photo upload error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to upload photo']);
        }
    }
    
    /**
     * Handle add experience
     */
    private function handleAddExperience()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->addWorkExperience();
            
        } catch (Exception $e) {
            error_log("Handle add experience error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to add experience']);
        }
    }
    
    /**
     * Handle add education
     */
    private function handleAddEducation()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->addEducation();
            
        } catch (Exception $e) {
            error_log("Handle add education error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to add education']);
        }
    }
    
    /**
     * Handle add skill
     */
    private function handleAddSkill()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->addSkill();
            
        } catch (Exception $e) {
            error_log("Handle add skill error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to add skill']);
        }
    }

    private function handleAddPortfolio()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->addPortfolio();

        } catch (Exception $e) {
            error_log("Handle add portfolio error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to add portfolio item']);
        }
    }

    private function handleGetExperience()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->getExperience();

        } catch (Exception $e) {
            error_log("Handle get experience error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to get experience']);
        }
    }

    private function handleGetEducation()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->getEducation();

        } catch (Exception $e) {
            error_log("Handle get education error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to get education']);
        }
    }

    private function handleGetSkills()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->getSkills();

        } catch (Exception $e) {
            error_log("Handle get skills error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to get skills']);
        }
    }

    private function handleGetPortfolio()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->getPortfolio();

        } catch (Exception $e) {
            error_log("Handle get portfolio error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to get portfolio']);
        }
    }

    private function handleUploadPhoto()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->uploadPhoto();

        } catch (Exception $e) {
            error_log("Handle upload photo error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to upload photo']);
        }
    }

    private function handleUploadResume()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->uploadResume();

        } catch (Exception $e) {
            error_log("Handle upload resume error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to upload resume']);
        }
    }

    private function handleGenerateResume()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->generateResume();

        } catch (Exception $e) {
            error_log("Handle generate resume error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to generate resume']);
        }
    }

    private function handleDownloadResume()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->downloadResume();

        } catch (Exception $e) {
            error_log("Handle download resume error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to download resume']);
        }
    }
    
    /**
     * Handle profile stats
     */
    private function handleProfileStats()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->getProfileStats();
            
        } catch (Exception $e) {
            error_log("Handle profile stats error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to get profile stats']);
        }
    }
    
    /**
     * Handle delete experience
     */
    private function handleDeleteExperience()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->deleteExperience();

        } catch (Exception $e) {
            error_log("Handle delete experience error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete experience']);
        }
    }

    /**
     * Handle delete education
     */
    private function handleDeleteEducation()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->deleteEducation();

        } catch (Exception $e) {
            error_log("Handle delete education error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete education']);
        }
    }

    /**
     * Handle delete skill
     */
    private function handleDeleteSkill()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->deleteSkill();

        } catch (Exception $e) {
            error_log("Handle delete skill error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete skill']);
        }
    }

    /**
     * Handle delete portfolio
     */
    private function handleDeletePortfolio()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->deletePortfolio();

        } catch (Exception $e) {
            error_log("Handle delete portfolio error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete portfolio item']);
        }
    }
    
    /**
     * Handle get education by ID
     */
    private function handleGetEducationById()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->getEducationById();

        } catch (Exception $e) {
            error_log("Handle get education by ID error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to get education']);
        }
    }

    /**
     * Handle update education
     */
    private function handleUpdateEducation()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->updateEducation();

        } catch (Exception $e) {
            error_log("Handle update education error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update education']);
        }
    }
    
    /**
     * Handle get experience by ID
     */
    private function handleGetExperienceById()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->getExperienceById();

        } catch (Exception $e) {
            error_log("Handle get experience by ID error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to get experience']);
        }
    }

    /**
     * Handle update experience
     */
    private function handleUpdateExperience()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->updateExperience();

        } catch (Exception $e) {
            error_log("Handle update experience error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update experience']);
        }
    }
    
    /**
     * Handle get portfolio by ID
     */
    private function handleGetPortfolioById()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->getPortfolioById();

        } catch (Exception $e) {
            error_log("Handle get portfolio by ID error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to get portfolio item']);
        }
    }

    /**
     * Handle update portfolio
     */
    private function handleUpdatePortfolio()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->updatePortfolio();

        } catch (Exception $e) {
            error_log("Handle update portfolio error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update portfolio item']);
        }
    }
    
    /**
     * Handle check username
     */
    private function handleCheckUsername()
    {
        try {
            require_once 'src/App/Http/Controllers/ProfileController.php';
            $controller = new \App\Http\Controllers\ProfileController();
            $controller->checkUsername();
            
        } catch (Exception $e) {
            error_log("Handle check username error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to check username']);
        }
    }
    
    /**
     * Handle advanced search
     */
    private function handleAdvancedSearch()
    {
        header('Content-Type: application/json');
        
        try {
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                throw new Exception('Invalid input data');
            }
            
            // Initialize advanced search service
            require_once 'src/App/Services/AdvancedSearchService.php';
            $searchService = new \App\Services\AdvancedSearchService($this->db, $this->searchManager);
            
            // Perform search
            $result = $searchService->searchJobs($input);
            
            echo json_encode($result);
            
        } catch (Exception $e) {
            error_log("Advanced search error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Search failed. Please try again.',
                'results' => [],
                'total' => 0
            ]);
        }
    }
    
    /**
     * Handle save search
     */
    private function handleSaveSearch()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }
            
            $userId = $_SESSION['user_id'];
            
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['name']) || !isset($input['criteria'])) {
                throw new Exception('Invalid input data');
            }
            
            // Initialize advanced search service
            require_once 'src/App/Services/AdvancedSearchService.php';
            $searchService = new \App\Services\AdvancedSearchService($this->db, $this->searchManager);
            
            // Save search
            $result = $searchService->saveSearch($userId, $input['criteria'], $input['name']);
            
            echo json_encode($result);
            
        } catch (Exception $e) {
            error_log("Save search error: " . $e->getMessage());
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Handle MFA secret generation
     */
    private function handleMfaGenerate()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }
            
            $userId = $_SESSION['user_id'];
            
            // Generate MFA secret
            $mfaSecret = $this->generateMfaSecret();
            
            // Generate QR code URL
            $qrCodeUrl = $this->generateQrCodeUrl($userId, $mfaSecret);
            
            echo json_encode([
                'success' => true,
                'secret' => $mfaSecret,
                'qr_code_url' => $qrCodeUrl
            ]);
            
        } catch (Exception $e) {
            error_log("MFA generate error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Handle MFA verification
     */
    private function handleMfaVerify()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }
            
            $userId = $_SESSION['user_id'];
            
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['code'])) {
                throw new Exception('Invalid input data');
            }
            
            $code = $input['code'];
            
            // Verify MFA code
            if ($this->verifyMfaCode($userId, $code)) {
                // Enable MFA for user
                $this->enableMfaForUser($userId);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'MFA enabled successfully'
                ]);
            } else {
                throw new Exception('Invalid verification code');
            }
            
        } catch (Exception $e) {
            error_log("MFA verify error: " . $e->getMessage());
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Handle MFA status check
     */
    private function handleMfaStatus()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }
            
            $userId = $_SESSION['user_id'];
            
            // Get MFA status
            $mfaEnabled = $this->getMfaStatus($userId);
            
            echo json_encode([
                'success' => true,
                'mfa_enabled' => $mfaEnabled
            ]);
            
        } catch (Exception $e) {
            error_log("MFA status error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Handle MFA backup codes generation
     */
    private function handleMfaBackupCodes()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }
            
            $userId = $_SESSION['user_id'];
            
            // Generate backup codes
            $backupCodes = $this->generateBackupCodes($userId);
            
            echo json_encode([
                'success' => true,
                'codes' => $backupCodes
            ]);
            
        } catch (Exception $e) {
            error_log("MFA backup codes error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Handle MFA disable
     */
    private function handleMfaDisable()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }
            
            $userId = $_SESSION['user_id'];
            
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['password'])) {
                throw new Exception('Password required to disable MFA');
            }
            
            $password = $input['password'];
            
            // Verify password and disable MFA
            if ($this->disableMfaForUser($userId, $password)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'MFA disabled successfully'
                ]);
            } else {
                throw new Exception('Invalid password');
            }
            
        } catch (Exception $e) {
            error_log("MFA disable error: " . $e->getMessage());
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Generate MFA secret
     */
    private function generateMfaSecret(): string
    {
        return base32_encode(random_bytes(20));
    }
    
    /**
     * Generate QR code URL for MFA setup
     */
    private function generateQrCodeUrl(int $userId, string $secret): string
    {
        $issuer = 'Jobkash';
        $accountName = "user{$userId}@jobkash.com";
        
        $url = "otpauth://totp/{$issuer}:{$accountName}?secret={$secret}&issuer={$issuer}";
        
        return "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($url);
    }
    
    /**
     * Verify MFA code
     */
    private function verifyMfaCode(int $userId, string $code): bool
    {
        // This is a simplified verification - in production, you'd store and verify against the actual secret
        // For now, we'll just check if it's a 6-digit number
        return preg_match('/^\d{6}$/', $code);
    }
    
    /**
     * Enable MFA for user
     */
    private function enableMfaForUser(int $userId): void
    {
        if ($this->db) {
            $this->db->execute(
                "UPDATE users SET mfa_enabled = 1, updated_at = NOW() WHERE id = ?",
                [$userId]
            );
        }
    }
    
    /**
     * Get MFA status for user
     */
    private function getMfaStatus(int $userId): bool
    {
        if ($this->db) {
            $result = $this->db->query(
                "SELECT mfa_enabled FROM users WHERE id = ?",
                [$userId]
            );
            
            if ($result && count($result) > 0) {
                return (bool)$result[0]['mfa_enabled'];
            }
        }
        
        return false;
    }
    
    /**
     * Generate backup codes for user
     */
    private function generateBackupCodes(int $userId): array
    {
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $codes[] = strtoupper(substr(md5(uniqid()), 0, 8));
        }
        
        // Store codes in database (simplified)
        if ($this->db) {
            $this->db->execute(
                "UPDATE users SET two_factor_backup_codes = ?, updated_at = NOW() WHERE id = ?",
                [json_encode($codes), $userId]
            );
        }
        
        return $codes;
    }
    
    /**
     * Disable MFA for user
     */
    private function disableMfaForUser(int $userId, string $password): bool
    {
        if ($this->db) {
            // Verify password
            $result = $this->db->query(
                "SELECT password FROM users WHERE id = ?",
                [$userId]
            );
            
            if ($result && count($result) > 0) {
                if (password_verify($password, $result[0]['password'])) {
                    // Disable MFA
                    $this->db->execute(
                        "UPDATE users SET mfa_enabled = 0, mfa_secret = NULL, two_factor_backup_codes = NULL, updated_at = NOW() WHERE id = ?",
                        [$userId]
                    );
                    return true;
                }
            }
        }
        
        return false;
    }

    /**
     * Handle job application submission
     */
    private function handleApplicationSubmit()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }

            // Initialize job application service
            require_once 'src/App/Services/JobApplicationService.php';
            require_once 'src/App/Services/FileUploadService.php';
            require_once 'src/App/Services/EmailManager.php';
            require_once 'src/App/Services/NotificationManager.php';
            
            $fileUploadService = new \App\Services\FileUploadService();
            $emailManager = new \App\Services\EmailManager($this->db);
            $notificationManager = new \App\Services\NotificationManager($this->db);
            $applicationService = new \App\Services\JobApplicationService($this->db->getConnection(), $fileUploadService, $emailManager, $notificationManager);

            // Submit application
            $result = $applicationService->submitApplication($_POST);
            
            echo json_encode($result);

        } catch (Exception $e) {
            error_log("Application submission error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle easy apply using user profile data
     */
    private function handleEasyApply()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }

            $userId = $_SESSION['user_id'];
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['job_id'])) {
                throw new Exception('Job ID is required');
            }

            $jobId = (int)$input['job_id'];

            // Initialize secure job application service
            require_once 'src/App/Services/SecureJobApplicationService.php';
            require_once 'src/App/Services/FileUploadService.php';
            require_once 'src/App/Services/EmailManager.php';
            require_once 'src/App/Services/NotificationManager.php';
            
            $fileUploadService = new \App\Services\FileUploadService();
            $emailManager = new \App\Services\EmailManager($this->db);
            $notificationManager = new \App\Services\NotificationManager($this->db);
            $applicationService = new \App\Services\SecureJobApplicationService(
                $this->db->getConnection(), 
                $fileUploadService, 
                $emailManager, 
                $notificationManager
            );

            // Prepare application data
            $applicationData = [
                'user_id' => $userId,
                'job_id' => $jobId,
                'custom_message' => $input['custom_message'] ?? null,
                'application_source' => 'web'
            ];

            // Submit easy apply application
            $result = $applicationService->submitEasyApplyApplication($applicationData);
            
            echo json_encode($result);

        } catch (Exception $e) {
            error_log("Easy apply error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle standard job application submission
     */
    private function handleStandardApply()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }

            $userId = $_SESSION['user_id'];
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['job_id'])) {
                throw new Exception('Job ID is required');
            }

            // Initialize secure job application service
            require_once 'src/App/Services/SecureJobApplicationService.php';
            require_once 'src/App/Services/FileUploadService.php';
            require_once 'src/App/Services/EmailManager.php';
            require_once 'src/App/Services/NotificationManager.php';
            
            $fileUploadService = new \App\Services\FileUploadService();
            $emailManager = new \App\Services\EmailManager($this->db);
            $notificationManager = new \App\Services\NotificationManager($this->db);
            $applicationService = new \App\Services\SecureJobApplicationService(
                $this->db->getConnection(), 
                $fileUploadService, 
                $emailManager, 
                $notificationManager
            );

            // Prepare application data
            $applicationData = [
                'user_id' => $userId,
                'job_id' => (int)$input['job_id'],
                'custom_responses' => $input['custom_responses'] ?? [],
                'additional_notes' => $input['additional_notes'] ?? null,
                'application_source' => 'web'
            ];

            // Submit standard application
            $result = $applicationService->submitStandardApplication($applicationData);
            
            echo json_encode($result);

        } catch (Exception $e) {
            error_log("Standard apply error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle get applications (for users and employers)
     */
    private function handleApplications()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }

            $userId = $_SESSION['user_id'];
            $userRole = $_SESSION['user_role'] ?? null;
            
            // Get query parameters
            $filters = [
                'status' => $_GET['status'] ?? null,
                'application_type' => $_GET['type'] ?? null,
                'date_from' => $_GET['date_from'] ?? null,
                'date_to' => $_GET['date_to'] ?? null
            ];

            // Initialize secure job application service
            require_once 'src/App/Services/SecureJobApplicationService.php';
            require_once 'src/App/Services/FileUploadService.php';
            require_once 'src/App/Services/EmailManager.php';
            require_once 'src/App/Services/NotificationManager.php';
            
            $fileUploadService = new \App\Services\FileUploadService();
            $emailManager = new \App\Services\EmailManager($this->db);
            $notificationManager = new \App\Services\NotificationManager($this->db);
            $applicationService = new \App\Services\SecureJobApplicationService(
                $this->db->getConnection(), 
                $fileUploadService, 
                $emailManager, 
                $notificationManager
            );

            if ($userRole === 'employer' && isset($_GET['job_id'])) {
                // Get applications for a specific job (employer view)
                $applications = $applicationService->getJobApplications((int)$_GET['job_id'], $userId, $filters);
            } else {
                // Get user's applications (job seeker view)
                $applications = $applicationService->getUserApplications($userId, $filters);
            }

            echo json_encode([
                'success' => true,
                'applications' => $applications
            ]);

        } catch (Exception $e) {
            error_log("Get applications error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle get application analytics
     */
    private function handleApplicationAnalytics(int $jobId)
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in and is employer
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employer') {
                throw new Exception('Unauthorized access');
            }

            $userId = $_SESSION['user_id'];

            // Verify employer owns the job
            $stmt = $this->db->prepare("
                SELECT j.id FROM jobs j 
                JOIN companies c ON j.company_id = c.id 
                WHERE j.id = ? AND c.user_id = ?
            ");
            $stmt->execute([$jobId, $userId]);
            
            if (!$stmt->fetch()) {
                throw new Exception('Unauthorized access to job analytics');
            }

            // Initialize secure job application service
            require_once 'src/App/Services/SecureJobApplicationService.php';
            require_once 'src/App/Services/FileUploadService.php';
            require_once 'src/App/Services/EmailManager.php';
            require_once 'src/App/Services/NotificationManager.php';
            
            $fileUploadService = new \App\Services\FileUploadService();
            $emailManager = new \App\Services\EmailManager($this->db);
            $notificationManager = new \App\Services\NotificationManager($this->db);
            $applicationService = new \App\Services\SecureJobApplicationService(
                $this->db->getConnection(), 
                $fileUploadService, 
                $emailManager, 
                $notificationManager
            );

            $analytics = $applicationService->getJobApplicationAnalytics($jobId);

            echo json_encode([
                'success' => true,
                'analytics' => $analytics
            ]);

        } catch (Exception $e) {
            error_log("Get application analytics error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle save draft
     */
    private function handleSaveDraft()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }

            $userId = $_SESSION['user_id'];
            $jobId = $_POST['job_id'] ?? null;
            
            if (!$jobId) {
                throw new Exception('Job ID is required');
            }

            // Save draft to saved_applications table
            $result = $this->db->execute("
                INSERT INTO saved_applications (user_id, job_id, resume_path, cover_letter_template_id, custom_message, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE
                resume_path = VALUES(resume_path),
                cover_letter_template_id = VALUES(cover_letter_template_id),
                custom_message = VALUES(custom_message),
                updated_at = NOW()
            ", [
                $userId,
                $jobId,
                $_POST['resume_path'] ?? null,
                $_POST['cover_letter_template_id'] ?? null,
                $_POST['custom_message'] ?? null
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Draft saved successfully'
            ]);

        } catch (Exception $e) {
            error_log("Save draft error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle get applications
     */
    private function handleGetApplications()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }

            $userId = $_SESSION['user_id'];
            $filters = $_GET;

            // Initialize job application service
            require_once 'src/App/Services/JobApplicationService.php';
            require_once 'src/App/Services/FileUploadService.php';
            require_once 'src/App/Services/EmailManager.php';
            require_once 'src/App/Services/NotificationManager.php';
            
            $fileUploadService = new \App\Services\FileUploadService();
            $emailManager = new \App\Services\EmailManager($this->db);
            $notificationManager = new \App\Services\NotificationManager($this->db);
            $applicationService = new \App\Services\JobApplicationService($this->db->getConnection(), $fileUploadService, $emailManager, $notificationManager);

            $applications = $applicationService->getUserApplications($userId, $filters);
            
            echo json_encode([
                'success' => true,
                'applications' => $applications
            ]);

        } catch (Exception $e) {
            error_log("Get applications error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle get single application
     */
    private function handleGetApplication(int $applicationId)
    {
        header('Content-Type: application/json');
        
        try {
            $application = $this->db->queryOne("
                SELECT 
                    a.*, u.first_name, u.last_name, u.email, u.phone,
                    j.title as job_title, j.location, j.job_type,
                    c.name as company_name
                FROM applications a
                JOIN users u ON a.user_id = u.id
                JOIN jobs j ON a.job_id = j.id
                LEFT JOIN companies c ON j.company_id = c.id
                WHERE a.id = ?
            ", [$applicationId]);

            if (!$application) {
                throw new Exception('Application not found');
            }

            echo json_encode([
                'success' => true,
                'application' => $application
            ]);

        } catch (Exception $e) {
            error_log("Get application error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle update application status
     */
    private function handleUpdateApplicationStatus(int $applicationId)
    {
        header('Content-Type: application/json');
        
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['status'])) {
                throw new Exception('Status is required');
            }

            // Initialize job application service
            require_once 'src/App/Services/JobApplicationService.php';
            require_once 'src/App/Services/FileUploadService.php';
            require_once 'src/App/Services/EmailManager.php';
            require_once 'src/App/Services/NotificationManager.php';
            
            $fileUploadService = new \App\Services\FileUploadService();
            $emailManager = new \App\Services\EmailManager($this->db);
            $notificationManager = new \App\Services\NotificationManager($this->db);
            $applicationService = new \App\Services\JobApplicationService($this->db->getConnection(), $fileUploadService, $emailManager, $notificationManager);

            $result = $applicationService->updateApplicationStatus($applicationId, $input['status'], $input['notes'] ?? '');
            
            echo json_encode($result);

        } catch (Exception $e) {
            error_log("Update application status error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle schedule interview
     */
    private function handleScheduleInterview(int $applicationId)
    {
        header('Content-Type: application/json');
        
        try {
            // Initialize job application service
            require_once 'src/App/Services/JobApplicationService.php';
            require_once 'src/App/Services/FileUploadService.php';
            require_once 'src/App/Services/EmailManager.php';
            require_once 'src/App/Services/NotificationManager.php';
            
            $fileUploadService = new \App\Services\FileUploadService();
            $emailManager = new \App\Services\EmailManager($this->db);
            $notificationManager = new \App\Services\NotificationManager($this->db);
            $applicationService = new \App\Services\JobApplicationService($this->db->getConnection(), $fileUploadService, $emailManager, $notificationManager);

            $interviewData = [
                'interview_date' => $_POST['interview_date'] ?? '',
                'interview_time' => $_POST['interview_time'] ?? '',
                'interview_type' => $_POST['interview_type'] ?? 'in_person',
                'location' => $_POST['location'] ?? '',
                'notes' => $_POST['notes'] ?? ''
            ];

            $result = $applicationService->scheduleInterview($applicationId, $interviewData);
            
            echo json_encode($result);

        } catch (Exception $e) {
            error_log("Schedule interview error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle get cover letter templates
     */
    private function handleGetCoverLetterTemplates()
    {
        header('Content-Type: application/json');
        
        try {
            // Initialize job application service
            require_once 'src/App/Services/JobApplicationService.php';
            require_once 'src/App/Services/FileUploadService.php';
            require_once 'src/App/Services/EmailManager.php';
            require_once 'src/App/Services/NotificationManager.php';
            
            $fileUploadService = new \App\Services\FileUploadService();
            $emailManager = new \App\Services\EmailManager($this->db);
            $notificationManager = new \App\Services\NotificationManager($this->db);
            $applicationService = new \App\Services\JobApplicationService($this->db->getConnection(), $fileUploadService, $emailManager, $notificationManager);

            $templates = $applicationService->getCoverLetterTemplates();
            
            echo json_encode([
                'success' => true,
                'templates' => $templates
            ]);

        } catch (Exception $e) {
            error_log("Get cover letter templates error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle get user profile for easy apply
     */
    private function handleGetUserProfileForApply()
    {
        header('Content-Type: application/json');
        
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('User not authenticated');
            }

            $userId = $_SESSION['user_id'];

            // Get user profile data
            $userProfile = $this->db->queryOne(
                "SELECT first_name, last_name, email, phone, resume_path FROM users WHERE id = ?",
                [$userId]
            );

            if (!$userProfile) {
                throw new Exception('User profile not found');
            }

            // Check if user has a resume
            $hasResume = !empty($userProfile['resume_path']) && file_exists($userProfile['resume_path']);

            echo json_encode([
                'success' => true,
                'profile' => [
                    'first_name' => $userProfile['first_name'],
                    'last_name' => $userProfile['last_name'],
                    'email' => $userProfile['email'],
                    'phone' => $userProfile['phone'],
                    'has_resume' => $hasResume,
                    'resume_path' => $userProfile['resume_path']
                ]
            ]);

        } catch (Exception $e) {
            error_log("Get user profile for apply error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    private function handleError($e) {
        http_response_code(500);
        echo '<h1>Application Error</h1>';
        echo '<pre>' . $e->getMessage() . '</pre>';
        echo '<pre>' . $e->getTraceAsString() . '</pre>';
        error_log('Application Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }
}

// Initialize and run the application
$app = new SimpleApplication();
$app->run();

// Clean output buffer
ob_end_flush();

/**
 * Base32 encoding function for MFA
 */
function base32_encode(string $data): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $output = '';
    $v = 0;
    $vbits = 0;
    
    for ($i = 0, $j = strlen($data); $i < $j; $i++) {
        $v <<= 8;
        $v += ord($data[$i]);
        $vbits += 8;
        
        while ($vbits >= 5) {
            $vbits -= 5;
            $output .= $alphabet[$v >> $vbits];
            $v &= ((1 << $vbits) - 1);
        }
    }
    
    if ($vbits > 0) {
        $v <<= (5 - $vbits);
        $output .= $alphabet[$v];
    }
    
    return $output;
}