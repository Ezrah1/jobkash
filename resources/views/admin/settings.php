<?php 
// Set variables for the header component
$dashboardData = [
    'user_name' => $userName ?? 'Admin',
    'company_name' => 'Jobkash Admin'
];
include __DIR__ . '/../components/admin-unified-header.php'; 
?>
    
    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">System Settings</h1>
            <p class="text-gray-600">Configure your job board platform settings</p>
        </div>
        
        <!-- Success Message -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <!-- Settings Tabs -->
        <div class="bg-white rounded-lg shadow-sm border">
            <!-- Tab Navigation -->
            <div class="border-b border-gray-200">
                <nav class="flex space-x-8 px-6" aria-label="Tabs">
                    <button data-tab="general" id="tab-general" class="tab-button active py-4 px-1 border-b-2 border-blue-500 font-medium text-sm text-blue-600">
                        General
                    </button>
                    <button data-tab="jobs" id="tab-jobs" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        Jobs
                    </button>
                    <button data-tab="users" id="tab-users" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        Users
                    </button>
                    <button data-tab="system" id="tab-system" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        System
                    </button>
                    <button data-tab="email" id="tab-email" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        Email
                    </button>
                    <button data-tab="security" id="tab-security" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        Security
                    </button>
                    <button data-tab="seo" id="tab-seo" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        SEO
                    </button>
                    <button data-tab="whatjobs" id="tab-whatjobs" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        WhatJobs
                    </button>
                </nav>
            </div>
            
            <!-- Tab Content -->
            <div class="p-6">
                <!-- General Settings Tab -->
                <div id="content-general" class="tab-content">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">General Settings</h3>
                            <p class="text-sm text-gray-600">Site identity and basic information</p>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="site_name" class="block text-sm font-medium text-gray-700">Site Name</label>
                                <input type="text" id="site_name" name="settings[site_name]" 
                                       value="<?= htmlspecialchars($settings['site_name'] ?? 'Jobkash') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="site_tagline" class="block text-sm font-medium text-gray-700">Site Tagline</label>
                                <input type="text" id="site_tagline" name="settings[site_tagline]" 
                                       value="<?= htmlspecialchars($settings['site_tagline'] ?? 'Find Your Dream Job') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div>
                            <label for="site_description" class="block text-sm font-medium text-gray-700">Site Description</label>
                            <textarea id="site_description" name="settings[site_description]" rows="3" 
                                      class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"><?= htmlspecialchars($settings['site_description'] ?? 'Find your dream job with our comprehensive job board platform') ?></textarea>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="site_email" class="block text-sm font-medium text-gray-700">Contact Email</label>
                                <input type="email" id="site_email" name="settings[site_email]" 
                                       value="<?= htmlspecialchars($settings['site_email'] ?? 'admin@jobkash.com') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="site_phone" class="block text-sm font-medium text-gray-700">Contact Phone</label>
                                <input type="tel" id="site_phone" name="settings[site_phone]" 
                                       value="<?= htmlspecialchars($settings['site_phone'] ?? '+1 (555) 123-4567') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="site_url" class="block text-sm font-medium text-gray-700">Site URL</label>
                                <input type="url" id="site_url" name="settings[site_url]" 
                                       value="<?= htmlspecialchars($settings['site_url'] ?? 'https://jobkash.com') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="timezone" class="block text-sm font-medium text-gray-700">Default Timezone</label>
                                <select id="timezone" name="settings[timezone]" 
                                        class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="UTC" <?= ($settings['timezone'] ?? 'UTC') === 'UTC' ? 'selected' : '' ?>>UTC</option>
                                    <option value="America/New_York" <?= ($settings['timezone'] ?? '') === 'America/New_York' ? 'selected' : '' ?>>Eastern Time</option>
                                    <option value="America/Chicago" <?= ($settings['timezone'] ?? '') === 'America/Chicago' ? 'selected' : '' ?>>Central Time</option>
                                    <option value="America/Denver" <?= ($settings['timezone'] ?? '') === 'America/Denver' ? 'selected' : '' ?>>Mountain Time</option>
                                    <option value="America/Los_Angeles" <?= ($settings['timezone'] ?? '') === 'America/Los_Angeles' ? 'selected' : '' ?>>Pacific Time</option>
                                    <option value="Europe/London" <?= ($settings['timezone'] ?? '') === 'Europe/London' ? 'selected' : '' ?>>London</option>
                                    <option value="Europe/Paris" <?= ($settings['timezone'] ?? '') === 'Europe/Paris' ? 'selected' : '' ?>>Paris</option>
                                    <option value="Asia/Tokyo" <?= ($settings['timezone'] ?? '') === 'Asia/Tokyo' ? 'selected' : '' ?>>Tokyo</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Jobs Settings Tab -->
                <div id="content-jobs" class="tab-content hidden">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Job Settings</h3>
                            <p class="text-sm text-gray-600">Job posting limits and approval settings</p>
                        </div>
                        
                        <div>
                            <label for="max_jobs_per_employer" class="block text-sm font-medium text-gray-700">Max Jobs per Employer</label>
                            <input type="number" id="max_jobs_per_employer" name="settings[max_jobs_per_employer]" 
                                   value="<?= htmlspecialchars($settings['max_jobs_per_employer'] ?? '50') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="mt-1 text-sm text-gray-500">Maximum number of jobs an employer can post</p>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" id="job_approval_required" name="settings[job_approval_required]" value="1" 
                                   <?= ($settings['job_approval_required'] ?? '0') === '1' ? 'checked' : '' ?> 
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="job_approval_required" class="ml-2 block text-sm text-gray-900">
                                Require admin approval for new jobs
                            </label>
                        </div>
                        
                        <div>
                            <label for="job_expiry_days" class="block text-sm font-medium text-gray-700">Job Expiry Days</label>
                            <input type="number" id="job_expiry_days" name="settings[job_expiry_days]" 
                                   value="<?= htmlspecialchars($settings['job_expiry_days'] ?? '30') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="mt-1 text-sm text-gray-500">Number of days before jobs automatically expire</p>
                        </div>
                    </div>
                </div>
                
                <!-- Users Settings Tab -->
                <div id="content-users" class="tab-content hidden">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">User Settings</h3>
                            <p class="text-sm text-gray-600">Registration and notification settings</p>
                        </div>
                        
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <input type="checkbox" id="user_registration_enabled" name="settings[user_registration_enabled]" value="1" 
                                       <?= ($settings['user_registration_enabled'] ?? '1') === '1' ? 'checked' : '' ?> 
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="user_registration_enabled" class="ml-2 block text-sm text-gray-900">
                                    Allow new user registrations
                                </label>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" id="email_notifications" name="settings[email_notifications]" value="1" 
                                       <?= ($settings['email_notifications'] ?? '1') === '1' ? 'checked' : '' ?> 
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="email_notifications" class="ml-2 block text-sm text-gray-900">
                                    Enable email notifications
                                </label>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" id="email_verification_required" name="settings[email_verification_required]" value="1" 
                                       <?= ($settings['email_verification_required'] ?? '1') === '1' ? 'checked' : '' ?> 
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="email_verification_required" class="ml-2 block text-sm text-gray-900">
                                    Require email verification for new accounts
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- System Settings Tab -->
                <div id="content-system" class="tab-content hidden">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">System Settings</h3>
                            <p class="text-sm text-gray-600">Maintenance and file upload settings</p>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" id="maintenance_mode" name="settings[maintenance_mode]" value="1" 
                                   <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?> 
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="maintenance_mode" class="ml-2 block text-sm text-gray-900">
                                Enable maintenance mode
                            </label>
                        </div>
                        
                        <div>
                            <label for="max_file_upload_size" class="block text-sm font-medium text-gray-700">Max File Upload Size (bytes)</label>
                            <input type="number" id="max_file_upload_size" name="settings[max_file_upload_size]" 
                                   value="<?= htmlspecialchars($settings['max_file_upload_size'] ?? '5242880') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="mt-1 text-sm text-gray-500">Current: 5MB (5,242,880 bytes)</p>
                        </div>
                        
                        <div>
                            <label for="allowed_file_types" class="block text-sm font-medium text-gray-700">Allowed File Types</label>
                            <input type="text" id="allowed_file_types" name="settings[allowed_file_types]" 
                                   value="<?= htmlspecialchars(is_array($settings['allowed_file_types'] ?? null) ? json_encode($settings['allowed_file_types']) : ($settings['allowed_file_types'] ?? '["pdf", "doc", "docx", "txt"]')) ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="mt-1 text-sm text-gray-500">JSON array format: ["pdf", "doc", "docx", "txt"]</p>
                        </div>
                        
                        <div>
                            <label for="cache_duration" class="block text-sm font-medium text-gray-700">Cache Duration (minutes)</label>
                            <input type="number" id="cache_duration" name="settings[cache_duration]" 
                                   value="<?= htmlspecialchars($settings['cache_duration'] ?? '60') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="mt-1 text-sm text-gray-500">How long to cache data (1-1440 minutes)</p>
                        </div>
                    </div>
                </div>
                
                <!-- Email Settings Tab -->
                <div id="content-email" class="tab-content hidden">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Email Settings</h3>
                            <p class="text-sm text-gray-600">SMTP configuration for email notifications</p>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="smtp_host" class="block text-sm font-medium text-gray-700">SMTP Host</label>
                                <input type="text" id="smtp_host" name="settings[smtp_host]" 
                                       value="<?= htmlspecialchars($settings['smtp_host'] ?? 'smtp.gmail.com') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="smtp_port" class="block text-sm font-medium text-gray-700">SMTP Port</label>
                                <input type="number" id="smtp_port" name="settings[smtp_port]" 
                                       value="<?= htmlspecialchars($settings['smtp_port'] ?? '587') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="smtp_username" class="block text-sm font-medium text-gray-700">SMTP Username</label>
                                <input type="text" id="smtp_username" name="settings[smtp_username]" 
                                       value="<?= htmlspecialchars($settings['smtp_username'] ?? '') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="smtp_password" class="block text-sm font-medium text-gray-700">SMTP Password</label>
                                <input type="password" id="smtp_password" name="settings[smtp_password]" 
                                       value="<?= htmlspecialchars($settings['smtp_password'] ?? '') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" id="smtp_ssl" name="settings[smtp_ssl]" value="1" 
                                   <?= ($settings['smtp_ssl'] ?? '1') === '1' ? 'checked' : '' ?> 
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="smtp_ssl" class="ml-2 block text-sm text-gray-900">
                                Use SSL/TLS encryption
                            </label>
                        </div>
                        
                        <div>
                            <label for="from_email" class="block text-sm font-medium text-gray-700">From Email Address</label>
                            <input type="email" id="from_email" name="settings[from_email]" 
                                   value="<?= htmlspecialchars($settings['from_email'] ?? 'noreply@jobkash.com') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>
                
                <!-- Security Settings Tab -->
                <div id="content-security" class="tab-content hidden">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Security Settings</h3>
                            <p class="text-sm text-gray-600">Authentication and session security</p>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="session_timeout" class="block text-sm font-medium text-gray-700">Session Timeout (minutes)</label>
                                <input type="number" id="session_timeout" name="settings[session_timeout]" 
                                       value="<?= htmlspecialchars($settings['session_timeout'] ?? '120') ?>" 
                                       min="5" max="1440"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="max_login_attempts" class="block text-sm font-medium text-gray-700">Max Login Attempts</label>
                                <input type="number" id="max_login_attempts" name="settings[max_login_attempts]" 
                                       value="<?= htmlspecialchars($settings['max_login_attempts'] ?? '5') ?>" 
                                       min="3" max="20"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <input type="checkbox" id="two_factor_enabled" name="settings[two_factor_enabled]" value="1" 
                                       <?= ($settings['two_factor_enabled'] ?? '0') === '1' ? 'checked' : '' ?> 
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="two_factor_enabled" class="ml-2 block text-sm text-gray-900">
                                    Enable Two-Factor Authentication
                                </label>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" id="password_reset_enabled" name="settings[password_reset_enabled]" value="1" 
                                       <?= ($settings['password_reset_enabled'] ?? '1') === '1' ? 'checked' : '' ?> 
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="password_reset_enabled" class="ml-2 block text-sm text-gray-900">
                                    Enable Password Reset
                                </label>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" id="ip_whitelist_enabled" name="settings[ip_whitelist_enabled]" value="1" 
                                       <?= ($settings['ip_whitelist_enabled'] ?? '0') === '1' ? 'checked' : '' ?> 
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="ip_whitelist_enabled" class="ml-2 block text-sm text-gray-900">
                                    Enable IP Whitelist for Admin
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- SEO Settings Tab -->
                <div id="content-seo" class="tab-content hidden">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">SEO Settings</h3>
                            <p class="text-sm text-gray-600">Search engine optimization settings</p>
                        </div>
                        
                        <div>
                            <label for="meta_title" class="block text-sm font-medium text-gray-700">Default Meta Title</label>
                            <input type="text" id="meta_title" name="settings[meta_title]" 
                                   value="<?= htmlspecialchars($settings['meta_title'] ?? 'Jobkash - Find Your Dream Job') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="meta_description" class="block text-sm font-medium text-gray-700">Default Meta Description</label>
                            <textarea id="meta_description" name="settings[meta_description]" rows="3" 
                                      class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"><?= htmlspecialchars($settings['meta_description'] ?? 'Find your dream job with our comprehensive job board platform. Browse thousands of job opportunities from top companies.') ?></textarea>
                        </div>
                        
                        <div>
                            <label for="meta_keywords" class="block text-sm font-medium text-gray-700">Meta Keywords</label>
                            <input type="text" id="meta_keywords" name="settings[meta_keywords]" 
                                   value="<?= htmlspecialchars($settings['meta_keywords'] ?? 'jobs, careers, employment, job search, job board') ?>" 
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="google_analytics_id" class="block text-sm font-medium text-gray-700">Google Analytics ID</label>
                                <input type="text" id="google_analytics_id" name="settings[google_analytics_id]" 
                                       value="<?= htmlspecialchars($settings['google_analytics_id'] ?? '') ?>" 
                                       placeholder="GA-XXXXXXXXX-X"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="google_search_console" class="block text-sm font-medium text-gray-700">Google Search Console</label>
                                <input type="text" id="google_search_console" name="settings[google_search_console]" 
                                       value="<?= htmlspecialchars($settings['google_search_console'] ?? '') ?>" 
                                       placeholder="Verification code"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div>
                            <label for="robots_txt" class="block text-sm font-medium text-gray-700">Robots.txt Content</label>
                            <textarea id="robots_txt" name="settings[robots_txt]" rows="4" 
                                      class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">User-agent: *
Allow: /
Disallow: /admin/
Disallow: /api/</textarea>
                        </div>
                    </div>
                </div>
                
                <!-- WhatJobs Integration Tab -->
                <div id="content-whatjobs" class="tab-content hidden">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">WhatJobs API Integration</h3>
                            <p class="text-sm text-gray-600">Configure WhatJobs FeedAPI integration for enhanced job listings</p>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" id="whatjobs_enabled" name="settings[whatjobs_enabled]" value="1" 
                                   <?= ($settings['whatjobs_enabled'] ?? '1') === '1' ? 'checked' : '' ?> 
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="whatjobs_enabled" class="ml-2 block text-sm text-gray-900">
                                Enable WhatJobs API integration
                            </label>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="whatjobs_publisher_id" class="block text-sm font-medium text-gray-700">Default Publisher ID</label>
                                <input type="text" id="whatjobs_publisher_id" name="settings[whatjobs_publisher_id]" 
                                       value="<?= htmlspecialchars($settings['whatjobs_publisher_id'] ?? '3359') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <p class="mt-1 text-sm text-gray-500">Your unique Publisher ID for WhatJobs API</p>
                            </div>
                            
                            <div>
                                <label for="whatjobs_api_key" class="block text-sm font-medium text-gray-700">API Key (Optional)</label>
                                <input type="password" id="whatjobs_api_key" name="settings[whatjobs_api_key]" 
                                       value="<?= htmlspecialchars($settings['whatjobs_api_key'] ?? '') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <p class="mt-1 text-sm text-gray-500">API key for enhanced features (if available)</p>
                            </div>
                        </div>
                        
                        <!-- Country-Specific Publisher IDs -->
                        <div class="border-t pt-6">
                            <h4 class="text-md font-medium text-gray-900 mb-4">Country-Specific Publisher IDs</h4>
                            <p class="text-sm text-gray-600 mb-4">Configure different Publisher IDs for different countries to optimize job listings by region.</p>
                            
                            <div class="space-y-4">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label for="publisher_usa" class="block text-sm font-medium text-gray-700">USA Publisher ID</label>
                                        <input type="text" id="publisher_usa" name="settings[publisher_usa]" 
                                               value="<?= htmlspecialchars($settings['publisher_usa'] ?? '3359') ?>" 
                                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label for="publisher_uk" class="block text-sm font-medium text-gray-700">UK Publisher ID</label>
                                        <input type="text" id="publisher_uk" name="settings[publisher_uk]" 
                                               value="<?= htmlspecialchars($settings['publisher_uk'] ?? '') ?>" 
                                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label for="publisher_canada" class="block text-sm font-medium text-gray-700">Canada Publisher ID</label>
                                        <input type="text" id="publisher_canada" name="settings[publisher_canada]" 
                                               value="<?= htmlspecialchars($settings['publisher_canada'] ?? '') ?>" 
                                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label for="publisher_australia" class="block text-sm font-medium text-gray-700">Australia Publisher ID</label>
                                        <input type="text" id="publisher_australia" name="settings[publisher_australia]" 
                                               value="<?= htmlspecialchars($settings['publisher_australia'] ?? '') ?>" 
                                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label for="publisher_germany" class="block text-sm font-medium text-gray-700">Germany Publisher ID</label>
                                        <input type="text" id="publisher_germany" name="settings[publisher_germany]" 
                                               value="<?= htmlspecialchars($settings['publisher_germany'] ?? '') ?>" 
                                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label for="publisher_france" class="block text-sm font-medium text-gray-700">France Publisher ID</label>
                                        <input type="text" id="publisher_france" name="settings[publisher_france]" 
                                               value="<?= htmlspecialchars($settings['publisher_france'] ?? '') ?>" 
                                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label for="publisher_netherlands" class="block text-sm font-medium text-gray-700">Netherlands Publisher ID</label>
                                        <input type="text" id="publisher_netherlands" name="settings[publisher_netherlands]" 
                                               value="<?= htmlspecialchars($settings['publisher_netherlands'] ?? '') ?>" 
                                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label for="publisher_spain" class="block text-sm font-medium text-gray-700">Spain Publisher ID</label>
                                        <input type="text" id="publisher_spain" name="settings[publisher_spain]" 
                                               value="<?= htmlspecialchars($settings['publisher_spain'] ?? '') ?>" 
                                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label for="publisher_italy" class="block text-sm font-medium text-gray-700">Italy Publisher ID</label>
                                        <input type="text" id="publisher_italy" name="settings[publisher_italy]" 
                                               value="<?= htmlspecialchars($settings['publisher_italy'] ?? '') ?>" 
                                               class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="whatjobs_default_limit" class="block text-sm font-medium text-gray-700">Default Job Limit</label>
                                <input type="number" id="whatjobs_default_limit" name="settings[whatjobs_default_limit]" 
                                       value="<?= htmlspecialchars($settings['whatjobs_default_limit'] ?? '20') ?>" 
                                       min="1" max="50"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <p class="mt-1 text-sm text-gray-500">Maximum jobs to fetch per request (1-50)</p>
                            </div>
                            
                            <div>
                                <label for="whatjobs_cache_duration" class="block text-sm font-medium text-gray-700">Cache Duration (minutes)</label>
                                <input type="number" id="whatjobs_cache_duration" name="settings[whatjobs_cache_duration]" 
                                       value="<?= htmlspecialchars($settings['whatjobs_cache_duration'] ?? '30') ?>" 
                                       min="5" max="1440"
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <p class="mt-1 text-sm text-gray-500">How long to cache API results (5-1440 minutes)</p>
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <input type="checkbox" id="whatjobs_auto_sync" name="settings[whatjobs_auto_sync]" value="1" 
                                       <?= ($settings['whatjobs_auto_sync'] ?? '1') === '1' ? 'checked' : '' ?> 
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="whatjobs_auto_sync" class="ml-2 block text-sm text-gray-900">
                                    Enable automatic job synchronization
                                </label>
                            </div>

                            <?php
                            $lastImportAt = $settings['whatjobs_last_import_at'] ?? null;
                            $lastImportJobs = (int) ($settings['whatjobs_last_import_jobs'] ?? 0);
                            $lastImportSource = $settings['whatjobs_last_import_source'] ?? '';
                            $lastImportStatus = $settings['whatjobs_last_import_status'] ?? '';
                            $lastImportMessage = $settings['whatjobs_last_import_message'] ?? '';
                            $sourceLabels = [
                                'auto' => 'Automatic (cron)',
                                'manual' => 'Manual (admin sync)',
                                'cli' => 'CLI',
                            ];
                            $statusStyles = [
                                'success' => 'bg-green-50 border-green-200 text-green-800',
                                'skipped' => 'bg-yellow-50 border-yellow-200 text-yellow-800',
                                'failed' => 'bg-red-50 border-red-200 text-red-800',
                            ];
                            $statusStyle = $statusStyles[$lastImportStatus] ?? 'bg-gray-50 border-gray-200 text-gray-800';
                            ?>
                            <div class="rounded-lg border p-4 <?= htmlspecialchars($statusStyle) ?>">
                                <h5 class="text-sm font-semibold mb-2">Automatic import status</h5>
                                <p class="text-sm">
                                    <span class="font-medium">Schedule:</span>
                                    Every hour (50 jobs per run, US)
                                </p>
                                <?php if ($lastImportAt): ?>
                                    <p class="text-sm mt-1">
                                        <span class="font-medium">Last run:</span>
                                        <?= htmlspecialchars($lastImportAt) ?>
                                        <?php if ($lastImportSource): ?>
                                            (<?= htmlspecialchars($sourceLabels[$lastImportSource] ?? ucfirst($lastImportSource)) ?>)
                                        <?php endif; ?>
                                    </p>
                                    <p class="text-sm mt-1">
                                        <span class="font-medium">Result:</span>
                                        <?= htmlspecialchars(ucfirst($lastImportStatus ?: 'unknown')) ?>
                                        <?php if ($lastImportStatus === 'success'): ?>
                                            — <?= $lastImportJobs ?> job(s) added
                                        <?php endif; ?>
                                    </p>
                                    <?php if ($lastImportMessage): ?>
                                        <p class="text-sm mt-1 opacity-90"><?= htmlspecialchars($lastImportMessage) ?></p>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <p class="text-sm mt-1">No import recorded yet. The next cron run is at the top of the hour.</p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" id="whatjobs_tracking_enabled" name="settings[whatjobs_tracking_enabled]" value="1" 
                                       <?= ($settings['whatjobs_tracking_enabled'] ?? '1') === '1' ? 'checked' : '' ?> 
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="whatjobs_tracking_enabled" class="ml-2 block text-sm text-gray-900">
                                    Enable click tracking (pnpClick)
                                </label>
                            </div>
                        </div>
                        
                        <!-- Publisher Agreement Section -->
                        <div class="border-t pt-6">
                            <h4 class="text-md font-medium text-gray-900 mb-4">Publisher Agreement & Compliance</h4>
                            
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                                <h5 class="text-sm font-medium text-blue-900 mb-2">WhatJobs Publisher Terms</h5>
                                <div class="text-sm text-blue-800 space-y-2">
                                    <p>By using the WhatJobs FeedAPI, you agree to:</p>
                                    <ul class="list-disc list-inside space-y-1 ml-4">
                                        <li>Use the API only for legitimate job board purposes</li>
                                        <li>Include proper attribution and tracking as required</li>
                                        <li>Respect rate limits and usage guidelines</li>
                                        <li>Not modify or redistribute job data without permission</li>
                                        <li>Comply with all applicable laws and regulations</li>
                                    </ul>
                                </div>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" id="whatjobs_agreement_accepted" name="settings[whatjobs_agreement_accepted]" value="1" 
                                       <?= ($settings['whatjobs_agreement_accepted'] ?? '0') === '1' ? 'checked' : '' ?> 
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="whatjobs_agreement_accepted" class="ml-2 block text-sm text-gray-900">
                                    I accept the WhatJobs Publisher Agreement and Terms of Service
                                </label>
                            </div>
                            
                            <div class="mt-4">
                                <label for="whatjobs_contact_email" class="block text-sm font-medium text-gray-700">Publisher Contact Email</label>
                                <input type="email" id="whatjobs_contact_email" name="settings[whatjobs_contact_email]" 
                                       value="<?= htmlspecialchars($settings['whatjobs_contact_email'] ?? $settings['site_email'] ?? 'admin@jobkash.com') ?>" 
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <p class="mt-1 text-sm text-gray-500">Email address for WhatJobs communications</p>
                            </div>
                        </div>
                        
                        <!-- API Status -->
                        <div class="border-t pt-6">
                            <h4 class="text-md font-medium text-gray-900 mb-4">API Status & Testing</h4>
                            <div class="flex space-x-4">
                                <button type="button" onclick="testWhatJobsAPI()" 
                                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium transition-colors">
                                    Test API Connection
                                </button>
                                <button type="button" onclick="syncWhatJobsJobs()" 
                                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium transition-colors">
                                    Sync Jobs Now
                                </button>
                                <button type="button" onclick="viewWhatJobsLogs()" 
                                        class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium transition-colors">
                                    View API Logs
                                </button>
                            </div>
                            <div id="api-status" class="mt-4 hidden">
                                <div class="bg-gray-100 rounded-lg p-4">
                                    <pre id="api-status-content" class="text-sm text-gray-800"></pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Save Button -->
        <div class="mt-8 flex justify-end">
            <button type="button" onclick="saveSettings()" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-6 rounded-md transition-colors">
                Save All Settings
            </button>
        </div>
    </main>
    
    <!-- JavaScript -->
    <script>
        // Ensure DOM is loaded before running scripts
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Admin settings page loaded');
            
            // Initialize tab functionality
            initializeTabs();
            
            // Initialize auto-save
            initializeAutoSave();
        });
        
        // Tab functionality
        function initializeTabs() {
            const tabButtons = document.querySelectorAll('.tab-button');
            console.log('Found tab buttons:', tabButtons.length);
            
            tabButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const tabName = this.getAttribute('data-tab');
                    console.log('Switching to tab:', tabName);
                    showTab(tabName);
                });
            });
        }
        
        function showTab(tabName) {
            console.log('showTab called with:', tabName);
            
            // Hide all tab contents
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => {
                content.classList.add('hidden');
            });
            
            // Remove active class from all tabs
            const tabs = document.querySelectorAll('.tab-button');
            tabs.forEach(tab => {
                tab.classList.remove('active', 'border-blue-500', 'text-blue-600');
                tab.classList.add('border-transparent', 'text-gray-500');
            });
            
            // Show selected tab content
            const targetContent = document.getElementById('content-' + tabName);
            if (targetContent) {
                targetContent.classList.remove('hidden');
                console.log('Showing content for tab:', tabName);
            } else {
                console.error('Content not found for tab:', tabName);
            }
            
            // Add active class to selected tab
            const activeTab = document.getElementById('tab-' + tabName);
            if (activeTab) {
                activeTab.classList.add('active', 'border-blue-500', 'text-blue-600');
                activeTab.classList.remove('border-transparent', 'text-gray-500');
                console.log('Activated tab:', tabName);
            } else {
                console.error('Tab button not found for:', tabName);
            }
        }
        
        // Auto-save functionality
        function initializeAutoSave() {
            const inputs = document.querySelectorAll('input, textarea, select');
            console.log('Found inputs for auto-save:', inputs.length);
            
            inputs.forEach(input => {
                input.addEventListener('change', function() {
                    console.log('Input changed, saving settings...');
                    saveSettings();
                });
            });
        }
        
        function saveSettings() {
            const formData = new FormData();
            const inputs = document.querySelectorAll('input, textarea, select');
            
            inputs.forEach(input => {
                if (input.type === 'checkbox') {
                    if (input.checked) {
                        formData.append(input.name, input.value);
                    }
                } else {
                    formData.append(input.name, input.value);
                }
            });
            
            fetch('/admin/settings', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Settings saved successfully!', 'success');
                } else {
                    showNotification('Error saving settings: ' + (data.error || 'Unknown error'), 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while saving settings', 'error');
            });
        }
        
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 px-4 py-2 rounded-md text-white z-50 ${
                type === 'success' ? 'bg-green-500' : 'bg-red-500'
            }`;
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
        
        // WhatJobs API Functions
        function testWhatJobsAPI() {
            const statusDiv = document.getElementById('api-status');
            const contentDiv = document.getElementById('api-status-content');
            
            statusDiv.classList.remove('hidden');
            contentDiv.textContent = 'Testing WhatJobs API connection...';
            
            fetch('/admin/api?action=test_whatjobs', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    publisher_id: document.getElementById('whatjobs_publisher_id').value
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    contentDiv.textContent = `✅ API Test Successful!\n\nResponse: ${JSON.stringify(data.data, null, 2)}`;
                } else {
                    contentDiv.textContent = `❌ API Test Failed!\n\nError: ${data.error}`;
                }
            })
            .catch(error => {
                contentDiv.textContent = `❌ API Test Error!\n\nError: ${error.message}`;
            });
        }
        
        function syncWhatJobsJobs() {
            const statusDiv = document.getElementById('api-status');
            const contentDiv = document.getElementById('api-status-content');
            
            statusDiv.classList.remove('hidden');
            contentDiv.textContent = 'Syncing WhatJobs jobs...';
            
            fetch('/admin/api?action=sync_whatjobs', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    contentDiv.textContent = `✅ Jobs Synced Successfully!\n\nJobs added: ${data.jobs_added || 0}\nTotal jobs: ${data.total_jobs || 0}`;
                } else {
                    contentDiv.textContent = `❌ Sync Failed!\n\nError: ${data.error}`;
                }
            })
            .catch(error => {
                contentDiv.textContent = `❌ Sync Error!\n\nError: ${error.message}`;
            });
        }
        
        function viewWhatJobsLogs() {
            const statusDiv = document.getElementById('api-status');
            const contentDiv = document.getElementById('api-status-content');
            
            statusDiv.classList.remove('hidden');
            contentDiv.textContent = 'Loading WhatJobs API logs...';
            
            fetch('/admin/api?action=whatjobs_logs')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    contentDiv.textContent = `📋 WhatJobs API Logs\n\n${JSON.stringify(data.logs, null, 2)}`;
                } else {
                    contentDiv.textContent = `❌ Failed to load logs!\n\nError: ${data.error}`;
                }
            })
            .catch(error => {
                contentDiv.textContent = `❌ Error loading logs!\n\nError: ${error.message}`;
            });
        }
    </script>
</body>
</html>