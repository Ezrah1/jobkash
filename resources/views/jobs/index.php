<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Find Jobs - Jobkash' ?></title>
    <meta name="description" content="<?= $description ?? 'Find your next career opportunity from thousands of job listings.' ?>">
    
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
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Hero Search Section -->
        <div class="bg-white rounded-lg shadow-sm border p-4 sm:p-6 lg:p-8 mb-6 sm:mb-8">
            <div class="text-center mb-6 sm:mb-8">
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-gray-900 mb-3 sm:mb-4">Find Your Dream Job</h1>
                <p class="text-base sm:text-lg text-gray-600">Discover thousands of opportunities from top companies</p>
            </div>
            
            <!-- Indeed-like Search Form -->
            <form method="GET" action="<?= $getAssetPath('/jobs/search') ?>" class="space-y-4" x-data="jobSearch()">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <!-- Keywords Input -->
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-2">What</label>
                        <div class="relative">
                            <input type="text" 
                                   x-model="filters.keywords"
                                   name="q" 
                                   placeholder="Job title, keywords, or company" 
                                   class="w-full px-3 sm:px-4 py-2.5 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-base"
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
                                         class="px-3 sm:px-4 py-2 hover:bg-gray-100 cursor-pointer text-sm text-gray-700 border-b border-gray-100 last:border-b-0">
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
                                   class="w-full px-3 sm:px-4 py-2.5 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-base"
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
                                         class="px-3 sm:px-4 py-2 hover:bg-gray-100 cursor-pointer text-sm text-gray-700 border-b border-gray-100 last:border-b-0">
                                        <span x-text="suggestion"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Advanced Filters (Collapsible) -->
                <div class="border-t pt-4">
                    <button type="button" 
                            @click="showAdvancedFilters = !showAdvancedFilters"
                            class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center">
                        <span x-text="showAdvancedFilters ? 'Hide' : 'Show'"></span> Advanced Filters
                        <svg class="inline-block w-4 h-4 ml-1 transition-transform duration-200" :class="{'rotate-180': showAdvancedFilters}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    
                    <div x-show="showAdvancedFilters" 
                         x-transition
                         class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                        <!-- Job Type -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Job Type</label>
                            <select x-model="filters.jobType" name="job_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-base">
                                <option value="">All Types</option>
                                <option value="full_time">Full Time</option>
                                <option value="part_time">Part Time</option>
                                <option value="contract">Contract</option>
                                <option value="internship">Internship</option>
                                <option value="freelance">Freelance</option>
                            </select>
                        </div>
                        
                        <!-- Category -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                            <select x-model="filters.category" name="category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-base">
                                <option value="">All Categories</option>
                                <option value="1">Technology</option>
                                <option value="2">Marketing</option>
                                <option value="3">Design</option>
                                <option value="4">Sales</option>
                                <option value="5">Finance</option>
                                <option value="6">Healthcare</option>
                            </select>
                        </div>
                        
                        <!-- Experience Level -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Experience</label>
                            <select x-model="filters.experience" name="experience" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-base">
                                <option value="">All Levels</option>
                                <option value="entry">Entry Level</option>
                                <option value="mid">Mid Level</option>
                                <option value="senior">Senior Level</option>
                                <option value="executive">Executive</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Search Button -->
                <div class="text-center">
                    <button type="submit" 
                            class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 sm:px-8 rounded-lg transition-colors text-sm sm:text-base">
                        Find Jobs
                    </button>
                </div>
            </form>
        </div>
        
        
        <!-- Featured Jobs -->
        <div class="mb-6 sm:mb-8">
            <h2 class="text-xl sm:text-2xl font-bold text-gray-900 mb-4 sm:mb-6">Featured Jobs</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                <?php foreach (array_slice($jobs, 0, 6) as $job): ?>
                <div class="bg-white rounded-lg shadow-sm border p-4 sm:p-6 hover:shadow-lg transition-shadow">
                    <div class="flex items-start justify-between mb-3 sm:mb-4">
                        <div class="flex items-center space-x-2 sm:space-x-3 flex-1 min-w-0">
                            <div class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-base sm:text-lg font-semibold text-gray-900 mb-1">
                                    <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="hover:text-blue-600 line-clamp-2">
                                        <?= htmlspecialchars($job['title']) ?>
                                    </a>
                                </h3>
                                <p class="text-xs sm:text-sm text-gray-600 truncate"><?= htmlspecialchars($job['company_name']) ?></p>
                            </div>
                        </div>
                        <?php if (!empty($job['featured'])): ?>
                        <span class="bg-green-100 text-green-800 text-xs font-medium px-2 py-0.5 rounded flex-shrink-0 ml-2">Featured</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row sm:items-center sm:space-x-4 space-y-2 sm:space-y-0 text-xs sm:text-sm text-gray-600 mb-3 sm:mb-4">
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
                    </div>
                    
                    <p class="text-gray-600 text-xs sm:text-sm mb-3 sm:mb-4 line-clamp-2"><?= htmlspecialchars(substr($job['description'], 0, 120)) ?>...</p>
                    
                    <div class="flex justify-between items-center">
                        <span class="text-xs text-gray-500"><?= date('M j', strtotime($job['created_at'])) ?></span>
                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2">
                            <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="bg-gray-600 hover:bg-gray-700 text-white px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors text-center">
                                View Job
                            </a>
                            <?php if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? 'jobseeker') === 'jobseeker'): ?>
                            <button onclick="easyApply(<?= $job['id'] ?>)" class="bg-green-600 hover:bg-green-700 text-white px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors">
                                Easy Apply
                            </button>
                            <a href="<?= $getAssetPath('/apply-standard/' . $job['id']) ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors text-center">
                                Apply
                            </a>
                            <?php elseif (!isset($_SESSION['user_id'])): ?>
                            <button onclick="showLoginModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors">
                                Apply Now
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- View All Jobs -->
        <div class="text-center">
            <a href="<?= $getAssetPath('/jobs/search') ?>" class="bg-gray-600 hover:bg-gray-700 text-white font-medium py-3 px-8 rounded-lg transition-colors">
                View All Jobs
            </a>
        </div>
    </main>
    
    <?php include __DIR__ . '/../components/footer.php'; ?>
    
    <!-- Search Functionality JavaScript -->
    <script>
    function jobSearch() {
        return {
            filters: {
                keywords: '',
                location: '',
                jobType: '',
                category: '',
                experience: ''
            },
            showAdvancedFilters: false,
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
            }
        }
    }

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

    function showLoginModal() {
        if (confirm('You need to be logged in to apply for jobs. Would you like to sign in or create an account?')) {
            window.location.href = '/auth/login';
        }
    }
    </script>
</body>
</html>
