<?php
// Search Bar Component
$placeholder = $placeholder ?? 'Search jobs, companies, locations...';
$showFilters = $showFilters ?? false;
$searchType = $searchType ?? 'quick'; // quick, jobs, advanced
?>

<div class="search-container" x-data="searchBar()">
    <!-- Search Input -->
    <div class="relative">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        </div>
        <input 
            type="text" 
            x-model="query"
            @input.debounce.300ms="search()"
            @focus="showResults = true"
            @blur="setTimeout(() => showResults = false, 200)"
            placeholder="<?= htmlspecialchars($placeholder) ?>"
            class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
        >
        <div class="absolute inset-y-0 right-0 flex items-center pr-3">
            <button 
                @click="clearSearch()"
                x-show="query.length > 0"
                class="text-gray-400 hover:text-gray-600"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
    </div>

    <!-- Search Results Dropdown -->
    <div 
        x-show="showResults && (results.length > 0 || suggestions.length > 0)"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        class="absolute z-50 mt-1 w-full bg-white shadow-lg max-h-96 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm"
    >
        <!-- Loading State -->
        <div x-show="loading" class="px-4 py-3 text-sm text-gray-500">
            <div class="flex items-center">
                <svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Searching...
            </div>
        </div>

        <!-- Search Results -->
        <template x-for="result in results" :key="result.id + result.type">
            <a 
                :href="result.url"
                class="flex items-center px-4 py-3 hover:bg-gray-50 cursor-pointer"
            >
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center"
                         :class="{
                             'bg-blue-100': result.type === 'job',
                             'bg-green-100': result.type === 'company',
                             'bg-purple-100': result.type === 'category'
                         }"
                    >
                        <svg class="w-4 h-4" 
                             :class="{
                                 'text-blue-600': result.type === 'job',
                                 'text-green-600': result.type === 'company',
                                 'text-purple-600': result.type === 'category'
                             }"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path x-show="result.type === 'job'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                            <path x-show="result.type === 'company'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            <path x-show="result.type === 'category'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                        </svg>
                    </div>
                </div>
                <div class="ml-3 flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 truncate" x-text="result.title"></p>
                    <p class="text-sm text-gray-500 truncate" x-text="result.description"></p>
                    <div class="flex items-center mt-1">
                        <span class="text-xs text-gray-400" x-text="result.location"></span>
                        <span x-show="result.salary" class="ml-2 text-xs text-green-600" x-text="result.salary"></span>
                    </div>
                </div>
                <div class="flex-shrink-0">
                    <span class="text-xs text-gray-400 capitalize" x-text="result.type"></span>
                </div>
            </a>
        </template>

        <!-- Suggestions -->
        <template x-for="suggestion in suggestions" :key="suggestion.text">
            <button 
                @click="selectSuggestion(suggestion.text)"
                class="w-full text-left px-4 py-2 hover:bg-gray-50 cursor-pointer"
            >
                <div class="flex items-center">
                    <svg class="h-4 w-4 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <span class="text-sm text-gray-700" x-text="suggestion.text"></span>
                    <span class="ml-auto text-xs text-gray-400" x-text="suggestion.category"></span>
                </div>
            </button>
        </template>

        <!-- No Results -->
        <div x-show="!loading && results.length === 0 && suggestions.length === 0 && query.length > 3" 
             class="px-4 py-3 text-sm text-gray-500">
            No results found for "<span x-text="query"></span>"
        </div>
    </div>

    <!-- Advanced Filters (if enabled) -->
    <?php if ($showFilters): ?>
    <div class="mt-4 grid grid-cols-1 md:grid-cols-4 gap-4">
        <select x-model="filters.category" @change="search()" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            <option value="">All Categories</option>
            <!-- Categories will be loaded dynamically -->
        </select>
        
        <input 
            type="text" 
            x-model="filters.location" 
            @input.debounce.500ms="search()"
            placeholder="Location"
            class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
        >
        
        <select x-model="filters.job_type" @change="search()" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            <option value="">All Types</option>
            <option value="full-time">Full Time</option>
            <option value="part-time">Part Time</option>
            <option value="contract">Contract</option>
            <option value="remote">Remote</option>
        </select>
        
        <input 
            type="number" 
            x-model="filters.salary_min" 
            @input.debounce.500ms="search()"
            placeholder="Min Salary"
            class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
        >
    </div>
    <?php endif; ?>
</div>

<script>
function searchBar() {
    return {
        query: '',
        results: [],
        suggestions: [],
        loading: false,
        showResults: false,
        filters: {
            category: '',
            location: '',
            job_type: '',
            salary_min: ''
        },
        
        async search() {
            if (this.query.length < 3) {
                this.results = [];
                this.suggestions = [];
                return;
            }
            
            this.loading = true;
            
            try {
                // Get suggestions first
                try {
                    const suggestionsResponse = await fetch(`<?= $getAssetPath('/api/search/suggestions') ?>?q=${encodeURIComponent(this.query)}&limit=5`);
                    const suggestionsData = await suggestionsResponse.json();
                    this.suggestions = suggestionsData.suggestions || [];
                } catch (error) {
                    console.log('Suggestions error:', error);
                    this.suggestions = [];
                }
                
                // Get search results
                const searchUrl = this.getSearchUrl();
                console.log('Search URL:', searchUrl);
                const response = await fetch(searchUrl);
                const data = await response.json();
                console.log('Search response:', data);
                
                this.results = data.results || data.jobs || [];
                this.showResults = true;
            } catch (error) {
                console.error('Search error:', error);
                this.results = [];
                this.suggestions = [];
            } finally {
                this.loading = false;
            }
        },
        
        getSearchUrl() {
            const params = new URLSearchParams({
                q: this.query,
                limit: 10
            });
            
            // Add filters if they exist
            Object.keys(this.filters).forEach(key => {
                if (this.filters[key]) {
                    params.append(key, this.filters[key]);
                }
            });
            
            return `<?= $getAssetPath('/api/search/' . $searchType) ?>?${params.toString()}`;
        },
        
        selectSuggestion(text) {
            this.query = text;
            this.search();
        },
        
        clearSearch() {
            this.query = '';
            this.results = [];
            this.suggestions = [];
            this.showResults = false;
        }
    }
}
</script>
