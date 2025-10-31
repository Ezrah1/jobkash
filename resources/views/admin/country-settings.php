<?php
// Get all countries with their publisher IDs
$countries = [];
if ($db) {
    try {
        $countries = $db->query("SELECT * FROM publisher_settings ORDER BY country_name ASC");
    } catch (Exception $e) {
        $countries = [];
    }
}
?>

<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Country Settings</h1>
        <p class="mt-2 text-gray-600">Manage Publisher IDs for different countries in the WhatJobs integration</p>
    </div>

    <!-- Add New Country Form -->
    <div class="bg-white shadow rounded-lg mb-8">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Add New Country</h2>
        </div>
        <div class="px-6 py-4">
            <form id="addCountryForm" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="country_code" class="block text-sm font-medium text-gray-700">Country Code</label>
                    <input type="text" id="country_code" name="country_code" 
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                           placeholder="e.g., US, CA, GB" maxlength="3" required>
                </div>
                <div>
                    <label for="country_name" class="block text-sm font-medium text-gray-700">Country Name</label>
                    <input type="text" id="country_name" name="country_name" 
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                           placeholder="e.g., United States" required>
                </div>
                <div>
                    <label for="publisher_id" class="block text-sm font-medium text-gray-700">Publisher ID</label>
                    <input type="text" id="publisher_id" name="publisher_id" 
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                           placeholder="e.g., 3359" required>
                </div>
                <div class="flex items-end">
                    <button type="submit" 
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                        Add Country
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Countries List -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Configured Countries</h2>
        </div>
        
        <?php if (!empty($countries)): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Country</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Publisher ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Updated</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($countries as $country): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?= htmlspecialchars($country['country_name']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <?= htmlspecialchars($country['country_code']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="font-mono"><?= htmlspecialchars($country['publisher_id']) ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $country['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                        <?= $country['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= date('M j, Y g:i A', strtotime($country['updated_at'])) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <button onclick="editCountry(<?= htmlspecialchars(json_encode($country)) ?>)" 
                                                class="text-blue-600 hover:text-blue-900">
                                            Edit
                                        </button>
                                        <button onclick="toggleCountryStatus('<?= $country['country_code'] ?>', <?= $country['is_active'] ? 'false' : 'true' ?>)" 
                                                class="<?= $country['is_active'] ? 'text-red-600 hover:text-red-900' : 'text-green-600 hover:text-green-900' ?>">
                                            <?= $country['is_active'] ? 'Disable' : 'Enable' ?>
                                        </button>
                                        <button onclick="testCountry('<?= $country['country_code'] ?>')" 
                                                class="text-purple-600 hover:text-purple-900">
                                            Test
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="px-6 py-8 text-center">
                <p class="text-gray-500">No countries configured yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bulk Actions -->
    <div class="mt-8 bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Bulk Actions</h2>
        </div>
        <div class="px-6 py-4">
            <div class="flex space-x-4">
                <button onclick="refreshAllJobs()" 
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Refresh All Jobs
                </button>
                <button onclick="clearAllCache()" 
                        class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Clear All Cache
                </button>
                <button onclick="exportSettings()" 
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Export Settings
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Country Modal -->
<div id="editCountryModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Edit Country</h3>
            </div>
            <form id="editCountryForm" class="px-6 py-4">
                <input type="hidden" id="edit_country_code" name="country_code">
                <div class="mb-4">
                    <label for="edit_country_name" class="block text-sm font-medium text-gray-700">Country Name</label>
                    <input type="text" id="edit_country_name" name="country_name" 
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm" required>
                </div>
                <div class="mb-4">
                    <label for="edit_publisher_id" class="block text-sm font-medium text-gray-700">Publisher ID</label>
                    <input type="text" id="edit_publisher_id" name="publisher_id" 
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm" required>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeEditModal()" 
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-200 hover:bg-gray-300 rounded-md">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-md">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Add Country Form
document.getElementById('addCountryForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    try {
        const response = await fetch('/api/admin/country-settings', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
});

// Edit Country Form
document.getElementById('editCountryForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    try {
        const response = await fetch('/api/admin/country-settings', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
});

// Edit Country Function
function editCountry(country) {
    document.getElementById('edit_country_code').value = country.country_code;
    document.getElementById('edit_country_name').value = country.country_name;
    document.getElementById('edit_publisher_id').value = country.publisher_id;
    document.getElementById('editCountryModal').classList.remove('hidden');
}

// Close Edit Modal
function closeEditModal() {
    document.getElementById('editCountryModal').classList.add('hidden');
}

// Toggle Country Status
async function toggleCountryStatus(countryCode, isActive) {
    try {
        const response = await fetch('/api/admin/country-settings', {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                country_code: countryCode,
                is_active: isActive
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

// Test Country
async function testCountry(countryCode) {
    try {
        const response = await fetch(`/api/admin/test-country?country_code=${countryCode}`);
        const result = await response.json();
        
        if (result.success) {
            alert(`Test successful! Found ${result.jobs_found} jobs for ${countryCode}`);
        } else {
            alert('Test failed: ' + result.message);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

// Refresh All Jobs
async function refreshAllJobs() {
    if (!confirm('This will refresh job listings for all countries. Continue?')) {
        return;
    }
    
    try {
        const response = await fetch('/api/admin/refresh-all-jobs', {
            method: 'POST'
        });
        const result = await response.json();
        
        if (result.success) {
            alert(`Successfully refreshed ${result.total_jobs} jobs across ${result.countries_processed} countries`);
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

// Clear All Cache
async function clearAllCache() {
    if (!confirm('This will clear all cached job data. Continue?')) {
        return;
    }
    
    try {
        const response = await fetch('/api/admin/clear-cache', {
            method: 'POST'
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Cache cleared successfully');
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

// Export Settings
function exportSettings() {
    window.location.href = '/api/admin/export-country-settings';
}
</script>
