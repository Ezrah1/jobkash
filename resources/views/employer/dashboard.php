<?php include __DIR__ . '/../components/employer-unified-header.php'; ?>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8">
        <!-- Welcome Section -->
        <div class="mb-6 sm:mb-8">
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg p-4 sm:p-6 text-white">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <div class="mb-3 sm:mb-0">
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold mb-2">Welcome back, <?= htmlspecialchars($dashboardData['user_name'] ?? 'Employer') ?>!</h1>
                        <p class="text-blue-100 text-sm sm:text-base">Ready to find great talent? Let's manage your job postings.</p>
                    </div>
                    <div class="hidden md:block">
                        <div class="text-right">
                            <div class="text-xl sm:text-2xl font-bold"><?= $dashboardData['profile_completion'] ?? 0 ?>%</div>
                            <div class="text-xs sm:text-sm text-blue-100">Profile Complete</div>
                            <div class="w-20 sm:w-24 bg-blue-200 rounded-full h-2 mt-2">
                                <div class="bg-white h-2 rounded-full transition-all duration-300" style="width: <?= $dashboardData['profile_completion'] ?? 0 ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6 mb-6 sm:mb-8">
            <!-- Active Jobs -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-blue-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Active Jobs</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900"><?= $dashboardData['active_jobs'] ?? 0 ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Applications -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-green-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Applications</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900"><?= $dashboardData['total_applications'] ?? 0 ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Views -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-purple-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Profile Views</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900"><?= $dashboardData['profile_views'] ?? 0 ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Company Rating -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-yellow-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-yellow-600" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888 1.519 4.674c.3.921-.755 1.688-1.539 1.118l-3.976-2.888-3.976 2.888c-.783.57-1.838-.197-1.539-1.118l1.519-4.674-3.976-2.888c-.783-.57-.381-1.81.588-1.81h4.915l1.519-4.674z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Rating</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900">4.5 <span class="text-xs sm:text-sm font-normal text-gray-500">/ 5</span></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mb-6 sm:mb-8">
            <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100">
                <div class="px-4 sm:px-6 py-4 sm:py-6">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-900 mb-4 sm:mb-6">Quick Actions</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
                        <!-- Post Job -->
                        <a href="<?= $getAssetPath('/create-job') ?>" class="group flex flex-col items-center p-3 sm:p-4 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 bg-blue-100 group-hover:bg-blue-200 rounded-lg flex items-center justify-center mb-2 transition-colors">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                            </div>
                            <span class="text-xs sm:text-sm font-medium text-gray-900 text-center">Post Job</span>
                        </a>

                        <!-- Manage Jobs -->
                        <a href="<?= $getAssetPath('/manage-jobs') ?>" class="group flex flex-col items-center p-3 sm:p-4 bg-green-50 hover:bg-green-100 rounded-lg transition-colors">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 bg-green-100 group-hover:bg-green-200 rounded-lg flex items-center justify-center mb-2 transition-colors">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                </svg>
                            </div>
                            <span class="text-xs sm:text-sm font-medium text-gray-900 text-center">Manage Jobs</span>
                        </a>

                        <!-- View Applications -->
                        <a href="<?= $getAssetPath('/employer/applications') ?>" class="group flex flex-col items-center p-3 sm:p-4 bg-purple-50 hover:bg-purple-100 rounded-lg transition-colors">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 bg-purple-100 group-hover:bg-purple-200 rounded-lg flex items-center justify-center mb-2 transition-colors">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <span class="text-xs sm:text-sm font-medium text-gray-900 text-center">Applications</span>
                        </a>

                        <!-- Company Updates -->
                        <a href="<?= $getAssetPath('/employer/company-updates') ?>" class="group flex flex-col items-center p-3 sm:p-4 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 bg-indigo-100 group-hover:bg-indigo-200 rounded-lg flex items-center justify-center mb-2 transition-colors">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <span class="text-xs sm:text-sm font-medium text-gray-900 text-center">Updates</span>
                        </a>

                        <!-- Analytics -->
                        <a href="<?= $getAssetPath('/employer/analytics-dashboard') ?>" class="group flex flex-col items-center p-3 sm:p-4 bg-orange-50 hover:bg-orange-100 rounded-lg transition-colors">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 bg-orange-100 group-hover:bg-orange-200 rounded-lg flex items-center justify-center mb-2 transition-colors">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                            </div>
                            <span class="text-xs sm:text-sm font-medium text-gray-900 text-center">Analytics</span>
                        </a>

                        <!-- Company Profile -->
                        <a href="<?= $getAssetPath('/c/' . ($dashboardData['company_slug'] ?? 'tech-corp')) ?>" target="_blank" class="group flex flex-col items-center p-3 sm:p-4 bg-teal-50 hover:bg-teal-100 rounded-lg transition-colors">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 bg-teal-100 group-hover:bg-teal-200 rounded-lg flex items-center justify-center mb-2 transition-colors">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                            </div>
                            <span class="text-xs sm:text-sm font-medium text-gray-900 text-center">Public Profile</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <!-- Recent Applications -->
            <div>
                <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100">
                    <div class="px-4 sm:px-6 py-4 sm:py-6">
                        <div class="flex items-center justify-between mb-4 sm:mb-6">
                            <h3 class="text-base sm:text-lg lg:text-xl font-semibold text-gray-900">Recent Applications</h3>
                            <a href="<?= $getAssetPath('/employer/applications') ?>"
                               class="text-xs sm:text-sm text-blue-600 hover:text-blue-500 font-medium">
                                View All
                            </a>
                        </div>
                        
                        <?php if (!empty($dashboardData['recent_applications'])): ?>
                            <div class="space-y-3 sm:space-y-4">
                                <?php foreach (array_slice($dashboardData['recent_applications'], 0, 3) as $application): ?>
                                <div class="border border-gray-200 rounded-lg p-3 sm:p-4 hover:bg-gray-50 transition-colors">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm sm:text-base font-medium text-gray-900 truncate">
                                                <?= htmlspecialchars($application['job_title'] ?? 'Unknown Job') ?>
                                            </h4>
                                            <p class="text-xs sm:text-sm text-gray-600 truncate">
                                                <?= htmlspecialchars($application['applicant_name'] ?? 'Unknown Applicant') ?>
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                Applied <?= date('M j', strtotime($application['created_at'] ?? 'now')) ?>
                                            </p>
                                        </div>
                                        <span class="ml-2 inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= ($application['status'] ?? 'pending') === 'pending' ? 'bg-yellow-100 text-yellow-800' : (($application['status'] ?? 'pending') === 'accepted' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') ?>">
                                            <?= ucfirst($application['status'] ?? 'Pending') ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-6 sm:py-8">
                                <svg class="w-10 h-10 sm:w-12 sm:h-12 lg:w-16 lg:h-16 text-gray-400 mx-auto mb-3 sm:mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <h4 class="text-sm sm:text-base font-medium text-gray-900 mb-2">No Applications Yet</h4>
                                <p class="text-xs sm:text-sm text-gray-500 mb-4">Post jobs to start receiving applications.</p>
                                <a href="<?= $getAssetPath('/create-job') ?>" class="inline-flex items-center px-3 sm:px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-medium rounded-lg transition-colors">
                                    Post Job
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Jobs -->
            <div>
                <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100">
                    <div class="px-4 sm:px-6 py-4 sm:py-6">
                        <div class="flex items-center justify-between mb-4 sm:mb-6">
                            <h3 class="text-base sm:text-lg lg:text-xl font-semibold text-gray-900">Recent Jobs</h3>
                            <a href="<?= $getAssetPath('/manage-jobs') ?>"
                               class="text-xs sm:text-sm text-blue-600 hover:text-blue-500 font-medium">
                                View All
                            </a>
                        </div>
                        
                        <?php if (!empty($dashboardData['recent_jobs'])): ?>
                            <div class="space-y-3 sm:space-y-4">
                                <?php foreach (array_slice($dashboardData['recent_jobs'], 0, 3) as $job): ?>
                                <div class="border border-gray-200 rounded-lg p-3 sm:p-4 hover:bg-gray-50 transition-colors">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm sm:text-base font-medium text-gray-900 truncate">
                                                <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="hover:text-blue-600">
                                                    <?= htmlspecialchars($job['title']) ?>
                                                </a>
                                            </h4>
                                            <p class="text-xs sm:text-sm text-gray-600 truncate">
                                                <?= htmlspecialchars($job['location']) ?> • <?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?>
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                Posted <?= date('M j', strtotime($job['created_at'])) ?>
                                            </p>
                                        </div>
                                        <span class="ml-2 inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= ($job['status'] ?? 'active') === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' ?>">
                                            <?= ucfirst($job['status'] ?? 'Active') ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-6 sm:py-8">
                                <svg class="w-10 h-10 sm:w-12 sm:h-12 lg:w-16 lg:h-16 text-gray-400 mx-auto mb-3 sm:mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                                </svg>
                                <h4 class="text-sm sm:text-base font-medium text-gray-900 mb-2">No Jobs Posted</h4>
                                <p class="text-xs sm:text-sm text-gray-500 mb-4">Create your first job posting to get started.</p>
                                <a href="<?= $getAssetPath('/create-job') ?>" class="inline-flex items-center px-3 sm:px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-medium rounded-lg transition-colors">
                                    Post Job
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Company Engagement Section -->
        <div class="mt-8">
            <div class="flex items-center justify-between mb-4 sm:mb-6">
                <div>
                    <h2 class="text-base sm:text-lg font-medium text-gray-900">Company Engagement</h2>
                    <div class="text-xs sm:text-sm text-gray-500 mt-1">
                        Build your employer brand
                    </div>
                </div>
                <div class="flex space-x-2">
                    <a href="<?= $getAssetPath('/employer/company-updates') ?>" class="bg-indigo-600 text-white px-3 py-2 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors text-xs sm:text-sm font-medium">
                        Post Update
                    </a>
                    <a href="<?= $getAssetPath('/employer/analytics-dashboard') ?>" class="bg-gray-600 text-white px-3 py-2 rounded-md hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors text-xs sm:text-sm font-medium">
                        View Analytics
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
                <!-- Company Followers -->
                <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                    <div class="p-4 sm:p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm sm:text-base font-semibold text-gray-900">Company Followers</h3>
                            <div class="h-8 w-8 bg-blue-100 rounded-lg flex items-center justify-center">
                                <svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="text-2xl sm:text-3xl font-bold text-gray-900 mb-2"><?= $dashboardData['company_followers'] ?? 0 ?></div>
                        <p class="text-xs sm:text-sm text-gray-500">People following your company</p>
                        <a href="<?= $getAssetPath('/employer/analytics-dashboard') ?>" class="text-xs sm:text-sm text-blue-600 hover:text-blue-500 font-medium mt-2 inline-block">View Analytics →</a>
                    </div>
                </div>

                <!-- Recent Updates -->
                <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                    <div class="p-4 sm:p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm sm:text-base font-semibold text-gray-900">Recent Updates</h3>
                            <div class="h-8 w-8 bg-indigo-100 rounded-lg flex items-center justify-center">
                                <svg class="h-4 w-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="text-2xl sm:text-3xl font-bold text-gray-900 mb-2"><?= $dashboardData['recent_updates'] ?? 0 ?></div>
                        <p class="text-xs sm:text-sm text-gray-500">Updates posted this month</p>
                        <a href="<?= $getAssetPath('/employer/company-updates') ?>" class="text-xs sm:text-sm text-blue-600 hover:text-blue-500 font-medium mt-2 inline-block">Manage Updates →</a>
                    </div>
                </div>

                <!-- Company Profile Views -->
                <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                    <div class="p-4 sm:p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm sm:text-base font-semibold text-gray-900">Profile Views</h3>
                            <div class="h-8 w-8 bg-green-100 rounded-lg flex items-center justify-center">
                                <svg class="h-4 w-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="text-2xl sm:text-3xl font-bold text-gray-900 mb-2"><?= $dashboardData['company_profile_views'] ?? 0 ?></div>
                        <p class="text-xs sm:text-sm text-gray-500">Company profile views this month</p>
                        <a href="<?= $getAssetPath('/c/' . ($dashboardData['company_slug'] ?? 'tech-corp')) ?>" target="_blank" class="text-xs sm:text-sm text-blue-600 hover:text-blue-500 font-medium mt-2 inline-block">View Public Profile →</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Company Engagement Quick Tips -->
        <div class="mt-8 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-4 sm:p-6">
            <h3 class="text-sm sm:text-base font-semibold text-gray-900 mb-3">💡 Boost Your Company Engagement</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <div class="h-6 w-6 bg-blue-100 rounded-full flex items-center justify-center">
                            <span class="text-xs font-bold text-blue-600">1</span>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-medium text-gray-900">Post Regular Updates</h4>
                        <p class="text-xs text-gray-600">Share company news, hiring updates, and culture highlights to keep followers engaged.</p>
                    </div>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <div class="h-6 w-6 bg-blue-100 rounded-full flex items-center justify-center">
                            <span class="text-xs font-bold text-blue-600">2</span>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-medium text-gray-900">Use Job Tags</h4>
                        <p class="text-xs text-gray-600">Add relevant tags to your job postings to help candidates find them more easily.</p>
                    </div>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <div class="h-6 w-6 bg-blue-100 rounded-full flex items-center justify-center">
                            <span class="text-xs font-bold text-blue-600">3</span>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-medium text-gray-900">Complete Your Profile</h4>
                        <p class="text-xs text-gray-600">Add company culture highlights, team members, and social links to attract more followers.</p>
                    </div>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <div class="h-6 w-6 bg-blue-100 rounded-full flex items-center justify-center">
                            <span class="text-xs font-bold text-blue-600">4</span>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-medium text-gray-900">Track Analytics</h4>
                        <p class="text-xs text-gray-600">Monitor your company's performance and optimize your hiring strategy with detailed analytics.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>