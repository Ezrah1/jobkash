<?php include __DIR__ . '/../components/employer-unified-header.php'; ?>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 sm:mb-8">
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg p-4 sm:p-6 text-white">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <div class="mb-3 sm:mb-0">
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold mb-2">Company Updates</h1>
                        <p class="text-blue-100 text-sm sm:text-base">Share company news, hiring updates, and culture highlights with your followers.</p>
                    </div>
                    <div class="hidden md:block">
                        <div class="text-right">
                            <div class="text-xl sm:text-2xl font-bold">Updates</div>
                            <div class="text-xs sm:text-sm text-blue-100">Engagement</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create New Update -->
        <div class="mb-6 sm:mb-8">
            <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100">
                <div class="px-4 sm:px-6 py-4 sm:py-6">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-900 mb-4">Create New Update</h2>
                    <form class="space-y-4">
                        <div>
                            <label for="update-title" class="block text-sm font-medium text-gray-700 mb-2">Update Title</label>
                            <input type="text" id="update-title" name="title" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="e.g., We're hiring Data Analysts!">
                        </div>
                        <div>
                            <label for="update-content" class="block text-sm font-medium text-gray-700 mb-2">Content</label>
                            <textarea id="update-content" name="content" rows="4"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                      placeholder="Share your company news, hiring updates, or culture highlights..."></textarea>
                        </div>
                        <div class="flex items-center space-x-4">
                            <div class="flex items-center">
                                <input type="checkbox" id="featured" name="featured" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="featured" class="ml-2 text-sm text-gray-700">Featured Update</label>
                            </div>
                            <div class="flex items-center">
                                <input type="checkbox" id="hiring" name="hiring" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="hiring" class="ml-2 text-sm text-gray-700">Hiring Related</label>
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors">
                                Post Update
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Recent Updates -->
        <div class="mb-6 sm:mb-8">
            <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100">
                <div class="px-4 sm:px-6 py-4 sm:py-6">
                    <div class="flex items-center justify-between mb-4 sm:mb-6">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-900">Recent Updates</h2>
                        <div class="flex space-x-2">
                            <select class="text-sm border border-gray-300 rounded-md px-3 py-1 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option>All Updates</option>
                                <option>Featured</option>
                                <option>Hiring</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- No Updates State -->
                    <div class="text-center py-8 sm:py-12">
                        <svg class="w-12 h-12 sm:w-16 sm:h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <h3 class="text-sm sm:text-base font-medium text-gray-900 mb-2">No Updates Yet</h3>
                        <p class="text-xs sm:text-sm text-gray-500 mb-4">Start sharing company news and updates to engage with your followers.</p>
                        <button class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors">
                            Create Your First Update
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Engagement Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
            <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 p-4 sm:p-6">
                <div class="flex items-center">
                    <div class="h-8 w-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                        <svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-gray-900">0</div>
                        <div class="text-xs sm:text-sm text-gray-500">Total Updates</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 p-4 sm:p-6">
                <div class="flex items-center">
                    <div class="h-8 w-8 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                        <svg class="h-4 w-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-gray-900">0</div>
                        <div class="text-xs sm:text-sm text-gray-500">Total Likes</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 p-4 sm:p-6">
                <div class="flex items-center">
                    <div class="h-8 w-8 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
                        <svg class="h-4 w-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-gray-900">0</div>
                        <div class="text-xs sm:text-sm text-gray-500">Total Comments</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
