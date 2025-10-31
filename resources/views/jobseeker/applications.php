<?php 
// Set variables for the header component
$dashboardData = [
    'user_name' => $userName ?? 'Job Seeker',
    'profile_slug' => $profileSlug ?? null
];
include __DIR__ . '/../components/jobseeker-unified-header.php'; 
?>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8" x-data="{ activeFilter: 'all' }">
        <!-- Page Header -->
        <div class="mb-6 sm:mb-8">
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900">My Applications</h1>
            <p class="mt-2 text-sm sm:text-base text-gray-600">Track the status of your job applications</p>
        </div>

        <!-- Filter Tabs -->
        <div class="mb-4 sm:mb-6">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex flex-wrap sm:flex-nowrap space-x-2 sm:space-x-8 overflow-x-auto">
                    <?php 
                    $allCount = count($applications ?? []);
                    $pendingCount = count(array_filter($applications ?? [], function($app) { return ($app['status'] ?? '') === 'pending'; }));
                    $interviewCount = count(array_filter($applications ?? [], function($app) { return ($app['status'] ?? '') === 'interview'; }));
                    $rejectedCount = count(array_filter($applications ?? [], function($app) { return ($app['status'] ?? '') === 'rejected'; }));
                    ?>
                    <button @click="activeFilter = 'all'" 
                            :class="activeFilter === 'all' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                            class="whitespace-nowrap py-2 px-2 sm:px-1 border-b-2 font-medium text-xs sm:text-sm">
                        All (<?= $allCount ?>)
                    </button>
                    <button @click="activeFilter = 'pending'" 
                            :class="activeFilter === 'pending' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                            class="whitespace-nowrap py-2 px-2 sm:px-1 border-b-2 font-medium text-xs sm:text-sm">
                        Pending (<?= $pendingCount ?>)
                    </button>
                    <button @click="activeFilter = 'interview'" 
                            :class="activeFilter === 'interview' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                            class="whitespace-nowrap py-2 px-2 sm:px-1 border-b-2 font-medium text-xs sm:text-sm">
                        Interview (<?= $interviewCount ?>)
                    </button>
                    <button @click="activeFilter = 'rejected'" 
                            :class="activeFilter === 'rejected' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                            class="whitespace-nowrap py-2 px-2 sm:px-1 border-b-2 font-medium text-xs sm:text-sm">
                        Rejected (<?= $rejectedCount ?>)
                    </button>
                </nav>
            </div>
        </div>

        <!-- Applications List -->
        <div class="bg-white shadow-sm sm:shadow rounded-lg">
            <?php if (!empty($applications)): ?>
                <div class="divide-y divide-gray-200">
                    <?php foreach ($applications as $application): ?>
                        <div x-show="activeFilter === 'all' || activeFilter === '<?= $application['status'] ?? 'unknown' ?>'" class="p-4 sm:p-6">
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex-1 mb-3 sm:mb-0">
                                    <div class="flex items-start space-x-3">
                                        <div class="flex-shrink-0">
                                            <div class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                                </svg>
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <h3 class="text-base sm:text-lg font-medium text-gray-900 truncate"><?= htmlspecialchars($application['title'] ?? 'Unknown Job') ?></h3>
                                            <p class="text-sm text-gray-600 truncate"><?= htmlspecialchars($application['company_name'] ?? 'Unknown Company') ?></p>
                                            <div class="mt-1 sm:mt-2 flex items-center text-xs sm:text-sm text-gray-500">
                                                <svg class="flex-shrink-0 mr-1 h-3 w-3 sm:h-4 sm:w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                </svg>
                                                <span class="truncate"><?= htmlspecialchars($application['location'] ?? 'Location not specified') ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between sm:flex-col sm:items-end sm:ml-4">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= 
                                        $application['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                                        ($application['status'] === 'interview' ? 'bg-green-100 text-green-800' :
                                        ($application['status'] === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800'))
                                    ?>">
                                        <?= ucfirst($application['status'] ?? 'unknown') ?>
                                    </span>
                                </div>
                            </div>
                            <div class="mt-3 sm:mt-4">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between text-xs sm:text-sm text-gray-500 space-y-2 sm:space-y-0">
                                    <span>Applied <?= $getTimeAgo($application['applied_at'] ?? $application['created_at'] ?? '') ?></span>
                                    <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4">
                                        <a href="<?= $getAssetPath('/jobs/' . ($application['job_id'] ?? '')) ?>" class="text-blue-600 hover:text-blue-500 text-center sm:text-left">
                                            View Job
                                        </a>
                                        <button class="text-red-600 hover:text-red-500 text-center sm:text-left">
                                            Withdraw Application
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8 sm:py-12">
                    <svg class="mx-auto h-10 w-10 sm:h-12 sm:w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm sm:text-base font-medium text-gray-900">No applications yet</h3>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500">Start applying to jobs to see them here.</p>
                    <div class="mt-4 sm:mt-6">
                        <a href="<?= $getAssetPath('/jobs') ?>" class="inline-flex items-center px-3 sm:px-4 py-2 border border-transparent shadow-sm text-xs sm:text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Browse Jobs
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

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

<?php include __DIR__ . '/../components/dashboard-footer.php'; ?>
