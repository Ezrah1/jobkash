<?php
// Admin Unified Header Component
// Use unified session validation
$sessionData = SimpleApplication::getSessionData();

// Check if user is logged in
if (!$sessionData['is_logged_in']) {
    header("Location: " . $getAssetPath($sessionData['redirect_url']));
    exit;
}

// Check if user has admin role
if ($sessionData['user_role'] !== 'admin') {
    // Redirect to appropriate dashboard for their role
    header("Location: " . $getAssetPath($sessionData['dashboard_url']));
    exit;
}

$adminName = $dashboardData['user_name'] ?? 'Admin';
$profileSlug = $dashboardData['profile_slug'] ?? null;
$profilePhoto = $dashboardData['profile_photo'] ?? $getAssetPath('/assets/images/default-avatar.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Admin Dashboard - Jobkash' ?></title>
    <meta name="description" content="<?= $description ?? 'Admin panel for managing Jobkash platform.' ?>">

    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $getAssetPath('/public/assets/css/app.css') ?>">

    <!-- Favicon -->
    <?php include __DIR__ . '/favicon.php'; ?>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Session validation script -->
    <script>
        setInterval(function() {
            fetch('<?= $getAssetPath('/api/check-session') ?>')
                .then(response => response.json())
                .then(data => {
                    if (!data.logged_in) {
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
    <nav class="bg-white shadow-sm border-b" x-data="{ open: false, profileOpen: false }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <?php include __DIR__ . '/logo.php'; ?>
                    <span class="ml-2 text-sm text-gray-500">Admin Panel</span>
                </div>

                <!-- Desktop Navigation -->
                <div class="hidden md:flex md:items-center md:space-x-8">
                    <a href="<?= $getAssetPath('/admin/dashboard') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md">Dashboard</a>
                    <a href="<?= $getAssetPath('/admin/users') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md">Users</a>
                    <a href="<?= $getAssetPath('/admin/jobs') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md">Jobs</a>
                    <a href="<?= $getAssetPath('/admin/companies') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md">Companies</a>
                    <a href="<?= $getAssetPath('/admin/moderation') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md">Moderation</a>
                    <a href="<?= $getAssetPath('/admin/analytics') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md">Analytics</a>
                    <a href="<?= $getAssetPath('/admin/logs') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md">Logs</a>
                    <a href="<?= $getAssetPath('/admin/settings') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md">Settings</a>
                    <a href="<?= $getAssetPath('/') ?>" class="text-sm font-medium text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md" target="_blank">View Site</a>
                </div>

                <!-- Right side: Profile dropdown & Mobile menu button -->
                <div class="flex items-center">
                    <div class="relative ml-3" x-data="{ profileOpen: false }">
                        <div>
                            <button @click="profileOpen = !profileOpen" type="button" class="max-w-xs bg-gray-800 rounded-full flex items-center text-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-gray-800 focus:ring-white" id="user-menu-button" aria-expanded="false" aria-haspopup="true">
                                <span class="sr-only">Open user menu</span>
                                <img class="h-8 w-8 rounded-full" src="<?= htmlspecialchars($profilePhoto) ?>" alt="User Avatar">
                            </button>
                        </div>

                        <div x-show="profileOpen" @click.away="profileOpen = false"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-lg py-1 bg-white ring-1 ring-black ring-opacity-5 focus:outline-none z-50" role="menu" aria-orientation="vertical" aria-labelledby="user-menu-button" tabindex="-1">
                            <div class="px-4 py-2 text-sm text-gray-700">
                                Welcome, <?= htmlspecialchars($adminName) ?>
                            </div>
                            <div class="px-4 py-2 text-xs text-gray-500">
                                Administrator
                            </div>
                            <a href="<?= $getAssetPath('/admin/dashboard') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem" tabindex="-1" id="user-menu-item-0">Admin Dashboard</a>
                            <a href="<?= $getAssetPath('/admin/settings') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem" tabindex="-1" id="user-menu-item-1">Admin Settings</a>
                            <a href="<?= $getAssetPath('/admin/logs') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem" tabindex="-1" id="user-menu-item-2">System Logs</a>
                            <a href="<?= $getAssetPath('/auth/logout') ?>" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50" role="menuitem" tabindex="-1" id="user-menu-item-3">Sign out</a>
                        </div>
                    </div>

                    <!-- Mobile menu button -->
                    <div class="-mr-2 flex items-center md:hidden">
                        <button @click="open = !open" type="button" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500" aria-controls="mobile-menu" aria-expanded="false">
                            <span class="sr-only">Open main menu</span>
                            <svg x-show="!open" class="block h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <svg x-show="open" class="block h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile menu, show/hide based on menu state. -->
        <div x-show="open" class="md:hidden" id="mobile-menu">
            <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3">
                <a href="<?= $getAssetPath('/admin/dashboard') ?>" class="bg-blue-50 text-blue-700 block px-3 py-2 rounded-md text-base font-medium" aria-current="page">Dashboard</a>
                <a href="<?= $getAssetPath('/admin/users') ?>" class="text-gray-700 hover:bg-gray-50 hover:text-gray-900 block px-3 py-2 rounded-md text-base font-medium">Users</a>
                <a href="<?= $getAssetPath('/admin/jobs') ?>" class="text-gray-700 hover:bg-gray-50 hover:text-gray-900 block px-3 py-2 rounded-md text-base font-medium">Jobs</a>
                <a href="<?= $getAssetPath('/admin/companies') ?>" class="text-gray-700 hover:bg-gray-50 hover:text-gray-900 block px-3 py-2 rounded-md text-base font-medium">Companies</a>
                <a href="<?= $getAssetPath('/admin/moderation') ?>" class="text-gray-700 hover:bg-gray-50 hover:text-gray-900 block px-3 py-2 rounded-md text-base font-medium">Moderation</a>
                <a href="<?= $getAssetPath('/admin/analytics') ?>" class="text-gray-700 hover:bg-gray-50 hover:text-gray-900 block px-3 py-2 rounded-md text-base font-medium">Analytics</a>
                <a href="<?= $getAssetPath('/admin/logs') ?>" class="text-gray-700 hover:bg-gray-50 hover:text-gray-900 block px-3 py-2 rounded-md text-base font-medium">Logs</a>
                <a href="<?= $getAssetPath('/admin/settings') ?>" class="text-gray-700 hover:bg-gray-50 hover:text-gray-900 block px-3 py-2 rounded-md text-base font-medium">Settings</a>
                <a href="<?= $getAssetPath('/') ?>" class="text-gray-700 hover:bg-gray-50 hover:text-gray-900 block px-3 py-2 rounded-md text-base font-medium" target="_blank">View Site</a>
            </div>
            <div class="border-t border-gray-200 pt-4 pb-3">
                <div class="flex items-center px-5">
                    <div class="flex-shrink-0">
                        <img class="h-10 w-10 rounded-full" src="<?= htmlspecialchars($profilePhoto) ?>" alt="User Avatar">
                    </div>
                    <div class="ml-3">
                        <div class="text-base font-medium text-gray-800"><?= htmlspecialchars($adminName) ?></div>
                        <div class="text-sm font-medium text-gray-500">Administrator</div>
                        <div class="text-sm font-medium text-gray-500"><?= html_entity_decode($_SESSION['user_email'] ?? '') ?></div>
                    </div>
                </div>
                <div class="mt-3 space-y-1 px-2">
                    <a href="<?= $getAssetPath('/admin/dashboard') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-900">Admin Dashboard</a>
                    <a href="<?= $getAssetPath('/admin/settings') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-900">Admin Settings</a>
                    <a href="<?= $getAssetPath('/admin/logs') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-900">System Logs</a>
                    <a href="<?= $getAssetPath('/auth/logout') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-red-600 hover:bg-red-50">Sign out</a>
                </div>
            </div>
        </div>
    </nav>
