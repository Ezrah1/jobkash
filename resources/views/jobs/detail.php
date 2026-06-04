<?php 
// Enhanced SEO data for job detail page
$jobTitle = htmlspecialchars($job['title'] ?? '');
$companyName = htmlspecialchars($job['company_name'] ?? '');
$jobLocation = htmlspecialchars($job['location'] ?? '');
$jobType = htmlspecialchars($job['job_type'] ?? '');
$jobDescription = strip_tags($job['description']);
$jobDescriptionShort = substr($jobDescription, 0, 160);
$jobSalary = isset($job['salary_min']) && isset($job['salary_max']) ? 
    '$' . number_format($job['salary_min']) . ' - $' . number_format($job['salary_max']) : 
    (isset($job['salary']) ? '$' . number_format($job['salary']) : 'Competitive');
$jobCategory = isset($job['category_name']) ? htmlspecialchars($job['category_name']) : 'General';
$jobPostedDate = isset($job['created_at']) ? date('Y-m-d', strtotime($job['created_at'])) : date('Y-m-d');
$jobExpiryDate = isset($job['expires_at']) ? date('Y-m-d', strtotime($job['expires_at'])) : date('Y-m-d', strtotime('+30 days'));

// SEO Meta Tags
$seoTitle = $jobTitle . ' at ' . $companyName . ' in ' . $jobLocation . ' | Jobkash';
$seoDescription = 'Apply for ' . $jobTitle . ' position at ' . $companyName . ' in ' . $jobLocation . '. ' . $jobDescriptionShort . ' View job details and apply now on Jobkash.';
$seoKeywords = $jobTitle . ', ' . $companyName . ', ' . $jobLocation . ', ' . $jobType . ' jobs, ' . $jobCategory . ', careers, employment';

// Open Graph Meta Tags
$ogTitle = $jobTitle . ' at ' . $companyName;
$ogDescription = $jobDescriptionShort;
$ogImage = isset($job['company_logo']) && !empty($job['company_logo']) ? 
    $getAssetPath('/uploads/images/' . basename($job['company_logo'])) : 
    $getAssetPath('/assets/images/jobkash-og.jpg');
$ogUrl = 'https://jobkash.com/jobs/' . $job['id'];

// Structured Data (JSON-LD)
$structuredData = [
    '@context' => 'https://schema.org',
    '@type' => 'JobPosting',
    'title' => $jobTitle,
    'description' => $jobDescription,
    'identifier' => [
        '@type' => 'PropertyValue',
        'name' => 'Jobkash',
        'value' => 'job-' . $job['id']
    ],
    'datePosted' => $jobPostedDate,
    'validThrough' => $jobExpiryDate,
    'employmentType' => ucfirst(str_replace('_', ' ', $jobType)),
    'hiringOrganization' => [
        '@type' => 'Organization',
        'name' => $companyName,
        'sameAs' => isset($job['company_website']) ? $job['company_website'] : null,
        'logo' => isset($job['company_logo']) ? $ogImage : null
    ],
    'jobLocation' => [
        '@type' => 'Place',
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => $jobLocation,
            'addressCountry' => 'US'
        ]
    ],
    'baseSalary' => isset($job['salary_min']) ? [
        '@type' => 'MonetaryAmount',
        'currency' => 'USD',
        'value' => [
            '@type' => 'QuantitativeValue',
            'minValue' => $job['salary_min'],
            'maxValue' => isset($job['salary_max']) ? $job['salary_max'] : $job['salary_min'],
            'unitText' => 'YEAR'
        ]
    ] : null,
    'url' => $ogUrl,
    'jobBenefits' => isset($job['benefits']) ? $job['benefits'] : null,
    'workHours' => isset($job['work_hours']) ? $job['work_hours'] : null,
    'skills' => isset($job['required_skills']) ? explode(',', $job['required_skills']) : null
];

// Remove null values from structured data
$structuredData = array_filter($structuredData, function($value) {
    return $value !== null;
});
?>

<!-- Enhanced SEO Meta Tags -->
<meta name="title" content="<?= $seoTitle ?>">
<meta name="description" content="<?= $seoDescription ?>">
<meta name="keywords" content="<?= $seoKeywords ?>">
<meta name="robots" content="index, follow">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="website">
<meta property="og:url" content="<?= $ogUrl ?>">
<meta property="og:title" content="<?= $ogTitle ?>">
<meta property="og:description" content="<?= $ogDescription ?>">
<meta property="og:image" content="<?= $ogImage ?>">
<meta property="og:site_name" content="Jobkash">
<meta property="og:locale" content="en_US">

<!-- Twitter -->
<meta property="twitter:card" content="summary_large_image">
<meta property="twitter:url" content="<?= $ogUrl ?>">
<meta property="twitter:title" content="<?= $ogTitle ?>">
<meta property="twitter:description" content="<?= $ogDescription ?>">
<meta property="twitter:image" content="<?= $ogImage ?>">
<meta property="twitter:site" content="@jobkash">
<meta property="twitter:creator" content="@jobkash">

<!-- Additional SEO Meta Tags -->
<meta name="geo.region" content="US">
<meta name="geo.placename" content="<?= $jobLocation ?>">
<meta name="geo.position" content="39.8283;-98.5795">
<meta name="ICBM" content="39.8283, -98.5795">

<!-- Canonical URL -->
<link rel="canonical" href="<?= $ogUrl ?>">

<!-- Structured Data -->
<script type="application/ld+json">
<?= json_encode($structuredData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?>
</script>

<?php include __DIR__ . '/../components/standard-header.php'; ?>
    
    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Breadcrumb -->
        <nav class="mb-8" aria-label="Breadcrumb">
            <ol class="flex items-center space-x-2 text-sm text-gray-500" itemscope itemtype="https://schema.org/BreadcrumbList">
                <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <a href="<?= $getAssetPath('/') ?>" class="hover:text-blue-600" itemprop="item">
                        <span itemprop="name">Home</span>
                    </a>
                    <meta itemprop="position" content="1" />
                </li>
                <li>/</li>
                <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <a href="<?= $getAssetPath('/jobs') ?>" class="hover:text-blue-600" itemprop="item">
                        <span itemprop="name">Jobs</span>
                    </a>
                    <meta itemprop="position" content="2" />
                </li>
                <li>/</li>
                <li class="text-gray-900" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <span itemprop="name"><?= $jobTitle ?></span>
                    <meta itemprop="position" content="3" />
                </li>
            </ol>
        </nav>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Job Details -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-sm border p-8">
                    <!-- Job Header -->
                    <div class="mb-8">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center space-x-4">
                                <div class="w-16 h-16 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <?php if (isset($job['company_logo']) && !empty($job['company_logo'])): ?>
                                        <img src="<?= $getAssetPath('/uploads/images/' . basename($job['company_logo'])) ?>" 
                                             alt="<?= $companyName ?> logo" 
                                             class="w-12 h-12 object-contain">
                                    <?php else: ?>
                                        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                        </svg>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h1 class="text-3xl font-bold text-gray-900 mb-2"><?= $jobTitle ?></h1>
                                    <p class="text-xl text-gray-600">
                                        <a href="<?= $getAssetPath('/companies/' . $job['company_id']) ?>" 
                                           class="hover:text-blue-600 transition-colors">
                                            <?= $companyName ?>
                                        </a>
                                    </p>
                                </div>
                            </div>
                            <?php if ($job['featured']): ?>
                            <span class="bg-green-100 text-green-800 text-sm font-medium px-3 py-1 rounded-full">Featured</span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Job Meta -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <div class="flex items-center text-gray-600">
                                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <span><?= $jobLocation ?></span>
                            </div>
                            <div class="flex items-center text-gray-600">
                                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span><?= ucfirst(str_replace('_', ' ', $jobType)) ?></span>
                            </div>
                            <div class="flex items-center text-gray-600">
                                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                </svg>
                                <span><?= $jobSalary ?></span>
                            </div>
                        </div>
                        
                        <!-- Job Posted Date -->
                        <div class="text-sm text-gray-500 mb-4">
                            <time datetime="<?= $jobPostedDate ?>">
                                Posted <?= date('F j, Y', strtotime($jobPostedDate)) ?>
                            </time>
                            <?php if (isset($job['expires_at'])): ?>
                                • <time datetime="<?= $jobExpiryDate ?>">
                                    Expires <?= date('F j, Y', strtotime($jobExpiryDate)) ?>
                                </time>
                            <?php endif; ?>
                        </div>
                    </div>
                        
                        <!-- Salary -->
                        <?php if ($job['salary_min'] || $job['salary_max']): ?>
                        <div class="bg-blue-50 rounded-lg p-4 mb-6">
                            <div class="flex items-center">
                                <svg class="w-5 h-5 text-blue-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                </svg>
                                <div>
                                    <div class="text-lg font-semibold text-blue-900"><?= $jobSalary ?></div>
                                    <div class="text-sm text-blue-700">Annual Salary</div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    
                    <!-- Job Description -->
                    <div class="mb-8">
                        <h2 class="text-2xl font-bold text-gray-900 mb-4">Job Description</h2>
                        <div class="prose prose-lg max-w-none text-gray-700">
                            <?= nl2br(htmlspecialchars($job['description'])) ?>
                        </div>
                    </div>
                    
                    <!-- Requirements -->
                    <?php if (!empty($job['requirements'])): ?>
                    <div class="mb-8">
                        <h2 class="text-2xl font-bold text-gray-900 mb-4">Requirements</h2>
                        <div class="prose prose-lg max-w-none text-gray-700">
                            <?= nl2br(htmlspecialchars($job['requirements'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Benefits -->
                    <?php if (!empty($job['benefits'])): ?>
                    <div class="mb-8">
                        <h2 class="text-2xl font-bold text-gray-900 mb-4">Benefits</h2>
                        <div class="prose prose-lg max-w-none text-gray-700">
                            <?= nl2br(htmlspecialchars($job['benefits'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="lg:col-span-1">
        <!-- Apply Button -->
        <div class="bg-white rounded-lg shadow-sm border p-6 mb-6">
            <?php
                $role = $_SESSION['user_role'] ?? $_SESSION['user_type'] ?? '';
                $isJobSeeker = $role === 'job_seeker' || $role === 'jobseeker';
                $externalUrl = $job['external_url'] ?? $job['whatjobs_url'] ?? null;
                $isExternal = !empty($externalUrl) || (($job['source'] ?? '') === 'whatjobs_api');
            ?>

            <?php if ($isExternal && !empty($externalUrl)): ?>
                <a href="<?= htmlspecialchars($externalUrl) ?>" target="_blank" rel="noopener noreferrer"
                   class="w-full bg-green-600 hover:bg-green-700 text-white font-medium py-3 px-4 rounded-lg transition-colors text-center block">
                    Apply on WhatJobs
                </a>
            <?php elseif (isset($_SESSION['user_id']) && $isJobSeeker): ?>
                <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-3">
                    <button onclick="easyApply(<?= $job['id'] ?>)" class="w-full bg-green-600 hover:bg-green-700 text-white font-medium py-3 px-4 rounded-lg transition-colors">
                        Easy Apply
                    </button>
                    <a href="<?= $getAssetPath('/apply-standard/' . $job['id']) ?>" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-4 rounded-lg transition-colors text-center block">
                        Apply
                    </a>
                </div>
            <?php elseif (!isset($_SESSION['user_id'])): ?>
                <button onclick="showLoginModal()" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-4 rounded-lg transition-colors mb-4">
                    Apply Now
                </button>
            <?php endif; ?>

            <button onclick="saveJob(<?= $job['id'] ?>)" id="saveJobBtn<?= $job['id'] ?>" class="w-full border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium py-3 px-4 rounded-lg transition-colors mt-3">
                Save Job
            </button>
        </div>
                
                <!-- Company Info -->
                <div class="bg-white rounded-lg shadow-sm border p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">About <?= $companyName ?></h3>
                    <?php if (!empty($job['company_description'])): ?>
                    <p class="text-gray-600 text-sm mb-4"><?= htmlspecialchars(substr($job['company_description'], 0, 200)) ?>...</p>
                    <?php endif; ?>
                    <a href="<?= $getAssetPath('/companies/' . $job['company_id']) ?>" class="text-blue-600 hover:text-blue-800 font-medium">
                        View Company Profile →
                    </a>
                </div>
                
                <!-- Job Details -->
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Job Details</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Posted</span>
                            <span class="font-medium">
                                <time datetime="<?= $jobPostedDate ?>"><?= date('M j, Y', strtotime($jobPostedDate)) ?></time>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Job Type</span>
                            <span class="font-medium"><?= ucfirst(str_replace('_', ' ', $jobType)) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Location</span>
                            <span class="font-medium"><?= $jobLocation ?></span>
                        </div>
                        <?php if (!empty($job['experience_level'])): ?>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Experience</span>
                            <span class="font-medium"><?= ucfirst($job['experience_level']) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($job['category_name'])): ?>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Category</span>
                            <span class="font-medium"><?= htmlspecialchars($job['category_name']) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- JavaScript for job actions -->
    <script>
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
            showNotification(error.message || 'Failed to start application', 'error');
        } finally {
            // Restore button state
            button.textContent = originalText;
            button.disabled = false;
        }
    }

    function showEasyApplyModal(jobId, profile, templates) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
        modal.innerHTML = `
            <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
                <h3 class="text-lg font-semibold mb-4">Easy Apply</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cover Letter Template</label>
                        <select id="templateSelect" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <option value="">Select a template</option>
                            ${templates.map(template => 
                                `<option value="${template.id}">${template.name}</option>`
                            ).join('')}
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Custom Message (Optional)</label>
                        <textarea id="customMessage" rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="Add a personal message..."></textarea>
                    </div>
                </div>
                <div class="flex space-x-3 mt-6">
                    <button onclick="closeEasyApplyModal()" class="flex-1 border border-gray-300 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-50">
                        Cancel
                    </button>
                    <button onclick="submitEasyApply(${jobId})" class="flex-1 bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700">
                        Apply Now
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    function closeEasyApplyModal() {
        const modal = document.querySelector('.fixed.inset-0');
        if (modal) {
            modal.remove();
        }
    }

    async function submitEasyApply(jobId) {
        try {
            const templateId = document.getElementById('templateSelect').value;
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

    function showLoginModal() {
        if (confirm('You need to be logged in to apply for jobs. Would you like to sign in or create an account?')) {
            window.location.href = '/auth/login';
        }
    }

    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${
            type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
        }`;
        notification.textContent = message;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }

    async function saveJob(jobId) {
        try {
            const response = await fetch('/api/jobs/save', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ job_id: jobId })
            });

            const data = await response.json();
            
            if (data.success) {
                const button = document.getElementById(`saveJobBtn${jobId}`);
                button.textContent = 'Saved';
                button.classList.remove('border-gray-300', 'hover:bg-gray-50');
                button.classList.add('bg-green-100', 'text-green-700', 'border-green-300');
                showNotification('Job saved successfully!', 'success');
            } else {
                throw new Error(data.error || 'Failed to save job');
            }
        } catch (error) {
            console.error('Save job error:', error);
            showNotification(error.message || 'Failed to save job', 'error');
        }
    }
    </script>