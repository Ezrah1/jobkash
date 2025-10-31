<?php 
// Set variables for the header component
$dashboardData = [
    'user_name' => $userName ?? 'Admin',
    'company_name' => 'Jobkash Admin'
];
include __DIR__ . '/../components/admin-unified-header.php'; 
?>
    
    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">System Logs</h1>
            <p class="text-gray-600">Monitor system activity and debug information</p>
        </div>
        
        <!-- Log Type Filter -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex items-center space-x-4">
                <label class="text-sm font-medium text-gray-700">Log Type:</label>
                <select id="logTypeSelect" class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="activity" <?= ($type ?? 'activity') === 'activity' ? 'selected' : '' ?>>Activity Logs</option>
                    <option value="api" <?= ($type ?? 'activity') === 'api' ? 'selected' : '' ?>>API Logs</option>
                    <option value="error" <?= ($type ?? 'activity') === 'error' ? 'selected' : '' ?>>Error Logs</option>
                </select>
                <button onclick="updateLogs()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Filter
                </button>
                <button onclick="clearLogs()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Clear Logs
                </button>
            </div>
        </div>
        
        <!-- Logs Table -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-lg font-medium text-gray-900">
                    <?= ucfirst($type ?? 'activity') ?> Logs (<?= number_format($totalLogs ?? 0) ?>)
                </h3>
                <div class="flex space-x-2">
                    <button onclick="exportLogs('csv')" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium transition-colors">
                        Export CSV
                    </button>
                    <button onclick="refreshLogs()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium transition-colors">
                        Refresh
                    </button>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Level</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP Address</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($logs)): ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= date('M j, Y H:i:s', strtotime($log['created_at'] ?? 'now')) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            <?php
                                            $level = $log['level'] ?? 'info';
                                            switch ($level) {
                                                case 'error':
                                                    echo 'bg-red-100 text-red-800';
                                                    break;
                                                case 'warning':
                                                    echo 'bg-yellow-100 text-yellow-800';
                                                    break;
                                                case 'info':
                                                    echo 'bg-blue-100 text-blue-800';
                                                    break;
                                                default:
                                                    echo 'bg-gray-100 text-gray-800';
                                            }
                                            ?>">
                                            <?= strtoupper($level) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <div class="max-w-xs truncate">
                                            <?= htmlspecialchars($log['message'] ?? 'N/A') ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?= htmlspecialchars($log['username'] ?? 'System') ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button onclick="viewLogDetails(<?= htmlspecialchars(json_encode($log)) ?>)" 
                                                class="text-blue-600 hover:text-blue-900">
                                            View Details
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No logs found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if (($totalPages ?? 0) > 1): ?>
                <div class="px-6 py-4 border-t border-gray-200">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Showing page <?= $page ?? 1 ?> of <?= $totalPages ?? 1 ?>
                        </div>
                        <div class="flex space-x-2">
                            <?php if (($page ?? 1) > 1): ?>
                                <a href="?page=<?= ($page ?? 1) - 1 ?>&type=<?= urlencode($type ?? 'activity') ?>" 
                                   class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    Previous
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, ($page ?? 1) - 2); $i <= min($totalPages ?? 1, ($page ?? 1) + 2); $i++): ?>
                                <a href="?page=<?= $i ?>&type=<?= urlencode($type ?? 'activity') ?>" 
                                   class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium <?= $i === ($page ?? 1) ? 'bg-blue-600 text-white' : 'text-gray-700 hover:bg-gray-50' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if (($page ?? 1) < ($totalPages ?? 1)): ?>
                                <a href="?page=<?= ($page ?? 1) + 1 ?>&type=<?= urlencode($type ?? 'activity') ?>" 
                                   class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    Next
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Log Details Modal -->
    <div id="logModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Log Details</h3>
                    <button onclick="closeLogModal()" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div id="logDetails" class="space-y-4">
                    <!-- Log details will be populated here -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
        function updateLogs() {
            const type = document.getElementById('logTypeSelect').value;
            window.location.href = `?type=${type}`;
        }
        
        function refreshLogs() {
            location.reload();
        }
        
        function exportLogs(format) {
            const type = document.getElementById('logTypeSelect').value;
            window.open(`/admin/api?action=export_data&type=logs&format=${format}&log_type=${type}`, '_blank');
        }
        
        function clearLogs() {
            if (confirm('Are you sure you want to clear all logs? This action cannot be undone.')) {
                fetch('/admin/api?action=clear_logs', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.error || 'Failed to clear logs'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while clearing logs');
                });
            }
        }
        
        function viewLogDetails(log) {
            const modal = document.getElementById('logModal');
            const details = document.getElementById('logDetails');
            
            details.innerHTML = `
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Timestamp</label>
                        <p class="text-sm text-gray-900">${log.created_at || 'N/A'}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Level</label>
                        <p class="text-sm text-gray-900">${log.level || 'N/A'}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">User</label>
                        <p class="text-sm text-gray-900">${log.username || 'System'}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">IP Address</label>
                        <p class="text-sm text-gray-900">${log.ip_address || 'N/A'}</p>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Message</label>
                    <p class="text-sm text-gray-900 whitespace-pre-wrap">${log.message || 'N/A'}</p>
                </div>
                ${log.context ? `
                <div>
                    <label class="block text-sm font-medium text-gray-700">Context</label>
                    <pre class="text-sm text-gray-900 bg-gray-100 p-2 rounded overflow-x-auto">${JSON.stringify(log.context, null, 2)}</pre>
                </div>
                ` : ''}
            `;
            
            modal.classList.remove('hidden');
        }
        
        function closeLogModal() {
            document.getElementById('logModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        document.getElementById('logModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeLogModal();
            }
        });
    </script>
</body>
</html>
