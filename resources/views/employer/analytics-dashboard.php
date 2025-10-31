<?php include __DIR__ . '/../components/employer-unified-header.php'; ?>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 sm:mb-8">
            <div class="bg-gradient-to-r from-green-600 to-blue-600 rounded-lg p-4 sm:p-6 text-white">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <div class="mb-3 sm:mb-0">
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold mb-2">Company Analytics</h1>
                        <p class="text-green-100 text-sm sm:text-base">Track your company's performance and engagement metrics.</p>
                    </div>
                    <div class="hidden md:block">
                        <div class="text-right">
                            <div class="text-xl sm:text-2xl font-bold">Analytics</div>
                            <div class="text-xs sm:text-sm text-green-100">Performance</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Key Metrics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6 mb-6 sm:mb-8">
            <!-- Company Followers -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-blue-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Company Followers</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900">0</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Views -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-green-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Profile Views</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900">0</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Job Applications -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-purple-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Applications</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900">0</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Engagement Rate -->
            <div class="bg-white overflow-hidden shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100 hover:shadow-md sm:hover:shadow-xl transition-shadow duration-300">
                <div class="p-3 sm:p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <div class="flex-shrink-0 mb-2 sm:mb-0 sm:mr-3 lg:mr-4">
                            <div class="h-8 w-8 sm:h-10 sm:w-10 lg:h-12 lg:w-12 bg-yellow-100 rounded-lg flex items-center justify-center mx-auto sm:mx-0">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5 lg:h-6 lg:w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <dl>
                                <dt class="text-xs sm:text-sm font-medium text-gray-500 truncate">Engagement</dt>
                                <dd class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900">0%</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mb-6 sm:mb-8">
            <!-- Profile Views Over Time -->
            <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100">
                <div class="px-4 sm:px-6 py-4 sm:py-6">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-900 mb-4">Profile Views Over Time</h3>
                    <div class="h-64 flex items-center justify-center bg-gray-50 rounded-lg">
                        <div class="text-center">
                            <svg class="w-12 h-12 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            <p class="text-sm text-gray-500">No data available yet</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Job Performance -->
            <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100">
                <div class="px-4 sm:px-6 py-4 sm:py-6">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-900 mb-4">Job Performance</h3>
                    <div class="h-64 flex items-center justify-center bg-gray-50 rounded-lg">
                        <div class="text-center">
                            <svg class="w-12 h-12 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                            </svg>
                            <p class="text-sm text-gray-500">No jobs posted yet</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="bg-white shadow-sm sm:shadow-lg rounded-lg sm:rounded-xl border border-gray-100">
            <div class="px-4 sm:px-6 py-4 sm:py-6">
                <h3 class="text-base sm:text-lg font-semibold text-gray-900 mb-4">Recent Activity</h3>
                
                <!-- No Activity State -->
                <div class="text-center py-8 sm:py-12">
                    <svg class="w-12 h-12 sm:w-16 sm:h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <h4 class="text-sm sm:text-base font-medium text-gray-900 mb-2">No Activity Yet</h4>
                    <p class="text-xs sm:text-sm text-gray-500 mb-4">Start posting jobs and updates to see your analytics data here.</p>
                    <div class="flex flex-col sm:flex-row gap-2 justify-center">
                        <a href="<?= $getAssetPath('/create-job') ?>" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors text-sm">
                            Post Your First Job
                        </a>
                        <a href="<?= $getAssetPath('/employer/company-updates') ?>" class="bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors text-sm">
                            Create Company Update
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tips Section -->
        <div class="mt-6 sm:mt-8 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-4 sm:p-6">
            <h3 class="text-sm sm:text-base font-semibold text-gray-900 mb-3">💡 Improve Your Analytics</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <div class="h-6 w-6 bg-blue-100 rounded-full flex items-center justify-center">
                            <span class="text-xs font-bold text-blue-600">1</span>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-medium text-gray-900">Complete Your Profile</h4>
                        <p class="text-xs text-gray-600">Add company culture, team members, and social links to attract more profile views.</p>
                    </div>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <div class="h-6 w-6 bg-blue-100 rounded-full flex items-center justify-center">
                            <span class="text-xs font-bold text-blue-600">2</span>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-medium text-gray-900">Post Regular Updates</h4>
                        <p class="text-xs text-gray-600">Share company news and hiring updates to increase engagement and followers.</p>
                    </div>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <div class="h-6 w-6 bg-blue-100 rounded-full flex items-center justify-center">
                            <span class="text-xs font-bold text-blue-600">3</span>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-medium text-gray-900">Use Job Tags</h4>
                        <p class="text-xs text-gray-600">Add relevant tags to your job postings to improve visibility and attract more applications.</p>
                    </div>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <div class="h-6 w-6 bg-blue-100 rounded-full flex items-center justify-center">
                            <span class="text-xs font-bold text-blue-600">4</span>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-medium text-gray-900">Monitor Performance</h4>
                        <p class="text-xs text-gray-600">Check this dashboard regularly to track your progress and optimize your strategy.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
