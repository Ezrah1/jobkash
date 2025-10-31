<?php

namespace App\Services;

use App\Services\DatabaseService;
use App\Services\ConfigurationManager;

/**
 * Centralized Profile Manager
 * Handles all user profile-related functionality including LinkedIn-style profiles
 */
class ProfileManager
{
    private $db;
    private $config;
    
    public function __construct(DatabaseService $db, ConfigurationManager $config = null)
    {
        $this->db = $db;
        $this->config = $config ?? new ConfigurationManager($db);
    }
    
    /**
     * Create or update user profile
     */
    public function createOrUpdateProfile(int $userId, array $profileData): array
    {
        try {
            // Check if profile exists
            $existingProfile = $this->getProfileByUserId($userId);
            
            if ($existingProfile) {
                return $this->updateProfile($userId, $profileData);
            } else {
                return $this->createProfile($userId, $profileData);
            }
            
        } catch (\Exception $e) {
            error_log("Create or update profile error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Create new profile
     */
    public function createProfile(int $userId, array $profileData): array
    {
        try {
            // Generate unique username and slug
            $username = $this->generateUniqueUsername($profileData['username'] ?? null, $userId);
            $slug = $this->generateSlug($username);
            
            $sql = "INSERT INTO user_profiles (
                user_id, username, slug, headline, about, profile_photo, cover_photo,
                location, website, phone, email_public, phone_public, location_public,
                website_public, profile_public
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $userId,
                $username,
                $slug,
                $profileData['headline'] ?? null,
                $profileData['about'] ?? null,
                $profileData['profile_photo'] ?? null,
                $profileData['cover_photo'] ?? null,
                $profileData['location'] ?? null,
                $profileData['website'] ?? null,
                $profileData['phone'] ?? null,
                $profileData['email_public'] ?? false,
                $profileData['phone_public'] ?? false,
                $profileData['location_public'] ?? true,
                $profileData['website_public'] ?? true,
                $profileData['profile_public'] ?? true
            ];
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                $profileId = $this->db->getLastInsertId();
                
                // Create default profile settings
                $this->createDefaultProfileSettings($userId);
                
                return [
                    'success' => true,
                    'profile_id' => $profileId,
                    'username' => $username,
                    'slug' => $slug,
                    'message' => 'Profile created successfully'
                ];
            } else {
                throw new \Exception("Failed to create profile");
            }
            
        } catch (\Exception $e) {
            error_log("Create profile error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update existing profile
     */
    public function updateProfile(int $userId, array $profileData): array
    {
        try {
            $updateFields = [];
            $params = [];
            
            $allowedFields = [
                'headline', 'about', 'profile_photo', 'cover_photo', 'location',
                'website', 'phone', 'email_public', 'phone_public', 'location_public',
                'website_public', 'profile_public'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($profileData[$field])) {
                    $updateFields[] = "{$field} = ?";
                    $params[] = $profileData[$field];
                }
            }
            
            // Handle username/slug update
            if (isset($profileData['username'])) {
                $newUsername = $this->generateUniqueUsername($profileData['username'], $userId);
                $newSlug = $this->generateSlug($newUsername);
                $updateFields[] = "username = ?";
                $updateFields[] = "slug = ?";
                $params[] = $newUsername;
                $params[] = $newSlug;
            }
            
            if (empty($updateFields)) {
                throw new \Exception("No valid fields to update");
            }
            
            $updateFields[] = "last_updated = NOW()";
            $params[] = $userId;
            
            $sql = "UPDATE user_profiles SET " . implode(', ', $updateFields) . " WHERE user_id = ?";
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Profile updated successfully'
                ];
            } else {
                throw new \Exception("Failed to update profile");
            }
            
        } catch (\Exception $e) {
            error_log("Update profile error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get profile by user ID
     */
    public function getProfileByUserId(int $userId): ?array
    {
        try {
            $sql = "SELECT up.*, u.first_name, u.last_name, u.email, u.role, u.location as user_location, u.bio
                    FROM user_profiles up
                    LEFT JOIN users u ON up.user_id = u.id
                    WHERE up.user_id = ?";
            
            $profiles = $this->db->query($sql, [$userId]);
            return $profiles[0] ?? null;
            
        } catch (\Exception $e) {
            error_log("Get profile by user ID error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get profile by username/slug
     */
    public function getProfileBySlug(string $slug): ?array
    {
        try {
            $sql = "SELECT up.*, u.first_name, u.last_name, u.email, u.role
                    FROM user_profiles up
                    LEFT JOIN users u ON up.user_id = u.id
                    WHERE up.slug = ? AND up.profile_public = 1";
            
            $profiles = $this->db->query($sql, [$slug]);
            return $profiles[0] ?? null;
            
        } catch (\Exception $e) {
            error_log("Get profile by slug error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get complete profile with all sections
     */
    public function getCompleteProfile(string $slug): ?array
    {
        try {
            $profile = $this->getProfileBySlug($slug);
            if (!$profile) {
                return null;
            }
            
            $userId = $profile['user_id'];
            
            // Get work experience
            $profile['work_experience'] = $this->getWorkExperience($userId);
            
            // Get education
            $profile['education'] = $this->getEducation($userId);
            
            // Get skills
            $profile['skills'] = $this->getSkills($userId);
            
            // Get certifications
            $profile['certifications'] = $this->getCertifications($userId);
            
            // Get portfolio
            $profile['portfolio'] = $this->getPortfolio($userId);
            
            // Get social links
            $profile['social_links'] = $this->getSocialLinks($userId);
            
            // Increment view count
            $this->incrementProfileViews($userId);
            
            return $profile;
            
        } catch (\Exception $e) {
            error_log("Get complete profile error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get work experience
     */
    public function getWorkExperience(int $userId): array
    {
        try {
            $sql = "SELECT * FROM work_experience 
                    WHERE user_id = ? AND visibility = 'public' 
                    ORDER BY sort_order ASC, start_date DESC";
            
            $experience = $this->db->query($sql, [$userId]);
            
            // Format dates properly
            foreach ($experience as &$exp) {
                if ($exp['start_date'] && $exp['start_date'] !== '0000-00-00') {
                    $exp['start_date'] = date('Y-m-d', strtotime($exp['start_date']));
                } else {
                    $exp['start_date'] = null;
                }
                
                if ($exp['end_date'] && $exp['end_date'] !== '0000-00-00') {
                    $exp['end_date'] = date('Y-m-d', strtotime($exp['end_date']));
                } else {
                    $exp['end_date'] = null;
                }
            }
            
            return $experience;
            
        } catch (\Exception $e) {
            error_log("Get work experience error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Add work experience
     */
    public function addWorkExperience(int $userId, array $experienceData): array
    {
        try {
            $sql = "INSERT INTO work_experience (
                user_id, title, company, location, employment_type, start_date, end_date,
                current_job, description, achievements, skills_used, company_logo,
                company_website, visibility, sort_order
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            // Handle empty dates properly
            $startDate = !empty($experienceData['start_date']) ? $experienceData['start_date'] . '-01' : null;
            $endDate = !empty($experienceData['end_date']) ? $experienceData['end_date'] . '-01' : null;
            
            $params = [
                $userId,
                $experienceData['title'],
                $experienceData['company'],
                $experienceData['location'] ?? null,
                $experienceData['employment_type'] ?? 'full_time',
                $startDate,
                $endDate,
                $experienceData['current_job'] ?? false,
                $experienceData['description'] ?? null,
                $experienceData['achievements'] ?? null,
                $experienceData['skills_used'] ?? null,
                $experienceData['company_logo'] ?? null,
                $experienceData['company_website'] ?? null,
                $experienceData['visibility'] ?? 'public',
                $experienceData['sort_order'] ?? 0
            ];
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Work experience added successfully'
                ];
            } else {
                throw new \Exception("Failed to add work experience");
            }
            
        } catch (\Exception $e) {
            error_log("Add work experience error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get education
     */
    public function getEducation(int $userId): array
    {
        try {
            $sql = "SELECT * FROM education 
                    WHERE user_id = ? AND visibility = 'public' 
                    ORDER BY sort_order ASC, start_date DESC";
            
            $education = $this->db->query($sql, [$userId]);
            
            // Format dates properly
            foreach ($education as &$edu) {
                if ($edu['start_date'] && $edu['start_date'] !== '0000-00-00') {
                    $edu['start_date'] = date('Y-m-d', strtotime($edu['start_date']));
                } else {
                    $edu['start_date'] = null;
                }
                
                if ($edu['end_date'] && $edu['end_date'] !== '0000-00-00') {
                    $edu['end_date'] = date('Y-m-d', strtotime($edu['end_date']));
                } else {
                    $edu['end_date'] = null;
                }
            }
            
            return $education;
            
        } catch (\Exception $e) {
            error_log("Get education error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Add education
     */
    public function addEducation(int $userId, array $educationData): array
    {
        try {
            $sql = "INSERT INTO education (
                user_id, institution, degree, field_of_study, start_date, end_date,
                current_student, gpa, description, activities, institution_logo,
                institution_website, visibility, sort_order
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            // Handle empty dates properly
            $startDate = !empty($educationData['start_date']) ? $educationData['start_date'] . '-01' : null;
            $endDate = !empty($educationData['end_date']) ? $educationData['end_date'] . '-01' : null;
            
            $params = [
                $userId,
                $educationData['institution'],
                $educationData['degree'] ?? null,
                $educationData['field_of_study'] ?? null,
                $startDate,
                $endDate,
                $educationData['current_student'] ?? false,
                $educationData['gpa'] ?? null,
                $educationData['description'] ?? null,
                $educationData['activities'] ?? null,
                $educationData['institution_logo'] ?? null,
                $educationData['institution_website'] ?? null,
                $educationData['visibility'] ?? 'public',
                $educationData['sort_order'] ?? 0
            ];
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Education added successfully'
                ];
            } else {
                throw new \Exception("Failed to add education");
            }
            
        } catch (\Exception $e) {
            error_log("Add education error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get skills
     */
    public function getSkills(int $userId): array
    {
        try {
            $sql = "SELECT * FROM skills 
                    WHERE user_id = ? AND visibility = 'public' 
                    ORDER BY sort_order ASC, skill_name ASC";
            
            return $this->db->query($sql, [$userId]);
            
        } catch (\Exception $e) {
            error_log("Get skills error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Add skill
     */
    public function addSkill(int $userId, array $skillData): array
    {
        try {
            $sql = "INSERT INTO skills (
                user_id, skill_name, proficiency_level, category, years_experience,
                description, visibility, sort_order
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $userId,
                $skillData['skill_name'],
                $skillData['proficiency_level'] ?? 'intermediate',
                $skillData['category'] ?? null,
                $skillData['years_experience'] ?? null,
                $skillData['description'] ?? null,
                $skillData['visibility'] ?? 'public',
                $skillData['sort_order'] ?? 0
            ];
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Skill added successfully'
                ];
            } else {
                throw new \Exception("Failed to add skill");
            }
            
        } catch (\Exception $e) {
            error_log("Add skill error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get certifications
     */
    public function getCertifications(int $userId): array
    {
        try {
            $sql = "SELECT * FROM certifications 
                    WHERE user_id = ? AND visibility = 'public' 
                    ORDER BY sort_order ASC, issue_date DESC";
            
            return $this->db->query($sql, [$userId]);
            
        } catch (\Exception $e) {
            error_log("Get certifications error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get portfolio
     */
    public function getPortfolio(int $userId): array
    {
        try {
            $sql = "SELECT * FROM portfolio 
                    WHERE user_id = ? AND visibility = 'public' 
                    ORDER BY sort_order ASC, start_date DESC";
            
            return $this->db->query($sql, [$userId]);
            
        } catch (\Exception $e) {
            error_log("Get portfolio error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get social links
     */
    public function getSocialLinks(int $userId): array
    {
        try {
            $sql = "SELECT * FROM social_links 
                    WHERE user_id = ? AND visibility = 'public' 
                    ORDER BY sort_order ASC, platform ASC";
            
            return $this->db->query($sql, [$userId]);
            
        } catch (\Exception $e) {
            error_log("Get social links error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Increment profile views
     */
    public function incrementProfileViews(int $userId): bool
    {
        try {
            $sql = "UPDATE user_profiles SET views_count = views_count + 1 WHERE user_id = ?";
            return $this->db->execute($sql, [$userId]);
            
        } catch (\Exception $e) {
            error_log("Increment profile views error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Record profile view
     */
    public function recordProfileView(int $profileUserId, ?int $viewerUserId = null): bool
    {
        try {
            $sql = "INSERT INTO profile_views (profile_user_id, viewer_user_id, ip_address, user_agent, referrer) 
                    VALUES (?, ?, ?, ?, ?)";
            
            $params = [
                $profileUserId,
                $viewerUserId,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null,
                $_SERVER['HTTP_REFERER'] ?? null
            ];
            
            return $this->db->execute($sql, $params);
            
        } catch (\Exception $e) {
            error_log("Record profile view error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generate unique username
     */
    private function generateUniqueUsername(?string $preferredUsername, int $userId): string
    {
        if ($preferredUsername) {
            $baseUsername = $this->sanitizeUsername($preferredUsername);
        } else {
            $baseUsername = 'user_' . $userId;
        }
        
        $username = $baseUsername;
        $counter = 1;
        
        while ($this->usernameExists($username, $userId)) {
            $username = $baseUsername . '_' . $counter;
            $counter++;
        }
        
        return $username;
    }
    
    /**
     * Generate slug from username
     */
    private function generateSlug(string $username): string
    {
        return strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $username), '-'));
    }
    
    /**
     * Sanitize username
     */
    private function sanitizeUsername(string $username): string
    {
        return strtolower(trim(preg_replace('/[^a-zA-Z0-9_-]/', '', $username)));
    }
    
    /**
     * Check if username exists
     */
    private function usernameExists(string $username, int $excludeUserId): bool
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM user_profiles WHERE username = ? AND user_id != ?";
            $result = $this->db->query($sql, [$username, $excludeUserId]);
            return ($result[0]['count'] ?? 0) > 0;
            
        } catch (\Exception $e) {
            error_log("Check username exists error: " . $e->getMessage());
            return true; // Assume exists on error to be safe
        }
    }
    
    /**
     * Create default profile settings
     */
    private function createDefaultProfileSettings(int $userId): bool
    {
        try {
            $sql = "INSERT INTO profile_settings (user_id) VALUES (?)";
            return $this->db->execute($sql, [$userId]);
            
        } catch (\Exception $e) {
            error_log("Create default profile settings error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get profile statistics
     */
    public function getProfileStats(int $userId): array
    {
        try {
            $profile = $this->getProfileByUserId($userId);
            if (!$profile) {
                return [];
            }
            
            // Get current counts for all sections
            $workExperienceCount = count($this->getWorkExperience($userId));
            $educationCount = count($this->getEducation($userId));
            $skillsCount = count($this->getSkills($userId));
            $certificationsCount = count($this->getCertifications($userId));
            $portfolioCount = count($this->getPortfolio($userId));
            $socialLinksCount = count($this->getSocialLinks($userId));
            
            // Calculate completion percentage with current data
            $completion = $this->calculateProfileCompletion($profile, [
                'work_experience_count' => $workExperienceCount,
                'education_count' => $educationCount,
                'skills_count' => $skillsCount,
                'certifications_count' => $certificationsCount,
                'portfolio_count' => $portfolioCount,
                'social_links_count' => $socialLinksCount
            ]);
            
            $stats = [
                'profile_completion' => $completion,
                'completion' => $completion, // For frontend compatibility
                'views_count' => $profile['views_count'] ?? 0,
                'work_experience_count' => $workExperienceCount,
                'education_count' => $educationCount,
                'skills_count' => $skillsCount,
                'certifications_count' => $certificationsCount,
                'portfolio_count' => $portfolioCount,
                'social_links_count' => $socialLinksCount
            ];
            
            return $stats;
            
        } catch (\Exception $e) {
            error_log("Get profile stats error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Calculate profile completion percentage
     */
    private function calculateProfileCompletion(array $profile, array $counts = []): int
    {
        $fields = [
            'headline' => 10,
            'about' => 15,
            'profile_photo' => 10,
            'user_location' => 5, // Use user_location instead of location
            'website' => 5
        ];
        
        $completed = 0;
        $total = 0;
        
        foreach ($fields as $field => $weight) {
            $total += $weight;
            if (!empty($profile[$field])) {
                $completed += $weight;
            }
        }
        
        // Add sections weight using provided counts
        $sections = ['work_experience_count', 'education_count', 'skills_count', 'certifications_count', 'portfolio_count', 'social_links_count'];
        $sectionWeight = 10;
        
        foreach ($sections as $section) {
            $total += $sectionWeight;
            if (isset($counts[$section]) && $counts[$section] > 0) {
                $completed += $sectionWeight;
            }
        }
        
        return $total > 0 ? round(($completed / $total) * 100) : 0;
    }
    
    /**
     * Update education
     */
    public function updateEducation(int $userId, int $educationId, array $data): array
    {
        try {
            $startDate = !empty($data['start_date']) ? $data['start_date'] . '-01' : null;
            $endDate = !empty($data['end_date']) ? $data['end_date'] . '-01' : null;
            
            $sql = "UPDATE education SET 
                    institution = ?, 
                    degree = ?, 
                    field_of_study = ?, 
                    start_date = ?, 
                    end_date = ?, 
                    current_student = ?, 
                    description = ?,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND user_id = ?";
            
            $params = [
                $data['institution'],
                $data['degree'],
                $data['field_of_study'],
                $startDate,
                $endDate,
                $data['current_student'] ? 1 : 0,
                $data['description'],
                $educationId,
                $userId
            ];
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Education updated successfully'
                ];
            } else {
                throw new \Exception("Failed to update education");
            }
            
        } catch (\Exception $e) {
            error_log("Update education error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update work experience
     */
    public function updateWorkExperience(int $userId, int $experienceId, array $data): array
    {
        try {
            $startDate = !empty($data['start_date']) ? $data['start_date'] . '-01' : null;
            $endDate = !empty($data['end_date']) ? $data['end_date'] . '-01' : null;
            
            $sql = "UPDATE work_experience SET 
                    title = ?, 
                    company = ?, 
                    location = ?, 
                    start_date = ?, 
                    end_date = ?, 
                    current_employee = ?, 
                    description = ?,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND user_id = ?";
            
            $params = [
                $data['title'],
                $data['company'],
                $data['location'],
                $startDate,
                $endDate,
                $data['current_employee'] ? 1 : 0,
                $data['description'],
                $experienceId,
                $userId
            ];
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Work experience updated successfully'
                ];
            } else {
                throw new \Exception("Failed to update work experience");
            }
            
        } catch (\Exception $e) {
            error_log("Update work experience error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update portfolio item
     */
    public function updatePortfolio(int $userId, int $portfolioId, array $data): array
    {
        try {
            $sql = "UPDATE portfolio_items SET 
                    title = ?, 
                    url = ?, 
                    description = ?,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND user_id = ?";
            
            $params = [
                $data['title'],
                $data['url'],
                $data['description'],
                $portfolioId,
                $userId
            ];
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Portfolio item updated successfully'
                ];
            } else {
                throw new \Exception("Failed to update portfolio item");
            }
            
        } catch (\Exception $e) {
            error_log("Update portfolio error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function deleteWorkExperience(int $userId, int $experienceId): array
    {
        try {
            $sql = "DELETE FROM work_experience WHERE id = ? AND user_id = ?";
            $success = $this->db->execute($sql, [$experienceId, $userId]);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Work experience deleted successfully'
                ];
            } else {
                throw new \Exception("Failed to delete work experience");
            }
            
        } catch (\Exception $e) {
            error_log("Delete work experience error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete education
     */
    public function deleteEducation(int $userId, int $educationId): array
    {
        try {
            $sql = "DELETE FROM education WHERE id = ? AND user_id = ?";
            $success = $this->db->execute($sql, [$educationId, $userId]);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Education deleted successfully'
                ];
            } else {
                throw new \Exception("Failed to delete education");
            }
            
        } catch (\Exception $e) {
            error_log("Delete education error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete skill
     */
    public function deleteSkill(int $userId, int $skillId): array
    {
        try {
            $sql = "DELETE FROM skills WHERE id = ? AND user_id = ?";
            $success = $this->db->execute($sql, [$skillId, $userId]);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Skill deleted successfully'
                ];
            } else {
                throw new \Exception("Failed to delete skill");
            }
            
        } catch (\Exception $e) {
            error_log("Delete skill error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete portfolio item
     */
    public function deletePortfolio(int $userId, int $portfolioId): array
    {
        try {
            $sql = "DELETE FROM portfolio_items WHERE id = ? AND user_id = ?";
            $success = $this->db->execute($sql, [$portfolioId, $userId]);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Portfolio item deleted successfully'
                ];
            } else {
                throw new \Exception("Failed to delete portfolio item");
            }
            
        } catch (\Exception $e) {
            error_log("Delete portfolio error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
