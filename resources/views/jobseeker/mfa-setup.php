<?php
// Set variables for the header component
$dashboardData = [
    'user_name' => $userName ?? 'User',
    'company_name' => $companyName ?? 'Jobkash'
];
include __DIR__ . '/../components/jobseeker-unified-header.php'; 
?>

<div class="min-h-screen bg-gray-50">
    <!-- Main Content -->
    <div class="max-w-4xl mx-auto py-4 sm:py-6 px-3 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-6 sm:mb-8">
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900">Two-Factor Authentication</h1>
            <p class="mt-2 text-sm sm:text-base text-gray-600">Add an extra layer of security to your account</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <!-- MFA Setup -->
            <div class="bg-white shadow-sm sm:shadow rounded-lg">
                <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                    <h3 class="text-base sm:text-lg leading-6 font-medium text-gray-900 mb-4 sm:mb-6">Enable Two-Factor Authentication</h3>
                    
                    <div id="mfa-setup" class="space-y-4 sm:space-y-6">
                        <!-- Step 1: Generate Secret -->
                        <div id="step-1" class="mfa-step">
                            <div class="text-center">
                                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 mb-4">
                                    <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                    </svg>
                                </div>
                                <h4 class="text-sm sm:text-base font-medium text-gray-900 mb-2">Step 1: Generate Secret Key</h4>
                                <p class="text-xs sm:text-sm text-gray-600 mb-4">Click the button below to generate your unique secret key for two-factor authentication.</p>
                                <button onclick="generateMfaSecret()" 
                                        class="w-full sm:w-auto bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm sm:text-sm transition-colors">
                                    Generate Secret Key
                                </button>
                            </div>
                        </div>

                        <!-- Step 2: QR Code -->
                        <div id="step-2" class="mfa-step hidden">
                            <div class="text-center">
                                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100 mb-4">
                                    <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <h4 class="text-sm sm:text-base font-medium text-gray-900 mb-2">Step 2: Scan QR Code</h4>
                                <p class="text-xs sm:text-sm text-gray-600 mb-4">Scan this QR code with your authenticator app (Google Authenticator, Authy, etc.)</p>
                                
                                <div class="flex justify-center mb-4">
                                    <div id="qr-code-container" class="bg-white p-4 rounded-lg border-2 border-gray-200">
                                        <!-- QR Code will be inserted here -->
                                    </div>
                                </div>
                                
                                <div class="bg-gray-50 p-3 sm:p-4 rounded-lg mb-4">
                                    <p class="text-xs sm:text-sm text-gray-600 mb-2">Or manually enter this secret key:</p>
                                    <div class="flex items-center justify-center space-x-2">
                                        <code id="secret-key" class="text-xs sm:text-sm font-mono bg-white px-2 py-1 rounded border"></code>
                                        <button onclick="copySecretKey()" class="text-blue-600 hover:text-blue-800 text-xs sm:text-sm">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                                
                                <button onclick="showVerificationStep()" 
                                        class="w-full sm:w-auto bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 text-sm sm:text-sm transition-colors">
                                    I've Added the Account
                                </button>
                            </div>
                        </div>

                        <!-- Step 3: Verification -->
                        <div id="step-3" class="mfa-step hidden">
                            <div class="text-center">
                                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-purple-100 mb-4">
                                    <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <h4 class="text-sm sm:text-base font-medium text-gray-900 mb-2">Step 3: Verify Setup</h4>
                                <p class="text-xs sm:text-sm text-gray-600 mb-4">Enter the 6-digit code from your authenticator app to verify the setup.</p>
                                
                                <form id="mfa-verification-form" class="space-y-4">
                                    <div>
                                        <label for="mfa-code" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1 sm:mb-2">Verification Code</label>
                                        <input type="text" 
                                               id="mfa-code" 
                                               name="code" 
                                               maxlength="6" 
                                               pattern="[0-9]{6}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-purple-500 focus:border-transparent text-center text-lg font-mono tracking-widest"
                                               placeholder="000000"
                                               required>
                                    </div>
                                    
                                    <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-3">
                                        <button type="button" onclick="goBackToStep2()" 
                                                class="w-full sm:w-auto px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 text-sm sm:text-sm transition-colors">
                                            Back
                                        </button>
                                        <button type="submit" 
                                                class="w-full sm:w-auto px-4 py-2 bg-purple-600 text-white rounded-md hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 text-sm sm:text-sm transition-colors">
                                            Verify & Enable MFA
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MFA Status & Backup Codes -->
            <div class="space-y-4 sm:space-y-6">
                <!-- Current Status -->
                <div class="bg-white shadow-sm sm:shadow rounded-lg">
                    <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                        <h3 class="text-base sm:text-lg leading-6 font-medium text-gray-900 mb-4 sm:mb-6">Current Status</h3>
                        
                        <div id="mfa-status" class="space-y-3 sm:space-y-4">
                            <div class="flex items-center justify-between p-3 sm:p-4 bg-gray-50 rounded-lg">
                                <div class="flex items-center">
                                    <div class="h-8 w-8 rounded-full bg-red-100 flex items-center justify-center mr-3">
                                        <svg class="h-4 w-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm sm:text-base font-medium text-gray-900">Two-Factor Authentication</p>
                                        <p class="text-xs sm:text-sm text-gray-600">Currently disabled</p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    Disabled
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Backup Codes -->
                <div class="bg-white shadow-sm sm:shadow rounded-lg">
                    <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                        <h3 class="text-base sm:text-lg leading-6 font-medium text-gray-900 mb-4 sm:mb-6">Backup Codes</h3>
                        
                        <div class="text-center py-4 sm:py-6">
                            <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                            </svg>
                            <p class="text-xs sm:text-sm text-gray-500">Backup codes will be generated after enabling MFA</p>
                        </div>
                    </div>
                </div>

                <!-- Security Tips -->
                <div class="bg-white shadow-sm sm:shadow rounded-lg">
                    <div class="px-3 sm:px-4 py-4 sm:py-5 lg:p-6">
                        <h3 class="text-base sm:text-lg leading-6 font-medium text-gray-900 mb-4 sm:mb-6">Security Tips</h3>
                        
                        <div class="space-y-3 sm:space-y-4">
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-xs sm:text-sm text-gray-700">Use a dedicated authenticator app like Google Authenticator or Authy</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-xs sm:text-sm text-gray-700">Keep your backup codes in a safe place</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-xs sm:text-sm text-gray-700">Never share your secret key or backup codes</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-xs sm:text-sm text-gray-700">Update your phone number if you change devices</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let mfaSecret = '';
let mfaQrCodeUrl = '';

// Generate MFA secret
async function generateMfaSecret() {
    try {
        const response = await fetch('/api/mfa/generate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            mfaSecret = data.secret;
            mfaQrCodeUrl = data.qr_code_url;
            
            // Show QR code
            document.getElementById('qr-code-container').innerHTML = 
                `<img src="${mfaQrCodeUrl}" alt="MFA QR Code" class="mx-auto">`;
            
            // Show secret key
            document.getElementById('secret-key').textContent = mfaSecret;
            
            // Show step 2
            document.getElementById('step-1').classList.add('hidden');
            document.getElementById('step-2').classList.remove('hidden');
        } else {
            alert('Failed to generate MFA secret: ' + (data.message || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error generating MFA secret:', error);
        alert('Failed to generate MFA secret. Please try again.');
    }
}

// Copy secret key to clipboard
function copySecretKey() {
    navigator.clipboard.writeText(mfaSecret).then(() => {
        // Show success feedback
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        button.innerHTML = '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>';
        setTimeout(() => {
            button.innerHTML = originalContent;
        }, 2000);
    });
}

// Show verification step
function showVerificationStep() {
    document.getElementById('step-2').classList.add('hidden');
    document.getElementById('step-3').classList.remove('hidden');
}

// Go back to step 2
function goBackToStep2() {
    document.getElementById('step-3').classList.add('hidden');
    document.getElementById('step-2').classList.remove('hidden');
}

// Handle MFA verification form submission
document.getElementById('mfa-verification-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const code = document.getElementById('mfa-code').value;
    
    if (code.length !== 6) {
        alert('Please enter a 6-digit code');
        return;
    }
    
    try {
        const response = await fetch('/api/mfa/verify', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify({ code: code })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Update status
            updateMfaStatus(true);
            
            // Show success message
            alert('Two-factor authentication has been enabled successfully!');
            
            // Reset form
            document.getElementById('mfa-verification-form').reset();
            document.getElementById('step-3').classList.add('hidden');
            document.getElementById('step-1').classList.remove('hidden');
            
            // Generate backup codes
            generateBackupCodes();
        } else {
            alert('Verification failed: ' + (data.message || 'Invalid code'));
        }
    } catch (error) {
        console.error('Error verifying MFA code:', error);
        alert('Failed to verify code. Please try again.');
    }
});

// Update MFA status display
function updateMfaStatus(enabled) {
    const statusContainer = document.getElementById('mfa-status');
    
    if (enabled) {
        statusContainer.innerHTML = `
            <div class="flex items-center justify-between p-3 sm:p-4 bg-gray-50 rounded-lg">
                <div class="flex items-center">
                    <div class="h-8 w-8 rounded-full bg-green-100 flex items-center justify-center mr-3">
                        <svg class="h-4 w-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm sm:text-base font-medium text-gray-900">Two-Factor Authentication</p>
                                        <p class="text-xs sm:text-sm text-gray-600">Currently enabled</p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    Enabled
                                </span>
                            </div>
        `;
    }
}

// Generate backup codes
async function generateBackupCodes() {
    try {
        const response = await fetch('/api/mfa/backup-codes', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Show backup codes
            showBackupCodes(data.codes);
        }
    } catch (error) {
        console.error('Error generating backup codes:', error);
    }
}

// Show backup codes
function showBackupCodes(codes) {
    const codesHtml = codes.map(code => 
        `<div class="flex items-center justify-between p-2 bg-gray-50 rounded">
            <code class="text-sm font-mono">${code}</code>
            <button onclick="copyBackupCode('${code}')" class="text-blue-600 hover:text-blue-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                </svg>
            </button>
        </div>`
    ).join('');
    
    // Update backup codes section
    const backupCodesSection = document.querySelector('.bg-white.shadow-sm.sm\\:shadow.rounded-lg:last-child .px-3');
    backupCodesSection.innerHTML = `
        <h3 class="text-base sm:text-lg leading-6 font-medium text-gray-900 mb-4 sm:mb-6">Backup Codes</h3>
        <div class="space-y-2">
            ${codesHtml}
        </div>
        <div class="mt-4 p-3 bg-yellow-50 rounded-lg">
            <p class="text-xs sm:text-sm text-yellow-800">
                <strong>Important:</strong> Save these backup codes in a safe place. Each code can only be used once.
            </p>
        </div>
    `;
}

// Copy backup code
function copyBackupCode(code) {
    navigator.clipboard.writeText(code).then(() => {
        // Show success feedback
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        button.innerHTML = '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>';
        setTimeout(() => {
            button.innerHTML = originalContent;
        }, 2000);
    });
}

// Load current MFA status on page load
document.addEventListener('DOMContentLoaded', function() {
    loadMfaStatus();
});

// Load MFA status
async function loadMfaStatus() {
    try {
        const response = await fetch('/api/mfa/status');
        const data = await response.json();
        
        if (data.success) {
            updateMfaStatus(data.mfa_enabled);
        }
    } catch (error) {
        console.error('Error loading MFA status:', error);
    }
}
</script>
