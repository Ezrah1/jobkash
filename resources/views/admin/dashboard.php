<?php include __DIR__ . '/../components/admin-unified-header.php'; ?>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8">
        <!-- Welcome Section -->
        <div class="mb-6 sm:mb-8">
            <div class="bg-gradient-to-r from-red-600 to-purple-600 rounded-lg p-4 sm:p-6 text-white">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <div class="mb-3 sm:mb-0">
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold mb-2">Welcome back, <?= htmlspecialchars($dashboardData['user_name'] ?? 'Admin') ?>!</h1>
                        <p class="text-red-100 text-sm sm:text-base">Manage your Jobkash platform and monitor system performance.</p>
                    </div>
                    <div class="hidden md:block">
                        <div class="text-right">
                            <div class="text-xl sm:text-2xl font-bold">Admin</div>
                            <div class="text-xs sm:text-sm text-red-100">Control Panel</div>
                            <div class="w-20 sm:w-24 bg-red-200 rounded-full h-2 mt-2">
                                <div class="bg-white h-2 rounded-full transition-all duration-300" style="width: 100%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6 mb-6 sm:mb-8">
            <!-- Total Users -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-blue-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Total Users</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900"><?= $dashboardData['total_users'] ?? 0 ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Jobs -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-green-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Total Jobs</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900"><?= $dashboardData['total_jobs'] ?? 0 ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Companies -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-purple-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Companies</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900"><?= $dashboardData['total_companies'] ?? 0 ?></dd>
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
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-yellow-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
        </div>

        <!-- Quick Actions -->
        <div class="mb-6 sm:mb-8">
            <h2 class="text-base sm:text-lg font-medium text-gray-900 mb-3 sm:mb-4">Quick Actions</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                <a href="<?= $getAssetPath('/admin/users') ?>" class="flex flex-col items-center justify-center px-3 sm:px-4 lg:px-6 py-3 sm:py-4 border-2 border-blue-200 rounded-lg sm:rounded-xl hover:bg-blue-50 hover:border-blue-300 transition-all duration-300 group">
                    <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-blue-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-blue-200 transition-colors">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                        </svg>
                    </div>
                    <span class="text-xs sm:text-sm font-medium text-gray-700 group-hover:text-blue-700 text-center">Users</span>
                </a>
                <a href="<?= $getAssetPath('/admin/jobs') ?>" class="flex flex-col items-center justify-center px-3 sm:px-4 lg:px-6 py-3 sm:py-4 border-2 border-green-200 rounded-lg sm:rounded-xl hover:bg-green-50 hover:border-green-300 transition-all duration-300 group">
                    <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-green-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-green-200 transition-colors">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                        </svg>
                    </div>
                    <span class="text-xs sm:text-sm font-medium text-gray-700 group-hover:text-green-700 text-center">Jobs</span>
                </a>
                <a href="<?= $getAssetPath('/admin/companies') ?>" class="flex flex-col items-center justify-center px-3 sm:px-4 lg:px-6 py-3 sm:py-4 border-2 border-purple-200 rounded-lg sm:rounded-xl hover:bg-purple-50 hover:border-purple-300 transition-all duration-300 group">
                    <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-purple-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-purple-200 transition-colors">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                    <span class="text-xs sm:text-sm font-medium text-gray-700 group-hover:text-purple-700 text-center">Companies</span>
                </a>
                <a href="<?= $getAssetPath('/admin/settings') ?>" class="flex flex-col items-center justify-center px-3 sm:px-4 lg:px-6 py-3 sm:py-4 border-2 border-yellow-200 rounded-lg sm:rounded-xl hover:bg-yellow-50 hover:border-yellow-300 transition-all duration-300 group">
                    <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-yellow-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-yellow-200 transition-colors">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                    </div>
                    <span class="text-xs sm:text-sm font-medium text-gray-700 group-hover:text-yellow-700 text-center">Settings</span>
                </a>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <!-- Recent Users -->
            <div>
                <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100">
                    <div class="px-4 sm:px-6 py-4 sm:py-6">
                        <div class="flex items-center justify-between mb-4 sm:mb-6">
                            <h3 class="text-base sm:text-lg lg:text-xl font-semibold text-gray-900">Recent Users</h3>
                            <a href="<?= $getAssetPath('/admin/users') ?>"
                               class="text-xs sm:text-sm text-blue-600 hover:text-blue-500 font-medium">
                                View All
                            </a>
                        </div>
                        
                        <?php if (!empty($dashboardData['recent_users'])): ?>
                            <div class="space-y-3 sm:space-y-4">
                                <?php foreach (array_slice($dashboardData['recent_users'], 0, 3) as $user): ?>
                                <div class="border border-gray-200 rounded-lg p-3 sm:p-4 hover:bg-gray-50 transition-colors">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm sm:text-base font-medium text-gray-900 truncate">
                                                <?= htmlspecialchars($user['name'] ?? 'Unknown User') ?>
                                            </h4>
                                            <p class="text-xs sm:text-sm text-gray-600 truncate">
                                                <?= htmlspecialchars($user['email'] ?? 'No email') ?>
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                Joined <?= date('M j', strtotime($user['created_at'] ?? 'now')) ?>
                                            </p>
                                        </div>
                                        <span class="ml-2 inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= ($user['role'] ?? 'jobseeker') === 'admin' ? 'bg-red-100 text-red-800' : (($user['role'] ?? 'jobseeker') === 'employer' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800') ?>">
                                            <?= ucfirst($user['role'] ?? 'Job Seeker') ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-6 sm:py-8">
                                <svg class="w-10 h-10 sm:w-12 sm:h-12 lg:w-16 lg:h-16 text-gray-400 mx-auto mb-3 sm:mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                                </svg>
                                <h4 class="text-sm sm:text-base font-medium text-gray-900 mb-2">No Users Yet</h4>
                                <p class="text-xs sm:text-sm text-gray-500 mb-4">Users will appear here as they register.</p>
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
                            <a href="<?= $getAssetPath('/admin/jobs') ?>"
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
                                                <a href="<?= $getAssetPath('/admin/jobs') ?>" class="hover:text-blue-600">
                                                    <?= htmlspecialchars($job['title']) ?>
                                                </a>
                                            </h4>
                                            <p class="text-xs sm:text-sm text-gray-600 truncate">
                                                <?= htmlspecialchars($job['company_name']) ?>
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
                                <p class="text-xs sm:text-sm text-gray-500 mb-4">Jobs will appear here as they are posted.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>