<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Find Your Dream Job - Jobkash' ?></title>
    <meta name="description" content="<?= $description ?? 'Discover thousands of job opportunities from top companies.' ?>">
    
    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $getAssetPath('/assets/css/app.css') ?>">
    
    <!-- Favicon -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
    
    <!-- Session validation script (deferred) -->
    <script>
        // Session validation will be deferred until page load
        window.addEventListener('load', function() {
            setInterval(function() {
                fetch('<?= $getAssetPath('/api/check-session') ?>')
                    .then(response => response.json())
                    .then(data => {
                        if (!data.logged_in) {
                            window.location.href = '<?= $getAssetPath('/auth/login') ?>';
                        }
                    })
                    .catch(error => console.log('Session check failed:', error));
            }, 30000);
        });
    </script>
</head>
<body class="bg-gray-50">
    <?php 
    // Set current page for header highlighting
    $currentPage = 'home';
    include __DIR__ . '/../components/standard-header.php';
    ?>

    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-blue-600 to-purple-600 text-white py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <?php if ($isLoggedIn): ?>
                <div class="mb-6">
                    <h1 class="text-4xl md:text-6xl font-bold mb-4">
                        Welcome back, <?= htmlspecialchars($user['name']) ?>!
                    </h1>
                    <p class="text-xl md:text-2xl text-blue-100">
                        <?= $userRole === 'employer' ? 'Manage your job postings and find great candidates' : 'Continue your job search and find your next opportunity' ?>
                    </p>
                </div>
                
                <!-- Quick Actions for Logged-in Users -->
                <div class="flex flex-col sm:flex-row gap-4 justify-center mb-8">
                    <?php if ($userRole === 'employer'): ?>
                        <a href="<?= $getAssetPath('/employer/dashboard') ?>" class="bg-white text-blue-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors">
                            Dashboard
                        </a>
                        <a href="<?= $getAssetPath('/create-job') ?>" class="bg-blue-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-400 transition-colors">
                            Post New Job
                        </a>
                        <a href="<?= $getAssetPath('/manage-jobs') ?>" class="bg-purple-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-purple-400 transition-colors">
                            Manage Jobs
                        </a>
                    <?php else: ?>
                        <a href="<?= $getAssetPath('/jobseeker/dashboard') ?>" class="bg-white text-blue-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors">
                            Dashboard
                        </a>
                        <a href="<?= $getAssetPath('/jobs') ?>" class="bg-blue-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-400 transition-colors">
                            Browse Jobs
                        </a>
                        <a href="<?= $getAssetPath('/profile') ?>" class="bg-purple-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-purple-400 transition-colors">
                            Update Profile
                        </a>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <h1 class="text-4xl md:text-6xl font-bold mb-6">
                    Find Your Dream Job
                </h1>
                <p class="text-xl md:text-2xl mb-8 text-blue-100">
                    Discover thousands of opportunities from top companies worldwide
                </p>
                <?php endif; ?>
                
                <!-- Enhanced Search Form -->
                <div class="max-w-3xl mx-auto" x-data="homeSearch()">
                    <form method="GET" action="<?= $getAssetPath('/jobs/search') ?>" class="bg-white rounded-lg shadow-lg p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <!-- Keywords Input -->
                            <div class="relative">
                                <label class="block text-sm font-medium text-gray-700 mb-2">What</label>
                                <div class="relative">
                                    <input type="text" 
                                           x-model="filters.keywords"
                                           name="q" 
                                           placeholder="Job title, keywords, or company" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           autocomplete="off"
                                           @input="handleKeywordInput($event)"
                                           @focus="showKeywordSuggestions = true"
                                           @blur="setTimeout(() => showKeywordSuggestions = false, 200)">
                                    
                                    <!-- Keyword Suggestions -->
                                    <div x-show="showKeywordSuggestions && keywordSuggestions.length > 0" 
                                         x-transition
                                         class="absolute z-10 w-full bg-white border border-gray-300 rounded-lg shadow-lg mt-1 max-h-60 overflow-y-auto">
                                        <template x-for="suggestion in keywordSuggestions" :key="suggestion">
                                            <div @click="selectKeyword(suggestion)" 
                                                 class="px-4 py-2 hover:bg-gray-100 cursor-pointer text-sm text-gray-700 border-b border-gray-100 last:border-b-0">
                                                <span x-text="suggestion"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Location Input -->
                            <div class="relative">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Where</label>
                                <div class="relative">
                                    <input type="text" 
                                           x-model="filters.location"
                                           name="location" 
                                           placeholder="City, state, or remote" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           autocomplete="off"
                                           @input="handleLocationInput($event)"
                                           @focus="showLocationSuggestions = true"
                                           @blur="setTimeout(() => showLocationSuggestions = false, 200)">
                                    
                                    <!-- Location Suggestions -->
                                    <div x-show="showLocationSuggestions && locationSuggestions.length > 0" 
                                         x-transition
                                         class="absolute z-10 w-full bg-white border border-gray-300 rounded-lg shadow-lg mt-1 max-h-60 overflow-y-auto">
                                        <template x-for="suggestion in locationSuggestions" :key="suggestion">
                                            <div @click="selectLocation(suggestion)" 
                                                 class="px-4 py-2 hover:bg-gray-100 cursor-pointer text-sm text-gray-700 border-b border-gray-100 last:border-b-0">
                                                <span x-text="suggestion"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Filters -->
                        <div class="flex flex-wrap gap-2 mb-4">
                            <span class="text-sm text-gray-600 mr-2">Quick filters:</span>
                            <button type="button" @click="setQuickFilter('remote')" class="px-3 py-1 text-xs bg-gray-100 text-gray-700 rounded-full hover:bg-gray-200 transition-colors">Remote</button>
                            <button type="button" @click="setQuickFilter('full_time')" class="px-3 py-1 text-xs bg-gray-100 text-gray-700 rounded-full hover:bg-gray-200 transition-colors">Full Time</button>
                            <button type="button" @click="setQuickFilter('part_time')" class="px-3 py-1 text-xs bg-gray-100 text-gray-700 rounded-full hover:bg-gray-200 transition-colors">Part Time</button>
                            <button type="button" @click="setQuickFilter('contract')" class="px-3 py-1 text-xs bg-gray-100 text-gray-700 rounded-full hover:bg-gray-200 transition-colors">Contract</button>
                        </div>
                        
                        <!-- Search Button -->
                        <div class="text-center">
                            <button type="submit" 
                                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-8 rounded-lg transition-colors">
                                Find Jobs
                            </button>
                        </div>
                        
                        <!-- Hidden inputs for filters -->
                        <input type="hidden" name="job_type" :value="filters.jobType">
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Jobs Section -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Featured Jobs</h2>
                <p class="text-lg text-gray-600">Hand-picked opportunities from top companies</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if (empty($featuredJobs)): ?>
                <div class="col-span-full text-center py-12">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No Featured Jobs</h3>
                    <p class="text-gray-500">Featured job postings will appear here.</p>
                </div>
                <?php else: ?>
                    <?php foreach ($featuredJobs as $job): ?>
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
                            <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded">Featured</span>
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
                                <?= htmlspecialchars($job['job_type']) ?>
                            </div>
                        </div>
                        
                        <p class="text-gray-600 text-sm mb-4"><?= htmlspecialchars(substr(strip_tags($job['description']), 0, 100)) ?>...</p>
                        
                        <div class="flex items-center justify-between">
                            <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="text-blue-600 hover:text-blue-800 font-medium">
                                View Details
                            </a>
                            <span class="text-xs text-gray-500"><?= date('M j', strtotime($job['created_at'])) ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-8">
                <a href="<?= $getAssetPath('/jobs') ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium transition-colors">
                    View All Jobs
                </a>
            </div>
        </div>
    </section>

    <!-- Job Categories Section -->
    <section class="py-16 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Browse by Category</h2>
                <p class="text-lg text-gray-600">Find opportunities in your field of expertise</p>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                <?php foreach ($categories as $category): ?>
                <a href="<?= $getAssetPath('/jobs/category/' . $category['slug']) ?>" class="bg-white rounded-lg p-6 text-center hover:shadow-lg transition-shadow">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2"><?= htmlspecialchars($category['name']) ?></h3>
                    <p class="text-sm text-gray-600"><?= $category['job_count'] ?> jobs</p>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Recent Jobs Section -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Recent Jobs</h2>
                <p class="text-lg text-gray-600">Latest opportunities from top companies</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if (empty($recentJobs)): ?>
                <div class="col-span-full text-center py-12">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No Recent Jobs</h3>
                    <p class="text-gray-500">New job postings will appear here.</p>
                </div>
                <?php else: ?>
                    <?php foreach ($recentJobs as $job): ?>
                    <div class="bg-white border border-gray-200 rounded-lg p-6 hover:shadow-lg transition-shadow">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-gray-900"><?= htmlspecialchars($job['title']) ?></h3>
                                    <p class="text-sm text-gray-600"><?= htmlspecialchars($job['company_name']) ?></p>
                                </div>
                            </div>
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
                                <?= htmlspecialchars($job['job_type']) ?>
                            </div>
                        </div>
                        
                        <p class="text-gray-600 text-sm mb-4"><?= htmlspecialchars(substr(strip_tags($job['description']), 0, 100)) ?>...</p>
                        
                        <div class="flex items-center justify-between">
                            <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="text-blue-600 hover:text-blue-800 font-medium">
                                View Details
                            </a>
                            <span class="text-xs text-gray-500"><?= date('M j', strtotime($job['created_at'])) ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-8">
                <a href="<?= $getAssetPath('/jobs') ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium transition-colors">
                    View All Recent Jobs
                </a>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 bg-blue-600">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl font-bold text-white mb-4">Ready to Get Started?</h2>
            <p class="text-xl text-blue-100 mb-8">Join thousands of job seekers and employers on our platform</p>
            
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <?php if ($isLoggedIn): ?>
                    <?php if ($userRole === 'employer'): ?>
                        <a href="<?= $getAssetPath('/create-job') ?>" class="bg-white text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors">
                            Post a New Job
                        </a>
                        <a href="<?= $getAssetPath('/manage-jobs') ?>" class="border-2 border-white text-white px-8 py-3 rounded-lg font-semibold hover:bg-white hover:text-blue-600 transition-colors">
                            Manage Jobs
                        </a>
                    <?php else: ?>
                        <a href="<?= $getAssetPath('/jobs') ?>" class="bg-white text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors">
                            Browse Jobs
                        </a>
                        <a href="<?= $getAssetPath('/profile') ?>" class="border-2 border-white text-white px-8 py-3 rounded-lg font-semibold hover:bg-white hover:text-blue-600 transition-colors">
                            Update Profile
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?= $getAssetPath('/auth/register') ?>" class="bg-white text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors">
                        Find Your Dream Job
                    </a>
                    <a href="<?= $getAssetPath('/employer/dashboard') ?>" class="border-2 border-white text-white px-8 py-3 rounded-lg font-semibold hover:bg-white hover:text-blue-600 transition-colors">
                        Post a Job
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/../components/footer.php'; ?>

    <!-- Home Search JavaScript -->
    <script>
    function homeSearch() {
        return {
            filters: {
                keywords: '',
                location: '',
                jobType: ''
            },
            showKeywordSuggestions: false,
            showLocationSuggestions: false,
            keywordSuggestions: [],
            locationSuggestions: [],
            
            async handleKeywordInput(event) {
                const query = event.target.value.trim();
                if (query.length >= 3) {
                    await this.fetchSuggestions(query, 'keyword');
                    this.showKeywordSuggestions = true;
                } else {
                    this.keywordSuggestions = [];
                    this.showKeywordSuggestions = false;
                }
            },
            
            async handleLocationInput(event) {
                const query = event.target.value.trim();
                if (query.length >= 3) {
                    await this.fetchSuggestions(query, 'location');
                    this.showLocationSuggestions = true;
                } else {
                    this.locationSuggestions = [];
                    this.showLocationSuggestions = false;
                }
            },
            
            async fetchSuggestions(query, type) {
                try {
                    const response = await fetch(`<?= $getAssetPath('/api/search/suggestions') ?>?q=${encodeURIComponent(query)}&type=${type}&limit=8`);
                    const data = await response.json();
                    
                    if (data.suggestions && data.suggestions.length > 0) {
                        if (type === 'keyword') {
                            this.keywordSuggestions = data.suggestions;
                        } else {
                            this.locationSuggestions = data.suggestions;
                        }
                    }
                } catch (error) {
                    console.log('Suggestions error:', error);
                }
            },
            
            selectKeyword(suggestion) {
                this.filters.keywords = suggestion;
                this.showKeywordSuggestions = false;
            },
            
            selectLocation(suggestion) {
                this.filters.location = suggestion;
                this.showLocationSuggestions = false;
            },
            
            setQuickFilter(filter) {
                this.filters.jobType = filter;
                if (filter === 'remote') {
                    this.filters.location = 'Remote';
                }
            }
        }
    }
    </script>
</body>
</html>