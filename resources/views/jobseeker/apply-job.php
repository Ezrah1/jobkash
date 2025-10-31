<?php include __DIR__ . '/../components/jobseeker-unified-header.php'; ?>

<div class="min-h-screen bg-gray-50">
    <!-- Main Content -->
    <div class="max-w-4xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-6 sm:mb-8">
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900">Apply for Job</h1>
            <p class="mt-2 text-sm sm:text-base text-gray-600">Complete your application and submit your resume</p>
        </div>

        <!-- Job Information Card -->
        <div class="bg-white shadow-sm sm:shadow rounded-lg mb-6 sm:mb-8">
            <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex-1">
                        <h2 class="text-lg sm:text-xl font-semibold text-gray-900"><?= htmlspecialchars($job['title']) ?></h2>
                        <p class="mt-1 text-sm sm:text-base text-gray-600"><?= htmlspecialchars($company['name']) ?></p>
                        <div class="mt-2 flex flex-col sm:flex-row sm:items-center sm:space-x-4 space-y-1 sm:space-y-0">
                            <span class="text-xs sm:text-sm text-gray-500">📍 <?= htmlspecialchars($job['location']) ?></span>
                            <span class="text-xs sm:text-sm text-gray-500">⏰ <?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?></span>
                            <span class="text-xs sm:text-sm text-gray-500">💰 <?= htmlspecialchars($job['salary_range'] ?? 'Salary not specified') ?></span>
                        </div>
                    </div>
                    <div class="mt-4 sm:mt-0">
                        <img src="<?= htmlspecialchars($company['logo'] ?? '/assets/images/default-company.png') ?>" 
                             alt="<?= htmlspecialchars($company['name']) ?>" 
                             class="h-12 w-12 sm:h-16 sm:w-16 rounded-lg object-cover">
                    </div>
                </div>
            </div>
        </div>

        <!-- Application Form -->
        <div class="bg-white shadow-sm sm:shadow rounded-lg">
            <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                <form id="jobApplicationForm" enctype="multipart/form-data" class="space-y-4 sm:space-y-6">
                    <input type="hidden" name="job_id" value="<?= htmlspecialchars($job['id']) ?>">
                    <input type="hidden" name="source" value="website">

                    <!-- Resume Upload Section -->
                    <div class="border-b border-gray-200 pb-4 sm:pb-6">
                        <h3 class="text-base sm:text-lg font-medium text-gray-900 mb-3 sm:mb-4">Resume</h3>
                        
                        <!-- Current Resume -->
                        <div id="currentResumeSection" class="mb-4" style="display: none;">
                            <div class="bg-green-50 border border-green-200 rounded-lg p-3 sm:p-4">
                                <div class="flex items-center">
                                    <svg class="h-5 w-5 text-green-400 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                    </svg>
                                    <span class="text-sm font-medium text-green-800">Current Resume: <span id="currentResumeName"></span></span>
                                </div>
                                <p class="text-xs text-green-600 mt-1">You can upload a new resume to replace the current one</p>
                            </div>
                        </div>

                        <!-- Resume Upload -->
                        <div class="space-y-3">
                            <label for="resume_file" class="block text-xs sm:text-sm font-medium text-gray-700">
                                Upload Resume <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-gray-400 transition-colors">
                                <div class="space-y-1 text-center">
                                    <svg class="mx-auto h-8 w-8 sm:h-12 sm:w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <div class="flex text-xs sm:text-sm text-gray-600">
                                        <label for="resume_file" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-blue-500">
                                            <span>Upload a file</span>
                                            <input id="resume_file" name="resume_file" type="file" class="sr-only" accept=".pdf,.doc,.docx" required>
                                        </label>
                                        <p class="pl-1">or drag and drop</p>
                                    </div>
                                    <p class="text-xs text-gray-500">PDF, DOC, DOCX up to 5MB</p>
                                </div>
                            </div>
                            <div id="resumePreview" class="hidden mt-2 p-3 bg-gray-50 rounded-lg">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <svg class="h-5 w-5 text-gray-400 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"></path>
                                        </svg>
                                        <span class="text-sm font-medium text-gray-900" id="resumeFileName"></span>
                                        <span class="text-xs text-gray-500 ml-2" id="resumeFileSize"></span>
                                    </div>
                                    <button type="button" id="removeResume" class="text-red-600 hover:text-red-800">
                                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cover Letter Section -->
                    <div class="border-b border-gray-200 pb-4 sm:pb-6">
                        <h3 class="text-base sm:text-lg font-medium text-gray-900 mb-3 sm:mb-4">Cover Letter</h3>
                        
                        <!-- Cover Letter Template Selection -->
                        <div class="mb-4">
                            <label for="cover_letter_template" class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                                Choose a Template (Optional)
                            </label>
                            <select id="cover_letter_template" name="cover_letter_template" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm">
                                <option value="">Write your own cover letter</option>
                                <option value="1">Professional Template</option>
                                <option value="2">Tech Industry Template</option>
                                <option value="3">Creative Industry Template</option>
                            </select>
                        </div>

                        <!-- Custom Message for Template -->
                        <div id="customMessageSection" class="mb-4 hidden">
                            <label for="custom_message" class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                                Custom Message
                            </label>
                            <textarea id="custom_message" name="custom_message" rows="3" 
                                      class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm"
                                      placeholder="Add a personal message to include in your cover letter..."></textarea>
                        </div>

                        <!-- Cover Letter Text Area -->
                        <div>
                            <label for="cover_letter" class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                                Cover Letter
                            </label>
                            <textarea id="cover_letter" name="cover_letter" rows="8" 
                                      class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm"
                                      placeholder="Write your cover letter here..."></textarea>
                            <p class="mt-1 text-xs text-gray-500">Maximum 2000 characters</p>
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div class="border-b border-gray-200 pb-4 sm:pb-6">
                        <h3 class="text-base sm:text-lg font-medium text-gray-900 mb-3 sm:mb-4">Additional Information</h3>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="expected_salary" class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                                    Expected Salary (Optional)
                                </label>
                                <input type="text" id="expected_salary" name="expected_salary" 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm"
                                       placeholder="e.g., $50,000 - $60,000">
                            </div>
                            <div>
                                <label for="availability" class="block text-xs sm:text-sm font-medium text-gray-700 mb-2">
                                    Availability
                                </label>
                                <select id="availability" name="availability" 
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm">
                                    <option value="">Select availability</option>
                                    <option value="immediate">Immediate</option>
                                    <option value="2_weeks">2 weeks notice</option>
                                    <option value="1_month">1 month notice</option>
                                    <option value="2_months">2 months notice</option>
                                    <option value="negotiable">Negotiable</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center space-y-3 sm:space-y-0 sm:space-x-4">
                        <div class="flex items-center">
                            <input id="terms_agreement" name="terms_agreement" type="checkbox" required
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="terms_agreement" class="ml-2 block text-xs sm:text-sm text-gray-700">
                                I agree to the <a href="/terms" class="text-blue-600 hover:text-blue-500">Terms of Service</a> and <a href="/privacy" class="text-blue-600 hover:text-blue-500">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-3">
                            <button type="button" id="saveDraft" 
                                    class="w-full sm:w-auto px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                Save as Draft
                            </button>
                            <button type="submit" id="submitApplication" 
                                    class="w-full sm:w-auto px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                Submit Application
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100">
                <svg class="animate-spin h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-medium text-gray-900 mt-2">Processing Application</h3>
            <div class="mt-2 px-7 py-3">
                <p class="text-sm text-gray-500">Please wait while we submit your application...</p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('jobApplicationForm');
    const resumeFile = document.getElementById('resume_file');
    const resumePreview = document.getElementById('resumePreview');
    const resumeFileName = document.getElementById('resumeFileName');
    const resumeFileSize = document.getElementById('resumeFileSize');
    const removeResume = document.getElementById('removeResume');
    const coverLetterTemplate = document.getElementById('cover_letter_template');
    const customMessageSection = document.getElementById('customMessageSection');
    const customMessage = document.getElementById('custom_message');
    const coverLetter = document.getElementById('cover_letter');
    const submitBtn = document.getElementById('submitApplication');
    const saveDraftBtn = document.getElementById('saveDraft');
    const loadingOverlay = document.getElementById('loadingOverlay');

    // Check for existing resume
    checkExistingResume();

    // Resume file handling
    resumeFile.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Validate file
            if (!validateResumeFile(file)) {
                return;
            }
            
            showResumePreview(file);
        }
    });

    // Remove resume
    removeResume.addEventListener('click', function() {
        resumeFile.value = '';
        resumePreview.classList.add('hidden');
    });

    // Cover letter template handling
    coverLetterTemplate.addEventListener('change', function() {
        const templateId = this.value;
        if (templateId) {
            customMessageSection.classList.remove('hidden');
            loadCoverLetterTemplate(templateId);
        } else {
            customMessageSection.classList.add('hidden');
            coverLetter.value = '';
        }
    });

    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        submitApplication();
    });

    // Save draft
    saveDraftBtn.addEventListener('click', function() {
        saveDraft();
    });

    // Character count for cover letter
    coverLetter.addEventListener('input', function() {
        const maxLength = 2000;
        const currentLength = this.value.length;
        const remaining = maxLength - currentLength;
        
        if (remaining < 0) {
            this.value = this.value.substring(0, maxLength);
        }
    });

    function checkExistingResume() {
        // This would typically check if user has an existing resume
        // For now, we'll simulate it
        const hasExistingResume = false; // This should be determined server-side
        
        if (hasExistingResume) {
            document.getElementById('currentResumeSection').style.display = 'block';
            document.getElementById('currentResumeName').textContent = 'resume.pdf';
        }
    }

    function validateResumeFile(file) {
        const allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        const maxSize = 5 * 1024 * 1024; // 5MB

        if (!allowedTypes.includes(file.type)) {
            alert('Please upload a PDF, DOC, or DOCX file.');
            resumeFile.value = '';
            return false;
        }

        if (file.size > maxSize) {
            alert('File size must be less than 5MB.');
            resumeFile.value = '';
            return false;
        }

        return true;
    }

    function showResumePreview(file) {
        resumeFileName.textContent = file.name;
        resumeFileSize.textContent = formatFileSize(file.size);
        resumePreview.classList.remove('hidden');
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    function loadCoverLetterTemplate(templateId) {
        // This would typically fetch the template from the server
        const templates = {
            '1': `Dear Hiring Manager,

I am writing to express my strong interest in the ${document.querySelector('h2').textContent} position at ${document.querySelector('.text-gray-600').textContent}. With my background and passion for this field, I am confident that I would be a valuable addition to your team.

I am particularly drawn to this opportunity because of the company's reputation for innovation and excellence. The chance to contribute to your mission while advancing my career is truly exciting.

{custom_message}

I would welcome the opportunity to discuss how my skills and experience align with your needs. Thank you for considering my application.

Sincerely,
[Your Name]
[Your Email]
[Your Phone]`,
            '2': `Dear Hiring Team,

I am excited to apply for the ${document.querySelector('h2').textContent} position. As a passionate developer with experience in modern technologies, I am eager to contribute to your innovative projects.

My technical background includes experience with various programming languages and frameworks, and I am always eager to learn new technologies. I believe my problem-solving skills and collaborative approach would make me a great fit for your development team.

{custom_message}

I would love the opportunity to discuss how I can contribute to your team's success. Thank you for your time and consideration.

Best regards,
[Your Name]
[Your Email]
[Your Phone]`,
            '3': `Dear Creative Team,

I am thrilled to apply for the ${document.querySelector('h2').textContent} position. Your company's creative vision and innovative approach align perfectly with my passion for creative excellence.

With a background in creative design and a keen eye for detail, I am excited about the opportunity to bring fresh ideas and creative solutions to your team. I believe my creative skills and collaborative spirit would be a great addition to your creative department.

{custom_message}

I would be delighted to discuss how my creative vision can contribute to your projects. Thank you for considering my application.

Warm regards,
[Your Name]
[Your Email]
[Your Phone]`
        };

        let template = templates[templateId];
        if (template) {
            coverLetter.value = template;
        }
    }

    function submitApplication() {
        if (!validateForm()) {
            return;
        }

        showLoading();
        
        const formData = new FormData(form);
        
        fetch('/api/applications/submit', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                showSuccessMessage('Application submitted successfully!');
                setTimeout(() => {
                    window.location.href = '/applications';
                }, 2000);
            } else {
                showErrorMessage(data.error || 'Failed to submit application');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showErrorMessage('An error occurred while submitting your application');
        });
    }

    function saveDraft() {
        const formData = new FormData(form);
        formData.append('is_draft', '1');
        
        fetch('/api/applications/save-draft', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showSuccessMessage('Draft saved successfully!');
            } else {
                showErrorMessage(data.error || 'Failed to save draft');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showErrorMessage('An error occurred while saving your draft');
        });
    }

    function validateForm() {
        const resumeFile = document.getElementById('resume_file').files[0];
        const termsAgreement = document.getElementById('terms_agreement').checked;

        if (!resumeFile) {
            showErrorMessage('Please upload a resume');
            return false;
        }

        if (!termsAgreement) {
            showErrorMessage('Please agree to the terms and conditions');
            return false;
        }

        return true;
    }

    function showLoading() {
        loadingOverlay.classList.remove('hidden');
        submitBtn.disabled = true;
        saveDraftBtn.disabled = true;
    }

    function hideLoading() {
        loadingOverlay.classList.add('hidden');
        submitBtn.disabled = false;
        saveDraftBtn.disabled = false;
    }

    function showSuccessMessage(message) {
        // Create success notification
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
        notification.textContent = message;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    function showErrorMessage(message) {
        // Create error notification
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
        notification.textContent = message;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }
});
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>
