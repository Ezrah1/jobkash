<?php 
// Enhanced SEO data for company detail page
$companyName = htmlspecialchars($company['name']);
$companyIndustry = isset($company['industry']) ? htmlspecialchars($company['industry']) : 'Technology';
$companyLocation = isset($company['location']) ? htmlspecialchars($company['location']) : 'United States';
$companyDescription = isset($company['description']) ? strip_tags($company['description']) : '';
$companyDescriptionShort = substr($companyDescription, 0, 160);
$companyWebsite = isset($company['website']) ? $company['website'] : '';
$companySize = isset($company['company_size']) ? htmlspecialchars($company['company_size']) : '';
$companyFounded = isset($company['founded_year']) ? $company['founded_year'] : '';
$companyJobsCount = isset($company['jobs_count']) ? $company['jobs_count'] : 0;

// SEO Meta Tags
$seoTitle = $companyName . ' - Company Profile | Jobkash';
$seoDescription = 'Explore ' . $companyName . ' company profile. ' . $companyDescriptionShort . ' View open positions and learn about career opportunities at ' . $companyName . ' on Jobkash.';
$seoKeywords = $companyName . ', ' . $companyIndustry . ', company profile, careers, jobs, employment, ' . $companyLocation;

// Open Graph Meta Tags
$ogTitle = $companyName . ' Company Profile';
$ogDescription = $companyDescriptionShort;
$ogImage = isset($company['logo']) && !empty($company['logo']) ? 
    $getAssetPath('/uploads/images/' . basename($company['logo'])) : 
    $getAssetPath('/assets/images/jobkash-og.jpg');
$ogUrl = 'https://jobkash.com/companies/' . $company['id'];

// Structured Data (JSON-LD)
$structuredData = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => $companyName,
    'description' => $companyDescription,
    'url' => $companyWebsite ?: $ogUrl,
    'logo' => $ogImage,
    'address' => [
        '@type' => 'PostalAddress',
        'addressLocality' => $companyLocation,
        'addressCountry' => 'US'
    ],
    'industry' => $companyIndustry,
    'numberOfEmployees' => $companySize,
    'foundingDate' => $companyFounded ? $companyFounded . '-01-01' : null,
    'sameAs' => $companyWebsite ? [$companyWebsite] : null,
    'hasJobPosting' => $companyJobsCount > 0 ? [
        '@type' => 'ItemList',
        'numberOfItems' => $companyJobsCount,
        'itemListElement' => [
            '@type' => 'JobPosting',
            'hiringOrganization' => [
                '@type' => 'Organization',
                'name' => $companyName
            ]
        ]
    ] : null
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
<meta name="geo.placename" content="<?= $companyLocation ?>">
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
                    <a href="<?= $getAssetPath('/companies') ?>" class="hover:text-blue-600" itemprop="item">
                        <span itemprop="name">Companies</span>
                    </a>
                    <meta itemprop="position" content="2" />
                </li>
                <li>/</li>
                <li class="text-gray-900" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <span itemprop="name"><?= $companyName ?></span>
                    <meta itemprop="position" content="3" />
                </li>
            </ol>
        </nav>
        
        <!-- Company Header -->
        <header class="bg-white rounded-lg shadow-sm border p-8 mb-8">
            <div class="flex items-start justify-between mb-6">
                <div class="flex items-center space-x-6">
                    <div class="w-24 h-24 bg-blue-100 rounded-lg flex items-center justify-center">
                        <?php if (isset($company['logo']) && !empty($company['logo'])): ?>
                            <img src="<?= $getAssetPath('/uploads/images/' . basename($company['logo'])) ?>" 
                                 alt="<?= $companyName ?> logo" 
                                 class="company-logo object-contain">
                        <?php else: ?>
                            <svg class="w-12 h-12 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 mb-2"><?= $companyName ?></h1>
                        <div class="flex items-center space-x-4 text-gray-600 company-meta">
                            <?php if (!empty($company['industry'])): ?>
                            <span><?= $companyIndustry ?></span>
                            <?php endif; ?>
                            <?php if (!empty($company['headquarters'])): ?>
                            <span>•</span>
                            <span><?= htmlspecialchars($company['headquarters']) ?></span>
                            <?php endif; ?>
                            <?php if ($company['verified']): ?>
                            <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded" 
                                  aria-label="Verified company">Verified</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-blue-600"><?= $companyJobsCount ?></div>
                    <div class="text-sm text-gray-600">Open Positions</div>
                </div>
            </div>
            
            <?php if (!empty($company['description'])): ?>
            <div class="prose prose-lg max-w-none text-gray-700 company-profile-content">
                <?= nl2br(htmlspecialchars($company['description'])) ?>
            </div>
            <?php endif; ?>
        </header>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Company Jobs -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Open Positions at <?= htmlspecialchars($company['name']) ?></h2>
                    
                    <?php if (empty($jobs)): ?>
                    <div class="text-center py-12">
                        <div class="text-gray-400 mb-4">
                            <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H8a2 2 0 01-2-2V8a2 2 0 012-2z"></path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">No Open Positions</h3>
                        <p class="text-gray-500">This company doesn't have any open positions at the moment.</p>
                    </div>
                    <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($jobs as $job): ?>
                        <div class="border border-gray-200 rounded-lg p-6 hover:shadow-md transition-shadow">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h3 class="text-lg font-semibold text-gray-900 mb-2">
                                        <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="hover:text-blue-600">
                                            <?= htmlspecialchars($job['title']) ?>
                                        </a>
                                    </h3>
                                    <div class="flex items-center space-x-4 text-sm text-gray-600 mb-3">
                                        <div class="flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            </svg>
                                            <?= htmlspecialchars($job['location']) ?>
                                        </div>
                                        <div class="flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            <?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?>
                                        </div>
                                        <div class="flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            <?= date('M j', strtotime($job['created_at'])) ?>
                                        </div>
                                    </div>
                                    <p class="text-gray-600 text-sm"><?= htmlspecialchars(substr($job['description'], 0, 150)) ?>...</p>
                                </div>
                                <div class="ml-4">
                                    <a href="<?= $getAssetPath('/jobs/' . $job['id']) ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                                        View Job
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Company Info Sidebar -->
            <div class="lg:col-span-1">
                <!-- Company Details -->
                <div class="bg-white rounded-lg shadow-sm border p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Company Details</h3>
                    <div class="space-y-3">
                        <?php if (!empty($company['industry'])): ?>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Industry</span>
                            <span class="font-medium"><?= htmlspecialchars($company['industry']) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($company['company_size'])): ?>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Company Size</span>
                            <span class="font-medium"><?= htmlspecialchars($company['company_size']) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($company['founded_year'])): ?>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Founded</span>
                            <span class="font-medium"><?= $company['founded_year'] ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($company['headquarters'])): ?>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Headquarters</span>
                            <span class="font-medium"><?= htmlspecialchars($company['headquarters']) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($company['website'])): ?>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Website</span>
                            <a href="<?= htmlspecialchars($company['website']) ?>" target="_blank" class="font-medium text-blue-600 hover:text-blue-800">
                                Visit Website
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Follow Company -->
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Follow This Company</h3>
                    <p class="text-gray-600 text-sm mb-4">Get notified when this company posts new jobs.</p>
                    <button class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors">
                        Follow Company
                    </button>
                </div>
            </div>
        </div>
    </main>
    
    <?php include __DIR__ . '/../components/footer.php'; ?>
