<?php include __DIR__ . '/components/public-header.php'; ?>
    <!-- Header -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex items-center">
                    <a href="<?= $getAssetPath('/') ?>" class="text-2xl font-bold text-blue-600">
                        Jobkash
                    </a>
                </div>
                
                <!-- Navigation -->
                <nav class="hidden md:flex space-x-8">
                    <a href="<?= $getAssetPath('/') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Home</a>
                    <a href="<?= $getAssetPath('/jobs') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Jobs</a>
                    <a href="<?= $getAssetPath('/companies') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Companies</a>
                    <a href="<?= $getAssetPath('/about') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">About</a>
                </nav>
                
                <!-- User Menu -->
                <div class="flex items-center space-x-4">
                    <?php if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])): ?>
                        <div class="relative" x-data="{ userMenuOpen: false }">
                            <button @click="userMenuOpen = !userMenuOpen" class="flex items-center space-x-2 text-gray-700 hover:text-blue-600">
                                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                                    <span class="text-white text-sm font-medium">
                                        <?php 
                                        $displayName = '';
                                        if (($_SESSION['user_role'] ?? '') === 'employer') {
                                            // For employers, show company name
                                            $displayName = $_SESSION['company_name'] ?? 'Company';
                                        } else {
                                            // For job seekers and admins, show first name
                                            $displayName = $_SESSION['user_name'] ?? 'User';
                                            // Extract first name if it's a full name
                                            if (strpos($displayName, ' ') !== false) {
                                                $displayName = explode(' ', $displayName)[0];
                                            }
                                        }
                                        echo strtoupper(substr($displayName, 0, 1));
                                        ?>
                                    </span>
                                </div>
                                <span class="text-sm font-medium">
                                    <?php 
                                    if (($_SESSION['user_role'] ?? '') === 'employer') {
                                        echo htmlspecialchars($_SESSION['company_name'] ?? 'Company');
                                    } else {
                                        $firstName = $_SESSION['user_name'] ?? 'User';
                                        if (strpos($firstName, ' ') !== false) {
                                            $firstName = explode(' ', $firstName)[0];
                                        }
                                        echo htmlspecialchars($firstName);
                                    }
                                    ?>
                                </span>
                            </button>
                            
                            <div x-show="userMenuOpen" @click.away="userMenuOpen = false" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50">
                                <?php if (($_SESSION['user_role'] ?? '') === 'employer'): ?>
                                    <a href="<?= $getAssetPath('/employer/dashboard') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Dashboard</a>
                                    <a href="<?= $getAssetPath('/create-job') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Post Job</a>
                                    <a href="<?= $getAssetPath('/manage-jobs') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Manage Jobs</a>
                                <?php elseif (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                                    <a href="<?= $getAssetPath('/admin/dashboard') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Admin Dashboard</a>
                                <?php else: ?>
                                    <a href="<?= $getAssetPath('/jobseeker/dashboard') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Dashboard</a>
                                    <a href="<?= $getAssetPath('/profile') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                                <?php endif; ?>
                                <a href="<?= $getAssetPath('/auth/logout') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?= $getAssetPath('/auth/login') ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Login</a>
                        <a href="<?= $getAssetPath('/auth/register') ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">Contact Us</h1>
            <p class="text-xl text-gray-600">We'd love to hear from you</p>
        </div>
        
        <div class="bg-white rounded-lg shadow-lg p-8">
            <form class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Name</label>
                        <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                    <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Message</label>
                    <textarea rows="6" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-4 rounded-lg transition-colors">
                    Send Message
                </button>
            </form>
        </div>
    </main>
    
    <?php include __DIR__ . '/components/footer.php'; ?>
</body>
</html>
