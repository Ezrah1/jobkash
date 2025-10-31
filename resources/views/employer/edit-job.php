<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Edit Job - Jobkash' ?></title>
    <meta name="description" content="<?= $description ?? 'Edit your job posting.' ?>">
    
    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $getAssetPath('/assets/css/app.css') ?>">
    
    <!-- Alpine.js for interactivity -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Session validation script -->
    <script>
        // Check session validity every 30 seconds
        setInterval(function() {
            fetch('<?= $getAssetPath('/api/check-session') ?>')
                .then(response => response.json())
                .then(data => {
                    if (!data.logged_in) {
                        // User is no longer logged in, redirect to login
                        window.location.href = '<?= $getAssetPath('/auth/login') ?>';
                    }
                })
                .catch(error => {
                    console.log('Session check failed:', error);
                });
        }, 30000);
    </script>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="<?= $getAssetPath('/') ?>" class="text-2xl font-bold text-blue-600">
                        <?= htmlspecialchars($companyName ?? 'Jobkash Employer') ?>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="<?= $getAssetPath('/employer/dashboard') ?>" class="text-sm text-gray-700 hover:text-gray-900">Dashboard</a>
                    <a href="<?= $getAssetPath('/manage-jobs') ?>" class="text-sm text-gray-700 hover:text-gray-900">Manage Jobs</a>
                    <span class="text-sm text-gray-700">Welcome, <?= htmlspecialchars($userName ?? 'Employer') ?></span>
                    <a href="<?= $getAssetPath('/auth/logout') ?>" class="text-sm text-red-600 hover:text-red-500">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Edit Job Posting</h1>
            <p class="mt-2 text-gray-600">Update your job posting details</p>
        </div>

        <!-- Job Form -->
        <div class="bg-white shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <form id="editJobForm" class="space-y-6">
                    <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                    
                    <!-- Job Title -->
                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700">Job Title *</label>
                        <input type="text" 
                               name="title" 
                               id="title" 
                               value="<?= htmlspecialchars($job['title']) ?>"
                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               required>
                    </div>

                    <!-- Job Description -->
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">Job Description *</label>
                        <textarea name="description" 
                                  id="description" 
                                  rows="6"
                                  class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                  required><?= htmlspecialchars($job['description']) ?></textarea>
                    </div>

                    <!-- Requirements -->
                    <div>
                        <label for="requirements" class="block text-sm font-medium text-gray-700">Requirements</label>
                        <textarea name="requirements" 
                                  id="requirements" 
                                  rows="4"
                                  class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"><?= htmlspecialchars($job['requirements'] ?? '') ?></textarea>
                    </div>

                    <!-- Benefits -->
                    <div>
                        <label for="benefits" class="block text-sm font-medium text-gray-700">Benefits</label>
                        <textarea name="benefits" 
                                  id="benefits" 
                                  rows="4"
                                  class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"><?= htmlspecialchars($job['benefits'] ?? '') ?></textarea>
                    </div>

                    <!-- Location and Job Type -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="location" class="block text-sm font-medium text-gray-700">Location *</label>
                            <input type="text" 
                                   name="location" 
                                   id="location" 
                                   value="<?= htmlspecialchars($job['location']) ?>"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                   required>
                        </div>
                        <div>
                            <label for="job_type" class="block text-sm font-medium text-gray-700">Job Type *</label>
                            <select name="job_type" 
                                    id="job_type" 
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    required>
                                <option value="full_time" <?= $job['job_type'] === 'full_time' ? 'selected' : '' ?>>Full Time</option>
                                <option value="part_time" <?= $job['job_type'] === 'part_time' ? 'selected' : '' ?>>Part Time</option>
                                <option value="contract" <?= $job['job_type'] === 'contract' ? 'selected' : '' ?>>Contract</option>
                                <option value="internship" <?= $job['job_type'] === 'internship' ? 'selected' : '' ?>>Internship</option>
                                <option value="freelance" <?= $job['job_type'] === 'freelance' ? 'selected' : '' ?>>Freelance</option>
                            </select>
                        </div>
                    </div>

                    <!-- Category -->
                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700">Job Category *</label>
                        <select name="category" 
                                id="category" 
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                required>
                            <option value="">Select Category</option>
                            <option value="technology" <?= ($job['category'] ?? '') === 'technology' ? 'selected' : '' ?>>Technology</option>
                            <option value="marketing" <?= ($job['category'] ?? '') === 'marketing' ? 'selected' : '' ?>>Marketing</option>
                            <option value="design" <?= ($job['category'] ?? '') === 'design' ? 'selected' : '' ?>>Design</option>
                            <option value="sales" <?= ($job['category'] ?? '') === 'sales' ? 'selected' : '' ?>>Sales</option>
                            <option value="finance" <?= ($job['category'] ?? '') === 'finance' ? 'selected' : '' ?>>Finance</option>
                            <option value="healthcare" <?= ($job['category'] ?? '') === 'healthcare' ? 'selected' : '' ?>>Healthcare</option>
                            <option value="education" <?= ($job['category'] ?? '') === 'education' ? 'selected' : '' ?>>Education</option>
                            <option value="customer_service" <?= ($job['category'] ?? '') === 'customer_service' ? 'selected' : '' ?>>Customer Service</option>
                            <option value="human_resources" <?= ($job['category'] ?? '') === 'human_resources' ? 'selected' : '' ?>>Human Resources</option>
                            <option value="operations" <?= ($job['category'] ?? '') === 'operations' ? 'selected' : '' ?>>Operations</option>
                            <option value="other" <?= ($job['category'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>

                    <!-- Salary Range -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label for="salary_min" class="block text-sm font-medium text-gray-700">Minimum Salary</label>
                            <input type="number" 
                                   name="salary_min" 
                                   id="salary_min" 
                                   value="<?= $job['salary_min'] ?? '' ?>"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                        <div>
                            <label for="salary_max" class="block text-sm font-medium text-gray-700">Maximum Salary</label>
                            <input type="number" 
                                   name="salary_max" 
                                   id="salary_max" 
                                   value="<?= $job['salary_max'] ?? '' ?>"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                        <div>
                            <label for="salary_period" class="block text-sm font-medium text-gray-700">Salary Period</label>
                            <select name="salary_period" 
                                    id="salary_period" 
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <option value="yearly" <?= ($job['salary_period'] ?? 'yearly') === 'yearly' ? 'selected' : '' ?>>Per Year</option>
                                <option value="monthly" <?= ($job['salary_period'] ?? '') === 'monthly' ? 'selected' : '' ?>>Per Month</option>
                                <option value="hourly" <?= ($job['salary_period'] ?? '') === 'hourly' ? 'selected' : '' ?>>Per Hour</option>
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
                            <option value="entry" <?= $job['experience_level'] === 'entry' ? 'selected' : '' ?>>Entry Level</option>
                            <option value="junior" <?= $job['experience_level'] === 'junior' ? 'selected' : '' ?>>Junior</option>
                            <option value="mid" <?= $job['experience_level'] === 'mid' ? 'selected' : '' ?>>Mid Level</option>
                            <option value="senior" <?= $job['experience_level'] === 'senior' ? 'selected' : '' ?>>Senior Level</option>
                            <option value="lead" <?= $job['experience_level'] === 'lead' ? 'selected' : '' ?>>Lead</option>
                            <option value="executive" <?= $job['experience_level'] === 'executive' ? 'selected' : '' ?>>Executive</option>
                        </select>
                    </div>

                    <!-- Job Status and Featured -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700">Job Status</label>
                            <select name="status" 
                                    id="status" 
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <option value="active" <?= $job['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="paused" <?= $job['status'] === 'paused' ? 'selected' : '' ?>>Paused</option>
                                <option value="closed" <?= $job['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                            </select>
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" 
                                   name="featured" 
                                   id="featured" 
                                   value="1"
                                   <?= $job['featured'] ? 'checked' : '' ?>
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
                            Update Job
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript for form handling -->
    <script>
        document.getElementById('editJobForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());
            
            // Show loading state
            const submitButton = this.querySelector('button[type="submit"]');
            const originalText = submitButton.textContent;
            submitButton.textContent = 'Updating...';
            submitButton.disabled = true;
            
            // Make API call
            fetch('<?= $getAssetPath('/api/update-job') ?>', {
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
                    showNotification('Job updated successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = '<?= $getAssetPath('/manage-jobs') ?>';
                    }, 1500);
                } else {
                    throw new Error(result.message || 'Failed to update job');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to update job. Please try again.', 'error');
                
                // Restore button state
                submitButton.textContent = originalText;
                submitButton.disabled = false;
            });
        });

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
