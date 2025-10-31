<?php 
// Set current page for header highlighting
$currentPage = 'companies';
include __DIR__ . '/components/standard-header.php'; 
?>
    
    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-4">Top Companies</h1>
            <p class="text-lg text-gray-600">Discover companies hiring now</p>
        </div>
        
        <!-- Companies Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($companies as $company): ?>
            <div class="bg-white border border-gray-200 rounded-lg p-6 hover:shadow-lg transition-shadow">
                <div class="flex items-center space-x-4 mb-4">
                    <div class="w-16 h-16 bg-blue-100 rounded-lg flex items-center justify-center">
                        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                        <div>
                            <h3 class="font-semibold text-gray-900 text-lg"><?= htmlspecialchars($company['name']) ?></h3>
                            <p class="text-sm text-gray-600"><?= htmlspecialchars($company['headquarters'] ?? 'Location not specified') ?></p>
                        </div>
                </div>
                
                <p class="text-gray-600 text-sm mb-4"><?= htmlspecialchars($company['description'] ?? 'No description available') ?></p>
                
                <div class="flex items-center justify-between">
                    <span class="text-sm text-blue-600 font-medium"><?= $company['job_count'] ?> open positions</span>
                    <a href="<?= $getAssetPath('/companies/' . $company['id']) ?>" class="text-blue-600 hover:text-blue-800 font-medium">
                        View Jobs
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

<?php include __DIR__ . '/components/footer.php'; ?>
