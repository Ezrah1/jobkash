<!-- Footer -->
<footer class="bg-gray-800 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
                <h3 class="text-lg font-semibold mb-4">
                    <span class="text-teal-400">Job</span><span class="text-blue-400">Kash</span>
                </h3>
                <p class="text-gray-300">Find your dream job with our comprehensive job board platform.</p>
            </div>
            
            <div>
                <h4 class="text-md font-semibold mb-4">For Job Seekers</h4>
                <ul class="space-y-2">
                    <li><a href="<?= $getAssetPath('/jobs') ?>" class="text-gray-300 hover:text-white">Browse Jobs</a></li>
                    <li><a href="<?= $getAssetPath('/companies') ?>" class="text-gray-300 hover:text-white">Companies</a></li>
                    <li><a href="<?= $getAssetPath('/job-alerts') ?>" class="text-gray-300 hover:text-white">Job Alerts</a></li>
                    <?php if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? null) === 'job_seeker'): ?>
                    <li><a href="<?= $getAssetPath('/jobseeker/dashboard') ?>" class="text-gray-300 hover:text-white">My Dashboard</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div>
                <h4 class="text-md font-semibold mb-4">For Employers</h4>
                <ul class="space-y-2">
                    <li><a href="<?= $getAssetPath('/employer/dashboard') ?>" class="text-gray-300 hover:text-white">Post Jobs</a></li>
                    <li><a href="<?= $getAssetPath('/company-profile') ?>" class="text-gray-300 hover:text-white">Company Profile</a></li>
                    <li><a href="<?= $getAssetPath('/employer/applications') ?>" class="text-gray-300 hover:text-white">Applications</a></li>
                    <?php if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? null) === 'employer'): ?>
                    <li><a href="<?= $getAssetPath('/employer/dashboard') ?>" class="text-gray-300 hover:text-white">My Dashboard</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div>
                <h4 class="text-md font-semibold mb-4">Support</h4>
                <ul class="space-y-2">
                    <li><a href="<?= $getAssetPath('/about') ?>" class="text-gray-300 hover:text-white">About Us</a></li>
                    <li><a href="<?= $getAssetPath('/contact') ?>" class="text-gray-300 hover:text-white">Contact</a></li>
                    <li><a href="<?= $getAssetPath('/privacy') ?>" class="text-gray-300 hover:text-white">Privacy Policy</a></li>
                    <li><a href="<?= $getAssetPath('/terms') ?>" class="text-gray-300 hover:text-white">Terms of Service</a></li>
                    <?php 
                    // Use unified session validation
                    $sessionData = SimpleApplication::getSessionData();
                    if ($sessionData['is_logged_in']): ?>
                        <?php
                        $userRole = $sessionData['user_role'];
                        $dashboardLink = $sessionData['dashboard_url'];
                        ?>
                        <li><a href="<?= $getAssetPath($dashboardLink) ?>" class="text-gray-300 hover:text-white">Dashboard</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        
        <div class="border-t border-gray-700 mt-8 pt-8 text-center">
            <p class="text-gray-300">&copy; 2025 <span class="text-teal-400">Job</span><span class="text-blue-400">Kash</span>. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- WhatJobs Tracking -->
<?php include __DIR__ . '/whatjobs-tracking.php'; ?>
