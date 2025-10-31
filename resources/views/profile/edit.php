<?php
// Get user profile data
$profile = $profile ?? [];
$profile_slug = $profile['slug'] ?? null;
include __DIR__ . '/../components/jobseeker-unified-header.php'; 
?>

<!-- Modern Profile Editor -->
<div class="min-h-screen bg-gray-50" x-data="profileEditor()">
    <!-- Header Section -->
    <div class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <!-- Profile Photo -->
                    <div class="relative">
                        <div class="h-20 w-20 rounded-full bg-gray-200 flex items-center justify-center overflow-hidden">
                            <?php if (!empty($profile['profile_photo'])): ?>
                                <img src="<?= htmlspecialchars($profile['profile_photo']) ?>" 
                                     alt="Profile Photo" 
                                     class="h-full w-full object-cover">
                            <?php else: ?>
                                <svg class="h-10 w-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            <?php endif; ?>
                        </div>
                        <button @click="ui.showPhotoUpload = true" 
                                class="absolute -bottom-1 -right-1 bg-blue-600 text-white rounded-full p-2 hover:bg-blue-700 transition-colors">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </button>
                    </div>
                    
                    <!-- Profile Info -->
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">
                            <?= htmlspecialchars($profile['first_name'] ?? '') ?> <?= htmlspecialchars($profile['last_name'] ?? '') ?>
                        </h1>
                        <p class="text-gray-600"><?= htmlspecialchars($profile['headline'] ?? 'Add your professional headline') ?></p>
                        <div class="flex items-center mt-2">
                            <div class="flex items-center text-sm text-gray-500">
                                <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <?= htmlspecialchars($profile['user_location'] ?? $profile['location'] ?? 'Add your location') ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Completion -->
                <div class="text-right">
                    <div class="flex items-center space-x-4 mb-2">
                        <button @click="shareProfile()" 
                                class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors flex items-center">
                            <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.367 2.684 3 3 0 00-5.367-2.684z"></path>
                            </svg>
                            Share Profile
                        </button>
                    </div>
                    <div class="text-sm text-gray-500 mb-1">Profile Completion</div>
                    <div class="flex items-center">
                        <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                            <div class="bg-blue-600 h-2 rounded-full transition-all duration-300" 
                                 :style="`width: ${profileStats.completion}%`"></div>
                        </div>
                        <span class="text-sm font-medium text-gray-700" x-text="profileStats.completion + '%'"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Sidebar Navigation -->
            <div class="lg:w-64 flex-shrink-0">
                <nav class="space-y-2">
                    <button @click="ui.activeSection = 'basic'" 
                            :class="ui.activeSection === 'basic' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'text-gray-700 hover:bg-gray-50'"
                            class="w-full text-left px-4 py-3 rounded-lg border transition-colors">
                        <div class="flex items-center">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            Basic Info
                        </div>
                    </button>
                    
                    <button @click="ui.activeSection = 'experience'" 
                            :class="ui.activeSection === 'experience' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'text-gray-700 hover:bg-gray-50'"
                            class="w-full text-left px-4 py-3 rounded-lg border transition-colors">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                                </svg>
                                Experience
                            </div>
                            <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full" x-text="profileStats.experience_count"></span>
                        </div>
                    </button>
                    
                    <button @click="ui.activeSection = 'education'" 
                            :class="ui.activeSection === 'education' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'text-gray-700 hover:bg-gray-50'"
                            class="w-full text-left px-4 py-3 rounded-lg border transition-colors">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path>
                                </svg>
                                Education
                            </div>
                            <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full" x-text="profileStats.education_count"></span>
                        </div>
                    </button>
                    
                    <button @click="ui.activeSection = 'skills'" 
                            :class="ui.activeSection === 'skills' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'text-gray-700 hover:bg-gray-50'"
                            class="w-full text-left px-4 py-3 rounded-lg border transition-colors">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                                </svg>
                                Skills
                            </div>
                            <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full" x-text="profileStats.skills_count"></span>
                        </div>
                    </button>
                    
                    <button @click="ui.activeSection = 'portfolio'" 
                            :class="ui.activeSection === 'portfolio' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'text-gray-700 hover:bg-gray-50'"
                            class="w-full text-left px-4 py-3 rounded-lg border transition-colors">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                                </svg>
                                Portfolio
                            </div>
                            <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full" x-text="profileStats.portfolio_count"></span>
                        </div>
                    </button>
                    
                    <button @click="ui.activeSection = 'resume'" 
                            :class="ui.activeSection === 'resume' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'text-gray-700 hover:bg-gray-50'"
                            class="w-full text-left px-4 py-3 rounded-lg border transition-colors">
                        <div class="flex items-center">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            Resume
                        </div>
                    </button>
                </nav>
            </div>

            <!-- Main Content Area -->
            <div class="flex-1">
                <!-- Basic Info Section -->
                <div x-show="ui.activeSection === 'basic'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="px-6 py-4 border-b">
                            <h2 class="text-lg font-semibold text-gray-900">Basic Information</h2>
                            <p class="text-sm text-gray-600 mt-1">Tell us about yourself</p>
                        </div>
                        <div class="p-6">
                            <form @submit.prevent="saveBasicInfo()" class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">First Name</label>
                                        <input type="text" 
                                               id="first_name" 
                                               value="<?= htmlspecialchars($profile['first_name'] ?? '') ?>"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Last Name</label>
                                        <input type="text" 
                                               id="last_name" 
                                               value="<?= htmlspecialchars($profile['last_name'] ?? '') ?>"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Professional Headline</label>
                                    <input type="text" 
                                           id="headline" 
                                           value="<?= htmlspecialchars($profile['headline'] ?? '') ?>"
                                           placeholder="e.g., Senior Software Engineer"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">About</label>
                                    <textarea id="about" 
                                              rows="4" 
                                              placeholder="Tell us about your professional background..."
                                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"><?= htmlspecialchars($profile['about'] ?? '') ?></textarea>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                                        <input type="text" 
                                               id="location" 
                                               value="<?= htmlspecialchars($profile['user_location'] ?? $profile['location'] ?? '') ?>"
                                               placeholder="City, State"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Website</label>
                                        <input type="url" 
                                               id="website" 
                                               value="<?= htmlspecialchars($profile['website'] ?? '') ?>"
                                               placeholder="https://yourwebsite.com"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                </div>
                                
                                <div class="flex items-center">
                                    <input type="checkbox" 
                                           id="profile_public" 
                                           <?= ($profile['profile_public'] ?? false) ? 'checked' : '' ?>
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="profile_public" class="ml-2 block text-sm text-gray-700">
                                        Make my profile public
                                    </label>
                                </div>
                                
                                <div class="flex justify-end">
                                    <button type="submit" 
                                            :disabled="ui.loading"
                                            class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 disabled:opacity-50">
                                        <span x-show="!ui.loading">Save Changes</span>
                                        <span x-show="ui.loading">Saving...</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Experience Section -->
                <div x-show="ui.activeSection === 'experience'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="px-6 py-4 border-b flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Work Experience</h2>
                                <p class="text-sm text-gray-600 mt-1">Add your professional experience</p>
                            </div>
                            <button @click="ui.showExperienceForm = true" 
                                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                                <svg class="h-4 w-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Add Experience
                            </button>
                        </div>
                        <div class="p-6">
                            <!-- Experience List -->
                            <div class="space-y-4" id="experience-list">
                                <!-- Experience items will be loaded here -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Education Section -->
                <div x-show="ui.activeSection === 'education'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="px-6 py-4 border-b flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Education</h2>
                                <p class="text-sm text-gray-600 mt-1">Add your educational background</p>
                            </div>
                            <button @click="ui.showEducationForm = true" 
                                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                                <svg class="h-4 w-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Add Education
                            </button>
                        </div>
                        <div class="p-6">
                            <!-- Education List -->
                            <div class="space-y-4" id="education-list">
                                <!-- Education items will be loaded here -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Skills Section -->
                <div x-show="ui.activeSection === 'skills'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="px-6 py-4 border-b flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Skills</h2>
                                <p class="text-sm text-gray-600 mt-1">Add your professional skills</p>
                            </div>
                            <button @click="ui.showSkillForm = true" 
                                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                                <svg class="h-4 w-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Add Skill
                            </button>
                        </div>
                        <div class="p-6">
                            <!-- Skills List -->
                            <div class="flex flex-wrap gap-2" id="skills-list">
                                <!-- Skills will be loaded here -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Portfolio Section -->
                <div x-show="ui.activeSection === 'portfolio'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="px-6 py-4 border-b flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Portfolio & Links</h2>
                                <p class="text-sm text-gray-600 mt-1">Showcase your work and projects</p>
                            </div>
                            <button @click="ui.showPortfolioForm = true" 
                                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                                <svg class="h-4 w-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Add Link
                            </button>
                        </div>
                        <div class="p-6">
                            <!-- Portfolio List -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="portfolio-list">
                                <!-- Portfolio items will be loaded here -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Resume Section -->
                <div x-show="ui.activeSection === 'resume'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="px-6 py-4 border-b">
                            <h2 class="text-lg font-semibold text-gray-900">Resume Management</h2>
                            <p class="text-sm text-gray-600 mt-1">Upload, parse, and generate your resume</p>
                        </div>
                        <div class="p-6">
                            <!-- Resume Upload -->
                            <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="mt-4">
                                    <label for="resume-upload" class="cursor-pointer">
                                        <span class="mt-2 block text-sm font-medium text-gray-900">
                                            Upload your resume
                                        </span>
                                        <span class="mt-1 block text-sm text-gray-500">
                                            PDF, DOC, or DOCX files up to 10MB
                                        </span>
                                    </label>
                                    <input id="resume-upload" 
                                           type="file" 
                                           accept=".pdf,.doc,.docx" 
                                           @change="uploadResume($event)"
                                           class="sr-only">
                                </div>
                            </div>
                            
                            <!-- Resume Actions -->
                            <div class="mt-6 flex space-x-4">
                                <button @click="generateResume()" 
                                        class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                                    <svg class="h-4 w-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                    Generate Resume
                                </button>
                                <button @click="downloadResume()" 
                                        class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 transition-colors">
                                    <svg class="h-4 w-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                    </svg>
                                    Download Resume
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Experience Form Modal -->
    <div x-show="ui.showExperienceForm" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         @keydown.escape="ui.showExperienceForm = false"
         class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="ui.showExperienceForm = false"></div>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" x-text="ui.editingExperience ? 'Edit Work Experience' : 'Add Work Experience'"></h3>
                        <button @click="ui.showExperienceForm = false" class="text-gray-400 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-md p-1">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <form @submit.prevent="ui.editingExperience ? updateExperience() : addExperience()" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Job Title</label>
                            <input type="text" id="exp_title" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Company</label>
                            <input type="text" id="exp_company" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Start Date</label>
                                <input type="month" id="exp_start_date" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">End Date</label>
                                <input type="month" id="exp_end_date" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" id="exp_current" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="exp_current" class="ml-2 block text-sm text-gray-700">I currently work here</label>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Description</label>
                            <textarea id="exp_description" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
                        </div>
                    </form>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button @click="ui.editingExperience ? updateExperience() : addExperience()" :disabled="ui.loading" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50" x-text="ui.editingExperience ? 'Update Experience' : 'Add Experience'"></button>
                    <button @click="ui.showExperienceForm = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Education Form Modal -->
    <div x-show="ui.showEducationForm" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         @keydown.escape="ui.showEducationForm = false"
         class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="ui.showEducationForm = false"></div>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" x-text="ui.editingEducation ? 'Edit Education' : 'Add Education'"></h3>
                        <button @click="ui.showEducationForm = false" class="text-gray-400 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-md p-1">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <form @submit.prevent="ui.editingEducation ? updateEducation() : addEducation()" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Institution</label>
                            <input type="text" id="edu_institution" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Degree</label>
                            <input type="text" id="edu_degree" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Field of Study</label>
                            <input type="text" id="edu_field" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Start Date</label>
                                <input type="month" id="edu_start_date" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">End Date</label>
                                <input type="month" id="edu_end_date" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" id="edu_current" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="edu_current" class="ml-2 block text-sm text-gray-700">I am currently studying here</label>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Description</label>
                            <textarea id="edu_description" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
                        </div>
                    </form>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button @click="ui.editingEducation ? updateEducation() : addEducation()" :disabled="ui.loading" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50" x-text="ui.editingEducation ? 'Update Education' : 'Add Education'"></button>
                    <button @click="ui.showEducationForm = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Skill Form Modal -->
    <div x-show="ui.showSkillForm" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         @keydown.escape="ui.showSkillForm = false"
         class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="ui.showSkillForm = false"></div>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" x-text="ui.editingSkill ? 'Edit Skill' : 'Add Skill'"></h3>
                        <button @click="ui.showSkillForm = false" class="text-gray-400 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-md p-1">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <form @submit.prevent="addSkill()" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Skill Name</label>
                            <input type="text" id="skill_name" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Proficiency Level</label>
                            <select id="skill_level" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="beginner">Beginner</option>
                                <option value="intermediate">Intermediate</option>
                                <option value="advanced">Advanced</option>
                                <option value="expert">Expert</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button @click="addSkill()" :disabled="ui.loading" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50">Add Skill</button>
                    <button @click="ui.showSkillForm = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Portfolio Form Modal -->
    <div x-show="ui.showPortfolioForm" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         @keydown.escape="ui.showPortfolioForm = false"
         class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="ui.showPortfolioForm = false"></div>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" x-text="ui.editingPortfolio ? 'Edit Portfolio Item' : 'Add Portfolio Item'"></h3>
                        <button @click="ui.showPortfolioForm = false" class="text-gray-400 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-md p-1">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <form @submit.prevent="ui.editingPortfolio ? updatePortfolio() : addPortfolio()" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Title</label>
                            <input type="text" id="portfolio_title" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">URL</label>
                            <input type="url" id="portfolio_url" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Description</label>
                            <textarea id="portfolio_description" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
                        </div>
                    </form>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button @click="ui.editingPortfolio ? updatePortfolio() : addPortfolio()" :disabled="ui.loading" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50" x-text="ui.editingPortfolio ? 'Update Portfolio' : 'Add Portfolio Item'"></button>
                    <button @click="ui.showPortfolioForm = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Photo Upload Modal -->
    <div x-show="ui.showPhotoUpload" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         @keydown.escape="ui.showPhotoUpload = false"
         class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="ui.showPhotoUpload = false"></div>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">Update Profile Photo</h3>
                        <button @click="ui.showPhotoUpload = false" class="text-gray-400 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-md p-1">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <div class="text-center">
                        <div class="mx-auto h-24 w-24 rounded-full bg-gray-200 flex items-center justify-center mb-4">
                            <svg class="h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <label for="photo-upload" class="cursor-pointer">
                            <span class="mt-2 block text-sm font-medium text-gray-900">
                                Choose a photo
                            </span>
                            <span class="mt-1 block text-sm text-gray-500">
                                JPG, PNG files up to 5MB
                            </span>
                        </label>
                        <input id="photo-upload" 
                               type="file" 
                               accept="image/*" 
                               @change="uploadPhoto($event)"
                               class="sr-only">
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button @click="ui.showPhotoUpload = false" class="w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:w-auto sm:text-sm">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function profileEditor() {
    return {
        // Centralized UI state management
        ui: {
            activeSection: 'basic',
            loading: false,
            showPhotoUpload: false,
            showExperienceForm: false,
            showEducationForm: false,
            showSkillForm: false,
            showPortfolioForm: false,
            editingEducation: false,
            editingEducationId: null,
            editingExperience: false,
            editingExperienceId: null,
            editingSkill: false,
            editingSkillId: null,
            editingPortfolio: false,
            editingPortfolioId: null
        },
        
        // Profile statistics
        profileStats: {
            completion: 0,
            experience_count: 0,
            education_count: 0,
            skills_count: 0,
            portfolio_count: 0
        },
        
        init() {
            console.log('Profile editor initialized');
            this.loadProfileStats();
            this.loadSectionData();
            
            // Load data for all sections on initialization
            this.loadExperience();
            this.loadEducation();
            this.loadSkills();
            this.loadPortfolio();
        },
        
        async loadProfileStats() {
            try {
                const response = await fetch('<?= $getAssetPath('/api/profile/stats') ?>');
                const data = await response.json();
                if (data.success) {
                    this.profileStats = {
                        completion: data.stats.profile_completion || 0,
                        experience_count: data.stats.experience_count || 0,
                        education_count: data.stats.education_count || 0,
                        skills_count: data.stats.skills_count || 0,
                        portfolio_count: data.stats.portfolio_count || 0
                    };
                }
            } catch (error) {
                console.error('Error loading profile stats:', error);
            }
        },
        
        async loadSectionData() {
            // Load data for the current section
            if (this.ui.activeSection === 'experience') {
                await this.loadExperience();
            } else if (this.ui.activeSection === 'education') {
                await this.loadEducation();
            } else if (this.ui.activeSection === 'skills') {
                await this.loadSkills();
            } else if (this.ui.activeSection === 'portfolio') {
                await this.loadPortfolio();
            }
        },
        
        async loadExperience() {
            try {
                const response = await fetch('<?= $getAssetPath('/api/profile/experience') ?>');
                const data = await response.json();
                console.log('Experience data loaded:', data);
                if (data.success) {
                    this.renderExperienceList(data.experience);
                }
            } catch (error) {
                console.error('Error loading experience:', error);
            }
        },
        
        async loadEducation() {
            try {
                const response = await fetch('<?= $getAssetPath('/api/profile/education') ?>');
                const data = await response.json();
                console.log('Education data loaded:', data);
                if (data.success) {
                    this.renderEducationList(data.education);
                }
            } catch (error) {
                console.error('Error loading education:', error);
            }
        },
        
        async loadSkills() {
            try {
                const response = await fetch('<?= $getAssetPath('/api/profile/skills') ?>');
                const data = await response.json();
                console.log('Skills data loaded:', data);
                if (data.success) {
                    this.renderSkillsList(data.skills);
                }
            } catch (error) {
                console.error('Error loading skills:', error);
            }
        },
        
        async loadPortfolio() {
            try {
                const response = await fetch('<?= $getAssetPath('/api/profile/portfolio') ?>');
                const data = await response.json();
                console.log('Portfolio data loaded:', data);
                if (data.success) {
                    this.renderPortfolioList(data.portfolio);
                }
            } catch (error) {
                console.error('Error loading portfolio:', error);
            }
        },
        
        renderExperienceList(experiences) {
            const container = document.getElementById('experience-list');
            if (!container) return;
            
            // Update the count in the profileStats object
            this.profileStats.experience_count = experiences ? experiences.length : 0;
            
            if (!experiences || experiences.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-8 text-gray-500">
                        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                        </svg>
                        <p>No work experience added yet</p>
                        <p class="text-sm">Click "Add Experience" to get started</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = experiences.map(exp => `
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-900">${exp.title}</h3>
                            <p class="text-gray-600">${exp.company}</p>
                            <p class="text-sm text-gray-500">${exp.start_date} - ${exp.end_date || 'Present'}</p>
                            <p class="text-sm text-gray-700 mt-2">${exp.description || ''}</p>
                        </div>
                        <div class="flex space-x-2">
                            <button @click="editExperience(${exp.id})" class="text-blue-600 hover:text-blue-800">Edit</button>
                            <button @click="deleteExperience(${exp.id})" class="text-red-600 hover:text-red-800">Delete</button>
                        </div>
                    </div>
                </div>
            `).join('');
        },
        
        renderEducationList(education) {
            const container = document.getElementById('education-list');
            if (!container) return;
            
            // Update the count in the profileStats object
            this.profileStats.education_count = education ? education.length : 0;
            
            if (!education || education.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-8 text-gray-500">
                        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path>
                        </svg>
                        <p>No education added yet</p>
                        <p class="text-sm">Click "Add Education" to get started</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = education.map(edu => `
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-900">${edu.degree}</h3>
                            <p class="text-gray-600">${edu.institution}</p>
                            <p class="text-sm text-gray-500">${edu.start_date} - ${edu.end_date || 'Present'}</p>
                            <p class="text-sm text-gray-700 mt-2">${edu.description || ''}</p>
                        </div>
                        <div class="flex space-x-2">
                            <button @click="editEducation(${edu.id})" class="text-blue-600 hover:text-blue-800">Edit</button>
                            <button @click="deleteEducation(${edu.id})" class="text-red-600 hover:text-red-800">Delete</button>
                        </div>
                    </div>
                </div>
            `).join('');
        },
        
        renderSkillsList(skills) {
            const container = document.getElementById('skills-list');
            if (!container) return;
            
            // Update the count in the profileStats object
            this.profileStats.skills_count = skills ? skills.length : 0;
            
            if (!skills || skills.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-8 text-gray-500">
                        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                        </svg>
                        <p>No skills added yet</p>
                        <p class="text-sm">Click "Add Skill" to get started</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = skills.map(skill => `
                <div class="bg-blue-50 border border-blue-200 rounded-full px-4 py-2 flex items-center space-x-2">
                    <span class="text-blue-800 font-medium">${skill.skill_name}</span>
                    <span class="text-blue-600 text-sm">${skill.proficiency_level}</span>
                    <button @click="deleteSkill(${skill.id})" class="text-blue-400 hover:text-blue-600 ml-2">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            `).join('');
        },
        
        renderPortfolioList(portfolio) {
            const container = document.getElementById('portfolio-list');
            if (!container) return;
            
            // Update the count in the profileStats object
            this.profileStats.portfolio_count = portfolio ? portfolio.length : 0;
            
            if (!portfolio || portfolio.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-8 text-gray-500">
                        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                        <p>No portfolio items added yet</p>
                        <p class="text-sm">Click "Add Link" to get started</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = portfolio.map(item => `
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-900">${item.title}</h3>
                            <a href="${item.url}" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">${item.url}</a>
                            <p class="text-sm text-gray-700 mt-2">${item.description || ''}</p>
                        </div>
                        <div class="flex space-x-2">
                            <button @click="editPortfolio(${item.id})" class="text-blue-600 hover:text-blue-800">Edit</button>
                            <button @click="deletePortfolio(${item.id})" class="text-red-600 hover:text-red-800">Delete</button>
                        </div>
                    </div>
                </div>
            `).join('');
        },
        
        async saveBasicInfo() {
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('first_name', document.getElementById('first_name').value);
                formData.append('last_name', document.getElementById('last_name').value);
                formData.append('headline', document.getElementById('headline').value);
                formData.append('about', document.getElementById('about').value);
                formData.append('location', document.getElementById('location').value);
                formData.append('website', document.getElementById('website').value);
                formData.append('profile_public', document.getElementById('profile_public').checked ? '1' : '0');
                
                const response = await fetch('<?= $getAssetPath('/api/profile/update') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Profile updated successfully!');
                    this.loadProfileStats();
                } else {
                    alert(data.message || 'Error updating profile');
                }
            } catch (error) {
                console.error('Error updating profile:', error);
                alert('Error updating profile. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async addExperience() {
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('company', document.getElementById('exp_company').value);
                formData.append('position', document.getElementById('exp_title').value);
                formData.append('start_date', document.getElementById('exp_start_date').value);
                formData.append('end_date', document.getElementById('exp_end_date').value);
                formData.append('current', document.getElementById('exp_current').checked ? '1' : '0');
                formData.append('description', document.getElementById('exp_description').value);
                
                const response = await fetch('<?= $getAssetPath('/api/profile/add-experience') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Experience added successfully!');
                    this.ui.showExperienceForm = false;
                    this.loadProfileStats();
                    this.loadExperience();
                } else {
                    alert(data.message || 'Error adding experience');
                }
            } catch (error) {
                console.error('Error adding experience:', error);
                alert('Error adding experience. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async addEducation() {
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('institution', document.getElementById('edu_institution').value);
                formData.append('degree', document.getElementById('edu_degree').value);
                formData.append('field_of_study', document.getElementById('edu_field').value);
                formData.append('start_date', document.getElementById('edu_start_date').value);
                formData.append('end_date', document.getElementById('edu_end_date').value);
                formData.append('current', document.getElementById('edu_current').checked ? '1' : '0');
                formData.append('description', document.getElementById('edu_description').value);
                
                const response = await fetch('<?= $getAssetPath('/api/profile/add-education') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Education added successfully!');
                    this.ui.showEducationForm = false;
                    this.loadProfileStats();
                    this.loadEducation();
                } else {
                    alert(data.message || 'Error adding education');
                }
            } catch (error) {
                console.error('Error adding education:', error);
                alert('Error adding education. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async addSkill() {
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('name', document.getElementById('skill_name').value);
                formData.append('proficiency_level', document.getElementById('skill_level').value);
                
                const response = await fetch('<?= $getAssetPath('/api/profile/add-skill') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Skill added successfully!');
                    this.ui.showSkillForm = false;
                    this.loadProfileStats();
                    this.loadSkills();
                } else {
                    alert(data.message || 'Error adding skill');
                }
            } catch (error) {
                console.error('Error adding skill:', error);
                alert('Error adding skill. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async addPortfolio() {
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('title', document.getElementById('portfolio_title').value);
                formData.append('url', document.getElementById('portfolio_url').value);
                formData.append('description', document.getElementById('portfolio_description').value);
                
                const response = await fetch('<?= $getAssetPath('/api/profile/add-portfolio') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Portfolio item added successfully!');
                    this.ui.showPortfolioForm = false;
                    this.loadProfileStats();
                    this.loadPortfolio();
                } else {
                    alert(data.message || 'Error adding portfolio item');
                }
            } catch (error) {
                console.error('Error adding portfolio item:', error);
                alert('Error adding portfolio item. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async uploadPhoto(event) {
            const file = event.target.files[0];
            if (!file) return;
            
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('photo', file);
                
                const response = await fetch('<?= $getAssetPath('/api/profile/upload-photo') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Photo uploaded successfully!');
                    this.ui.showPhotoUpload = false;
                    location.reload(); // Reload to show new photo
                } else {
                    alert(data.message || 'Error uploading photo');
                }
            } catch (error) {
                console.error('Error uploading photo:', error);
                alert('Error uploading photo. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async uploadResume(event) {
            const file = event.target.files[0];
            if (!file) return;
            
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('resume', file);
                
                const response = await fetch('<?= $getAssetPath('/api/profile/upload-resume') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Resume uploaded and parsed successfully!');
                    this.loadProfileStats();
                    // Switch to basic info to show parsed data
                    this.ui.activeSection = 'basic';
                } else {
                    alert(data.message || 'Error uploading resume');
                }
            } catch (error) {
                console.error('Error uploading resume:', error);
                alert('Error uploading resume. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async generateResume() {
            this.ui.loading = true;
            try {
                const response = await fetch('<?= $getAssetPath('/api/profile/generate-resume') ?>', {
                    method: 'POST'
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Resume generated successfully!');
                } else {
                    alert(data.message || 'Error generating resume');
                }
            } catch (error) {
                console.error('Error generating resume:', error);
                alert('Error generating resume. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async downloadResume() {
            try {
                const response = await fetch('<?= $getAssetPath('/api/profile/download-resume') ?>');
                if (response.ok) {
                    const blob = await response.blob();
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'resume.pdf';
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);
                } else {
                    alert('Error downloading resume');
                }
            } catch (error) {
                console.error('Error downloading resume:', error);
                alert('Error downloading resume. Please try again.');
            }
        },
        
        shareProfile() {
            // Get the full profile URL
            const baseUrl = window.location.origin;
            const profileUrl = `${baseUrl}/u/<?= $profile['username'] ?? 'profile' ?>`;
            
            // Copy to clipboard
            navigator.clipboard.writeText(profileUrl).then(() => {
                alert(`Profile link copied to clipboard!\n\n${profileUrl}`);
            }).catch(() => {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = profileUrl;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                alert(`Profile link copied to clipboard!\n\n${profileUrl}`);
            });
        },
        
        // Reset modal state
        resetModalState() {
            this.ui.editingExperience = false;
            this.ui.editingExperienceId = null;
            this.ui.editingEducation = false;
            this.ui.editingEducationId = null;
            this.ui.editingSkill = false;
            this.ui.editingSkillId = null;
            this.ui.editingPortfolio = false;
            this.ui.editingPortfolioId = null;
        },
        
        // Edit and Delete Functions for Experience
        async editExperience(id) {
            try {
                // Fetch the experience data
                const response = await fetch(`<?= $getAssetPath('/api/profile/get-experience') ?>?id=${id}`);
                const data = await response.json();
                
                if (data.success && data.experience) {
                    const exp = data.experience;
                    
                    // Populate the form
                    document.getElementById('exp_title').value = exp.title || '';
                    document.getElementById('exp_company').value = exp.company || '';
                    document.getElementById('exp_start_date').value = exp.start_date ? exp.start_date.substring(0, 7) : '';
                    document.getElementById('exp_end_date').value = exp.end_date ? exp.end_date.substring(0, 7) : '';
                    document.getElementById('exp_current').checked = exp.current_job || false;
                    document.getElementById('exp_description').value = exp.description || '';
                    
                    // Set editing state
                    this.ui.editingExperience = true;
                    this.ui.editingExperienceId = id;
                    this.ui.showExperienceForm = true;
                } else {
                    alert('Error loading experience data');
                }
            } catch (error) {
                console.error('Error loading experience:', error);
                alert('Error loading experience data. Please try again.');
            }
        },
        
        async updateExperience() {
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('id', this.ui.editingExperienceId);
                formData.append('title', document.getElementById('exp_title').value);
                formData.append('company', document.getElementById('exp_company').value);
                formData.append('location', document.getElementById('exp_location').value);
                formData.append('start_date', document.getElementById('exp_start_date').value);
                formData.append('end_date', document.getElementById('exp_end_date').value);
                formData.append('current', document.getElementById('exp_current').checked ? '1' : '0');
                formData.append('description', document.getElementById('exp_description').value);
                
                const response = await fetch('<?= $getAssetPath('/api/profile/update-experience') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Experience updated successfully!');
                    this.ui.showExperienceForm = false;
                    this.ui.editingExperience = false;
                    this.ui.editingExperienceId = null;
                    this.loadProfileStats();
                    this.loadExperience();
                } else {
                    alert(data.message || 'Error updating experience');
                }
            } catch (error) {
                console.error('Error updating experience:', error);
                alert('Error updating experience. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async deleteExperience(id) {
            if (!confirm('Are you sure you want to delete this experience?')) return;
            
            try {
                const response = await fetch(`<?= $getAssetPath('/api/profile/delete-experience') ?>?id=${id}`, {
                    method: 'DELETE'
                });
                const data = await response.json();
                
                if (data.success) {
                    alert('Experience deleted successfully!');
                    this.loadProfileStats();
                    this.loadExperience();
                } else {
                    alert(data.message || 'Error deleting experience');
                }
            } catch (error) {
                console.error('Error deleting experience:', error);
                alert('Error deleting experience. Please try again.');
            }
        },
        
        // Edit and Delete Functions for Education
        async editEducation(id) {
            try {
                // Fetch the education data
                const response = await fetch(`<?= $getAssetPath('/api/profile/get-education') ?>?id=${id}`);
                const data = await response.json();
                
                if (data.success && data.education) {
                    const edu = data.education;
                    
                    // Populate the form
                    document.getElementById('edu_institution').value = edu.institution || '';
                    document.getElementById('edu_degree').value = edu.degree || '';
                    document.getElementById('edu_field').value = edu.field_of_study || '';
                    document.getElementById('edu_start_date').value = edu.start_date ? edu.start_date.substring(0, 7) : '';
                    document.getElementById('edu_end_date').value = edu.end_date ? edu.end_date.substring(0, 7) : '';
                    document.getElementById('edu_current').checked = edu.current_student || false;
                    document.getElementById('edu_description').value = edu.description || '';
                    
                    // Set editing state
                    this.ui.editingEducation = true;
                    this.ui.editingEducationId = id;
                    this.ui.showEducationForm = true;
                } else {
                    alert('Error loading education data');
                }
            } catch (error) {
                console.error('Error loading education:', error);
                alert('Error loading education data. Please try again.');
            }
        },
        
        async updateEducation() {
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('id', this.ui.editingEducationId);
                formData.append('institution', document.getElementById('edu_institution').value);
                formData.append('degree', document.getElementById('edu_degree').value);
                formData.append('field_of_study', document.getElementById('edu_field').value);
                formData.append('start_date', document.getElementById('edu_start_date').value);
                formData.append('end_date', document.getElementById('edu_end_date').value);
                formData.append('current', document.getElementById('edu_current').checked ? '1' : '0');
                formData.append('description', document.getElementById('edu_description').value);
                
                const response = await fetch('<?= $getAssetPath('/api/profile/update-education') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Education updated successfully!');
                    this.ui.showEducationForm = false;
                    this.ui.editingEducation = false;
                    this.ui.editingEducationId = null;
                    this.loadProfileStats();
                    this.loadEducation();
                } else {
                    alert(data.message || 'Error updating education');
                }
            } catch (error) {
                console.error('Error updating education:', error);
                alert('Error updating education. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async deleteEducation(id) {
            if (!confirm('Are you sure you want to delete this education?')) return;
            
            try {
                const response = await fetch(`<?= $getAssetPath('/api/profile/delete-education') ?>?id=${id}`, {
                    method: 'DELETE'
                });
                const data = await response.json();
                
                if (data.success) {
                    alert('Education deleted successfully!');
                    this.loadProfileStats();
                    this.loadEducation();
                } else {
                    alert(data.message || 'Error deleting education');
                }
            } catch (error) {
                console.error('Error deleting education:', error);
                alert('Error deleting education. Please try again.');
            }
        },
        
        // Edit and Delete Functions for Skills
        async editSkill(id) {
            try {
                const response = await fetch(`<?= $getAssetPath('/api/profile/get-skill') ?>?id=${id}`);
                const data = await response.json();
                
                if (data.success && data.skill) {
                    const skill = data.skill;
                    document.getElementById('skill_name').value = skill.skill_name || '';
                    document.getElementById('skill_level').value = skill.proficiency_level || 'beginner';
                    
                    this.ui.editingSkill = true;
                    this.ui.editingSkillId = id;
                    this.ui.showSkillForm = true;
                } else {
                    alert('Error loading skill data');
                }
            } catch (error) {
                console.error('Error loading skill:', error);
                alert('Error loading skill data. Please try again.');
            }
        },
        
        async updateSkill() {
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('id', this.ui.editingSkillId);
                formData.append('skill_name', document.getElementById('skill_name').value);
                formData.append('proficiency_level', document.getElementById('skill_level').value);
                
                const response = await fetch('<?= $getAssetPath('/api/profile/update-skill') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Skill updated successfully!');
                    this.ui.showSkillForm = false;
                    this.ui.editingSkill = false;
                    this.ui.editingSkillId = null;
                    this.loadProfileStats();
                    this.loadSkills();
                } else {
                    alert(data.message || 'Error updating skill');
                }
            } catch (error) {
                console.error('Error updating skill:', error);
                alert('Error updating skill. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async deleteSkill(id) {
            if (!confirm('Are you sure you want to delete this skill?')) return;
            
            try {
                const response = await fetch(`<?= $getAssetPath('/api/profile/delete-skill') ?>?id=${id}`, {
                    method: 'DELETE'
                });
                const data = await response.json();
                
                if (data.success) {
                    alert('Skill deleted successfully!');
                    this.loadProfileStats();
                    this.loadSkills();
                } else {
                    alert(data.message || 'Error deleting skill');
                }
            } catch (error) {
                console.error('Error deleting skill:', error);
                alert('Error deleting skill. Please try again.');
            }
        },
        
        // Edit and Delete Functions for Portfolio
        async editPortfolio(id) {
            try {
                const response = await fetch(`<?= $getAssetPath('/api/profile/get-portfolio') ?>?id=${id}`);
                const data = await response.json();
                
                if (data.success && data.portfolio) {
                    const portfolio = data.portfolio;
                    document.getElementById('portfolio_title').value = portfolio.title || '';
                    document.getElementById('portfolio_url').value = portfolio.url || '';
                    document.getElementById('portfolio_description').value = portfolio.description || '';
                    
                    this.ui.editingPortfolio = true;
                    this.ui.editingPortfolioId = id;
                    this.ui.showPortfolioForm = true;
                } else {
                    alert('Error loading portfolio data');
                }
            } catch (error) {
                console.error('Error loading portfolio:', error);
                alert('Error loading portfolio data. Please try again.');
            }
        },
        
        async updatePortfolio() {
            this.ui.loading = true;
            try {
                const formData = new FormData();
                formData.append('id', this.ui.editingPortfolioId);
                formData.append('title', document.getElementById('portfolio_title').value);
                formData.append('url', document.getElementById('portfolio_url').value);
                formData.append('description', document.getElementById('portfolio_description').value);
                
                const response = await fetch('<?= $getAssetPath('/api/profile/update-portfolio') ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Portfolio item updated successfully!');
                    this.ui.showPortfolioForm = false;
                    this.ui.editingPortfolio = false;
                    this.ui.editingPortfolioId = null;
                    this.loadProfileStats();
                    this.loadPortfolio();
                } else {
                    alert(data.message || 'Error updating portfolio item');
                }
            } catch (error) {
                console.error('Error updating portfolio:', error);
                alert('Error updating portfolio item. Please try again.');
            } finally {
                this.ui.loading = false;
            }
        },
        
        async deletePortfolio(id) {
            if (!confirm('Are you sure you want to delete this portfolio item?')) return;
            
            try {
                const response = await fetch(`<?= $getAssetPath('/api/profile/delete-portfolio') ?>?id=${id}`, {
                    method: 'DELETE'
                });
                const data = await response.json();
                
                if (data.success) {
                    alert('Portfolio item deleted successfully!');
                    this.loadProfileStats();
                    this.loadPortfolio();
                } else {
                    alert(data.message || 'Error deleting portfolio item');
                }
            } catch (error) {
                console.error('Error deleting portfolio:', error);
                alert('Error deleting portfolio item. Please try again.');
            }
        }
    }
}
</script>
