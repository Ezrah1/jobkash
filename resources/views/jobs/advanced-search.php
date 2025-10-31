<?php
// Set variables for the header component
$dashboardData = [
    'user_name' => $userName ?? 'User',
    'company_name' => $companyName ?? 'Jobkash'
];
include __DIR__ . '/../components/standard-header.php'; 
?>

<div class="min-h-screen bg-gray-50">
    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-6 sm:mb-8">
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900">Advanced Job Search</h1>
            <p class="mt-2 text-sm sm:text-base text-gray-600">Find your perfect job with advanced filters and AI-powered matching</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 sm:gap-6">
            <!-- Search Filters Sidebar -->
            <div class="lg:col-span-1">
                <div class="bg-white shadow-sm sm:shadow rounded-lg sticky top-4">
                    <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                        <h3 class="text-base sm:text-lg font-medium text-gray-900 mb-4 sm:mb-6">Search Filters</h3>
                        
                        <form id="advanced-search-form" class="space-y-4 sm:space-y-6">
                            <!-- Keywords -->
                            <div>
                                <label for="keywords" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Keywords</label>
                                <input type="text" 
                                       id="keywords" 
                                       name="keywords" 
                                       placeholder="e.g., software engineer, developer"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                            </div>

                            <!-- Location -->
                            <div>
                                <label for="location" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Location</label>
                                <input type="text" 
                                       id="location" 
                                       name="location" 
                                       placeholder="e.g., New York, Remote"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                            </div>

                            <!-- Job Type -->
                            <div>
                                <label for="job_type" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Job Type</label>
                                <select id="job_type" 
                                        name="job_type" 
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                                    <option value="">Any Type</option>
                                    <option value="full_time">Full Time</option>
                                    <option value="part_time">Part Time</option>
                                    <option value="contract">Contract</option>
                                    <option value="internship">Internship</option>
                                    <option value="freelance">Freelance</option>
                                </select>
                            </div>

                            <!-- Category -->
                            <div>
                                <label for="category" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Category</label>
                                <select id="category" 
                                        name="category" 
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                                    <option value="">Any Category</option>
                                    <option value="technology">Technology</option>
                                    <option value="marketing">Marketing</option>
                                    <option value="design">Design</option>
                                    <option value="sales">Sales</option>
                                    <option value="finance">Finance</option>
                                    <option value="healthcare">Healthcare</option>
                                    <option value="education">Education</option>
                                    <option value="customer_service">Customer Service</option>
                                    <option value="human_resources">Human Resources</option>
                                    <option value="operations">Operations</option>
                                </select>
                            </div>

                            <!-- Salary Range -->
                            <div>
                                <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Salary Range</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="number" 
                                           id="salary_min" 
                                           name="salary_min" 
                                           placeholder="Min"
                                           class="px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                                    <input type="number" 
                                           id="salary_max" 
                                           name="salary_max" 
                                           placeholder="Max"
                                           class="px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                                </div>
                            </div>

                            <!-- Experience Level -->
                            <div>
                                <label for="experience_level" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Experience Level</label>
                                <select id="experience_level" 
                                        name="experience_level" 
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                                    <option value="">Any Level</option>
                                    <option value="entry">Entry Level</option>
                                    <option value="mid">Mid Level</option>
                                    <option value="senior">Senior Level</option>
                                    <option value="executive">Executive</option>
                                </select>
                            </div>

                            <!-- Education Level -->
                            <div>
                                <label for="education_level" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Education Level</label>
                                <select id="education_level" 
                                        name="education_level" 
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                                    <option value="">Any Level</option>
                                    <option value="high_school">High School</option>
                                    <option value="associate">Associate Degree</option>
                                    <option value="bachelor">Bachelor's Degree</option>
                                    <option value="master">Master's Degree</option>
                                    <option value="doctorate">Doctorate</option>
                                </select>
                            </div>

                            <!-- Company Size -->
                            <div>
                                <label for="company_size" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Company Size</label>
                                <select id="company_size" 
                                        name="company_size" 
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                                    <option value="">Any Size</option>
                                    <option value="startup">Startup (1-10)</option>
                                    <option value="small">Small (11-50)</option>
                                    <option value="medium">Medium (51-200)</option>
                                    <option value="large">Large (201-1000)</option>
                                    <option value="enterprise">Enterprise (1000+)</option>
                                </select>
                            </div>

                            <!-- Additional Options -->
                            <div class="space-y-3">
                                <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Additional Options</label>
                                
                                <div class="flex items-center">
                                    <input type="checkbox" 
                                           id="remote_only" 
                                           name="remote_only" 
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="remote_only" class="ml-2 block text-xs sm:text-sm text-gray-700">
                                        Remote Only
                                    </label>
                                </div>
                                
                                <div class="flex items-center">
                                    <input type="checkbox" 
                                           id="featured_only" 
                                           name="featured_only" 
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="featured_only" class="ml-2 block text-xs sm:text-sm text-gray-700">
                                        Featured Jobs
                                    </label>
                                </div>
                                
                                <div class="flex items-center">
                                    <input type="checkbox" 
                                           id="urgent_only" 
                                           name="urgent_only" 
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="urgent_only" class="ml-2 block text-xs sm:text-sm text-gray-700">
                                        Urgent Jobs
                                    </label>
                                </div>
                            </div>

                            <!-- Date Posted -->
                            <div>
                                <label for="date_posted" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Date Posted</label>
                                <select id="date_posted" 
                                        name="date_posted" 
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                                    <option value="">Any Time</option>
                                    <option value="today">Today</option>
                                    <option value="yesterday">Yesterday</option>
                                    <option value="week">Past Week</option>
                                    <option value="month">Past Month</option>
                                    <option value="3months">Past 3 Months</option>
                                    <option value="6months">Past 6 Months</option>
                                    <option value="year">Past Year</option>
                                </select>
                            </div>

                            <!-- Sort By -->
                            <div>
                                <label for="sort_by" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Sort By</label>
                                <select id="sort_by" 
                                        name="sort_by" 
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm sm:text-sm">
                                    <option value="relevance">Relevance</option>
                                    <option value="created_at">Date Posted</option>
                                    <option value="salary_min">Salary (Low to High)</option>
                                    <option value="salary_max">Salary (High to Low)</option>
                                    <option value="title">Job Title (A-Z)</option>
                                    <option value="company_name">Company Name</option>
                                </select>
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex flex-col space-y-2 pt-4">
                                <button type="submit" 
                                        class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-sm transition-colors">
                                    Search Jobs
                                </button>
                                
                                <button type="button" 
                                        onclick="clearFilters()" 
                                        class="w-full bg-gray-300 text-gray-700 py-2 px-4 rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 text-sm sm:text-sm transition-colors">
                                    Clear Filters
                                </button>
                                
                                <button type="button" 
                                        onclick="saveSearch()" 
                                        class="w-full bg-green-600 text-white py-2 px-4 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 text-sm sm:text-sm transition-colors">
                                    Save Search
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Search Results -->
            <div class="lg:col-span-3">
                <!-- Search Results Header -->
                <div class="bg-white shadow-sm sm:shadow rounded-lg mb-4 sm:mb-6">
                    <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
                            <div>
                                <h2 class="text-base sm:text-lg font-medium text-gray-900" id="results-title">Search Results</h2>
                                <p class="text-xs sm:text-sm text-gray-600" id="results-count">Enter your search criteria to find jobs</p>
                            </div>
                            
                            <div class="flex items-center space-x-2">
                                <span class="text-xs sm:text-sm text-gray-600">Show:</span>
                                <select id="results-per-page" 
                                        class="px-2 py-1 border border-gray-300 rounded text-xs sm:text-sm">
                                    <option value="10">10</option>
                                    <option value="20" selected>20</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Loading State -->
                <div id="loading-state" class="hidden">
                    <div class="bg-white shadow-sm sm:shadow rounded-lg">
                        <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6 text-center">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto mb-4"></div>
                            <p class="text-sm text-gray-600">Searching for jobs...</p>
                        </div>
                    </div>
                </div>

                <!-- Search Results -->
                <div id="search-results" class="space-y-4 sm:space-y-6">
                    <!-- Results will be populated here -->
                </div>

                <!-- Pagination -->
                <div id="pagination" class="hidden mt-6 sm:mt-8">
                    <nav class="flex items-center justify-between">
                        <div class="flex-1 flex justify-between sm:hidden">
                            <button class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                Previous
                            </button>
                            <button class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                Next
                            </button>
                        </div>
                        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm text-gray-700">
                                    Showing <span class="font-medium">1</span> to <span class="font-medium">20</span> of <span class="font-medium">100</span> results
                                </p>
                            </div>
                            <div>
                                <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                                    <button class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        Previous
                                    </button>
                                    <button class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                                        1
                                    </button>
                                    <button class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                                        2
                                    </button>
                                    <button class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        Next
                                    </button>
                                </nav>
                            </div>
                        </div>
                    </nav>
                </div>

                <!-- Empty State -->
                <div id="empty-state" class="hidden">
                    <div class="bg-white shadow-sm sm:shadow rounded-lg">
                        <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6 text-center">
                            <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            <h3 class="text-base sm:text-lg font-medium text-gray-900 mb-2">No jobs found</h3>
                            <p class="text-xs sm:text-sm text-gray-600 mb-4">Try adjusting your search criteria or filters</p>
                            <button onclick="clearFilters()" 
                                    class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 text-sm sm:text-sm transition-colors">
                                Clear Filters
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentSearchCriteria = {};
let currentPage = 1;
let totalResults = 0;

// Handle form submission
document.getElementById('advanced-search-form').addEventListener('submit', function(e) {
    e.preventDefault();
    performSearch();
});

// Perform search
async function performSearch() {
    const formData = new FormData(document.getElementById('advanced-search-form'));
    const criteria = Object.fromEntries(formData.entries());
    
    // Convert checkboxes to boolean values
    criteria.remote_only = formData.has('remote_only');
    criteria.featured_only = formData.has('featured_only');
    criteria.urgent_only = formData.has('urgent_only');
    
    // Add pagination
    criteria.page = currentPage;
    criteria.limit = document.getElementById('results-per-page').value;
    
    currentSearchCriteria = criteria;
    
    // Show loading state
    showLoadingState();
    
    try {
        const response = await fetch('/api/search/advanced', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify(criteria)
        });
        
        const data = await response.json();
        
        if (data.success) {
            displaySearchResults(data.results, data.total);
            updateResultsHeader(data.total, criteria);
        } else {
            showEmptyState();
        }
    } catch (error) {
        console.error('Search error:', error);
        showEmptyState();
    }
}

// Display search results
function displaySearchResults(results, total) {
    const resultsContainer = document.getElementById('search-results');
    const emptyState = document.getElementById('empty-state');
    const pagination = document.getElementById('pagination');
    
    if (results.length === 0) {
        resultsContainer.innerHTML = '';
        emptyState.classList.remove('hidden');
        pagination.classList.add('hidden');
        return;
    }
    
    emptyState.classList.add('hidden');
    
    const resultsHtml = results.map(job => `
        <div class="bg-white shadow-sm sm:shadow rounded-lg p-4 sm:p-6 hover:shadow-md transition-shadow">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between space-y-3 sm:space-y-0">
                <div class="flex-1 min-w-0">
                    <div class="flex items-start space-x-3 sm:space-x-4">
                        <div class="flex-shrink-0">
                            <div class="h-10 w-10 sm:h-12 sm:w-12 bg-gray-200 rounded-lg flex items-center justify-center">
                                ${job.company.logo ? 
                                    `<img src="${job.company.logo}" alt="${job.company.name}" class="h-8 w-8 sm:h-10 sm:w-10 rounded-lg object-cover">` :
                                    `<span class="text-sm sm:text-base font-medium text-gray-600">${job.company.name.charAt(0)}</span>`
                                }
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-base sm:text-lg font-medium text-gray-900 truncate">
                                <a href="${job.url}" class="hover:text-blue-600 transition-colors">${job.title}</a>
                            </h3>
                            <p class="text-xs sm:text-sm text-gray-600 truncate">${job.company.name}</p>
                            <div class="mt-2 flex flex-col sm:flex-row sm:items-center sm:space-x-4 space-y-1 sm:space-y-0">
                                <div class="flex items-center text-xs sm:text-sm text-gray-500">
                                    <svg class="h-3 w-3 sm:h-4 sm:w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    ${job.location}
                                </div>
                                <div class="flex items-center text-xs sm:text-sm text-gray-500">
                                    <svg class="h-3 w-3 sm:h-4 sm:w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    ${job.job_type.replace('_', ' ')}
                                </div>
                                ${job.salary_range ? `
                                    <div class="flex items-center text-xs sm:text-sm text-gray-500">
                                        <svg class="h-3 w-3 sm:h-4 sm:w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                        </svg>
                                        ${job.salary_range}
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3 sm:mt-4">
                        <p class="text-xs sm:text-sm text-gray-700 line-clamp-2">${job.description}</p>
                    </div>
                    
                    <div class="mt-3 sm:mt-4 flex flex-wrap items-center space-x-2 sm:space-x-4">
                        ${job.featured ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Featured</span>' : ''}
                        ${job.urgent ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Urgent</span>' : ''}
                        ${job.remote_allowed ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Remote</span>' : ''}
                        ${job.match_score ? `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">${Math.round(job.match_score)}% Match</span>` : ''}
                    </div>
                </div>
                
                <div class="flex flex-col sm:flex-row sm:items-center space-y-2 sm:space-y-0 sm:space-x-2">
                    <span class="text-xs sm:text-sm text-gray-500">${formatDate(job.created_at)}</span>
                    <a href="${job.url}" 
                       class="inline-flex items-center px-3 py-2 border border-transparent text-xs sm:text-sm font-medium rounded-md text-blue-600 bg-blue-100 hover:bg-blue-200 transition-colors">
                        View Job
                    </a>
                </div>
            </div>
        </div>
    `).join('');
    
    resultsContainer.innerHTML = resultsHtml;
    
    // Show pagination if needed
    if (total > results.length) {
        pagination.classList.remove('hidden');
        updatePagination(total);
    } else {
        pagination.classList.add('hidden');
    }
}

// Update results header
function updateResultsHeader(total, criteria) {
    const title = document.getElementById('results-title');
    const count = document.getElementById('results-count');
    
    title.textContent = total > 0 ? `Found ${total} jobs` : 'No jobs found';
    count.textContent = total > 0 ? 
        `Based on your search criteria` : 
        'Try adjusting your search criteria or filters';
}

// Show loading state
function showLoadingState() {
    document.getElementById('loading-state').classList.remove('hidden');
    document.getElementById('search-results').innerHTML = '';
    document.getElementById('empty-state').classList.add('hidden');
    document.getElementById('pagination').classList.add('hidden');
}

// Show empty state
function showEmptyState() {
    document.getElementById('loading-state').classList.add('hidden');
    document.getElementById('search-results').innerHTML = '';
    document.getElementById('empty-state').classList.remove('hidden');
    document.getElementById('pagination').classList.add('hidden');
}

// Clear filters
function clearFilters() {
    document.getElementById('advanced-search-form').reset();
    currentSearchCriteria = {};
    currentPage = 1;
    document.getElementById('search-results').innerHTML = '';
    document.getElementById('empty-state').classList.add('hidden');
    document.getElementById('pagination').classList.add('hidden');
    document.getElementById('results-title').textContent = 'Search Results';
    document.getElementById('results-count').textContent = 'Enter your search criteria to find jobs';
}

// Save search
async function saveSearch() {
    if (Object.keys(currentSearchCriteria).length === 0) {
        alert('Please perform a search first');
        return;
    }
    
    const name = prompt('Enter a name for this search:');
    if (!name) return;
    
    try {
        const response = await fetch('/api/search/save', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify({
                name: name,
                criteria: currentSearchCriteria
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Search saved successfully!');
        } else {
            alert('Failed to save search: ' + (data.message || 'Unknown error'));
        }
    } catch (error) {
        console.error('Save search error:', error);
        alert('Failed to save search. Please try again.');
    }
}

// Update pagination
function updatePagination(total) {
    const limit = parseInt(document.getElementById('results-per-page').value);
    const totalPages = Math.ceil(total / limit);
    
    // Update pagination controls
    const pagination = document.getElementById('pagination');
    // Implementation would update pagination buttons here
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffTime = Math.abs(now - date);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays === 1) {
        return '1 day ago';
    } else if (diffDays < 7) {
        return `${diffDays} days ago`;
    } else if (diffDays < 30) {
        const weeks = Math.floor(diffDays / 7);
        return `${weeks} week${weeks > 1 ? 's' : ''} ago`;
    } else {
        return date.toLocaleDateString();
    }
}

// Handle results per page change
document.getElementById('results-per-page').addEventListener('change', function() {
    if (Object.keys(currentSearchCriteria).length > 0) {
        performSearch();
    }
});
</script>
