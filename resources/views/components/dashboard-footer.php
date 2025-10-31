    </div>

    <!-- Dashboard Footer -->
    <footer class="bg-gray-800 text-white mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-lg font-semibold mb-4">Jobkash</h3>
                    <p class="text-gray-300">Find your dream job with our comprehensive job board platform.</p>
                </div>
                
                <div>
                    <h4 class="text-md font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="<?= $getAssetPath('/jobs') ?>" class="text-gray-300 hover:text-white">Browse Jobs</a></li>
                        <li><a href="<?= $getAssetPath('/companies') ?>" class="text-gray-300 hover:text-white">Companies</a></li>
                        <li><a href="<?= $getAssetPath('/about') ?>" class="text-gray-300 hover:text-white">About Us</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-md font-semibold mb-4">Support</h4>
                    <ul class="space-y-2">
                        <li><a href="<?= $getAssetPath('/contact') ?>" class="text-gray-300 hover:text-white">Contact</a></li>
                        <li><a href="<?= $getAssetPath('/privacy') ?>" class="text-gray-300 hover:text-white">Privacy Policy</a></li>
                        <li><a href="<?= $getAssetPath('/terms') ?>" class="text-gray-300 hover:text-white">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-md font-semibold mb-4">Dashboard</h4>
                    <ul class="space-y-2">
                        <li><a href="<?= $getAssetPath('/') ?>" class="text-gray-300 hover:text-white">Home</a></li>
                        <li><a href="<?= $getAssetPath('/auth/logout') ?>" class="text-gray-300 hover:text-white">Logout</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-8 text-center">
                <p class="text-gray-300">&copy; <?= date('Y') ?> Jobkash. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript for interactive features -->
    <script>
        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 p-4 rounded-md shadow-lg ${
                type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' :
                type === 'error' ? 'bg-red-100 text-red-800 border border-red-200' :
                'bg-blue-100 text-blue-800 border border-blue-200'
            }`;
            notification.textContent = message;

            // Add to page
            document.body.appendChild(notification);

            // Remove after 3 seconds
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>
</body>
</html>
