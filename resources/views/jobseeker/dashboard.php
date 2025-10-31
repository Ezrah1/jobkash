<?php include __DIR__ . '/../components/jobseeker-unified-header.php'; ?>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8">
        <!-- Welcome Section -->
        <div class="mb-6 sm:mb-8">
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg p-4 sm:p-6 text-white">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <div class="mb-3 sm:mb-0">
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold mb-2">Welcome back, <?= htmlspecialchars($dashboardData['user_name'] ?? 'Job Seeker') ?>!</h1>
                        <p class="text-blue-100 text-sm sm:text-base">Ready to find your next opportunity? Let's get started.</p>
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
            <!-- Applications Sent -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-blue-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Applications</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900"><?= $dashboardData['applications_sent'] ?? 0 ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Saved Jobs -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-green-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Saved Jobs</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900"><?= $dashboardData['saved_jobs'] ?? 0 ?></dd>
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

            <!-- Job Alerts -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-yellow-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4.828 7l2.586 2.586a2 2 0 002.828 0L12 7H4.828zM4.828 17l2.586-2.586a2 2 0 012.828 0L12 17H4.828z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Job Alerts</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900"><?= $dashboardData['job_alerts'] ?? 0 ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mb-6 sm:mb-8">
            <h2 class="text-base sm:text-lg font-medium text-gray-900 mb-3 sm:mb-4">Quick Actions</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                <a href="<?= $getAssetPath('/jobs') ?>" class="flex flex-col items-center justify-center px-3 sm:px-4 lg:px-6 py-3 sm:py-4 border-2 border-blue-200 rounded-lg sm:rounded-xl hover:bg-blue-50 hover:border-blue-300 transition-all duration-300 group">
                    <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-blue-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-blue-200 transition-colors">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <span class="text-xs sm:text-sm font-medium text-gray-700 group-hover:text-blue-700 text-center">Search Jobs</span>
                </a>
                <a href="<?= $getAssetPath('/profile/edit') ?>" class="flex flex-col items-center justify-center px-3 sm:px-4 lg:px-6 py-3 sm:py-4 border-2 border-purple-200 rounded-lg sm:rounded-xl hover:bg-purple-50 hover:border-purple-300 transition-all duration-300 group">
                    <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-purple-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-purple-200 transition-colors">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>
                    <span class="text-xs sm:text-sm font-medium text-gray-700 group-hover:text-purple-700 text-center">Edit Profile</span>
                </a>
                <a href="<?= $getAssetPath('/jobseeker/applications') ?>" class="flex flex-col items-center justify-center px-3 sm:px-4 lg:px-6 py-3 sm:py-4 border-2 border-green-200 rounded-lg sm:rounded-xl hover:bg-green-50 hover:border-green-300 transition-all duration-300 group">
                    <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-green-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-green-200 transition-colors">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <span class="text-xs sm:text-sm font-medium text-gray-700 group-hover:text-green-700 text-center">Applications</span>
                </a>
                <a href="<?= $getAssetPath('/jobseeker/saved-jobs') ?>" class="flex flex-col items-center justify-center px-3 sm:px-4 lg:px-6 py-3 sm:py-4 border-2 border-yellow-200 rounded-lg sm:rounded-xl hover:bg-yellow-50 hover:border-yellow-300 transition-all duration-300 group">
                    <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-yellow-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-yellow-200 transition-colors">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path>
                        </svg>
                    </div>
                    <span class="text-xs sm:text-sm font-medium text-gray-700 group-hover:text-yellow-700 text-center">Saved Jobs</span>
                </a>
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
                            <a href="<?= $getAssetPath('/jobseeker/applications') ?>"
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
                                                <?= htmlspecialchars($application['company_name'] ?? 'Unknown Company') ?>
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
                                <p class="text-xs sm:text-sm text-gray-500 mb-4">Start applying to jobs to see your applications here.</p>
                                <a href="<?= $getAssetPath('/jobs') ?>" class="inline-flex items-center px-3 sm:px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-medium rounded-lg transition-colors">
                                    Browse Jobs
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Saved Jobs -->
            <div>
                <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100">
                    <div class="px-4 sm:px-6 py-4 sm:py-6">
                        <div class="flex items-center justify-between mb-4 sm:mb-6">
                            <h3 class="text-base sm:text-lg lg:text-xl font-semibold text-gray-900">Saved Jobs</h3>
                            <a href="<?= $getAssetPath('/jobseeker/saved-jobs') ?>"
                               class="text-xs sm:text-sm text-blue-600 hover:text-blue-500 font-medium">
                                View All
                            </a>
                        </div>
                        
                        <?php if (!empty($dashboardData['saved_jobs_list'])): ?>
                            <div class="space-y-3 sm:space-y-4">
                                <?php foreach (array_slice($dashboardData['saved_jobs_list'], 0, 3) as $job): ?>
                                <div class="border border-gray-200 rounded-lg p-3 sm:p-4 hover:bg-gray-50 transition-colors">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm sm:text-base font-medium text-gray-900 truncate">
                                                <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="hover:text-blue-600">
                                                    <?= htmlspecialchars($job['title']) ?>
                                                </a>
                                            </h4>
                                            <p class="text-xs sm:text-sm text-gray-600 truncate">
                                                <?= htmlspecialchars($job['company_name']) ?>
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                <?= htmlspecialchars($job['location']) ?> • <?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?>
                                            </p>
                                        </div>
                                        <span class="ml-2 text-xs text-gray-500">
                                            <?= date('M j', strtotime($job['created_at'])) ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-6 sm:py-8">
                                <svg class="w-10 h-10 sm:w-12 sm:h-12 lg:w-16 lg:h-16 text-gray-400 mx-auto mb-3 sm:mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path>
                                </svg>
                                <h4 class="text-sm sm:text-base font-medium text-gray-900 mb-2">No Saved Jobs</h4>
                                <p class="text-xs sm:text-sm text-gray-500 mb-4">Save jobs you're interested in to view them here.</p>
                                <a href="<?= $getAssetPath('/jobs') ?>" class="inline-flex items-center px-3 sm:px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-medium rounded-lg transition-colors">
                                    Browse Jobs
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>