<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Session Validator Service
 * 
 * Centralized session validation used by all headers and route middleware
 * Provides consistent role detection and session management across the application
 */
class SessionValidator
{
    private UnifiedAuthService $authService;

    public function __construct(UnifiedAuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Validate session and return standardized session data
     * This is the main method used by all headers and middleware
     */
    public function validateSession(): array
    {
        return $this->authService->validateSession();
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn(): bool
    {
        $sessionData = $this->validateSession();
        return $sessionData['is_logged_in'];
    }

    /**
     * Get current user role with robust fallback detection
     */
    public function getUserRole(): ?string
    {
        $sessionData = $this->validateSession();
        return $sessionData['user_role'] ?? null;
    }

    /**
     * Check if user has specific role
     */
    public function hasRole(string $role): bool
    {
        return $this->getUserRole() === $role;
    }

    /**
     * Check if user is employer
     */
    public function isEmployer(): bool
    {
        return $this->hasRole('employer');
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user is job seeker
     */
    public function isJobSeeker(): bool
    {
        return $this->hasRole('job_seeker');
    }

    /**
     * Get dashboard URL for current user
     */
    public function getDashboardUrl(): string
    {
        $sessionData = $this->validateSession();
        return $sessionData['dashboard_url'] ?? '/auth/login';
    }

    /**
     * Get user data for display
     */
    public function getUserData(): array
    {
        $sessionData = $this->validateSession();
        
        if (!$sessionData['is_logged_in']) {
            return [
                'is_logged_in' => false,
                'user_role' => null,
                'user_name' => null,
                'user_email' => null,
                'company_name' => null,
                'admin_name' => null,
                'dashboard_url' => '/auth/login'
            ];
        }

        return [
            'is_logged_in' => true,
            'user_role' => $sessionData['user_role'],
            'user_id' => $sessionData['user_id'],
            'user_name' => $sessionData['user_name'],
            'user_email' => $sessionData['user_email'],
            'company_name' => $sessionData['company_name'],
            'admin_name' => $sessionData['admin_name'],
            'dashboard_url' => $sessionData['dashboard_url'],
            'login_time' => $sessionData['login_time'],
            'last_activity' => $sessionData['last_activity']
        ];
    }

    /**
     * Validate session for specific role (used by role-specific headers)
     */
    public function validateRoleAccess(string $requiredRole): array
    {
        $sessionData = $this->validateSession();

        // If not logged in, redirect to login
        if (!$sessionData['is_logged_in']) {
            return [
                'valid' => false,
                'redirect_url' => $sessionData['redirect_url'],
                'message' => 'Authentication required'
            ];
        }

        // If wrong role, redirect to appropriate dashboard
        if ($sessionData['user_role'] !== $requiredRole) {
            return [
                'valid' => false,
                'redirect_url' => $sessionData['dashboard_url'],
                'message' => 'Insufficient permissions'
            ];
        }

        return [
            'valid' => true,
            'user_data' => $sessionData
        ];
    }

    /**
     * Get display name for current user
     */
    public function getDisplayName(): string
    {
        $userData = $this->getUserData();
        
        if (!$userData['is_logged_in']) {
            return 'Guest';
        }

        // For employers, use company name
        if ($userData['user_role'] === 'employer' && $userData['company_name']) {
            return $userData['company_name'];
        }

        // For admins, use admin name
        if ($userData['user_role'] === 'admin' && $userData['admin_name']) {
            return $userData['admin_name'];
        }

        // For job seekers, use first name only
        if ($userData['user_role'] === 'job_seeker' && $userData['user_name']) {
            $name = $userData['user_name'];
            if (strpos($name, ' ') !== false) {
                return explode(' ', $name)[0];
            }
            return $name;
        }

        return $userData['user_name'] ?? 'User';
    }

    /**
     * Get user avatar initial
     */
    public function getAvatarInitial(): string
    {
        $displayName = $this->getDisplayName();
        return strtoupper(substr($displayName, 0, 1));
    }

    /**
     * Check if session is about to expire (within 5 minutes)
     */
    public function isSessionExpiring(): bool
    {
        $userData = $this->getUserData();
        
        if (!$userData['is_logged_in'] || !$userData['last_activity']) {
            return false;
        }

        $timeUntilExpiry = 3600 - (time() - $userData['last_activity']); // 1 hour session
        return $timeUntilExpiry < 300; // 5 minutes
    }

    /**
     * Refresh session activity
     */
    public function refreshSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
            $_SESSION['last_activity'] = time();
        }
    }

    /**
     * Get session timeout warning time (in seconds)
     */
    public function getSessionTimeoutWarning(): int
    {
        return 300; // 5 minutes before expiry
    }

    /**
     * Get session timeout (in seconds)
     */
    public function getSessionTimeout(): int
    {
        return 3600; // 1 hour
    }

    /**
     * Check if user can access specific route
     */
    public function canAccessRoute(string $route): bool
    {
        $userRole = $this->getUserRole();
        
        if (!$userRole) {
            return false;
        }

        // Define route access rules
        $routeAccess = [
            'admin' => [
                '/admin/dashboard',
                '/admin/users',
                '/admin/jobs',
                '/admin/companies',
                '/admin/moderation',
                '/admin/analytics',
                '/admin/settings',
                '/admin/logs',
                '/admin/country-settings'
            ],
            'employer' => [
                '/employer/dashboard',
                '/employer/applications',
                '/create-job',
                '/manage-jobs',
                '/company-profile'
            ],
            'job_seeker' => [
                '/jobseeker/dashboard',
                '/profile',
                '/saved-jobs',
                '/job-alerts',
                '/applications',
                '/mfa-setup'
            ]
        ];

        // Check if user role has access to route
        $allowedRoutes = $routeAccess[$userRole] ?? [];
        return in_array($route, $allowedRoutes);
    }

    /**
     * Get navigation items for current user
     */
    public function getNavigationItems(): array
    {
        $userRole = $this->getUserRole();
        
        if (!$userRole) {
            return [
                'main' => [
                    ['label' => 'Login', 'url' => '/auth/login'],
                    ['label' => 'Register', 'url' => '/auth/register']
                ],
                'dropdown' => []
            ];
        }

        $navigation = [
            'admin' => [
                'main' => [
                    ['label' => 'Dashboard', 'url' => '/admin/dashboard']
                ],
                'dropdown' => [
                    ['label' => 'Admin Dashboard', 'url' => '/admin/dashboard'],
                    ['label' => 'Users', 'url' => '/admin/users'],
                    ['label' => 'Jobs', 'url' => '/admin/jobs'],
                    ['label' => 'Companies', 'url' => '/admin/companies'],
                    ['label' => 'Settings', 'url' => '/admin/settings']
                ]
            ],
            'employer' => [
                'main' => [
                    ['label' => 'Dashboard', 'url' => '/employer/dashboard']
                ],
                'dropdown' => [
                    ['label' => 'Dashboard', 'url' => '/employer/dashboard'],
                    ['label' => 'Post Job', 'url' => '/create-job'],
                    ['label' => 'Manage Jobs', 'url' => '/manage-jobs'],
                    ['label' => 'Applications', 'url' => '/employer/applications']
                ]
            ],
            'job_seeker' => [
                'main' => [
                    ['label' => 'Dashboard', 'url' => '/jobseeker/dashboard']
                ],
                'dropdown' => [
                    ['label' => 'Dashboard', 'url' => '/jobseeker/dashboard'],
                    ['label' => 'Profile', 'url' => '/profile'],
                    ['label' => 'Saved Jobs', 'url' => '/saved-jobs'],
                    ['label' => 'Job Alerts', 'url' => '/job-alerts']
                ]
            ]
        ];

        return $navigation[$userRole] ?? $navigation['job_seeker'];
    }
}
