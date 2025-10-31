<?php

namespace App\Http\Controllers;

use App\Services\DatabaseService;
use App\Services\ProfileManager;
use App\Services\ConfigurationManager;

class ProfileController
{
    private $db;
    private $config;
    private $profileManager;

    public function __construct()
    {
        $this->db = new DatabaseService();
        $this->config = new ConfigurationManager($this->db);
        $this->profileManager = new ProfileManager($this->db, $this->config);
    }

    /**
     * Get profile by username/slug
     */
    public function getProfile()
    {
        try {
            $username = $_GET['username'] ?? '';
            
            if (empty($username)) {
                return $this->jsonResponse(['error' => 'Username is required'], 400);
            }
            
            $profile = $this->profileManager->getCompleteProfile($username);
            
            if (!$profile) {
                return $this->jsonResponse(['error' => 'Profile not found'], 404);
            }
            
            // Record view if not the profile owner
            $viewerUserId = $_SESSION['user_id'] ?? null;
            if ($viewerUserId !== $profile['user_id']) {
                $this->profileManager->recordProfileView($profile['user_id'], $viewerUserId);
            }
            
            return $this->jsonResponse([
                'success' => true,
                'profile' => $profile
            ]);
            
        } catch (\Exception $e) {
            error_log("Get profile error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to get profile'], 500);
        }
    }

    /**
     * Update profile
     */
    public function updateProfile()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $data = [
                'first_name' => $_POST['first_name'] ?? '',
                'last_name' => $_POST['last_name'] ?? '',
                'headline' => $_POST['headline'] ?? '',
                'about' => $_POST['about'] ?? '',
                'location' => $_POST['location'] ?? '',
                'website' => $_POST['website'] ?? '',
                'profile_public' => ($_POST['profile_public'] ?? '0') === '1'
            ];
            
            $result = $this->profileManager->updateProfile($userId, $data);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Update profile error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to update profile'], 500);
        }
    }

    /**
     * Add work experience
     */
    public function addWorkExperience()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $data = [
                'company' => $_POST['company'] ?? '',
                'position' => $_POST['position'] ?? '',
                'start_date' => $_POST['start_date'] ?? '',
                'end_date' => $_POST['end_date'] ?? '',
                'current_job' => ($_POST['current'] ?? '0') === '1',
                'description' => $_POST['description'] ?? ''
            ];
            
            $result = $this->profileManager->addWorkExperience($userId, $data);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Add work experience error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to add work experience'], 500);
        }
    }

    /**
     * Add education
     */
    public function addEducation()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $data = [
                'institution' => $_POST['institution'] ?? '',
                'degree' => $_POST['degree'] ?? '',
                'field_of_study' => $_POST['field_of_study'] ?? '',
                'start_date' => $_POST['start_date'] ?? '',
                'end_date' => $_POST['end_date'] ?? '',
                'current_student' => ($_POST['current'] ?? '0') === '1',
                'description' => $_POST['description'] ?? ''
            ];
            
            $result = $this->profileManager->addEducation($userId, $data);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Add education error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to add education'], 500);
        }
    }

    /**
     * Add skill
     */
    public function addSkill()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $data = [
                'name' => $_POST['name'] ?? '',
                'proficiency_level' => $_POST['proficiency_level'] ?? 'beginner'
            ];
            
            $result = $this->profileManager->addSkill($userId, $data);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Add skill error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to add skill'], 500);
        }
    }

    /**
     * Get profile statistics
     */
    public function getProfileStats()
    {
        try {
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $stats = $this->profileManager->getProfileStats($userId);
            
            return $this->jsonResponse([
                'success' => true,
                'stats' => $stats
            ]);
            
        } catch (\Exception $e) {
            error_log("Get profile stats error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to get profile stats'], 500);
        }
    }

    /**
     * Check username availability
     */
    public function checkUsername()
    {
        try {
            $username = $_GET['username'] ?? '';
            
            if (empty($username)) {
                return $this->jsonResponse(['error' => 'Username is required'], 400);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            
            // Check if username exists
            $sql = "SELECT COUNT(*) as count FROM user_profiles WHERE username = ?";
            $params = [$username];
            
            if ($userId) {
                $sql .= " AND user_id != ?";
                $params[] = $userId;
            }
            
            $result = $this->db->query($sql, $params);
            $exists = ($result[0]['count'] ?? 0) > 0;
            
            return $this->jsonResponse([
                'success' => true,
                'available' => !$exists,
                'username' => $username
            ]);
            
        } catch (\Exception $e) {
            error_log("Check username error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to check username'], 500);
        }
    }

    /**
     * Upload profile photo
     */
    public function uploadProfilePhoto()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                return $this->jsonResponse(['error' => 'No file uploaded'], 400);
            }
            
            $file = $_FILES['photo'];
            
            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                return $this->jsonResponse(['error' => 'Invalid file type'], 400);
            }
            
            // Validate file size (5MB max)
            if ($file['size'] > 5 * 1024 * 1024) {
                return $this->jsonResponse(['error' => 'File too large'], 400);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $userId . '_' . time() . '.' . $extension;
            $uploadPath = 'public/uploads/profiles/' . $filename;
            
            // Create directory if it doesn't exist
            $uploadDir = dirname($uploadPath);
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                // Update profile with new photo
                $result = $this->profileManager->updateProfile($userId, [
                    'profile_photo' => '/' . $uploadPath
                ]);
                
                if ($result['success']) {
                    return $this->jsonResponse([
                        'success' => true,
                        'photo_url' => '/' . $uploadPath,
                        'message' => 'Profile photo updated successfully'
                    ]);
                } else {
                    return $this->jsonResponse(['error' => 'Failed to update profile'], 500);
                }
            } else {
                return $this->jsonResponse(['error' => 'Failed to upload file'], 500);
            }
            
        } catch (\Exception $e) {
            error_log("Upload profile photo error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to upload photo'], 500);
        }
    }

    /**
     * Add portfolio item
     */
    public function addPortfolio()
    {
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];
            $title = $_POST['title'] ?? '';
            $url = $_POST['url'] ?? '';
            $description = $_POST['description'] ?? '';

            // Validate input
            if (empty($title) || empty($url)) {
                return $this->jsonResponse(['error' => 'Title and URL are required'], 400);
            }

            // Validate URL format
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                return $this->jsonResponse(['error' => 'Invalid URL format'], 400);
            }

            // Insert portfolio item
            $result = $this->db->execute(
                "INSERT INTO portfolio_items (user_id, title, url, description, created_at) VALUES (?, ?, ?, ?, NOW())",
                [$userId, $title, $url, $description]
            );

            if ($result) {
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Portfolio item added successfully'
                ]);
            } else {
                return $this->jsonResponse(['error' => 'Failed to add portfolio item'], 500);
            }

        } catch (Exception $e) {
            error_log("Add portfolio error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    public function getExperience()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];
            $experience = $this->db->query(
                "SELECT * FROM work_experience WHERE user_id = ? ORDER BY start_date DESC",
                [$userId]
            );

            return $this->jsonResponse([
                'success' => true,
                'experience' => $experience
            ]);

        } catch (Exception $e) {
            error_log("Get experience error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    public function getEducation()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];
            $education = $this->db->query(
                "SELECT * FROM education WHERE user_id = ? ORDER BY start_date DESC",
                [$userId]
            );

            return $this->jsonResponse([
                'success' => true,
                'education' => $education
            ]);

        } catch (Exception $e) {
            error_log("Get education error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    public function getSkills()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];
            $skills = $this->db->query(
                "SELECT * FROM skills WHERE user_id = ? ORDER BY skill_name ASC",
                [$userId]
            );

            return $this->jsonResponse([
                'success' => true,
                'skills' => $skills
            ]);

        } catch (Exception $e) {
            error_log("Get skills error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    public function getPortfolio()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];
            $portfolio = $this->db->query(
                "SELECT * FROM portfolio_items WHERE user_id = ? ORDER BY created_at DESC",
                [$userId]
            );

            return $this->jsonResponse([
                'success' => true,
                'portfolio' => $portfolio
            ]);

        } catch (Exception $e) {
            error_log("Get portfolio error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    public function uploadPhoto()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                return $this->jsonResponse(['error' => 'No photo uploaded'], 400);
            }

            $file = $_FILES['photo'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            
            if (!in_array($file['type'], $allowedTypes)) {
                return $this->jsonResponse(['error' => 'Invalid file type. Only JPEG, PNG, and GIF are allowed.'], 400);
            }

            if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
                return $this->jsonResponse(['error' => 'File too large. Maximum size is 5MB.'], 400);
            }

            $userId = $_SESSION['user_id'];
            $uploadDir = 'public/uploads/images/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $userId . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Update user profile with photo path
                $this->db->execute(
                    "UPDATE user_profiles SET profile_photo = ? WHERE user_id = ?",
                    [$filepath, $userId]
                );

                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Photo uploaded successfully',
                    'photo_path' => $filepath
                ]);
            } else {
                return $this->jsonResponse(['error' => 'Failed to upload photo'], 500);
            }

        } catch (Exception $e) {
            error_log("Upload photo error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    public function uploadResume()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
                return $this->jsonResponse(['error' => 'No resume uploaded'], 400);
            }

            $file = $_FILES['resume'];
            $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            
            if (!in_array($file['type'], $allowedTypes)) {
                return $this->jsonResponse(['error' => 'Invalid file type. Only PDF, DOC, and DOCX are allowed.'], 400);
            }

            if ($file['size'] > 10 * 1024 * 1024) { // 10MB limit
                return $this->jsonResponse(['error' => 'File too large. Maximum size is 10MB.'], 400);
            }

            $userId = $_SESSION['user_id'];
            $uploadDir = 'public/uploads/resumes/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'resume_' . $userId . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Store resume path
                $this->db->execute(
                    "INSERT INTO user_resumes (user_id, file_path, original_name, uploaded_at) VALUES (?, ?, ?, NOW())",
                    [$userId, $filepath, $file['name']]
                );

                // TODO: Implement resume parsing to extract data and populate profile fields
                // For now, just return success
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Resume uploaded successfully. Parsing will be implemented soon.',
                    'file_path' => $filepath
                ]);
            } else {
                return $this->jsonResponse(['error' => 'Failed to upload resume'], 500);
            }

        } catch (Exception $e) {
            error_log("Upload resume error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    public function generateResume()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            // TODO: Implement resume generation from profile data
            // This would create a PDF resume using the user's profile information
            
            return $this->jsonResponse([
                'success' => true,
                'message' => 'Resume generation will be implemented soon'
            ]);

        } catch (Exception $e) {
            error_log("Generate resume error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    public function downloadResume()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Authentication required']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            $resume = $this->db->queryOne(
                "SELECT * FROM user_resumes WHERE user_id = ? ORDER BY uploaded_at DESC LIMIT 1",
                [$userId]
            );

            if (!$resume || !file_exists($resume['file_path'])) {
                http_response_code(404);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'No resume found']);
                exit;
            }

            // Set headers for file download
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $resume['original_name'] . '"');
            header('Content-Length: ' . filesize($resume['file_path']));
            
            readfile($resume['file_path']);
            exit;

        } catch (Exception $e) {
            error_log("Download resume error: " . $e->getMessage());
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Internal server error']);
            exit;
        }
    }

    /**
     * Get single education record
     */
    public function getEducationById()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $id = $_GET['id'] ?? null;
            if (!$id) {
                return $this->jsonResponse(['error' => 'Education ID is required'], 400);
            }

            $userId = $_SESSION['user_id'];
            $education = $this->db->queryOne(
                "SELECT * FROM education WHERE id = ? AND user_id = ?",
                [$id, $userId]
            );

            if (!$education) {
                return $this->jsonResponse(['error' => 'Education not found'], 404);
            }

            return $this->jsonResponse([
                'success' => true,
                'education' => $education
            ]);

        } catch (Exception $e) {
            error_log("Get education by ID error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * Update education
     */
    public function updateEducation()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $id = $_POST['id'] ?? null;
            if (!$id) {
                return $this->jsonResponse(['error' => 'Education ID is required'], 400);
            }
            
            $data = [
                'institution' => $_POST['institution'] ?? '',
                'degree' => $_POST['degree'] ?? '',
                'field_of_study' => $_POST['field_of_study'] ?? '',
                'start_date' => $_POST['start_date'] ?? '',
                'end_date' => $_POST['end_date'] ?? '',
                'current_student' => ($_POST['current'] ?? '0') === '1',
                'description' => $_POST['description'] ?? ''
            ];
            
            $result = $this->profileManager->updateEducation($userId, $id, $data);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Update education error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to update education'], 500);
        }
    }

    /**
     * Get single work experience record
     */
    public function getExperienceById()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $id = $_GET['id'] ?? null;
            if (!$id) {
                return $this->jsonResponse(['error' => 'Experience ID is required'], 400);
            }

            $userId = $_SESSION['user_id'];
            $experience = $this->db->queryOne(
                "SELECT * FROM work_experience WHERE id = ? AND user_id = ?",
                [$id, $userId]
            );

            if (!$experience) {
                return $this->jsonResponse(['error' => 'Experience not found'], 404);
            }

            return $this->jsonResponse([
                'success' => true,
                'experience' => $experience
            ]);

        } catch (Exception $e) {
            error_log("Get experience by ID error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * Update work experience
     */
    public function updateExperience()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $id = $_POST['id'] ?? null;
            if (!$id) {
                return $this->jsonResponse(['error' => 'Experience ID is required'], 400);
            }
            
            $data = [
                'title' => $_POST['title'] ?? '',
                'company' => $_POST['company'] ?? '',
                'location' => $_POST['location'] ?? '',
                'start_date' => $_POST['start_date'] ?? '',
                'end_date' => $_POST['end_date'] ?? '',
                'current_employee' => ($_POST['current'] ?? '0') === '1',
                'description' => $_POST['description'] ?? ''
            ];
            
            $result = $this->profileManager->updateWorkExperience($userId, $id, $data);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Update experience error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to update experience'], 500);
        }
    }

    /**
     * Get single portfolio record
     */
    public function getPortfolioById()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $id = $_GET['id'] ?? null;
            if (!$id) {
                return $this->jsonResponse(['error' => 'Portfolio ID is required'], 400);
            }

            $userId = $_SESSION['user_id'];
            $portfolio = $this->db->queryOne(
                "SELECT * FROM portfolio_items WHERE id = ? AND user_id = ?",
                [$id, $userId]
            );

            if (!$portfolio) {
                return $this->jsonResponse(['error' => 'Portfolio item not found'], 404);
            }

            return $this->jsonResponse([
                'success' => true,
                'portfolio' => $portfolio
            ]);

        } catch (Exception $e) {
            error_log("Get portfolio by ID error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * Update portfolio item
     */
    public function updatePortfolio()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $id = $_POST['id'] ?? null;
            if (!$id) {
                return $this->jsonResponse(['error' => 'Portfolio ID is required'], 400);
            }
            
            $data = [
                'title' => $_POST['title'] ?? '',
                'url' => $_POST['url'] ?? '',
                'description' => $_POST['description'] ?? ''
            ];
            
            $result = $this->profileManager->updatePortfolio($userId, $id, $data);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Update portfolio error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to update portfolio item'], 500);
        }
    }

    public function deleteExperience()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $id = $_GET['id'] ?? null;
            if (!$id) {
                return $this->jsonResponse(['error' => 'Experience ID is required'], 400);
            }
            
            $result = $this->profileManager->deleteWorkExperience($userId, $id);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Delete work experience error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to delete work experience'], 500);
        }
    }

    /**
     * Delete education
     */
    public function deleteEducation()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $id = $_GET['id'] ?? null;
            if (!$id) {
                return $this->jsonResponse(['error' => 'Education ID is required'], 400);
            }
            
            $result = $this->profileManager->deleteEducation($userId, $id);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Delete education error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to delete education'], 500);
        }
    }

    /**
     * Delete skill
     */
    public function deleteSkill()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $id = $_GET['id'] ?? null;
            if (!$id) {
                return $this->jsonResponse(['error' => 'Skill ID is required'], 400);
            }
            
            $result = $this->profileManager->deleteSkill($userId, $id);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Delete skill error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to delete skill'], 500);
        }
    }

    /**
     * Delete portfolio item
     */
    public function deletePortfolio()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }
            
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }
            
            $id = $_GET['id'] ?? null;
            if (!$id) {
                return $this->jsonResponse(['error' => 'Portfolio ID is required'], 400);
            }
            
            $result = $this->profileManager->deletePortfolio($userId, $id);
            
            if ($result['success']) {
                return $this->jsonResponse($result);
            } else {
                return $this->jsonResponse($result, 400);
            }
            
        } catch (\Exception $e) {
            error_log("Delete portfolio error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to delete portfolio item'], 500);
        }
    }

    /**
     * Send JSON response
     */
    private function jsonResponse($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
