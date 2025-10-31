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
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900">Saved Jobs</h1>
            <p class="mt-2 text-sm sm:text-base text-gray-600">Jobs you've saved for later review</p>
        </div>

        <!-- Filter Tabs -->
        <div class="mb-4 sm:mb-6">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex flex-wrap sm:flex-nowrap space-x-2 sm:space-x-8 overflow-x-auto">
                    <?php 
                    $allCount = count($savedJobs ?? []);
                    $recentCount = count(array_filter($savedJobs ?? [], function($job) { 
                        $savedAt = strtotime($job['saved_at'] ?? $job['created_at'] ?? '');
                        return $savedAt > (time() - 7 * 24 * 60 * 60); // Last 7 days
                    }));
                    ?>
                    <button @click="activeFilter = 'all'" 
                            :class="activeFilter === 'all' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                            class="whitespace-nowrap py-2 px-2 sm:px-1 border-b-2 font-medium text-xs sm:text-sm">
                        All (<?= $allCount ?>)
                    </button>
                    <button @click="activeFilter = 'recent'" 
                            :class="activeFilter === 'recent' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                            class="whitespace-nowrap py-2 px-2 sm:px-1 border-b-2 font-medium text-xs sm:text-sm">
                        Recent (<?= $recentCount ?>)
                    </button>
                </nav>
            </div>
        </div>

        <!-- Saved Jobs List -->
        <div class="space-y-4 sm:space-y-6">
            <?php if (isset($savedJobs) && !empty($savedJobs)): ?>
                <?php foreach ($savedJobs as $job): ?>
                <?php 
                $isRecent = false;
                $savedAt = strtotime($job['saved_at'] ?? $job['created_at'] ?? '');
                if ($savedAt > (time() - 7 * 24 * 60 * 60)) {
                    $isRecent = true;
                }
                ?>
                <div x-show="activeFilter === 'all' || (activeFilter === 'recent' && <?= $isRecent ? 'true' : 'false' ?>)"
                     class="bg-white border border-gray-200 rounded-lg p-4 sm:p-6 hover:shadow-lg transition-shadow">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex-1 mb-3 sm:mb-0">
                            <div class="flex items-start space-x-3 mb-3">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-base sm:text-lg font-semibold text-gray-900">
                                        <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="hover:text-blue-600 line-clamp-2">
                                            <?= htmlspecialchars($job['title']) ?>
                                        </a>
                                    </h3>
                                    <p class="text-sm text-gray-600 truncate"><?= htmlspecialchars($job['company_name']) ?></p>
                                </div>
                            </div>
                            
                            <div class="flex flex-col sm:flex-row sm:items-center sm:space-x-6 space-y-2 sm:space-y-0 text-xs sm:text-sm text-gray-500 mb-4">
                                <div class="flex items-center">
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 mr-1 sm:mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    <span class="truncate"><?= htmlspecialchars($job['location']) ?></span>
                                </div>
                                <div class="flex items-center">
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 mr-1 sm:mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?>
                                </div>
                                <div class="flex items-center">
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 mr-1 sm:mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                    </svg>
                                    <?= htmlspecialchars($job['salary_min']) ?> - <?= htmlspecialchars($job['salary_max']) ?>
                                </div>
                            </div>
                            
                            <p class="text-gray-600 text-sm mb-4">
                                <?= htmlspecialchars(substr($job['description'], 0, 150)) ?>...
                            </p>
                            
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-2">
                                    <span class="text-xs text-gray-500">Saved on <?= date('M j, Y', strtotime($job['saved_at'])) ?></span>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <button onclick="applyToJob(<?= $job['id'] ?>)" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                                        Apply Now
                                    </button>
                                    <button onclick="unsaveJob(<?= $job['id'] ?>)" class="border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium">
                                        Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No saved jobs</h3>
                    <p class="mt-1 text-sm text-gray-500">Start saving jobs you're interested in.</p>
                    <div class="mt-6">
                        <a href="<?= $getAssetPath('/jobs') ?>" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                            Browse Jobs
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- JavaScript for interactive features -->
    <script>
        function applyToJob(jobId) {
            if (!confirm('Are you sure you want to apply to this job?')) {
                return;
            }

            fetch('<?= $getAssetPath('/api/apply-job') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    job_id: jobId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Application submitted successfully!', 'success');
                    // Remove from saved jobs and refresh
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showNotification(data.message || 'Failed to apply to job', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to apply to job. Please try again.', 'error');
            });
        }

        function unsaveJob(jobId) {
            if (!confirm('Are you sure you want to remove this job from your saved list?')) {
                return;
            }

            fetch('<?= $getAssetPath('/api/unsave-job') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    job_id: jobId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Job removed from saved list', 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showNotification(data.message || 'Failed to remove job', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to remove job. Please try again.', 'error');
            });
        }

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 p-4 rounded-md shadow-lg ${
                type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' :
                type === 'error' ? 'bg-red-100 text-red-800 border border-red-200' :
                'bg-blue-100 text-blue-800 border border-blue-200'
            }`;
            notification.textContent = message;

            document.body.appendChild(notification);

            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>

<?php include __DIR__ . '/../components/dashboard-footer.php'; ?>
