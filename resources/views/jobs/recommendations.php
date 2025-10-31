<?php
// Get user profile data for recommendations
$profile = $profile ?? [];
include __DIR__ . '/../components/jobseeker-unified-header.php'; 
?>

<!-- Job Recommendations Page -->
<div class="min-h-screen bg-gray-50">
    <!-- Page Header -->
    <div class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Recommended Jobs</h1>
                    <p class="text-gray-600 mt-1">Jobs tailored to your profile and preferences</p>
                </div>
                <div class="flex items-center space-x-4">
                    <button onclick="refreshRecommendations()" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50">
                        <svg class="h-4 w-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Include Job Recommendations Component -->
        <?php include __DIR__ . '/../components/job-recommendations.php'; ?>
    </div>
</div>

<script>
// Simple refresh functionality
function refreshRecommendations() {
    // Find the job recommendations component and trigger refresh
    const component = document.querySelector('[x-data*="jobRecommendations"]');
    if (component && component._x_dataStack && component._x_dataStack[0]) {
        component._x_dataStack[0].currentPage = 1;
        component._x_dataStack[0].loadRecommendations();
    }
}
</script>
