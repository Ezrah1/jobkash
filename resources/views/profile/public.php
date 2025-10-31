<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <meta name="description" content="<?= htmlspecialchars($description) ?>">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="<?= htmlspecialchars($title) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($description) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($og_image) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($og_url) ?>">
    <meta property="og:type" content="profile">
    <meta property="og:site_name" content="Jobkash">
    
    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($title) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($description) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($og_image) ?>">
    
    <!-- Additional SEO Meta Tags -->
    <meta name="robots" content="index, follow">
    <meta name="author" content="<?= htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($og_url) ?>">
    
    <!-- Favicon -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
    
    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    
    <!-- Custom Styles -->
    <style>
        .profile-header-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .skill-badge {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .experience-card:hover {
            transform: translateY(-2px);
            transition: transform 0.2s ease-in-out;
        }
    </style>
</head>
<body class="bg-gray-50">
    
    <!-- Header -->
    <?php include __DIR__ . '/../components/standard-header.php'; ?>

    <!-- Main Content -->
    <div class="min-h-screen">
        
        <!-- Profile Header -->
        <div class="profile-header-gradient">
            <div class="max-w-4xl mx-auto px-4 py-12">
                <div class="flex flex-col md:flex-row items-center md:items-start space-y-6 md:space-y-0 md:space-x-8">
                    
                    <!-- Profile Photo -->
                    <div class="flex-shrink-0">
                        <div class="h-32 w-32 rounded-full overflow-hidden bg-white shadow-lg">
                            <?php if (!empty($profile['profile_photo'])): ?>
                                <img src="<?= htmlspecialchars($profile['profile_photo']) ?>" 
                                     alt="<?= htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']) ?>" 
                                     class="h-full w-full object-cover">
                            <?php else: ?>
                                <div class="h-full w-full flex items-center justify-center bg-gray-200">
                                    <svg class="h-16 w-16 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Profile Info -->
                    <div class="flex-1 text-center md:text-left text-white">
                        <h1 class="text-3xl font-bold mb-2">
                            <?= htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']) ?>
                        </h1>
                        <?php if (!empty($profile['headline'])): ?>
                            <p class="text-xl text-blue-100 mb-4"><?= htmlspecialchars($profile['headline']) ?></p>
                        <?php endif; ?>
                        
                        <div class="flex flex-wrap items-center justify-center md:justify-start space-x-6 text-blue-100">
                            <?php if (!empty($profile['location']) && $profile['location_public']): ?>
                                <div class="flex items-center">
                                    <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    <?= htmlspecialchars($profile['location']) ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($profile['website']) && $profile['website_public']): ?>
                                <div class="flex items-center">
                                    <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                    </svg>
                                    <a href="<?= htmlspecialchars($profile['website']) ?>" target="_blank" class="hover:text-white">
                                        Website
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="flex items-center">
                                <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <?= $profile['views_count'] ?? 0 ?> profile views
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="mt-6 flex flex-wrap justify-center md:justify-start space-x-4">
                            <button onclick="shareProfile()" 
                                    class="inline-flex items-center px-4 py-2 bg-white bg-opacity-20 backdrop-blur-sm border border-white border-opacity-30 rounded-md text-white hover:bg-opacity-30 transition-all">
                                <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.367 2.684 3 3 0 00-5.367-2.684z"></path>
                                </svg>
                                Share Profile
                            </button>
                            
                            <?php if (!empty($profile['email']) && $profile['email_public']): ?>
                                <a href="mailto:<?= htmlspecialchars($profile['email']) ?>" 
                                   class="inline-flex items-center px-4 py-2 bg-white bg-opacity-20 backdrop-blur-sm border border-white border-opacity-30 rounded-md text-white hover:bg-opacity-30 transition-all">
                                    <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                    </svg>
                                    Contact
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Profile Content -->
        <div class="max-w-4xl mx-auto px-4 py-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-8">
                    
                    <!-- About Section -->
                    <?php if (!empty($profile['about'])): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">About</h2>
                        <div class="prose max-w-none text-gray-700">
                            <?= nl2br(htmlspecialchars($profile['about'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Work Experience -->
                    <?php if (!empty($profile['work_experience'])): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-6">Work Experience</h2>
                        <div class="space-y-6">
                            <?php foreach ($profile['work_experience'] as $experience): ?>
                            <div class="experience-card border-l-4 border-blue-500 pl-6 pb-6">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($experience['title']) ?></h3>
                                        <p class="text-blue-600 font-medium"><?= htmlspecialchars($experience['company']) ?></p>
                                    </div>
                                    <div class="text-right text-sm text-gray-500">
                                        <?= date('M Y', strtotime($experience['start_date'])) ?>
                                        <?php if ($experience['current_job']): ?>
                                            - Present
                                        <?php elseif ($experience['end_date']): ?>
                                            - <?= date('M Y', strtotime($experience['end_date'])) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if (!empty($experience['location'])): ?>
                                    <p class="text-sm text-gray-600 mb-2"><?= htmlspecialchars($experience['location']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($experience['description'])): ?>
                                    <div class="text-gray-700">
                                        <?= nl2br(htmlspecialchars($experience['description'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Education -->
                    <?php if (!empty($profile['education'])): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-6">Education</h2>
                        <div class="space-y-6">
                            <?php foreach ($profile['education'] as $education): ?>
                            <div class="border-l-4 border-green-500 pl-6">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($education['institution']) ?></h3>
                                        <?php if (!empty($education['degree'])): ?>
                                            <p class="text-green-600 font-medium"><?= htmlspecialchars($education['degree']) ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($education['field_of_study'])): ?>
                                            <p class="text-sm text-gray-600"><?= htmlspecialchars($education['field_of_study']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-right text-sm text-gray-500">
                                        <?php if ($education['start_date']): ?>
                                            <?= date('Y', strtotime($education['start_date'])) ?>
                                        <?php endif; ?>
                                        <?php if ($education['current_student']): ?>
                                            - Present
                                        <?php elseif ($education['end_date']): ?>
                                            - <?= date('Y', strtotime($education['end_date'])) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if (!empty($education['description'])): ?>
                                    <div class="text-gray-700">
                                        <?= nl2br(htmlspecialchars($education['description'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Skills -->
                    <?php if (!empty($profile['skills'])): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-6">Skills</h2>
                        <div class="flex flex-wrap gap-3">
                            <?php foreach ($profile['skills'] as $skill): ?>
                            <div class="skill-badge px-4 py-2 rounded-full text-white text-sm font-medium">
                                <?= htmlspecialchars($skill['skill_name']) ?>
                                <?php if ($skill['proficiency_level'] !== 'intermediate'): ?>
                                    <span class="ml-1 text-xs opacity-75">(<?= ucfirst($skill['proficiency_level']) ?>)</span>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Portfolio -->
                    <?php if (!empty($profile['portfolio'])): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-6">Portfolio</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <?php foreach ($profile['portfolio'] as $project): ?>
                            <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                <h3 class="text-lg font-semibold text-gray-900 mb-2"><?= htmlspecialchars($project['title']) ?></h3>
                                <?php if (!empty($project['description'])): ?>
                                    <p class="text-gray-600 mb-3"><?= htmlspecialchars(substr($project['description'], 0, 150)) ?><?= strlen($project['description']) > 150 ? '...' : '' ?></p>
                                <?php endif; ?>
                                <?php if (!empty($project['url'])): ?>
                                    <a href="<?= htmlspecialchars($project['url']) ?>" target="_blank" 
                                       class="inline-flex items-center text-blue-600 hover:text-blue-800">
                                        <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                        </svg>
                                        View Project
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                </div>
                
                <!-- Sidebar -->
                <div class="space-y-6">
                    
                    <!-- Contact Information -->
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Contact Information</h3>
                        <div class="space-y-3">
                            <?php if (!empty($profile['email']) && $profile['email_public']): ?>
                                <div class="flex items-center">
                                    <svg class="h-5 w-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                    </svg>
                                    <a href="mailto:<?= htmlspecialchars($profile['email']) ?>" class="text-blue-600 hover:text-blue-800">
                                        <?= htmlspecialchars($profile['email']) ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($profile['website']) && $profile['website_public']): ?>
                                <div class="flex items-center">
                                    <svg class="h-5 w-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                    </svg>
                                    <a href="<?= htmlspecialchars($profile['website']) ?>" target="_blank" class="text-blue-600 hover:text-blue-800">
                                        Website
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($profile['location']) && $profile['location_public']): ?>
                                <div class="flex items-center">
                                    <svg class="h-5 w-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    <span class="text-gray-700"><?= htmlspecialchars($profile['location']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Social Links -->
                    <?php if (!empty($profile['social_links'])): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Social Links</h3>
                        <div class="space-y-3">
                            <?php foreach ($profile['social_links'] as $link): ?>
                                <a href="<?= htmlspecialchars($link['url']) ?>" target="_blank" 
                                   class="flex items-center text-blue-600 hover:text-blue-800">
                                    <svg class="h-5 w-5 mr-3" fill="currentColor" viewBox="0 0 24 24">
                                        <!-- Platform-specific icons would go here -->
                                        <path d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z"/>
                                    </svg>
                                    <?= ucfirst($link['platform']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Certifications -->
                    <?php if (!empty($profile['certifications'])): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Certifications</h3>
                        <div class="space-y-4">
                            <?php foreach ($profile['certifications'] as $cert): ?>
                            <div class="border-l-4 border-purple-500 pl-4">
                                <h4 class="font-semibold text-gray-900"><?= htmlspecialchars($cert['name']) ?></h4>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($cert['issuing_organization']) ?></p>
                                <p class="text-xs text-gray-500">Issued <?= date('M Y', strtotime($cert['issue_date'])) ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <?php include __DIR__ . '/../components/footer.php'; ?>
    
    <!-- JavaScript -->
    <script>
        function shareProfile() {
            const profileUrl = window.location.href;
            const profileTitle = '<?= htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']) ?> - Professional Profile';
            const profileText = 'Check out <?= htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']) ?>\'s professional profile on Jobkash';
            
            if (navigator.share) {
                navigator.share({
                    title: profileTitle,
                    text: profileText,
                    url: profileUrl
                }).catch(err => {
                    console.log('Error sharing:', err);
                    fallbackShare();
                });
            } else {
                fallbackShare();
            }
        }
        
        function fallbackShare() {
            const profileUrl = window.location.href;
            
            // Try to copy to clipboard
            if (navigator.clipboard) {
                navigator.clipboard.writeText(profileUrl).then(() => {
                    showNotification('Profile link copied to clipboard!', 'success');
                }).catch(() => {
                    showNotification('Unable to copy link. Please copy manually: ' + profileUrl, 'info');
                });
            } else {
                // Fallback: show URL in alert
                alert('Share this profile: ' + profileUrl);
            }
        }
        
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 p-4 rounded-md shadow-lg max-w-sm ${
                type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' :
                type === 'error' ? 'bg-red-100 text-red-800 border border-red-200' :
                'bg-blue-100 text-blue-800 border border-blue-200'
            }`;
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }
        
        // Add structured data for SEO
        document.addEventListener('DOMContentLoaded', function() {
            const structuredData = {
                "@context": "https://schema.org",
                "@type": "Person",
                "name": "<?= htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']) ?>",
                "url": window.location.href,
                <?php if (!empty($profile['headline'])): ?>
                "jobTitle": "<?= htmlspecialchars($profile['headline']) ?>",
                <?php endif; ?>
                <?php if (!empty($profile['about'])): ?>
                "description": "<?= htmlspecialchars(substr(strip_tags($profile['about']), 0, 200)) ?>",
                <?php endif; ?>
                <?php if (!empty($profile['profile_photo'])): ?>
                "image": "<?= htmlspecialchars($profile['profile_photo']) ?>",
                <?php endif; ?>
                <?php if (!empty($profile['location']) && $profile['location_public']): ?>
                "address": {
                    "@type": "PostalAddress",
                    "addressLocality": "<?= htmlspecialchars($profile['location']) ?>"
                },
                <?php endif; ?>
                <?php if (!empty($profile['website']) && $profile['website_public']): ?>
                "sameAs": "<?= htmlspecialchars($profile['website']) ?>",
                <?php endif; ?>
                "worksFor": {
                    "@type": "Organization",
                    "name": "Jobkash"
                }
            };
            
            const script = document.createElement('script');
            script.type = 'application/ld+json';
            script.textContent = JSON.stringify(structuredData);
            document.head.appendChild(script);
        });
    </script>
    
</body>
</html>
