<?php 
// Set current page for header highlighting
$currentPage = 'jobs';
include __DIR__ . '/../components/standard-header.php'; 
?>
    
    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Breadcrumb -->
        <nav class="mb-8">
            <ol class="flex items-center space-x-2 text-sm text-gray-500">
                <li><a href="<?= $getAssetPath('/') ?>" class="hover:text-blue-600">Home</a></li>
                <li>/</li>
                <li><a href="<?= $getAssetPath('/jobs') ?>" class="hover:text-blue-600">Jobs</a></li>
                <li>/</li>
                <li><a href="<?= $getAssetPath('/jobs/category/' . $category['slug']) ?>" class="hover:text-blue-600"><?= htmlspecialchars($category['name']) ?></a></li>
            </ol>
        </nav>
        
        <!-- Category Header -->
        <div class="mb-8">
            <div class="flex items-center space-x-4 mb-4">
                <div class="w-16 h-16 bg-blue-100 rounded-lg flex items-center justify-center">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900"><?= htmlspecialchars($category['name']) ?> Jobs</h1>
                    <p class="text-lg text-gray-600"><?= $category['job_count'] ?? count($jobs) ?> open positions</p>
                </div>
            </div>
            
            <?php if (!empty($category['description'])): ?>
            <div class="prose prose-lg max-w-none text-gray-700">
                <p><?= htmlspecialchars($category['description']) ?></p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Jobs List -->
        <?php if (empty($jobs)): ?>
        <div class="bg-white rounded-lg shadow-sm border p-12 text-center">
            <div class="text-gray-400 mb-4">
                <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H8a2 2 0 01-2-2V8a2 2 0 012-2z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-medium text-gray-900 mb-2">No Jobs Found</h3>
            <p class="text-gray-500 mb-4">There are no jobs available in this category at the moment.</p>
            <a href="<?= $getAssetPath('/jobs') ?>" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors">
                Browse All Jobs
            </a>
        </div>
        <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($jobs as $job): ?>
            <div class="bg-white border border-gray-200 rounded-lg p-6 hover:shadow-lg transition-shadow">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-center space-x-3 mb-3">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-1">
                                    <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="hover:text-blue-600">
                                        <?= htmlspecialchars($job['title']) ?>
                                    </a>
                                </h3>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($job['company_name']) ?></p>
                            </div>
                            <?php if (!empty($job['featured'])): ?>
                            <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded">Featured</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="flex items-center space-x-4 text-sm text-gray-600 mb-3">
                            <div class="flex items-center">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <?= htmlspecialchars($job['location']) ?>
                            </div>
                            <div class="flex items-center">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?>
                            </div>
                            <div class="flex items-center">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <?= date('M j', strtotime($job['created_at'])) ?>
                            </div>
                        </div>
                        
                        <p class="text-gray-600 text-sm"><?= htmlspecialchars(substr($job['description'], 0, 200)) ?>...</p>
                    </div>
                    <div class="ml-4">
                        <div class="flex flex-col space-y-2">
                            <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors text-center">
                                View Job
                            </a>
                            <?php if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? 'jobseeker') === 'jobseeker'): ?>
                            <a href="<?= $getAssetPath('/apply/' . $job['id']) ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors text-center">
                                Apply Now
                            </a>
                            <?php elseif (!isset($_SESSION['user_id'])): ?>
                            <a href="<?= $getAssetPath('/auth/login') ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors text-center">
                                Apply Now
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Back to All Jobs -->
        <div class="mt-8 text-center">
            <a href="<?= $getAssetPath('/jobs') ?>" class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-3 rounded-lg font-medium transition-colors">
                ← Back to All Jobs
            </a>
        </div>
    </main>
    
    <?php include __DIR__ . '/../components/footer.php'; ?>
</body>
</html>
