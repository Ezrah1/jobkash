<?php
// The /Jobkash prefix is only for local XAMPP dev; production uses the root.
$jkApiBase = (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false) ? '/Jobkash' : '';
?>
<!-- Job Recommendations Component -->
<div class="job-recommendations" x-data="jobRecommendations()" x-init="loadRecommendations()">
    <!-- Filter Bar -->
    <div class="bg-white rounded-lg shadow-sm border p-4 mb-6">
        <div class="flex flex-wrap gap-4 items-center">
            <!-- Quick Filters -->
            <div class="flex flex-wrap gap-2">
                <button @click="toggleFilter('remote_only')" 
                        :class="filters.remote_only ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700'"
                        class="px-3 py-1 rounded-full text-sm font-medium transition-colors">
                    Remote Only
                </button>
                <button @click="toggleFilter('full_time')" 
                        :class="filters.job_type && filters.job_type.includes('full_time') ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700'"
                        class="px-3 py-1 rounded-full text-sm font-medium transition-colors">
                    Full Time
                </button>
                <button @click="toggleFilter('part_time')" 
                        :class="filters.job_type && filters.job_type.includes('part_time') ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700'"
                        class="px-3 py-1 rounded-full text-sm font-medium transition-colors">
                    Part Time
                </button>
                <button @click="toggleFilter('contract')" 
                        :class="filters.job_type && filters.job_type.includes('contract') ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700'"
                        class="px-3 py-1 rounded-full text-sm font-medium transition-colors">
                    Contract
                </button>
            </div>

            <!-- Advanced Filters Button -->
            <button @click="showAdvancedFilters = !showAdvancedFilters" 
                    class="ml-auto px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                <svg class="h-4 w-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.207A1 1 0 013 6.5V4z"></path>
                </svg>
                Advanced Filters
            </button>
        </div>

        <!-- Advanced Filters Panel -->
        <div x-show="showAdvancedFilters" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 transform scale-95"
             x-transition:enter-end="opacity-100 transform scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 transform scale-100"
             x-transition:leave-end="opacity-0 transform scale-95"
             class="mt-4 p-4 bg-gray-50 rounded-lg">
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Location -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location</label>
                    <input type="text" 
                           x-model="filters.location"
                           placeholder="City, State"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500">
                </div>

                <!-- Salary Range -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Min Salary</label>
                    <input type="number" 
                           x-model="filters.salary_min"
                           placeholder="e.g., 50000"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500">
                </div>

                <!-- Experience Level -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Experience</label>
                    <select x-model="filters.experience_level" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Any Level</option>
                        <option value="entry">Entry Level</option>
                        <option value="mid">Mid Level</option>
                        <option value="senior">Senior Level</option>
                        <option value="executive">Executive</option>
                    </select>
                </div>

                <!-- Company Size -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Company Size</label>
                    <select x-model="filters.company_size" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Any Size</option>
                        <option value="startup">Startup</option>
                        <option value="small">Small (1-50)</option>
                        <option value="medium">Medium (51-200)</option>
                        <option value="large">Large (201-1000)</option>
                        <option value="enterprise">Enterprise (1000+)</option>
                    </select>
                </div>
            </div>

            <div class="mt-4 flex justify-end space-x-2">
                <button @click="clearFilters()" 
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                    Clear All
                </button>
                <button @click="applyFilters()" 
                        class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md hover:bg-blue-700">
                    Apply Filters
                </button>
            </div>
        </div>
    </div>

    <!-- Loading State -->
    <div x-show="loading" class="text-center py-8">
        <div class="inline-flex items-center">
            <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            Loading recommendations...
        </div>
    </div>

    <!-- Recommendations Grid -->
    <div x-show="!loading" class="space-y-4">
        <div x-show="recommendations.length === 0" class="text-center py-12 text-gray-500">
            <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
            </svg>
            <h3 class="text-lg font-medium text-gray-900 mb-2">No jobs found</h3>
            <p class="text-gray-500">Try adjusting your filters or search criteria</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <template x-for="job in recommendations" :key="job.id">
                <div class="bg-white rounded-lg shadow-sm border hover:shadow-md transition-shadow">
                    <!-- Job Header -->
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-900 mb-1" x-text="job.title"></h3>
                                <p class="text-gray-600 mb-2" x-text="job.company_name"></p>
                                <div class="flex items-center text-sm text-gray-500 space-x-4">
                                    <span x-text="job.location"></span>
                                    <span x-text="job.job_type"></span>
                                    <span x-show="job.remote_allowed" class="text-green-600">Remote</span>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <button @click="saveJob(job.id)" 
                                        class="p-2 text-gray-400 hover:text-red-600 transition-colors">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Job Description Preview -->
                        <p class="text-gray-700 text-sm mb-4 line-clamp-3" x-text="job.description"></p>

                        <!-- Skills Tags -->
                        <div x-show="job.required_skills" class="mb-4">
                            <div class="flex flex-wrap gap-1">
                                <template x-for="skill in JSON.parse(job.required_skills || '[]')" :key="skill">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full" x-text="skill"></span>
                                </template>
                            </div>
                        </div>

                        <!-- Salary Range -->
                        <div x-show="job.salary_min || job.salary_max" class="mb-4">
                            <span class="text-sm font-medium text-gray-900">
                                $<span x-text="job.salary_min || '0'"></span> - $<span x-text="job.salary_max || '0'"></span>
                            </span>
                        </div>

                        <!-- Recommendation Score -->
                        <div x-show="job.recommendation_score" class="mb-4">
                            <div class="flex items-center">
                                <span class="text-sm text-gray-600 mr-2">Match:</span>
                                <div class="flex-1 bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-600 h-2 rounded-full" 
                                         :style="`width: ${Math.min((job.recommendation_score / 50) * 100, 100)}%`"></div>
                                </div>
                                <span class="text-sm text-gray-600 ml-2" x-text="Math.round(job.recommendation_score)"></span>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex space-x-2">
                            <a :href="`/jobs/${job.id}`" 
                               @click="trackEngagement(job.id, 'view')"
                               class="flex-1 bg-blue-600 text-white text-center py-2 px-4 rounded-md hover:bg-blue-700 transition-colors">
                                View Job
                            </a>
                            <button @click="applyJob(job.id)" 
                                    class="flex-1 bg-green-600 text-white py-2 px-4 rounded-md hover:bg-green-700 transition-colors">
                                Apply
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- Load More Button -->
        <div x-show="hasMore" class="text-center mt-8">
            <button @click="loadMore()" 
                    :disabled="loading"
                    class="px-6 py-3 bg-white border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 disabled:opacity-50">
                Load More Jobs
            </button>
        </div>
    </div>
</div>

<script>
function jobRecommendations() {
    return {
        loading: false,
        recommendations: [],
        filters: {
            remote_only: false,
            job_type: [],
            location: '',
            salary_min: '',
            experience_level: '',
            company_size: ''
        },
        showAdvancedFilters: false,
        hasMore: true,
        currentPage: 1,
        limit: 12,

        async loadRecommendations() {
            this.loading = true;
            console.log('Loading recommendations...');
            console.log('Component initialized:', this);
            try {
                const params = new URLSearchParams({
                    filters: JSON.stringify(this.filters),
                    limit: this.limit,
                    offset: (this.currentPage - 1) * this.limit
                });

                const url = `<?= $jkApiBase ?>/api/job-recommendations/homepage?${params}`;
                console.log('Fetching from URL:', url);
                
                const response = await fetch(url);
                console.log('Response status:', response.status);
                
                const data = await response.json();
                console.log('Response data:', data);

                if (data.success) {
                    if (this.currentPage === 1) {
                        this.recommendations = data.recommendations || [];
                    } else {
                        this.recommendations = [...this.recommendations, ...(data.recommendations || [])];
                    }
                    this.hasMore = data.recommendations && data.recommendations.length === this.limit;
                    
                    // Log recommendation type for debugging
                    if (data.fallback) {
                        console.log('Using fallback recommendations');
                    } else if (data.default) {
                        console.log('Using default user-based recommendations');
                    } else {
                        console.log('Using personalized recommendations');
                    }
                } else {
                    console.error('Failed to load recommendations:', data.message);
                    // Show user-friendly message
                    this.recommendations = [];
                }
            } catch (error) {
                console.error('Error loading recommendations:', error);
            } finally {
                this.loading = false;
            }
        },

        toggleFilter(filterType) {
            if (filterType === 'remote_only') {
                this.filters.remote_only = !this.filters.remote_only;
            } else if (['full_time', 'part_time', 'contract'].includes(filterType)) {
                if (!this.filters.job_type) {
                    this.filters.job_type = [];
                }
                const index = this.filters.job_type.indexOf(filterType);
                if (index > -1) {
                    this.filters.job_type.splice(index, 1);
                } else {
                    this.filters.job_type.push(filterType);
                }
            }
            this.applyFilters();
        },

        applyFilters() {
            this.currentPage = 1;
            this.loadRecommendations();
        },

        clearFilters() {
            this.filters = {
                remote_only: false,
                job_type: [],
                location: '',
                salary_min: '',
                experience_level: '',
                company_size: ''
            };
            this.applyFilters();
        },

        loadMore() {
            this.currentPage++;
            this.loadRecommendations();
        },

        async trackEngagement(jobId, action) {
            try {
                await fetch('<?= $jkApiBase ?>/api/job-recommendations/track-engagement', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `job_id=${jobId}&action=${action}`
                });
            } catch (error) {
                console.error('Error tracking engagement:', error);
            }
        },

        async saveJob(jobId) {
            try {
                await this.trackEngagement(jobId, 'save');
                // Update UI to show saved state
                console.log('Job saved');
            } catch (error) {
                console.error('Error saving job:', error);
            }
        },

        async applyJob(jobId) {
            try {
                await this.trackEngagement(jobId, 'apply');
                // Redirect to application page
                window.location.href = `/apply/${jobId}`;
            } catch (error) {
                console.error('Error applying to job:', error);
            }
        },

        refreshRecommendations() {
            console.log('Refreshing recommendations...');
            this.currentPage = 1;
            this.loadRecommendations();
        }
    }
}
</script>
