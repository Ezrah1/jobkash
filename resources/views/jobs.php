<?php include __DIR__ . '/components/public-header.php'; ?>
    
    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-4">Browse All Jobs</h1>
            <p class="text-lg text-gray-600">Find your next career opportunity</p>
        </div>
        
        <!-- Results Info -->
        <div class="mb-6">
            <p class="text-gray-600">
                Showing <?= count($jobs) ?> of <?= $totalJobs ?> jobs
                <?php if ($currentPage > 1): ?>
                (Page <?= $currentPage ?> of <?= $totalPages ?>)
                <?php endif; ?>
            </p>
        </div>
        
        <!-- Jobs Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (isset($jobs) && is_array($jobs)): foreach ($jobs as $job): ?>
            <div class="bg-white border border-gray-200 rounded-lg p-6 hover:shadow-lg transition-shadow">
                <div class="flex items-start justify-between mb-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-900"><?= htmlspecialchars($job['title']) ?></h3>
                            <p class="text-sm text-gray-600"><?= htmlspecialchars($job['company_name']) ?></p>
                        </div>
                    </div>
                    <?php if ($job['featured']): ?>
                    <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded">Featured</span>
                    <?php endif; ?>
                </div>
                
                <div class="space-y-2 mb-4">
                    <div class="flex items-center text-sm text-gray-600">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <?= htmlspecialchars($job['location']) ?>
                    </div>
                    <div class="flex items-center text-sm text-gray-600">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?>
                    </div>
                </div>
                
                <p class="text-gray-600 text-sm mb-4"><?= htmlspecialchars(substr($job['description'], 0, 120)) ?>...</p>
                
                <div class="flex items-center justify-between">
                    <a href="/jobs/<?= $job['id'] ?>" class="text-blue-600 hover:text-blue-800 font-medium">
                        View Details
                    </a>
                    <span class="text-xs text-gray-500"><?= date('M j', strtotime($job['created_at'])) ?></span>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
        
        <!-- Pagination removed for now -->
    </main>

<?php include __DIR__ . '/components/footer.php'; ?>
