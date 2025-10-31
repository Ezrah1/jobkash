<?php
// Standardized Header Component for All Pages
// This header is used across all public pages with consistent functionality
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Jobkash - Find Your Dream Job' ?></title>
    <meta name="description" content="<?= $description ?? 'Find your dream job with our comprehensive job board platform.' ?>">
    
    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $getAssetPath('/assets/css/app.css') ?>">
    
    <!-- Favicon -->
    <?php include __DIR__ . '/favicon.php'; ?>
    
    <!-- Alpine.js for interactivity -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-sm border-b sticky top-0 z-50" x-data="{ mobileMenuOpen: false, mobileSearchOpen: false, userMenuOpen: false }">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8">
            <div class="flex justify-between items-center h-14 sm:h-16">
                <!-- Logo -->
                <div class="flex-shrink-0">
                    <?php include __DIR__ . '/logo.php'; ?>
                </div>
                
                <!-- Desktop Navigation -->
                <nav class="hidden lg:flex space-x-6 xl:space-x-8">
                    <a href="<?= $getAssetPath('/') ?>" class="<?= ($currentPage ?? '') === 'home' ? 'text-blue-600' : 'text-gray-700 hover:text-blue-600' ?> px-3 py-2 text-sm font-medium transition-colors">Home</a>
                    <a href="<?= $getAssetPath('/jobs') ?>" class="<?= ($currentPage ?? '') === 'jobs' ? 'text-blue-600' : 'text-gray-700 hover:text-blue-600' ?> px-3 py-2 text-sm font-medium transition-colors">Jobs</a>
                    <a href="<?= $getAssetPath('/companies') ?>" class="<?= ($currentPage ?? '') === 'companies' ? 'text-blue-600' : 'text-gray-700 hover:text-blue-600' ?> px-3 py-2 text-sm font-medium transition-colors">Companies</a>
                    <a href="<?= $getAssetPath('/about') ?>" class="<?= ($currentPage ?? '') === 'about' ? 'text-blue-600' : 'text-gray-700 hover:text-blue-600' ?> px-3 py-2 text-sm font-medium transition-colors">About</a>
                </nav>
                
                <!-- Right Side: Search, User Menu, Mobile Button -->
                <div class="flex items-center space-x-2 sm:space-x-4">
                    <!-- Desktop Search Bar -->
                    <div class="hidden xl:block relative" style="width: 320px;">
                        <?php 
                        $searchType = 'quick';
                        $placeholder = 'Search jobs, companies...';
                        include __DIR__ . '/search-bar.php'; 
                        ?>
                    </div>
                    
                    <!-- Mobile Search Button -->
                    <button @click="mobileSearchOpen = !mobileSearchOpen" class="lg:hidden p-2 text-gray-600 hover:text-blue-600 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </button>
                    
                    <?php 
                    // Use unified session validation
                    $sessionData = SimpleApplication::getSessionData();
                    if ($sessionData['is_logged_in']): ?>
                        <!-- User is logged in -->
                        <?php
                        $userRole = $sessionData['user_role'];
                        $dashboardLink = $sessionData['dashboard_url'];
                        ?>
                        <!-- Direct Dashboard Link -->
                        <a href="<?= $getAssetPath($dashboardLink) ?>" class="hidden sm:block text-sm text-gray-700 hover:text-blue-600 font-medium transition-colors">
                            Dashboard
                        </a>
                        
                        <div class="relative">
                            <button @click="userMenuOpen = !userMenuOpen" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 transition-colors">
                                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                                    <span class="text-white text-sm font-medium">
                                        <?php 
                                        // Use validated session data for display name
                                        $userRole = $sessionData['user_role'];
                                        
                                        if ($userRole === 'employer') {
                                            $displayName = $sessionData['company_name'] ?? 'Company';
                                        } else {
                                            $displayName = $sessionData['user_name'];
                                            if (strpos($displayName, ' ') !== false) {
                                                $displayName = explode(' ', $displayName)[0];
                                            }
                                        }
                                        echo strtoupper(substr($displayName, 0, 1));
                                        ?>
                                    </span>
                                </div>
                                <span class="hidden sm:block text-sm font-medium">
                                    <?= htmlspecialchars($displayName) ?>
                                </span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            
                            <!-- User Dropdown Menu -->
                            <div x-show="userMenuOpen" @click.away="userMenuOpen = false"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 border border-gray-200">
                                <div class="px-4 py-2 text-sm text-gray-500 border-b">
                                    <?= htmlspecialchars($sessionData['user_email']) ?>
                                </div>
                                <?php 
                                // Use the validated session data
                                $userRole = $sessionData['user_role'];
                                
                                if ($userRole === 'employer'): ?>
                                    <a href="<?= $getAssetPath('/employer/dashboard') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Dashboard</a>
                                    <a href="<?= $getAssetPath('/create-job') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Post Job</a>
                                    <a href="<?= $getAssetPath('/manage-jobs') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Manage Jobs</a>
                                <?php elseif ($userRole === 'admin'): ?>
                                    <a href="<?= $getAssetPath('/admin/dashboard') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Admin Dashboard</a>
                                <?php else: ?>
                                    <a href="<?= $getAssetPath('/jobseeker/dashboard') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Dashboard</a>
                                    <a href="<?= $getAssetPath('/profile') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                                <?php endif; ?>
                                <a href="<?= $getAssetPath('/auth/logout') ?>" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- User is not logged in -->
                        <div class="flex items-center space-x-2 sm:space-x-3">
                            <a href="<?= $getAssetPath('/auth/login') ?>" class="text-sm text-gray-700 hover:text-blue-600 font-medium transition-colors">Login</a>
                            <a href="<?= $getAssetPath('/auth/register') ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-3 sm:px-4 py-2 rounded-lg text-sm font-medium transition-colors">Sign Up</a>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Mobile Menu Button -->
                    <button @click="mobileMenuOpen = !mobileMenuOpen" class="lg:hidden p-2 text-gray-600 hover:text-blue-600 transition-colors">
                        <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                        <svg x-show="mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Mobile Search Bar -->
            <div x-show="mobileSearchOpen" x-transition class="lg:hidden border-t border-gray-200 py-3">
                <?php 
                $searchType = 'mobile';
                $placeholder = 'Search jobs, companies...';
                include __DIR__ . '/search-bar.php'; 
                ?>
            </div>
            
            <!-- Mobile Navigation Menu -->
            <div x-show="mobileMenuOpen" x-transition class="lg:hidden border-t border-gray-200">
                <div class="px-2 pt-2 pb-3 space-y-1">
                    <a href="<?= $getAssetPath('/') ?>" class="<?= ($currentPage ?? '') === 'home' ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' ?> block px-3 py-2 rounded-md text-base font-medium">Home</a>
                    <a href="<?= $getAssetPath('/jobs') ?>" class="<?= ($currentPage ?? '') === 'jobs' ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' ?> block px-3 py-2 rounded-md text-base font-medium">Jobs</a>
                    <a href="<?= $getAssetPath('/companies') ?>" class="<?= ($currentPage ?? '') === 'companies' ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' ?> block px-3 py-2 rounded-md text-base font-medium">Companies</a>
                    <a href="<?= $getAssetPath('/about') ?>" class="<?= ($currentPage ?? '') === 'about' ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' ?> block px-3 py-2 rounded-md text-base font-medium">About</a>
                    
                    <?php if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])): ?>
                        <?php
                        // Determine dashboard link based on user role
                        $userRole = $_SESSION['user_role'] ?? null;
                        
                        // If user_role is not set, try to determine from other session data
                        if (!$userRole && isset($_SESSION['user_id'])) {
                            // Check if user has company_name (likely employer)
                            if (isset($_SESSION['company_name'])) {
                                $userRole = 'employer';
                            }
                            // Check if user has admin-specific session data
                            elseif (isset($_SESSION['admin_name'])) {
                                $userRole = 'admin';
                            }
                            // Default to jobseeker if no other indicators
                            else {
                                $userRole = 'job_seeker';
                            }
                        }
                        
                        $dashboardLink = match($userRole) {
                            'employer' => '/employer/dashboard',
                            'admin' => '/admin/dashboard',
                            'job_seeker' => '/jobseeker/dashboard',
                            default => '/jobseeker/dashboard'
                        };
                        ?>
                        <a href="<?= $getAssetPath($dashboardLink) ?>" class="text-gray-700 hover:bg-gray-50 block px-3 py-2 rounded-md text-base font-medium">Dashboard</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>
