<?php
// Public Pages Header Component
// This header is used for all public pages (jobs, companies, about, etc.)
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
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <?php include __DIR__ . '/logo.php'; ?>
                
                <!-- Navigation -->
                <nav class="hidden md:flex space-x-8">
                    <a href="<?= $getAssetPath('/') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Home</a>
                    <a href="<?= $getAssetPath('/jobs') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Jobs</a>
                    <a href="<?= $getAssetPath('/companies') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Companies</a>
                    <a href="<?= $getAssetPath('/about') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">About</a>
                </nav>
                
                <!-- User Menu -->
                <div class="flex items-center space-x-4">
                    <?php 
                    // Use unified session validation
                    $sessionData = SimpleApplication::getSessionData();
                    if ($sessionData['is_logged_in']): ?>
                        <!-- User is logged in -->
                        <span class="text-sm text-gray-700">
                            Welcome, <?= htmlspecialchars($sessionData['user_name']) ?>
                        </span>
                        <?php
                        $userRole = $sessionData['user_role'];
                        $dashboardLink = $sessionData['dashboard_url'];
                        ?>
                        <a href="<?= $getAssetPath($dashboardLink) ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Dashboard</a>
                        <a href="<?= $getAssetPath('/auth/logout') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Logout</a>
                    <?php else: ?>
                        <!-- User is not logged in -->
                        <a href="<?= $getAssetPath('/auth/login') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Login</a>
                        <a href="<?= $getAssetPath('/auth/register') ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>
