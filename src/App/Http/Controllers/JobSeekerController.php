<?php

namespace App\Http\Controllers;

use App\Services\DatabaseService;
use Exception;

class JobSeekerController
{
    private $db;

    public function __construct()
    {
        $this->db = new DatabaseService();
    }

    /**
     * Apply to a job
     */
    public function applyToJob()
    {
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'job_seeker') {
                return $this->jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $jobId = $input['job_id'] ?? null;

            if (!$jobId) {
                return $this->jsonResponse(['success' => false, 'message' => 'Job ID is required'], 400);
            }

            $userId = $_SESSION['user_id'];

            // Check if already applied
            $existingApplication = $this->db->queryOne(
                "SELECT id FROM applications WHERE user_id = ? AND job_id = ?",
                [$userId, $jobId]
            );

            if ($existingApplication) {
                return $this->jsonResponse(['success' => false, 'message' => 'You have already applied to this job'], 400);
            }

            // Create application
            $this->db->query(
                "INSERT INTO applications (user_id, job_id, status, applied_at) VALUES (?, ?, 'pending', NOW())",
                [$userId, $jobId]
            );

            return $this->jsonResponse(['success' => true, 'message' => 'Application submitted successfully']);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Failed to apply to job'], 500);
        }
    }

    /**
     * Save a job
     */
    public function saveJob()
    {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'job_seeker') {
                return $this->jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $jobId = $input['job_id'] ?? null;

            if (!$jobId) {
                return $this->jsonResponse(['success' => false, 'message' => 'Job ID is required'], 400);
            }

            $userId = $_SESSION['user_id'];

            // Check if already saved
            $existingSave = $this->db->queryOne(
                "SELECT id FROM saved_jobs WHERE user_id = ? AND job_id = ?",
                [$userId, $jobId]
            );

            if ($existingSave) {
                return $this->jsonResponse(['success' => false, 'message' => 'Job already saved'], 400);
            }

            // Save job
            $this->db->query(
                "INSERT INTO saved_jobs (user_id, job_id, created_at) VALUES (?, ?, NOW())",
                [$userId, $jobId]
            );

            return $this->jsonResponse(['success' => true, 'message' => 'Job saved successfully']);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Failed to save job'], 500);
        }
    }

    /**
     * Unsave a job
     */
    public function unsaveJob()
    {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'job_seeker') {
                return $this->jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $jobId = $input['job_id'] ?? null;

            if (!$jobId) {
                return $this->jsonResponse(['success' => false, 'message' => 'Job ID is required'], 400);
            }

            $userId = $_SESSION['user_id'];

            // Remove saved job
            $result = $this->db->query(
                "DELETE FROM saved_jobs WHERE user_id = ? AND job_id = ?",
                [$userId, $jobId]
            );

            if ($result->rowCount() === 0) {
                return $this->jsonResponse(['success' => false, 'message' => 'Job not found in saved list'], 404);
            }

            return $this->jsonResponse(['success' => true, 'message' => 'Job removed from saved list']);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Failed to remove job'], 500);
        }
    }

    /**
     * Get saved jobs
     */
    public function getSavedJobs()
    {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'job_seeker') {
                return $this->jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];

            $savedJobs = $this->db->query(
                "SELECT j.*, c.name as company_name, sj.created_at as saved_at 
                 FROM saved_jobs sj 
                 JOIN jobs j ON sj.job_id = j.id 
                 JOIN companies c ON j.company_id = c.id 
                 WHERE sj.user_id = ? 
                 ORDER BY sj.created_at DESC",
                [$userId]
            );

            return $this->jsonResponse(['success' => true, 'data' => $savedJobs]);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Failed to fetch saved jobs'], 500);
        }
    }

    /**
     * Get job applications
     */
    public function getApplications()
    {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'job_seeker') {
                return $this->jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];

            $applications = $this->db->queryAll(
                "SELECT a.*, j.title, j.location, c.name as company_name, a.applied_at, a.status
                 FROM applications a 
                 JOIN jobs j ON a.job_id = j.id 
                 JOIN companies c ON j.company_id = c.id 
                 WHERE a.user_id = ? 
                 ORDER BY a.applied_at DESC",
                [$userId]
            );

            return $this->jsonResponse(['success' => true, 'data' => $applications]);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Failed to fetch applications'], 500);
        }
    }

    /**
     * Create job alert
     */
    public function createJobAlert()
    {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'job_seeker') {
                return $this->jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $userId = $_SESSION['user_id'];

            $data = [
                'user_id' => $userId,
                'name' => $input['name'] ?? '',
                'keywords' => $input['keywords'] ?? '',
                'location' => $input['location'] ?? '',
                'job_type' => $input['job_type'] ?? '',
                'frequency' => $input['frequency'] ?? 'daily',
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s')
            ];

            $this->db->query(
                "INSERT INTO job_alerts (user_id, name, keywords, location, job_type, frequency, is_active, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                array_values($data)
            );

            return $this->jsonResponse(['success' => true, 'message' => 'Job alert created successfully']);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Failed to create job alert'], 500);
        }
    }

    /**
     * Get job alerts
     */
    public function getJobAlerts()
    {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'job_seeker') {
                return $this->jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];

            $alerts = $this->db->queryAll(
                "SELECT * FROM job_alerts WHERE user_id = ? ORDER BY created_at DESC",
                [$userId]
            );

            return $this->jsonResponse(['success' => true, 'data' => $alerts]);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Failed to fetch job alerts'], 500);
        }
    }

    /**
     * Toggle job alert status
     */
    public function toggleJobAlert()
    {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'job_seeker') {
                return $this->jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $alertId = $input['alert_id'] ?? null;
            $isActive = $input['is_active'] === 'true' || $input['is_active'] === true;

            if (!$alertId) {
                return $this->jsonResponse(['success' => false, 'message' => 'Alert ID is required'], 400);
            }

            $userId = $_SESSION['user_id'];

            $result = $this->db->query(
                "UPDATE job_alerts SET is_active = ? WHERE id = ? AND user_id = ?",
                [$isActive ? 1 : 0, $alertId, $userId]
            );

            if ($result->rowCount() === 0) {
                return $this->jsonResponse(['success' => false, 'message' => 'Alert not found'], 404);
            }

            return $this->jsonResponse(['success' => true, 'message' => 'Alert updated successfully']);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Failed to update alert'], 500);
        }
    }

    /**
     * Delete job alert
     */
    public function deleteJobAlert()
    {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'job_seeker') {
                return $this->jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $alertId = $input['alert_id'] ?? null;

            if (!$alertId) {
                return $this->jsonResponse(['success' => false, 'message' => 'Alert ID is required'], 400);
            }

            $userId = $_SESSION['user_id'];

            $result = $this->db->query(
                "DELETE FROM job_alerts WHERE id = ? AND user_id = ?",
                [$alertId, $userId]
            );

            if ($result->rowCount() === 0) {
                return $this->jsonResponse(['success' => false, 'message' => 'Alert not found'], 404);
            }

            return $this->jsonResponse(['success' => true, 'message' => 'Alert deleted successfully']);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Failed to delete alert'], 500);
        }
    }

    /**
     * Update job seeker profile
     */
    public function updateProfile()
    {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'job_seeker') {
                return $this->jsonResponse(['success' => false, 'message' => 'Authentication required'], 401);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $userId = $_SESSION['user_id'];

            $allowedFields = ['first_name', 'last_name', 'email', 'phone', 'location', 'bio', 'skills', 'experience', 'education'];
            $updateData = [];

            foreach ($allowedFields as $field) {
                if (isset($input[$field])) {
                    $updateData[$field] = $input[$field];
                }
            }

            if (empty($updateData)) {
                return $this->jsonResponse(['success' => false, 'message' => 'No data to update'], 400);
            }

            $setClause = implode(' = ?, ', array_keys($updateData)) . ' = ?';
            $values = array_values($updateData);
            $values[] = $userId;

            $this->db->query(
                "UPDATE users SET {$setClause} WHERE id = ?",
                $values
            );

            return $this->jsonResponse(['success' => true, 'message' => 'Profile updated successfully']);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Failed to update profile'], 500);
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
