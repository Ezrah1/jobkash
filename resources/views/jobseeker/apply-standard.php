<?php
// Get job details and application questions
$jobId = $job['id'] ?? null;
if (!$jobId) {
    header("Location: " . $getAssetPath('/jobs'));
    exit;
}

// Get job application questions
$questions = [];
try {
    $questions = $db->query("
        SELECT * FROM job_application_questions 
        WHERE job_id = ? 
        ORDER BY id ASC
    ", [$jobId]);
} catch (Exception $e) {
    error_log("Error fetching application questions: " . $e->getMessage());
}

// Check if job supports easy apply
$supportsEasyApply = true;
try {
    $easyApplySettings = $db->queryOne("
        SELECT jeas.enable_easy_apply 
        FROM job_easy_apply_settings jeas
        WHERE jeas.job_id = ?
    ", [$jobId]);
    $supportsEasyApply = $easyApplySettings ? (bool)$easyApplySettings['enable_easy_apply'] : true;
} catch (Exception $e) {
    error_log("Error checking easy apply support: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($job['title']) ?> - Apply Now | Jobkash</title>
    <meta name="description" content="Apply for <?= htmlspecialchars($job['title']) ?> at <?= htmlspecialchars($company['name']) ?>">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Favicon -->
    <?php include __DIR__ . '/../components/favicon.php'; ?>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <?php include __DIR__ . '/../components/standard-header.php'; ?>

    <div class="min-h-screen pt-16">
        <div class="max-w-4xl mx-auto px-4 py-8">
            <!-- Job Header -->
            <div class="bg-white rounded-lg shadow-sm border p-6 mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex-1">
                        <h1 class="text-2xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($job['title']) ?></h1>
                        <div class="flex flex-wrap items-center text-sm text-gray-600 mb-4">
                            <span class="flex items-center mr-4 mb-2">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                                <?= htmlspecialchars($company['name']) ?>
                            </span>
                            <span class="flex items-center mr-4 mb-2">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <?= htmlspecialchars($job['location']) ?>
                            </span>
                            <span class="flex items-center mr-4 mb-2">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <?= htmlspecialchars($job['job_type']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-3">
                        <?php if ($supportsEasyApply): ?>
                        <button onclick="easyApply(<?= $jobId ?>)" class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-medium transition-colors">
                            Easy Apply
                        </button>
                        <?php endif; ?>
                        <button onclick="window.history.back()" class="border border-gray-300 hover:bg-gray-50 text-gray-700 px-6 py-3 rounded-lg font-medium transition-colors">
                            Back to Job
                        </button>
                    </div>
                </div>
            </div>

            <!-- Application Form -->
            <div class="bg-white rounded-lg shadow-sm border p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-6">Application Form</h2>
                
                <form id="applicationForm" enctype="multipart/form-data">
                    <div class="space-y-6">
                        <!-- Custom Questions -->
                        <?php if (!empty($questions)): ?>
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Application Questions</h3>
                            <div class="space-y-4">
                                <?php foreach ($questions as $question): ?>
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <?= htmlspecialchars($question['question_text']) ?>
                                        <?php if ($question['is_required']): ?>
                                        <span class="text-red-500">*</span>
                                        <?php endif; ?>
                                    </label>
                                    
                                    <?php if ($question['question_type'] === 'text'): ?>
                                    <input type="text" 
                                           name="custom_responses[<?= $question['id'] ?>]" 
                                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                           <?= $question['is_required'] ? 'required' : '' ?>>
                                    
                                    <?php elseif ($question['question_type'] === 'textarea'): ?>
                                    <textarea name="custom_responses[<?= $question['id'] ?>]" 
                                              rows="4" 
                                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                              <?= $question['is_required'] ? 'required' : '' ?>></textarea>
                                    
                                    <?php elseif ($question['question_type'] === 'select'): ?>
                                    <select name="custom_responses[<?= $question['id'] ?>]" 
                                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                            <?= $question['is_required'] ? 'required' : '' ?>>
                                        <option value="">Select an option</option>
                                        <?php 
                                        $options = json_decode($question['options'], true);
                                        if ($options): 
                                            foreach ($options as $option): 
                                        ?>
                                        <option value="<?= htmlspecialchars($option) ?>"><?= htmlspecialchars($option) ?></option>
                                        <?php 
                                            endforeach; 
                                        endif; 
                                        ?>
                                    </select>
                                    
                                    <?php elseif ($question['question_type'] === 'number'): ?>
                                    <input type="number" 
                                           name="custom_responses[<?= $question['id'] ?>]" 
                                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                           <?= $question['is_required'] ? 'required' : '' ?>>
                                    
                                    <?php elseif ($question['question_type'] === 'file'): ?>
                                    <input type="file" 
                                           name="attachments[]" 
                                           accept=".pdf,.doc,.docx,.txt"
                                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                           <?= $question['is_required'] ? 'required' : '' ?>>
                                    <p class="mt-1 text-sm text-gray-500">Accepted formats: PDF, DOC, DOCX, TXT (Max 10MB)</p>
                                    
                                    <?php elseif ($question['question_type'] === 'checkbox'): ?>
                                    <div class="mt-2 space-y-2">
                                        <?php 
                                        $options = json_decode($question['options'], true);
                                        if ($options): 
                                            foreach ($options as $option): 
                                        ?>
                                        <label class="flex items-center">
                                            <input type="checkbox" 
                                                   name="custom_responses[<?= $question['id'] ?>][]" 
                                                   value="<?= htmlspecialchars($option) ?>"
                                                   class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                            <span class="ml-2 text-sm text-gray-700"><?= htmlspecialchars($option) ?></span>
                                        </label>
                                        <?php 
                                            endforeach; 
                                        endif; 
                                        ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Additional Notes -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Additional Notes (Optional)
                            </label>
                            <textarea name="additional_notes" 
                                      rows="4" 
                                      class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                      placeholder="Any additional information you'd like to share..."></textarea>
                        </div>

                        <!-- File Attachments -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Additional Documents (Optional)
                            </label>
                            <input type="file" 
                                   name="attachments[]" 
                                   multiple
                                   accept=".pdf,.doc,.docx,.txt"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <p class="mt-1 text-sm text-gray-500">You can upload multiple files. Accepted formats: PDF, DOC, DOCX, TXT (Max 10MB each)</p>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="mt-8 flex justify-end space-x-3">
                        <button type="button" 
                                onclick="window.history.back()" 
                                class="px-6 py-3 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-6 py-3 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Submit Application
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    // Application form handling
    document.getElementById('applicationForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.textContent = 'Submitting...';
        submitBtn.disabled = true;

        try {
            const formData = new FormData(e.target);
            formData.append('job_id', <?= $jobId ?>);

            const response = await fetch('/api/applications/standard', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showNotification('Application submitted successfully!', 'success');
                
                // Redirect to applications page after a short delay
                setTimeout(() => {
                    window.location.href = '/jobseeker/applications';
                }, 2000);
            } else {
                throw new Error(data.error || 'Failed to submit application');
            }

        } catch (error) {
            console.error('Application submission error:', error);
            showNotification(error.message || 'Failed to submit application', 'error');
            
            // Reset button
            submitBtn.textContent = originalText;
            submitBtn.disabled = false;
        }
    });

    // Easy Apply functionality
    async function easyApply(jobId) {
        try {
            const response = await fetch('/api/applications/easy-apply', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    job_id: jobId
                })
            });

            const data = await response.json();

            if (data.success) {
                showNotification('Easy Apply submitted successfully!', 'success');
                
                // Redirect to applications page after a short delay
                setTimeout(() => {
                    window.location.href = '/jobseeker/applications';
                }, 2000);
            } else {
                throw new Error(data.error || 'Failed to submit Easy Apply');
            }

        } catch (error) {
            console.error('Easy apply error:', error);
            showNotification(error.message || 'Failed to submit Easy Apply', 'error');
        }
    }

    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500';
        
        notification.className = `fixed top-4 right-4 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg z-50`;
        notification.textContent = message;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }
    </script>
</body>
</html>
