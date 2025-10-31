<?php

namespace App\Http\Controllers;

use App\Services\DatabaseService;
use App\Services\JobRecommendationService;
use App\Services\AdvancedJobFilterService;

class JobRecommendationController
{
    private $db;
    private $recommendationService;
    private $filterService;

    public function __construct()
    {
        $this->db = new DatabaseService();
        $this->recommendationService = new JobRecommendationService($this->db, new \App\Services\ProfileManager($this->db), new \App\Services\SearchManager($this->db));
        $this->filterService = new AdvancedJobFilterService($this->db);
    }

    /**
     * Get job recommendations for a user
     */
    public function getRecommendations()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];
            $filters = isset($_GET['filters']) ? json_decode($_GET['filters'], true) : [];
            $limit = (int)($_GET['limit'] ?? 20);

            $result = $this->recommendationService->getRecommendations($userId, $filters, $limit);

            return $this->jsonResponse($result);

        } catch (\Exception $e) {
            error_log("Get recommendations error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to get recommendations'], 500);
        }
    }

    /**
     * Track user engagement with a job
     */
    public function trackEngagement()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }

            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];
            $jobId = $_POST['job_id'] ?? null;
            $action = $_POST['action'] ?? null;

            if (!$jobId || !$action) {
                return $this->jsonResponse(['error' => 'Job ID and action are required'], 400);
            }

            $validActions = ['view', 'save', 'apply', 'unsave'];
            if (!in_array($action, $validActions)) {
                return $this->jsonResponse(['error' => 'Invalid action'], 400);
            }

            $success = $this->recommendationService->trackEngagement($userId, $jobId, $action);

            if ($success) {
                return $this->jsonResponse(['success' => true, 'message' => 'Engagement tracked']);
            } else {
                return $this->jsonResponse(['error' => 'Failed to track engagement'], 500);
            }

        } catch (\Exception $e) {
            error_log("Track engagement error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to track engagement'], 500);
        }
    }

    /**
     * Get similar jobs based on a specific job
     */
    public function getSimilarJobs()
    {
        try {
            $jobId = $_GET['job_id'] ?? null;
            $limit = (int)($_GET['limit'] ?? 10);

            if (!$jobId) {
                return $this->jsonResponse(['error' => 'Job ID is required'], 400);
            }

            $result = $this->recommendationService->getSimilarJobs($jobId, $limit);

            return $this->jsonResponse($result);

        } catch (\Exception $e) {
            error_log("Get similar jobs error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to get similar jobs'], 500);
        }
    }

    /**
     * Advanced job filtering
     */
    public function filterJobs()
    {
        try {
            $filters = isset($_GET['filters']) ? json_decode($_GET['filters'], true) : [];
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = (int)($_GET['offset'] ?? 0);

            $result = $this->filterService->filterJobs($filters, $limit, $offset);

            return $this->jsonResponse($result);

        } catch (\Exception $e) {
            error_log("Filter jobs error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to filter jobs'], 500);
        }
    }

    /**
     * Get available filter options
     */
    public function getFilterOptions()
    {
        try {
            $result = $this->filterService->getFilterOptions();

            return $this->jsonResponse($result);

        } catch (\Exception $e) {
            error_log("Get filter options error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to get filter options'], 500);
        }
    }

    /**
     * Save user search preferences
     */
    public function saveSearchPreferences()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return $this->jsonResponse(['error' => 'Method not allowed'], 405);
            }

            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];
            $preferences = $_POST['preferences'] ? json_decode($_POST['preferences'], true) : [];

            $success = $this->filterService->saveSearchPreferences($userId, $preferences);

            if ($success) {
                return $this->jsonResponse(['success' => true, 'message' => 'Preferences saved']);
            } else {
                return $this->jsonResponse(['error' => 'Failed to save preferences'], 500);
            }

        } catch (\Exception $e) {
            error_log("Save search preferences error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to save preferences'], 500);
        }
    }

    /**
     * Get user's saved search preferences
     */
    public function getSearchPreferences()
    {
        try {
            if (!isset($_SESSION['user_id'])) {
                return $this->jsonResponse(['error' => 'Authentication required'], 401);
            }

            $userId = $_SESSION['user_id'];
            $preferences = $this->filterService->getSearchPreferences($userId);

            return $this->jsonResponse([
                'success' => true,
                'preferences' => $preferences
            ]);

        } catch (\Exception $e) {
            error_log("Get search preferences error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to get preferences'], 500);
        }
    }

    /**
     * Get job recommendations for homepage
     */
    public function getHomepageRecommendations()
    {
        try {
            $limit = (int)($_GET['limit'] ?? 12);
            
            // Get featured jobs or recent jobs if no user session
            if (!isset($_SESSION['user_id'])) {
                $jobs = $this->db->query(
                    "SELECT j.*, c.name as company_name, c.company_size, c.industry, c.logo_url
                     FROM jobs j
                     LEFT JOIN companies c ON j.company_id = c.id
                     WHERE j.status = 'active'
                     ORDER BY j.created_at DESC
                     LIMIT ?",
                    [$limit]
                );

                return $this->jsonResponse([
                    'success' => true,
                    'recommendations' => $jobs,
                    'total' => count($jobs)
                ]);
            }

            // Get personalized recommendations for logged-in users
            $userId = $_SESSION['user_id'];
            $filters = isset($_GET['filters']) ? json_decode($_GET['filters'], true) : [];
            
            $result = $this->recommendationService->getRecommendations($userId, $filters, $limit);

            return $this->jsonResponse($result);

        } catch (\Exception $e) {
            error_log("Get homepage recommendations error: " . $e->getMessage());
            return $this->jsonResponse(['error' => 'Failed to get recommendations'], 500);
        }
    }

    /**
     * JSON response helper
     */
    private function jsonResponse($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
