<?php
// Unified Job Seeker Header Component
// Use unified session validation
$sessionData = SimpleApplication::getSessionData();

// Check if user is logged in
if (!$sessionData['is_logged_in']) {
    header("Location: " . $getAssetPath($sessionData['redirect_url']));
    exit;
}

// Check if user has job_seeker role
if ($sessionData['user_role'] !== 'job_seeker') {
    // Redirect to appropriate dashboard for their role
    header("Location: " . $getAssetPath($sessionData['dashboard_url']));
    exit;
}

$jobSeekerName = $dashboardData['user_name'] ?? $_SESSION['user_name'] ?? 'Job Seeker';
$profileSlug = $dashboardData['profile_slug'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Job Seeker - Jobkash' ?></title>
    <meta name="description" content="<?= $description ?? 'Your personal job search dashboard.' ?>">
    
    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $getAssetPath('/assets/css/app.css') ?>">
    
    <!-- Favicon -->
    <?php include __DIR__ . '/favicon.php'; ?>
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Session validation script -->
    <script>
        // Check session validity every 30 seconds
        setInterval(function() {
            fetch('<?= $getAssetPath('/api/check-session') ?>')
                .then(response => response.json())
                .then(data => {
                    if (!data.logged_in) {
                        // User is no longer logged in, redirect to login
                        window.location.href = '<?= $getAssetPath('/auth/login') ?>';
                    }
                })
                .catch(error => {
                    console.log('Session check failed:', error);
                });
        }, 30000);
    </script>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b" x-data="{ mobileMenuOpen: false, userDropdownOpen: false }">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8">
            <div class="flex justify-between h-14 sm:h-16">
                <div class="flex items-center">
                    <?php include __DIR__ . '/logo.php'; ?>
                </div>
                
                <!-- Desktop Navigation -->
                <div class="hidden md:flex items-center space-x-6 lg:space-x-8">
                    <a href="<?= $getAssetPath('/jobseeker/dashboard') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition-colors py-2 px-1">Dashboard</a>
                    <a href="<?= $getAssetPath('/jobs') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition-colors py-2 px-1">Find Jobs</a>
                    <a href="<?= $getAssetPath('/jobs/recommendations') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition-colors py-2 px-1">Recommended</a>
                    <a href="<?= $getAssetPath('/applications') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition-colors py-2 px-1">Applications</a>
                    <a href="<?= $getAssetPath('/saved-jobs') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition-colors py-2 px-1">Saved Jobs</a>
                    <a href="<?= $getAssetPath('/job-alerts') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition-colors py-2 px-1">Job Alerts</a>
                    <?php if ($profileSlug): ?>
                    <a href="<?= $getAssetPath('/u/' . $profileSlug) ?>" target="_blank" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition-colors py-2 px-1">Public Profile</a>
                    <?php endif; ?>
                    <a href="<?= $getAssetPath('/profile/edit') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition-colors py-2 px-1">Edit Profile</a>
                    
                    <!-- User Menu -->
                    <div class="relative">
                        <button @click="userDropdownOpen = !userDropdownOpen" @click.away="userDropdownOpen = false" 
                                class="flex items-center text-sm font-medium text-gray-700 hover:text-gray-900 transition-colors py-2 px-1">
                            <div class="h-7 w-7 sm:h-8 sm:w-8 rounded-full bg-blue-600 flex items-center justify-center text-white text-xs sm:text-sm font-medium">
                                <?= strtoupper(substr($jobSeekerName, 0, 1)) ?>
                            </div>
                            <span class="ml-2 hidden sm:inline"><?= htmlspecialchars($jobSeekerName) ?></span>
                            <svg class="h-3 w-3 sm:h-4 sm:w-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        
                        <div x-show="userDropdownOpen" 
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 border">
                            <a href="<?= $getAssetPath('/jobseeker/dashboard') ?>" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5a2 2 0 012-2h4a2 2 0 012 2v6H8V5z"></path>
                                </svg>
                                Dashboard
                            </a>
                            <a href="<?= $getAssetPath('/auth/logout') ?>" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                Logout
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Mobile menu button -->
                <div class="md:hidden flex items-center">
                    <button @click="mobileMenuOpen = !mobileMenuOpen" 
                            class="inline-flex items-center justify-center p-2 rounded-md text-gray-700 hover:text-gray-900 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500 transition-colors">
                        <span class="sr-only">Open main menu</span>
                        <!-- Hamburger icon -->
                        <svg x-show="!mobileMenuOpen" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                        <!-- Close icon -->
                        <svg x-show="mobileMenuOpen" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Mobile Navigation -->
            <div x-show="mobileMenuOpen" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="transform opacity-0 scale-95"
                 x-transition:enter-end="transform opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="transform opacity-100 scale-100"
                 x-transition:leave-end="transform opacity-0 scale-95"
                 class="md:hidden border-t border-gray-200">
                <div class="px-2 pt-2 pb-3 space-y-1 bg-white">
                    <a href="<?= $getAssetPath('/jobseeker/dashboard') ?>" 
                       class="flex items-center px-3 py-3 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50 rounded-md transition-colors">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5a2 2 0 012-2h4a2 2 0 012 2v6H8V5z"></path>
                        </svg>
                        Dashboard
                    </a>
                    <a href="<?= $getAssetPath('/jobs') ?>" 
                       class="flex items-center px-3 py-3 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50 rounded-md transition-colors">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        Find Jobs
                    </a>
                    <a href="<?= $getAssetPath('/jobs/recommendations') ?>" 
                       class="flex items-center px-3 py-3 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50 rounded-md transition-colors">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                        </svg>
                        Recommended
                    </a>
                    <a href="<?= $getAssetPath('/applications') ?>" 
                       class="flex items-center px-3 py-3 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50 rounded-md transition-colors">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        Applications
                    </a>
                    <a href="<?= $getAssetPath('/saved-jobs') ?>" 
                       class="flex items-center px-3 py-3 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50 rounded-md transition-colors">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path>
                        </svg>
                        Saved Jobs
                    </a>
                    <a href="<?= $getAssetPath('/job-alerts') ?>" 
                       class="flex items-center px-3 py-3 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50 rounded-md transition-colors">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4.828 7l2.586 2.586a2 2 0 002.828 0L12 7H4.828zM4.828 17l2.586-2.586a2 2 0 012.828 0L12 17H4.828z"></path>
                        </svg>
                        Job Alerts
                    </a>
                    <?php if ($profileSlug): ?>
                    <a href="<?= $getAssetPath('/u/' . $profileSlug) ?>" target="_blank" 
                       class="flex items-center px-3 py-3 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50 rounded-md transition-colors">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                        </svg>
                        Public Profile
                    </a>
                    <?php endif; ?>
                    <a href="<?= $getAssetPath('/profile/edit') ?>" 
                       class="flex items-center px-3 py-3 text-base font-medium text-gray-700 hover:text-gray-900 hover:bg-gray-50 rounded-md transition-colors">
                        <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        Edit Profile
                    </a>
                    <div class="border-t border-gray-200 pt-2 mt-2">
                        <a href="<?= $getAssetPath('/auth/logout') ?>" 
                           class="flex items-center px-3 py-3 text-base font-medium text-red-600 hover:text-red-500 hover:bg-red-50 rounded-md transition-colors">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>
