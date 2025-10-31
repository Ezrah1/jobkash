<?php include __DIR__ . '/../components/employer-unified-header.php'; ?>

    <!-- Main Content -->
    <div class="max-w-4xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-6 sm:mb-8">
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900">Create Job Posting</h1>
            <p class="mt-2 text-sm sm:text-base text-gray-600">Post a new job opening and attract top talent</p>
        </div>

        <!-- Job Form -->
        <div class="bg-white shadow-sm sm:shadow rounded-lg">
            <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                <form id="createJobForm" class="space-y-4 sm:space-y-6">
                    <!-- Job Title -->
                    <div>
                        <label for="title" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Job Title *</label>
                        <input type="text" 
                               name="title" 
                               id="title" 
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-sm"
                               placeholder="e.g., Senior PHP Developer"
                               required>
                    </div>

                    <!-- Job Description -->
                    <div>
                        <label for="description" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Job Description *</label>
                        <textarea name="description" 
                                  id="description" 
                                  rows="6"
                                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-sm"
                                  placeholder="Describe the role, responsibilities, and what makes this opportunity unique..."
                                  required></textarea>
                    </div>

                    <!-- Requirements -->
                    <div>
                        <label for="requirements" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Requirements</label>
                        <textarea name="requirements" 
                                  id="requirements" 
                                  rows="4"
                                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-sm"
                                  placeholder="List the required skills, experience, and qualifications..."></textarea>
                    </div>

                    <!-- Benefits -->
                    <div>
                        <label for="benefits" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Benefits</label>
                        <textarea name="benefits" 
                                  id="benefits" 
                                  rows="4"
                                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-sm"
                                  placeholder="List the benefits and perks offered..."></textarea>
                    </div>

                    <!-- Location and Job Type -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                        <div>
                            <label for="location" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Location *</label>
                            <input type="text" 
                                   name="location" 
                                   id="location" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-sm"
                                   placeholder="e.g., New York, NY or Remote"
                                   required>
                        </div>
                        <div>
                            <label for="job_type" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Job Type *</label>
                            <select name="job_type" 
                                    id="job_type" 
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-sm"
                                    required>
                                <option value="">Select Job Type</option>
                                <option value="full_time">Full Time</option>
                                <option value="part_time">Part Time</option>
                                <option value="contract">Contract</option>
                                <option value="internship">Internship</option>
                                <option value="freelance">Freelance</option>
                            </select>
                        </div>
                    </div>

                    <!-- Category -->
                    <div>
                        <label for="category" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Job Category *</label>
                        <select name="category" 
                                id="category" 
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-sm"
                                required>
                            <option value="">Select Category</option>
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
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <!-- Salary Range -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label for="salary_min" class="block text-sm font-medium text-gray-700">Minimum Salary</label>
                            <input type="number" 
                                   name="salary_min" 
                                   id="salary_min" 
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                   placeholder="50000">
                        </div>
                        <div>
                            <label for="salary_max" class="block text-sm font-medium text-gray-700">Maximum Salary</label>
                            <input type="number" 
                                   name="salary_max" 
                                   id="salary_max" 
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                   placeholder="80000">
                        </div>
                        <div>
                            <label for="salary_period" class="block text-sm font-medium text-gray-700">Salary Period</label>
                            <select name="salary_period" 
                                    id="salary_period" 
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <option value="yearly">Per Year</option>
                                <option value="monthly">Per Month</option>
                                <option value="hourly">Per Hour</option>
                            </select>
                        </div>
                    </div>

                    <!-- Experience Level -->
                    <div>
                        <label for="experience_level" class="block text-sm font-medium text-gray-700">Experience Level</label>
                        <select name="experience_level" 
                                id="experience_level" 
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            <option value="">Select Experience Level</option>
                            <option value="entry">Entry Level</option>
                            <option value="junior">Junior</option>
                            <option value="mid">Mid Level</option>
                            <option value="senior">Senior Level</option>
                            <option value="lead">Lead</option>
                            <option value="executive">Executive</option>
                        </select>
                    </div>

                    <!-- Job Tags/Perks -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Job Tags & Perks</label>
                        <p class="text-sm text-gray-500 mb-4">Select tags that describe this job's perks, work type, and requirements to help candidates find your posting.</p>
                        
                        <!-- Tag Categories -->
                        <div class="space-y-4">
                            <!-- Perks -->
                            <div>
                                <h4 class="text-sm font-medium text-gray-900 mb-2">Perks & Benefits</h4>
                                <div class="flex flex-wrap gap-2" id="perks-tags">
                                    <!-- Perks will be loaded via JavaScript -->
                                </div>
                            </div>

                            <!-- Work Type -->
                            <div>
                                <h4 class="text-sm font-medium text-gray-900 mb-2">Work Type</h4>
                                <div class="flex flex-wrap gap-2" id="work-type-tags">
                                    <!-- Work type tags will be loaded via JavaScript -->
                                </div>
                            </div>

                            <!-- Experience Level -->
                            <div>
                                <h4 class="text-sm font-medium text-gray-900 mb-2">Experience Level</h4>
                                <div class="flex flex-wrap gap-2" id="experience-tags">
                                    <!-- Experience tags will be loaded via JavaScript -->
                                </div>
                            </div>

                            <!-- Skills -->
                            <div>
                                <h4 class="text-sm font-medium text-gray-900 mb-2">Skills & Technologies</h4>
                                <div class="flex flex-wrap gap-2" id="skills-tags">
                                    <!-- Skills tags will be loaded via JavaScript -->
                                </div>
                            </div>
                        </div>

                        <!-- Selected Tags Display -->
                        <div class="mt-4">
                            <h4 class="text-sm font-medium text-gray-900 mb-2">Selected Tags</h4>
                            <div id="selected-tags" class="flex flex-wrap gap-2 min-h-[40px] p-2 border border-gray-300 rounded-md bg-gray-50">
                                <span class="text-sm text-gray-500">No tags selected</span>
                            </div>
                        </div>

                        <!-- Hidden input to store selected tag IDs -->
                        <input type="hidden" name="selected_tags" id="selected_tags_input" value="">
                    </div>

                    <!-- Job Status and Featured -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700">Job Status</label>
                            <select name="status" 
                                    id="status" 
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <option value="active">Active (Publish immediately)</option>
                                <option value="paused">Paused (Save as draft)</option>
                            </select>
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" 
                                   name="featured" 
                                   id="featured" 
                                   value="1"
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="featured" class="ml-2 block text-sm text-gray-900">
                                Featured Job (Premium listing)
                            </label>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex justify-end space-x-3">
                        <a href="<?= $getAssetPath('/manage-jobs') ?>" 
                           class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400">
                            Cancel
                        </a>
                        <button type="submit" 
                                class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                            Create Job
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript for form handling -->
    <script>
        document.getElementById('createJobForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());
            
            // Show loading state
            const submitButton = this.querySelector('button[type="submit"]');
            const originalText = submitButton.textContent;
            submitButton.textContent = 'Creating...';
            submitButton.disabled = true;
            
            // Make API call
            fetch('<?= $getAssetPath('/api/create-job') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showNotification('Job created successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = '<?= $getAssetPath('/manage-jobs') ?>';
                    }, 1500);
                } else {
                    throw new Error(result.message || 'Failed to create job');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to create job. Please try again.', 'error');
                
                // Restore button state
                submitButton.textContent = originalText;
                submitButton.disabled = false;
            });
        });

        // Job Tags functionality
        let selectedTags = [];
        let allTags = [];

        // Load job tags on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadJobTags();
        });

        function loadJobTags() {
            fetch('/api/job-tags')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    allTags = data.tags;
                    displayTagsByCategory();
                }
            })
            .catch(error => {
                console.error('Error loading job tags:', error);
            });
        }

        function displayTagsByCategory() {
            const categories = {
                'perk': 'perks-tags',
                'work_type': 'work-type-tags',
                'experience_level': 'experience-tags',
                'skill': 'skills-tags'
            };

            Object.keys(categories).forEach(category => {
                const container = document.getElementById(categories[category]);
                const categoryTags = allTags.filter(tag => tag.category === category);
                
                categoryTags.forEach(tag => {
                    const tagElement = createTagElement(tag);
                    container.appendChild(tagElement);
                });
            });
        }

        function createTagElement(tag) {
            const tagElement = document.createElement('button');
            tagElement.type = 'button';
            tagElement.className = 'px-3 py-1 text-sm rounded-full border border-gray-300 bg-white hover:bg-gray-50 transition-colors';
            tagElement.style.color = tag.color;
            tagElement.style.borderColor = tag.color;
            tagElement.innerHTML = `${tag.icon} ${tag.name}`;
            
            tagElement.addEventListener('click', function() {
                toggleTag(tag);
            });

            return tagElement;
        }

        function toggleTag(tag) {
            const tagIndex = selectedTags.findIndex(t => t.id === tag.id);
            
            if (tagIndex > -1) {
                // Remove tag
                selectedTags.splice(tagIndex, 1);
            } else {
                // Add tag
                selectedTags.push(tag);
            }
            
            updateSelectedTagsDisplay();
            updateHiddenInput();
        }

        function updateSelectedTagsDisplay() {
            const container = document.getElementById('selected-tags');
            container.innerHTML = '';
            
            if (selectedTags.length === 0) {
                container.innerHTML = '<span class="text-sm text-gray-500">No tags selected</span>';
                return;
            }

            selectedTags.forEach(tag => {
                const tagElement = document.createElement('span');
                tagElement.className = 'inline-flex items-center px-3 py-1 text-sm rounded-full text-white';
                tagElement.style.backgroundColor = tag.color;
                tagElement.innerHTML = `${tag.icon} ${tag.name} <button type="button" class="ml-2 text-white hover:text-gray-200" onclick="removeTag(${tag.id})">×</button>`;
                container.appendChild(tagElement);
            });
        }

        function removeTag(tagId) {
            selectedTags = selectedTags.filter(tag => tag.id !== tagId);
            updateSelectedTagsDisplay();
            updateHiddenInput();
        }

        function updateHiddenInput() {
            const tagIds = selectedTags.map(tag => tag.id);
            document.getElementById('selected_tags_input').value = JSON.stringify(tagIds);
        }

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 p-4 rounded-md shadow-lg ${
                type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' :
                type === 'error' ? 'bg-red-100 text-red-800 border border-red-200' :
                'bg-blue-100 text-blue-800 border border-blue-200'
            }`;
            notification.textContent = message;

            document.body.appendChild(notification);

            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>
</body>
</html>