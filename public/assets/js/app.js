/**
 * Jobkash Application JavaScript
 * 
 * Main JavaScript file for the Jobkash application.
 * Handles common functionality and interactions.
 */

// Application namespace
window.Jobkash = {
    // Configuration
    config: {
        apiUrl: '/api/v1',
        csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
    },

    // Utility functions
    utils: {
        /**
         * Show loading spinner
         */
        showLoading: function(element) {
            if (element) {
                element.innerHTML = '<div class="spinner mx-auto"></div>';
            }
        },

        /**
         * Hide loading spinner
         */
        hideLoading: function(element, originalContent) {
            if (element && originalContent) {
                element.innerHTML = originalContent;
            }
        },

        /**
         * Show alert message
         */
        showAlert: function(message, type = 'info') {
            const alertContainer = document.getElementById('alert-container') || this.createAlertContainer();
            
            const alert = document.createElement('div');
            alert.className = `alert alert-${type} fade-in`;
            alert.innerHTML = `
                <div class="flex justify-between items-center">
                    <span>${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-lg font-bold">&times;</button>
                </div>
            `;
            
            alertContainer.appendChild(alert);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (alert.parentElement) {
                    alert.remove();
                }
            }, 5000);
        },

        /**
         * Create alert container if it doesn't exist
         */
        createAlertContainer: function() {
            const container = document.createElement('div');
            container.id = 'alert-container';
            container.className = 'fixed top-4 right-4 z-50 space-y-2';
            document.body.appendChild(container);
            return container;
        },

        /**
         * Format currency
         */
        formatCurrency: function(amount, currency = 'USD') {
            return new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: currency
            }).format(amount);
        },

        /**
         * Format date
         */
        formatDate: function(date) {
            return new Intl.DateTimeFormat('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            }).format(new Date(date));
        },

        /**
         * Debounce function
         */
        debounce: function(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        /**
         * Throttle function
         */
        throttle: function(func, limit) {
            let inThrottle;
            return function() {
                const args = arguments;
                const context = this;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            };
        }
    },

    // API functions
    api: {
        /**
         * Make API request
         */
        request: async function(url, options = {}) {
            const defaultOptions = {
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                }
            };

            if (Jobkash.config.csrfToken) {
                defaultOptions.headers['X-CSRF-TOKEN'] = Jobkash.config.csrfToken;
            }

            const finalOptions = { ...defaultOptions, ...options };
            
            try {
                const response = await fetch(Jobkash.config.apiUrl + url, finalOptions);
                const data = await response.json();
                
                if (!response.ok) {
                    throw new Error(data.error || 'Request failed');
                }
                
                return data;
            } catch (error) {
                console.error('API request failed:', error);
                throw error;
            }
        },

        /**
         * GET request
         */
        get: function(url) {
            return this.request(url, { method: 'GET' });
        },

        /**
         * POST request
         */
        post: function(url, data) {
            return this.request(url, {
                method: 'POST',
                body: JSON.stringify(data)
            });
        },

        /**
         * PUT request
         */
        put: function(url, data) {
            return this.request(url, {
                method: 'PUT',
                body: JSON.stringify(data)
            });
        },

        /**
         * DELETE request
         */
        delete: function(url) {
            return this.request(url, { method: 'DELETE' });
        }
    },

    // Form handling
    forms: {
        /**
         * Handle form submission with AJAX
         */
        handleSubmit: function(form, options = {}) {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const submitButton = form.querySelector('button[type="submit"]');
                const originalText = submitButton.textContent;
                
                try {
                    // Show loading state
                    Jobkash.utils.showLoading(submitButton);
                    
                    const formData = new FormData(form);
                    const data = Object.fromEntries(formData.entries());
                    
                    const response = await Jobkash.api.post(form.action, data);
                    
                    if (options.onSuccess) {
                        options.onSuccess(response);
                    } else {
                        Jobkash.utils.showAlert('Form submitted successfully!', 'success');
                    }
                    
                } catch (error) {
                    if (options.onError) {
                        options.onError(error);
                    } else {
                        Jobkash.utils.showAlert(error.message || 'An error occurred', 'error');
                    }
                } finally {
                    // Hide loading state
                    Jobkash.utils.hideLoading(submitButton, originalText);
                }
            });
        },

        /**
         * Validate form fields
         */
        validate: function(form) {
            const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
            let isValid = true;
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.classList.add('border-red-500');
                    isValid = false;
                } else {
                    input.classList.remove('border-red-500');
                }
            });
            
            return isValid;
        }
    },

    // Search functionality
    search: {
        /**
         * Initialize search functionality
         */
        init: function() {
            const searchInput = document.getElementById('search-input');
            if (searchInput) {
                const debouncedSearch = Jobkash.utils.debounce(this.performSearch.bind(this), 300);
                searchInput.addEventListener('input', debouncedSearch);
            }
        },

        /**
         * Perform search
         */
        performSearch: async function(event) {
            const query = event.target.value;
            const resultsContainer = document.getElementById('search-results');
            
            if (query.length < 2) {
                if (resultsContainer) {
                    resultsContainer.innerHTML = '';
                }
                return;
            }
            
            try {
                const response = await Jobkash.api.get(`/jobs/search?q=${encodeURIComponent(query)}`);
                this.displayResults(response.data, resultsContainer);
            } catch (error) {
                console.error('Search failed:', error);
            }
        },

        /**
         * Display search results
         */
        displayResults: function(results, container) {
            if (!container) return;
            
            if (results.length === 0) {
                container.innerHTML = '<p class="text-gray-500 p-4">No results found</p>';
                return;
            }
            
            const html = results.map(job => `
                <div class="p-4 border-b hover:bg-gray-50">
                    <h3 class="font-semibold text-blue-600">${job.title}</h3>
                    <p class="text-sm text-gray-600">${job.company_name}</p>
                    <p class="text-sm text-gray-500">${job.location}</p>
                </div>
            `).join('');
            
            container.innerHTML = html;
        }
    },

    // Job functionality
    jobs: {
        /**
         * Save job
         */
        save: async function(jobId) {
            try {
                await Jobkash.api.post(`/jobs/${jobId}/save`);
                Jobkash.utils.showAlert('Job saved successfully!', 'success');
            } catch (error) {
                Jobkash.utils.showAlert(error.message || 'Failed to save job', 'error');
            }
        },

        /**
         * Apply to job
         */
        apply: async function(jobId, applicationData) {
            try {
                await Jobkash.api.post(`/jobs/${jobId}/apply`, applicationData);
                Jobkash.utils.showAlert('Application submitted successfully!', 'success');
            } catch (error) {
                Jobkash.utils.showAlert(error.message || 'Failed to submit application', 'error');
            }
        }
    },

    // Initialize application
    init: function() {
        // Initialize search
        this.search.init();
        
        // Initialize tooltips
        this.initTooltips();
        
        // Initialize smooth scrolling
        this.initSmoothScrolling();
        
        // Initialize lazy loading
        this.initLazyLoading();
    },

    /**
     * Initialize tooltips
     */
    initTooltips: function() {
        const tooltips = document.querySelectorAll('[data-tooltip]');
        tooltips.forEach(element => {
            element.addEventListener('mouseenter', function() {
                const tooltip = document.createElement('div');
                tooltip.className = 'absolute bg-gray-800 text-white text-sm px-2 py-1 rounded z-50';
                tooltip.textContent = this.getAttribute('data-tooltip');
                tooltip.style.top = this.offsetTop - 30 + 'px';
                tooltip.style.left = this.offsetLeft + 'px';
                document.body.appendChild(tooltip);
                this._tooltip = tooltip;
            });
            
            element.addEventListener('mouseleave', function() {
                if (this._tooltip) {
                    this._tooltip.remove();
                    this._tooltip = null;
                }
            });
        });
    },

    /**
     * Initialize smooth scrolling
     */
    initSmoothScrolling: function() {
        const links = document.querySelectorAll('a[href^="#"]');
        links.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    },

    /**
     * Initialize lazy loading
     */
    initLazyLoading: function() {
        const images = document.querySelectorAll('img[data-src]');
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        images.forEach(img => imageObserver.observe(img));
    }
};

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    Jobkash.init();
});

// Export for use in other scripts
window.Jobkash = Jobkash;
