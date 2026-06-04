<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Search Jobs - Jobkash' ?></title>
    <meta name="description" content="<?= $description ?? 'Search for your next career opportunity.' ?>">
    
    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $getAssetPath('/assets/css/app.css') ?>">
    
    <!-- Favicon -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
    
    <!-- Alpine.js for interactivity -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50">
    <?php 
    // Set current page for header highlighting
    $currentPage = 'jobs';
    include __DIR__ . '/../components/standard-header.php';
    ?>
    
    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8 py-6 sm:py-8">
        <!-- Breadcrumb -->
        <nav class="mb-6 sm:mb-8">
            <ol class="flex items-center space-x-2 text-xs sm:text-sm text-gray-500 overflow-x-auto">
                <li><a href="<?= $getAssetPath('/') ?>" class="hover:text-blue-600 whitespace-nowrap">Home</a></li>
                <li>/</li>
                <li><a href="<?= $getAssetPath('/jobs') ?>" class="hover:text-blue-600 whitespace-nowrap">Jobs</a></li>
                <li>/</li>
                <li class="text-gray-900 whitespace-nowrap">Search</li>
            </ol>
        </nav>
        
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 sm:gap-6 lg:gap-8">
            <!-- Search Filters -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm border p-4 sm:p-6">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-900 mb-3 sm:mb-4">Filter Jobs</h3>
                    
                    <form method="GET" action="<?= $getAssetPath('/jobs/search') ?>" class="space-y-4 sm:space-y-6">
                        <!-- Keywords -->
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Keywords</label>
                            <input type="text" 
                                   id="keyword-input"
                                   name="q" 
                                   value="<?= htmlspecialchars($filters['q']) ?>" 
                                   placeholder="Job title, skills, company" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-base"
                                   autocomplete="off">
                            <!-- Suggestions dropdown -->
                            <div id="keyword-suggestions" class="absolute z-10 w-full bg-white border border-gray-300 rounded-md shadow-lg hidden mt-1 max-h-60 overflow-y-auto">
                                <!-- Suggestions will be populated here -->
                            </div>
                        </div>
                        
                        <!-- Location -->
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                            <input type="text" 
                                   id="location-input"
                                   name="location" 
                                   value="<?= htmlspecialchars($filters['location']) ?>" 
                                   placeholder="City, state, or remote" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-base"
                                   autocomplete="off">
                            <!-- Suggestions dropdown -->
                            <div id="location-suggestions" class="absolute z-10 w-full bg-white border border-gray-300 rounded-md shadow-lg hidden mt-1 max-h-60 overflow-y-auto">
                                <!-- Suggestions will be populated here -->
                            </div>
                        </div>
                        
                        <!-- Job Type -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Job Type</label>
                            <select name="job_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-base">
                                <option value="">All Types</option>
                                <option value="full_time" <?= $filters['job_type'] === 'full_time' ? 'selected' : '' ?>>Full Time</option>
                                <option value="part_time" <?= $filters['job_type'] === 'part_time' ? 'selected' : '' ?>>Part Time</option>
                                <option value="contract" <?= $filters['job_type'] === 'contract' ? 'selected' : '' ?>>Contract</option>
                                <option value="internship" <?= $filters['job_type'] === 'internship' ? 'selected' : '' ?>>Internship</option>
                                <option value="freelance" <?= $filters['job_type'] === 'freelance' ? 'selected' : '' ?>>Freelance</option>
                            </select>
                        </div>
                        
                        <!-- Category -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                            <select name="category" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-base">
                                <option value="">All Categories</option>
                                <option value="1" <?= $filters['category'] === '1' ? 'selected' : '' ?>>Technology</option>
                                <option value="2" <?= $filters['category'] === '2' ? 'selected' : '' ?>>Marketing</option>
                                <option value="3" <?= $filters['category'] === '3' ? 'selected' : '' ?>>Design</option>
                                <option value="4" <?= $filters['category'] === '4' ? 'selected' : '' ?>>Sales</option>
                                <option value="5" <?= $filters['category'] === '5' ? 'selected' : '' ?>>Finance</option>
                                <option value="6" <?= $filters['category'] === '6' ? 'selected' : '' ?>>Healthcare</option>
                            </select>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-3">
                            <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md transition-colors text-sm sm:text-base">
                                Search
                            </button>
                            <a href="<?= $getAssetPath('/jobs/search') ?>" class="flex-1 border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium py-2 px-4 rounded-md transition-colors text-center text-sm sm:text-base">
                                Clear
                            </a>
                        </div>
                    </form>
                </div>

            </div>
            
            <!-- Search Results -->
            <div class="lg:col-span-3">
                <!-- Search Header -->
                <div class="mb-4 sm:mb-6">
                    <h1 class="text-xl sm:text-2xl font-bold text-gray-900 mb-2">Search Results</h1>
                    <p class="text-sm sm:text-base text-gray-600">
                        <?php if (!empty($filters['q']) || !empty($filters['location']) || !empty($filters['job_type']) || !empty($filters['category'])): ?>
                            Found <?= $totalJobs ?> jobs matching your criteria
                            <?php if (isset($totalPages) && $totalPages > 1): ?>
                                (Page <?= $currentPage ?> of <?= $totalPages ?>)
                            <?php endif; ?>
                        <?php else: ?>
                            Showing all <?= $totalJobs ?> jobs
                        <?php endif; ?>
                    </p>
                    
                    <!-- Search Quality Indicator -->
                    <?php if ($totalJobs > 0): ?>
                        <div class="mt-2 text-xs sm:text-sm text-gray-500">
                            <?php if ($totalJobs >= 10): ?>
                                <span class="text-green-600">✓ Great match! Many relevant jobs found.</span>
                            <?php elseif ($totalJobs >= 5): ?>
                                <span class="text-yellow-600">✓ Good match! Several relevant jobs found.</span>
                            <?php else: ?>
                                <span class="text-blue-600">✓ Some matches found. Try adjusting your search criteria.</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Active Filters -->
                <?php if (!empty($filters['q']) || !empty($filters['location']) || !empty($filters['job_type']) || !empty($filters['category'])): ?>
                <div class="mb-6">
                    <div class="flex flex-wrap gap-2">
                        <?php if (!empty($filters['q'])): ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                            Keywords: <?= htmlspecialchars($filters['q']) ?>
                            <a href="<?= $getAssetPath('/jobs/search?' . http_build_query(array_filter($filters, function($k) { return $k !== 'q'; }, ARRAY_FILTER_USE_KEY))) ?>" class="ml-2 text-blue-600 hover:text-blue-800">×</a>
                        </span>
                        <?php endif; ?>
                        
                        <?php if (!empty($filters['location'])): ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                            Location: <?= htmlspecialchars($filters['location']) ?>
                            <a href="<?= $getAssetPath('/jobs/search?' . http_build_query(array_filter($filters, function($k) { return $k !== 'location'; }, ARRAY_FILTER_USE_KEY))) ?>" class="ml-2 text-blue-600 hover:text-blue-800">×</a>
                        </span>
                        <?php endif; ?>
                        
                        <?php if (!empty($filters['job_type'])): ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                            Type: <?= ucfirst(str_replace('_', ' ', $filters['job_type'])) ?>
                            <a href="<?= $getAssetPath('/jobs/search?' . http_build_query(array_filter($filters, function($k) { return $k !== 'job_type'; }, ARRAY_FILTER_USE_KEY))) ?>" class="ml-2 text-blue-600 hover:text-blue-800">×</a>
                        </span>
                        <?php endif; ?>
                        
                        <?php if (!empty($filters['category'])): ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                            Category: <?= $filters['category'] ?>
                            <a href="<?= $getAssetPath('/jobs/search?' . http_build_query(array_filter($filters, function($k) { return $k !== 'category'; }, ARRAY_FILTER_USE_KEY))) ?>" class="ml-2 text-blue-600 hover:text-blue-800">×</a>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Jobs List -->
                <?php if (empty($jobs)): ?>
                <div class="bg-white rounded-lg shadow-sm border p-8 sm:p-12 text-center">
                    <div class="text-gray-400 mb-4">
                        <svg class="w-12 h-12 sm:w-16 sm:h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-base sm:text-lg font-medium text-gray-900 mb-2">No Jobs Found</h3>
                    <p class="text-sm sm:text-base text-gray-500 mb-4">Try adjusting your search criteria or browse all jobs.</p>
                    <a href="<?= $getAssetPath('/jobs') ?>" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors text-sm sm:text-base">
                        Browse All Jobs
                    </a>
                </div>
                <?php else: ?>
                <div class="space-y-3 sm:space-y-4">
                    <?php foreach ($jobs as $job): ?>
                    <div class="bg-white border border-gray-200 rounded-lg p-4 sm:p-6 hover:shadow-lg transition-shadow">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between">
                            <div class="flex-1 mb-3 sm:mb-0">
                                <div class="flex items-start space-x-2 sm:space-x-3 mb-3">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h3 class="text-base sm:text-lg font-semibold text-gray-900 mb-1">
                                            <?php if (isset($job['source']) && $job['source'] === 'whatjobs'): ?>
                                                <a href="<?= htmlspecialchars($job['whatjobs_url']) ?>" 
                                                   target="_blank" 
                                                   rel="noopener noreferrer"
                                                   <?php if (!empty($job['whatjobs_onmousedown'])): ?>
                                                   onmousedown="<?= htmlspecialchars($job['whatjobs_onmousedown']) ?>"
                                                   <?php else: ?>
                                                   onmousedown="pnpClick(this, '<?= htmlspecialchars($job['whatjobs_id']) ?>', '3359')"
                                                   <?php endif; ?>
                                                   class="hover:text-blue-600 line-clamp-2">
                                                    <?= htmlspecialchars($job['title']) ?>
                                                </a>
                                                <span class="ml-2 inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    WhatJobs
                                                </span>
                                            <?php else: ?>
                                                <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="hover:text-blue-600 line-clamp-2">
                                                    <?= htmlspecialchars($job['title']) ?>
                                                </a>
                                            <?php endif; ?>
                                        </h3>
                                        <p class="text-xs sm:text-sm text-gray-600 truncate"><?= htmlspecialchars($job['company_name']) ?></p>
                                    </div>
                                    <?php if (!empty($job['featured'])): ?>
                                    <span class="bg-green-100 text-green-800 text-xs font-medium px-2 py-0.5 rounded flex-shrink-0 ml-2">Featured</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="flex flex-col sm:flex-row sm:items-center sm:space-x-4 space-y-2 sm:space-y-0 text-xs sm:text-sm text-gray-600 mb-3">
                                    <div class="flex items-center">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 mr-1 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                        <span class="truncate"><?= htmlspecialchars($job['location']) ?></span>
                                    </div>
                                    <div class="flex items-center">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 mr-1 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?>
                                    </div>
                                    <div class="flex items-center">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 mr-1 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                        <?= date('M j', strtotime($job['created_at'])) ?>
                                    </div>
                                </div>
                                
                                <p class="text-gray-600 text-xs sm:text-sm line-clamp-2"><?= htmlspecialchars(substr($job['description'], 0, 200)) ?>...</p>
                            </div>
                            <div class="flex-shrink-0 sm:ml-4">
                                <?php if (isset($job['source']) && $job['source'] === 'whatjobs'): ?>
                                    <a href="<?= htmlspecialchars($job['whatjobs_url']) ?>" 
                                       target="_blank" 
                                       rel="noopener noreferrer"
                                       <?php if (!empty($job['whatjobs_onmousedown'])): ?>
                                       onmousedown="<?= htmlspecialchars($job['whatjobs_onmousedown']) ?>"
                                       <?php else: ?>
                                       onmousedown="pnpClick(this, '<?= htmlspecialchars($job['whatjobs_id']) ?>', '3359')"
                                       <?php endif; ?>
                                       class="w-full sm:w-auto bg-green-600 hover:bg-green-700 text-white px-3 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors text-center">
                                        Apply on WhatJobs
                                    </a>
                                <?php else: ?>
                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2">
                            <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="w-full sm:w-auto bg-gray-600 hover:bg-gray-700 text-white px-3 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors text-center">
                                View Job
                            </a>
                            <?php if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? 'jobseeker') === 'jobseeker'): ?>
                            <button onclick="easyApply(<?= $job['id'] ?>)" class="w-full sm:w-auto bg-green-600 hover:bg-green-700 text-white px-3 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors">
                                Easy Apply
                            </button>
                            <a href="<?= $getAssetPath('/apply/' . $job['id']) ?>" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-3 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors text-center">
                                Full Apply
                            </a>
                            <?php elseif (!isset($_SESSION['user_id'])): ?>
                            <a href="<?= $getAssetPath('/auth/login') ?>" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-3 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors text-center">
                                Apply Now
                            </a>
                            <?php endif; ?>
                        </div>
                            <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <?php include __DIR__ . '/../components/footer.php'; ?>
    
    <!-- Auto-suggestions JavaScript -->
    <script>
    class SearchSuggestions {
        constructor() {
            this.keywordInput = document.getElementById('keyword-input');
            this.locationInput = document.getElementById('location-input');
            this.keywordSuggestions = document.getElementById('keyword-suggestions');
            this.locationSuggestions = document.getElementById('location-suggestions');
            
            this.setupEventListeners();
        }
        
        setupEventListeners() {
            // Keyword suggestions
            this.keywordInput.addEventListener('input', (e) => {
                this.handleInput(e, 'keyword');
            });
            
            this.keywordInput.addEventListener('focus', (e) => {
                if (e.target.value.length >= 2) {
                    this.showSuggestions(e.target.value, 'keyword');
                }
            });
            
            this.keywordInput.addEventListener('blur', (e) => {
                // Delay hiding to allow clicking on suggestions
                setTimeout(() => {
                    this.hideSuggestions('keyword');
                }, 200);
            });
            
            // Location suggestions
            this.locationInput.addEventListener('input', (e) => {
                this.handleInput(e, 'location');
            });
            
            this.locationInput.addEventListener('focus', (e) => {
                if (e.target.value.length >= 2) {
                    this.showSuggestions(e.target.value, 'location');
                }
            });
            
            this.locationInput.addEventListener('blur', (e) => {
                setTimeout(() => {
                    this.hideSuggestions('location');
                }, 200);
            });
        }
        
        handleInput(e, type) {
            const query = e.target.value.trim();
            
            if (query.length >= 2) {
                this.showSuggestions(query, type);
            } else {
                this.hideSuggestions(type);
            }
        }
        
        async showSuggestions(query, type) {
            try {
                const response = await fetch(`/api/search/suggestions?q=${encodeURIComponent(query)}&limit=8`);
                const data = await response.json();
                
                if (data.suggestions && data.suggestions.length > 0) {
                    this.renderSuggestions(data.suggestions, type);
                } else {
                    this.hideSuggestions(type);
                }
            } catch (error) {
                console.log('Suggestions error:', error);
                this.hideSuggestions(type);
            }
        }
        
        renderSuggestions(suggestions, type) {
            const container = type === 'keyword' ? this.keywordSuggestions : this.locationSuggestions;
            const input = type === 'keyword' ? this.keywordInput : this.locationInput;
            
            container.innerHTML = '';
            
            suggestions.forEach(suggestion => {
                const item = document.createElement('div');
                item.className = 'px-4 py-2 hover:bg-gray-100 cursor-pointer text-sm text-gray-700 border-b border-gray-100 last:border-b-0';
                item.textContent = suggestion;
                
                item.addEventListener('click', () => {
                    input.value = suggestion;
                    this.hideSuggestions(type);
                    // Trigger search
                    input.form.submit();
                });
                
                container.appendChild(item);
            });
            
            container.classList.remove('hidden');
        }
        
        hideSuggestions(type) {
            const container = type === 'keyword' ? this.keywordSuggestions : this.locationSuggestions;
            container.classList.add('hidden');
        }
    }
    
    // Initialize search suggestions when DOM is loaded
    document.addEventListener('DOMContentLoaded', () => {
        new SearchSuggestions();
    });
    
    // Enhanced search form submission
    document.addEventListener('DOMContentLoaded', () => {
        const searchForm = document.querySelector('form[action*="/jobs/search"]');
        if (searchForm) {
            searchForm.addEventListener('submit', (e) => {
                const keywordInput = document.getElementById('keyword-input');
                const locationInput = document.getElementById('location-input');
                
                // Add loading state
                const submitBtn = searchForm.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Searching...';
                }
                
                // Hide suggestions
                document.getElementById('keyword-suggestions').classList.add('hidden');
                document.getElementById('location-suggestions').classList.add('hidden');
            });
        }
    });

    // Easy Apply functionality
    async function easyApply(jobId) {
        try {
            // Show loading state
            const button = event.target;
            const originalText = button.textContent;
            button.textContent = 'Applying...';
            button.disabled = true;

            // Get user profile data
            const profileResponse = await fetch('/api/user/profile-for-apply');
            const profileData = await profileResponse.json();

            if (!profileData.success) {
                throw new Error(profileData.error || 'Failed to get profile data');
            }

            // Check if user has resume
            if (!profileData.profile.has_resume) {
                if (confirm('You don\'t have a resume uploaded. Would you like to upload one first?')) {
                    window.location.href = '/profile/edit';
                    return;
                }
            }

            // Show cover letter template selection modal
            const templateResponse = await fetch('/api/cover-letter-templates');
            const templateData = await templateResponse.json();
            
            if (!templateData.success) {
                throw new Error('Failed to get cover letter templates');
            }

            // Show easy apply modal
            showEasyApplyModal(jobId, profileData.profile, templateData.templates);

        } catch (error) {
            console.error('Easy apply error:', error);
            showNotification(error.message || 'Failed to start easy apply', 'error');
            
            // Reset button
            const button = event.target;
            button.textContent = originalText;
            button.disabled = false;
        }
    }

    function showEasyApplyModal(jobId, profile, templates) {
        // Create modal HTML
        const modalHtml = `
            <div id="easyApplyModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
                <div class="relative top-4 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white">
                    <div class="mt-3">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-medium text-gray-900">Easy Apply</h3>
                            <button onclick="closeEasyApplyModal()" class="text-gray-400 hover:text-gray-600">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                        
                        <div class="space-y-4">
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <h4 class="text-sm font-medium text-blue-900 mb-2">Using Your Profile Data:</h4>
                                <div class="text-sm text-blue-800">
                                    <p><strong>Name:</strong> ${profile.first_name} ${profile.last_name}</p>
                                    <p><strong>Email:</strong> ${profile.email}</p>
                                    <p><strong>Phone:</strong> ${profile.phone || 'Not provided'}</p>
                                    <p><strong>Resume:</strong> ${profile.has_resume ? '✓ Uploaded' : '✗ Not uploaded'}</p>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Cover Letter Template (Optional)</label>
                                <select id="coverLetterTemplate" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">No cover letter</option>
                                    ${templates.map(template => `<option value="${template.id}">${template.name}</option>`).join('')}
                                </select>
                            </div>
                            
                            <div id="customMessageSection" class="hidden">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Custom Message</label>
                                <textarea id="customMessage" rows="3" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500" placeholder="Add a personal message..."></textarea>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-3 mt-6">
                            <button onclick="closeEasyApplyModal()" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                                Cancel
                            </button>
                            <button onclick="submitEasyApply(${jobId})" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                                Apply Now
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Add modal to page
        document.body.insertAdjacentHTML('beforeend', modalHtml);

        // Show custom message section when template is selected
        document.getElementById('coverLetterTemplate').addEventListener('change', function() {
            const customSection = document.getElementById('customMessageSection');
            if (this.value) {
                customSection.classList.remove('hidden');
            } else {
                customSection.classList.add('hidden');
            }
        });
    }

    function closeEasyApplyModal() {
        const modal = document.getElementById('easyApplyModal');
        if (modal) {
            modal.remove();
        }
    }

    async function submitEasyApply(jobId) {
        try {
            const templateId = document.getElementById('coverLetterTemplate').value;
            const customMessage = document.getElementById('customMessage').value;

            const response = await fetch('/api/applications/easy-apply', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    job_id: jobId,
                    cover_letter_template_id: templateId || null,
                    custom_message: customMessage || null
                })
            });

            const data = await response.json();

            if (data.success) {
                showNotification('Application submitted successfully!', 'success');
                closeEasyApplyModal();
                
                // Update button state
                const button = document.querySelector(`button[onclick="easyApply(${jobId})"]`);
                if (button) {
                    button.textContent = 'Applied';
                    button.classList.remove('bg-green-600', 'hover:bg-green-700');
                    button.classList.add('bg-gray-400', 'cursor-not-allowed');
                    button.disabled = true;
                }
            } else {
                throw new Error(data.error || 'Failed to submit application');
            }

        } catch (error) {
            console.error('Submit easy apply error:', error);
            showNotification(error.message || 'Failed to submit application', 'error');
        }
    }

    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500';
        
        notification.className = `fixed top-4 right-4 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg z-50`;
        notification.textContent = message;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
    </script>
</body>
</html>
