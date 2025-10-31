<?php include __DIR__ . '/../components/employer-unified-header.php'; ?>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Manage Jobs</h1>
                <p class="mt-2 text-gray-600">Manage your job postings and track applications</p>
            </div>
            <a href="<?= $getAssetPath('/create-job') ?>" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                Post New Job
            </a>
        </div>

        <!-- Status Legend -->
        <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
            <h3 class="text-sm font-medium text-blue-900 mb-2">Job Status Guide:</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div class="flex items-center">
                    <span class="w-3 h-3 bg-green-500 rounded-full mr-2"></span>
                    <span class="text-blue-800"><strong>Active:</strong> Accepting applications</span>
                </div>
                <div class="flex items-center">
                    <span class="w-3 h-3 bg-yellow-500 rounded-full mr-2"></span>
                    <span class="text-blue-800"><strong>Paused:</strong> Temporarily stopped (can resume)</span>
                </div>
                <div class="flex items-center">
                    <span class="w-3 h-3 bg-red-500 rounded-full mr-2"></span>
                    <span class="text-blue-800"><strong>Closed:</strong> No longer accepting (can repost)</span>
                </div>
            </div>
        </div>

        <!-- Job Status Tabs and Jobs List -->
        <div x-data="{ activeTab: 'all' }">
            <!-- Job Status Tabs -->
            <div class="mb-6">
                <div class="border-b border-gray-200">
                    <nav class="-mb-px flex space-x-8">
                        <?php
                        // Calculate job counts by status
                        $allJobs = count($jobs);
                        $activeJobs = count(array_filter($jobs, fn($job) => $job['status'] === 'active'));
                        $pausedJobs = count(array_filter($jobs, fn($job) => $job['status'] === 'paused' || $job['status'] === 'inactive'));
                        $closedJobs = count(array_filter($jobs, fn($job) => $job['status'] === 'closed' || $job['status'] === 'filled'));
                        ?>
                        <button @click="activeTab = 'all'" 
                                :class="activeTab === 'all' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                            All Jobs (<?= $allJobs ?>)
                        </button>
                        <button @click="activeTab = 'active'" 
                                :class="activeTab === 'active' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                            Active (<?= $activeJobs ?>)
                        </button>
                        <button @click="activeTab = 'paused'" 
                                :class="activeTab === 'paused' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm"
                                title="Paused: Temporarily stopped accepting applications">
                            Paused (<?= $pausedJobs ?>)
                        </button>
                        <button @click="activeTab = 'closed'" 
                                :class="activeTab === 'closed' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm"
                                title="Closed: No longer accepting applications">
                            Closed (<?= $closedJobs ?>)
                        </button>
                    </nav>
                </div>
            </div>

            <!-- Jobs List -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="space-y-6">
                    <?php foreach ($jobs as $job): ?>
                    <?php
                    // Determine which tab this job should appear in
                    $jobTab = 'all';
                    if ($job['status'] === 'active') {
                        $jobTab = 'active';
                    } elseif ($job['status'] === 'paused' || $job['status'] === 'inactive') {
                        $jobTab = 'paused';
                    } elseif ($job['status'] === 'closed' || $job['status'] === 'filled') {
                        $jobTab = 'closed';
                    }
                    ?>
                    <div x-show="activeTab === 'all' || activeTab === '<?= $jobTab ?>'" class="border border-gray-200 rounded-lg p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3">
                                    <h3 class="text-lg font-medium text-gray-900"><?= htmlspecialchars($job['title']) ?></h3>
                                    <?php
                                    $statusConfig = [
                                        'active' => ['class' => 'bg-green-100 text-green-800', 'text' => 'Active'],
                                        'paused' => ['class' => 'bg-yellow-100 text-yellow-800', 'text' => 'Paused'],
                                        'closed' => ['class' => 'bg-red-100 text-red-800', 'text' => 'Closed']
                                    ];
                                    $status = $statusConfig[$job['status']] ?? $statusConfig['active'];
                                    ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $status['class'] ?>">
                                        <?= $status['text'] ?>
                                    </span>
                                    <?php if ($job['featured']): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        Featured
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-sm text-gray-600 mt-1">Posted <?= $this->getTimeAgo($job['created_at'] ?? '') ?> • <?= $job['applications_count'] ?> applications</p>
                                <div class="mt-2 flex items-center space-x-4 text-sm text-gray-500">
                                    <span><?= htmlspecialchars($job['location']) ?></span>
                                    <span>•</span>
                                    <span><?= htmlspecialchars($job['job_type']) ?></span>
                                    <?php if (!empty($job['salary_min']) || !empty($job['salary_max'])): ?>
                                    <span>•</span>
                                    <span>
                                        <?php if (!empty($job['salary_min']) && !empty($job['salary_max'])): ?>
                                            $<?= number_format($job['salary_min']) ?> - $<?= number_format($job['salary_max']) ?>
                                        <?php elseif (!empty($job['salary_min'])): ?>
                                            $<?= number_format($job['salary_min']) ?>+
                                        <?php elseif (!empty($job['salary_max'])): ?>
                                            Up to $<?= number_format($job['salary_max']) ?>
                                        <?php endif; ?>
                                        <?= !empty($job['salary_period']) ? '/' . $job['salary_period'] : '' ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <button 
                                    class="text-sm bg-gray-100 text-gray-800 px-3 py-1 rounded hover:bg-gray-200 transition-colors"
                                    onclick="editJob(<?= $job['id'] ?>)"
                                >
                                    Edit
                                </button>
                                <?php if ($job['status'] === 'active'): ?>
                                <button 
                                    class="text-sm bg-yellow-100 text-yellow-800 px-3 py-1 rounded hover:bg-yellow-200 transition-colors"
                                    onclick="updateJobStatus(<?= $job['id'] ?>, 'paused')"
                                >
                                    Pause
                                </button>
                                <button 
                                    class="text-sm bg-red-100 text-red-800 px-3 py-1 rounded hover:bg-red-200 transition-colors"
                                    onclick="updateJobStatus(<?= $job['id'] ?>, 'closed')"
                                >
                                    Close
                                </button>
                                <?php elseif ($job['status'] === 'paused' || $job['status'] === 'inactive'): ?>
                                <button 
                                    class="text-sm bg-green-100 text-green-800 px-3 py-1 rounded hover:bg-green-200 transition-colors"
                                    onclick="updateJobStatus(<?= $job['id'] ?>, 'active')"
                                >
                                    Reactivate
                                </button>
                                <button 
                                    class="text-sm bg-red-100 text-red-800 px-3 py-1 rounded hover:bg-red-200 transition-colors"
                                    onclick="updateJobStatus(<?= $job['id'] ?>, 'closed')"
                                >
                                    Close
                                </button>
                                <?php elseif ($job['status'] === 'closed' || $job['status'] === 'filled'): ?>
                                <button 
                                    class="text-sm bg-green-100 text-green-800 px-3 py-1 rounded hover:bg-green-200 transition-colors"
                                    onclick="updateJobStatus(<?= $job['id'] ?>, 'active')"
                                >
                                    Repost
                                </button>
                                <?php endif; ?>
                                <button 
                                    class="text-sm bg-blue-100 text-blue-800 px-3 py-1 rounded hover:bg-blue-200 transition-colors"
                                    onclick="viewApplications(<?= $job['id'] ?>)"
                                >
                                    View Applications
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pagination -->
                <div class="mt-8 flex justify-center">
                    <nav class="flex items-center space-x-2">
                        <button class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                            Previous
                        </button>
                        <button class="px-3 py-2 text-sm font-medium text-blue-600 bg-blue-50 border border-blue-500 rounded-md">
                            1
                        </button>
                        <button class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                            2
                        </button>
                        <button class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                            3
                        </button>
                        <button class="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                            Next
                        </button>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript for interactive features -->
    <script>
        function updateJobStatus(jobId, status) {
            const statusText = {
                'active': 'activate',
                'paused': 'pause', 
                'closed': 'close'
            };
            
            if (!confirm(`Are you sure you want to ${statusText[status]} this job?`)) {
                return;
            }

            // Show loading state
            const button = event.target;
            const originalText = button.textContent;
            button.textContent = 'Processing...';
            button.disabled = true;

            // Make API call to update job status
            fetch('<?= $getAssetPath('/api/update-job-status') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    job_id: jobId,
                    status: status
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message
                    showNotification(`Job ${statusText[status]}d successfully!`, 'success');
                    
                    // Update the UI
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    throw new Error(data.message || 'Failed to update job status');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to update job status. Please try again.', 'error');
                
                // Restore button state
                button.textContent = originalText;
                button.disabled = false;
            });
        }

        function editJob(jobId) {
            // Redirect to edit job page
            window.location.href = `<?= $getAssetPath('/edit-job') ?>?id=${jobId}`;
        }

        function viewApplications(jobId) {
            // Redirect to applications page filtered by job
            window.location.href = `<?= $getAssetPath('/applications') ?>?job_id=${jobId}`;
        }

        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 p-4 rounded-md shadow-lg ${
                type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' :
                type === 'error' ? 'bg-red-100 text-red-800 border border-red-200' :
                'bg-blue-100 text-blue-800 border border-blue-200'
            }`;
            notification.textContent = message;

            // Add to page
            document.body.appendChild(notification);

            // Remove after 3 seconds
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Add loading states to action buttons
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects and loading states to all action buttons
            const actionButtons = document.querySelectorAll('button[onclick*="updateJobStatus"]');
            actionButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    // Add loading class
                    this.classList.add('opacity-75', 'cursor-not-allowed');
                });
            });
        });
    </script>
</body>
</html>
