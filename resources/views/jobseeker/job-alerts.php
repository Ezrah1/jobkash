<?php 
// Set variables for the header component
$dashboardData = [
    'user_name' => $userName ?? 'Job Seeker',
    'profile_slug' => $profileSlug ?? null
];
include __DIR__ . '/../components/jobseeker-unified-header.php'; 
?>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8" x-data="{ activeFilter: 'all' }">
        <!-- Page Header -->
        <div class="mb-6 sm:mb-8">
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900">Job Alerts</h1>
            <p class="mt-2 text-sm sm:text-base text-gray-600">Manage your job search notifications</p>
        </div>

        <!-- Filter Tabs and Create Button -->
        <div class="mb-4 sm:mb-6">
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center space-y-4 sm:space-y-0">
                <div class="border-b border-gray-200">
                    <nav class="-mb-px flex flex-wrap sm:flex-nowrap space-x-2 sm:space-x-8 overflow-x-auto">
                        <?php 
                        $allCount = count($jobAlerts ?? []);
                        $activeCount = count(array_filter($jobAlerts ?? [], function($alert) { 
                            return ($alert['is_active'] ?? 1) == 1; 
                        }));
                        $inactiveCount = count(array_filter($jobAlerts ?? [], function($alert) { 
                            return ($alert['is_active'] ?? 1) == 0; 
                        }));
                        ?>
                        <button @click="activeFilter = 'all'" 
                                :class="activeFilter === 'all' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-2 sm:px-1 border-b-2 font-medium text-xs sm:text-sm">
                            All Alerts (<?= $allCount ?>)
                        </button>
                        <button @click="activeFilter = 'active'" 
                                :class="activeFilter === 'active' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-2 sm:px-1 border-b-2 font-medium text-xs sm:text-sm">
                            Active (<?= $activeCount ?>)
                        </button>
                        <button @click="activeFilter = 'inactive'" 
                                :class="activeFilter === 'inactive' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-2 sm:px-1 border-b-2 font-medium text-xs sm:text-sm">
                            Inactive (<?= $inactiveCount ?>)
                        </button>
                    </nav>
                </div>
                <button onclick="openCreateAlertModal()" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-3 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors">
                    Create New Alert
                </button>
            </div>
        </div>

        <!-- Job Alerts List -->
        <div class="space-y-4 sm:space-y-6">
            <?php if (isset($jobAlerts) && !empty($jobAlerts)): ?>
                <?php foreach ($jobAlerts as $alert): ?>
                <?php 
                $isActive = ($alert['is_active'] ?? 1) == 1;
                ?>
                <div x-show="activeFilter === 'all' || (activeFilter === 'active' && <?= $isActive ? 'true' : 'false' ?>) || (activeFilter === 'inactive' && <?= $isActive ? 'false' : 'true' ?>)"
                     class="bg-white border border-gray-200 rounded-lg p-4 sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex-1 mb-3 sm:mb-0">
                            <div class="flex items-start space-x-3 mb-3">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4.828 7l2.586 2.586a2 2 0 002.828 0L12.828 7H4.828z"></path>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-base sm:text-lg font-semibold text-gray-900 truncate">
                                        <?= htmlspecialchars(!empty($alert['name']) ? $alert['name'] : 'Job Alert #' . ($alert['id'] ?? '')) ?>
                                    </h3>
                                    <p class="text-xs sm:text-sm text-gray-600">
                                        <?= ($alert['frequency'] ?? 'daily') === 'daily' ? 'Daily' : (($alert['frequency'] ?? 'daily') === 'weekly' ? 'Weekly' : 'Monthly') ?> alerts
                                    </p>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 mb-4">
                                <div>
                                    <span class="text-xs sm:text-sm font-medium text-gray-500">Keywords:</span>
                                    <p class="text-xs sm:text-sm text-gray-900 truncate"><?= htmlspecialchars($alert['keywords'] ?? 'Any') ?></p>
                                </div>
                                <div>
                                    <span class="text-xs sm:text-sm font-medium text-gray-500">Location:</span>
                                    <p class="text-xs sm:text-sm text-gray-900 truncate"><?= htmlspecialchars($alert['location'] ?? 'Any') ?></p>
                                </div>
                                <div>
                                    <span class="text-xs sm:text-sm font-medium text-gray-500">Job Type:</span>
                                    <p class="text-xs sm:text-sm text-gray-900 truncate"><?= ucfirst(str_replace('_', ' ', $alert['job_types'] ?? 'Any')) ?></p>
                                </div>
                            </div>
                            
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-2 sm:space-y-0">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:space-x-4 space-y-1 sm:space-y-0">
                                    <span class="text-xs text-gray-500">
                                        Created: <?= !empty($alert['created_at']) ? date('M j, Y', strtotime($alert['created_at'])) : 'Unknown' ?>
                                    </span>
                                    <span class="text-xs text-gray-500">
                                        Last sent: <?= !empty($alert['last_sent_at']) ? date('M j, Y', strtotime($alert['last_sent_at'])) : 'Never' ?>
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?= ($alert['is_active'] ?? false) ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' ?>">
                                        <?= ($alert['is_active'] ?? false) ? 'Active' : 'Inactive' ?>
                                    </span>
                                </div>
                                <div class="flex flex-col sm:flex-row sm:items-center sm:space-x-2 space-y-2 sm:space-y-0">
                                    <button onclick="toggleAlert(<?= $alert['id'] ?? 0 ?>, <?= ($alert['is_active'] ?? false) ? 'false' : 'true' ?>)" 
                                            class="w-full sm:w-auto text-xs sm:text-sm px-3 py-1 rounded <?= ($alert['is_active'] ?? false) ? 'text-orange-600 hover:text-orange-500 bg-orange-50 hover:bg-orange-100' : 'text-green-600 hover:text-green-500 bg-green-50 hover:bg-green-100' ?> transition-colors">
                                        <?= ($alert['is_active'] ?? false) ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                    <button onclick="editAlert(<?= $alert['id'] ?? 0 ?>)" class="w-full sm:w-auto text-xs sm:text-sm px-3 py-1 rounded text-blue-600 hover:text-blue-500 bg-blue-50 hover:bg-blue-100 transition-colors">
                                        Edit
                                    </button>
                                    <button onclick="deleteAlert(<?= $alert['id'] ?? 0 ?>)" class="w-full sm:w-auto text-xs sm:text-sm px-3 py-1 rounded text-red-600 hover:text-red-500 bg-red-50 hover:bg-red-100 transition-colors">
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-8 sm:py-12 bg-white shadow-sm sm:shadow rounded-lg">
                    <svg class="mx-auto h-10 w-10 sm:h-12 sm:w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4.828 7l2.586 2.586a2 2 0 002.828 0L12.828 7H4.828z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm sm:text-base font-medium text-gray-900">No job alerts</h3>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500">Create your first job alert to get notified about new opportunities.</p>
                    <div class="mt-4 sm:mt-6">
                        <button onclick="openCreateAlertModal()" class="inline-flex items-center px-3 sm:px-4 py-2 border border-transparent shadow-sm text-xs sm:text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                            Create Job Alert
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Create/Edit Alert Modal -->
    <div id="alertModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-4 sm:top-20 mx-auto p-4 sm:p-5 border w-11/12 sm:w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-base sm:text-lg font-medium text-gray-900 mb-3 sm:mb-4" id="modalTitle">Create Job Alert</h3>
                <form id="alertForm">
                    <div class="mb-3 sm:mb-4">
                        <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Alert Name</label>
                        <input type="text" id="alertName" name="name" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-sm" required>
                    </div>
                    <div class="mb-3 sm:mb-4">
                        <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Keywords</label>
                        <input type="text" id="alertKeywords" name="keywords" placeholder="e.g., software engineer, developer" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-sm" required>
                    </div>
                    <div class="mb-3 sm:mb-4">
                        <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Location</label>
                        <input type="text" id="alertLocation" name="location" placeholder="e.g., New York, Remote" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-sm">
                    </div>
                    <div class="mb-3 sm:mb-4">
                        <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Job Type</label>
                        <select id="alertJobType" name="job_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-sm">
                            <option value="">Any</option>
                            <option value="full_time">Full Time</option>
                            <option value="part_time">Part Time</option>
                            <option value="contract">Contract</option>
                            <option value="internship">Internship</option>
                        </select>
                    </div>
                    <div class="mb-3 sm:mb-4">
                        <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Frequency</label>
                        <select id="alertFrequency" name="frequency" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-sm">
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                    <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-3">
                        <button type="button" onclick="closeAlertModal()" class="w-full sm:w-auto px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 text-sm sm:text-sm transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="w-full sm:w-auto px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 text-sm sm:text-sm transition-colors">
                            Save Alert
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript for interactive features -->
    <script>
        let currentAlertId = null;

        function openCreateAlertModal() {
            currentAlertId = null;
            document.getElementById('modalTitle').textContent = 'Create Job Alert';
            document.getElementById('alertForm').reset();
            document.getElementById('alertModal').classList.remove('hidden');
        }

        function editAlert(alertId) {
            currentAlertId = alertId;
            document.getElementById('modalTitle').textContent = 'Edit Job Alert';
            // TODO: Load alert data into form
            document.getElementById('alertModal').classList.remove('hidden');
        }

        function closeAlertModal() {
            document.getElementById('alertModal').classList.add('hidden');
            currentAlertId = null;
        }

        function toggleAlert(alertId, isActive) {
            fetch('<?= $getAssetPath('/api/toggle-job-alert') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    alert_id: alertId,
                    is_active: isActive
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(isActive === 'true' ? 'Alert activated' : 'Alert deactivated', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to update alert', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to update alert. Please try again.', 'error');
            });
        }

        function deleteAlert(alertId) {
            if (!confirm('Are you sure you want to delete this job alert?')) {
                return;
            }

            fetch('<?= $getAssetPath('/api/delete-job-alert') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    alert_id: alertId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Job alert deleted', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to delete alert', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to delete alert. Please try again.', 'error');
            });
        }

        // Handle form submission
        document.getElementById('alertForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            if (currentAlertId) {
                data.alert_id = currentAlertId;
            }

            fetch('<?= $getAssetPath('/api/save-job-alert') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(currentAlertId ? 'Alert updated' : 'Alert created', 'success');
                    closeAlertModal();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to save alert', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to save alert. Please try again.', 'error');
            });
        });

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 p-4 rounded-md shadow-lg ${
                type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' :
                type === 'error' ? 'bg-red-100 text-red-800 border border-red-200' :
                'bg-blue-100 text-blue-800 border border-blue-200'
            }`;
            notification.textContent = message;

            document.body.appendChild(notification);

            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>

<?php include __DIR__ . '/../components/dashboard-footer.php'; ?>
