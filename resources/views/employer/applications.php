<?php 
// Set variables for the header component
$dashboardData = [
    'user_name' => $userName ?? 'Employer',
    'company_name' => $companyName ?? 'Jobkash Employer'
];
include __DIR__ . '/../components/employer-unified-header.php'; 
?>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-6 sm:mb-8">
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900">Job Applications</h1>
            <p class="mt-2 text-sm sm:text-base text-gray-600">Review and manage job applications</p>
        </div>

        <!-- Filters -->
        <div class="bg-white shadow-sm sm:shadow rounded-lg mb-4 sm:mb-6">
            <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div>
                        <label for="job_filter" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Job Position</label>
                        <select id="job_filter" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-sm">
                            <option value="">All Jobs</option>
                            <option value="senior-php-developer">Senior PHP Developer</option>
                            <option value="frontend-developer">Frontend Developer</option>
                            <option value="devops-engineer">DevOps Engineer</option>
                        </select>
                    </div>
                    <div>
                        <label for="status_filter" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Status</label>
                        <select id="status_filter" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-sm">
                            <option value="">All Status</option>
                            <option value="new">New</option>
                            <option value="reviewed">Reviewed</option>
                            <option value="interview">Interview</option>
                            <option value="accepted">Accepted</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div>
                        <label for="date_filter" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Date Applied</label>
                        <select id="date_filter" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-sm">
                            <option value="">All Time</option>
                            <option value="today">Today</option>
                            <option value="week">This Week</option>
                            <option value="month">This Month</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700">
                            Apply Filters
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Applications List -->
        <div class="bg-white shadow-sm sm:shadow rounded-lg">
            <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                <div class="space-y-4 sm:space-y-6">
                    <?php foreach ($applications as $application): ?>
                    <div class="border border-gray-200 rounded-lg p-4 sm:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between space-y-3 sm:space-y-0">
                            <div class="flex items-start space-x-3 sm:space-x-4">
                            <div class="h-10 w-10 sm:h-12 sm:w-12 bg-gray-200 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-sm sm:text-lg font-medium text-gray-600"><?= strtoupper(substr($application['first_name'] ?? 'N', 0, 2)) ?></span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-base sm:text-lg font-medium text-gray-900 truncate"><?= htmlspecialchars(($application['first_name'] ?? '') . ' ' . ($application['last_name'] ?? '')) ?></h3>
                                <p class="text-xs sm:text-sm text-gray-600 truncate"><?= htmlspecialchars($application['job_title'] ?? 'Unknown Job') ?></p>
                                <p class="text-xs sm:text-sm text-gray-500">Applied <?= htmlspecialchars($application['applied_at'] ?? 'Unknown Date') ?></p>
                            </div>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-center space-y-2 sm:space-y-0 sm:space-x-2">
                                <?php
                                $statusConfig = [
                                    'new' => ['class' => 'bg-blue-100 text-blue-800', 'text' => 'New'],
                                    'under_review' => ['class' => 'bg-yellow-100 text-yellow-800', 'text' => 'Under Review'],
                                    'interview_scheduled' => ['class' => 'bg-green-100 text-green-800', 'text' => 'Interview Scheduled'],
                                    'rejected' => ['class' => 'bg-red-100 text-red-800', 'text' => 'Rejected']
                                ];
                                $status = $statusConfig[$application['status']] ?? $statusConfig['new'];
                                ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?= $status['class'] ?>">
                                    <?= $status['text'] ?>
                                </span>
                                <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2">
                                    <?php if ($application['status'] !== 'rejected'): ?>
                                    <button class="w-full sm:w-auto text-xs sm:text-sm bg-green-100 text-green-800 px-3 py-1 rounded hover:bg-green-200 transition-colors">
                                        Accept
                                    </button>
                                    <button class="w-full sm:w-auto text-xs sm:text-sm bg-red-100 text-red-800 px-3 py-1 rounded hover:bg-red-200 transition-colors">
                                        Reject
                                    </button>
                                    <?php endif; ?>
                                    <button class="w-full sm:w-auto text-xs sm:text-sm bg-gray-100 text-gray-800 px-3 py-1 rounded hover:bg-gray-200 transition-colors">
                                        View Resume
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 sm:mt-4">
                            <p class="text-xs sm:text-sm text-gray-700">
                                "<?= htmlspecialchars($application['cover_letter'] ?? 'No cover letter provided') ?>"
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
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

<?php include __DIR__ . '/../components/dashboard-footer.php'; ?>
