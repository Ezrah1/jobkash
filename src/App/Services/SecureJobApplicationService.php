<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;
use Exception;

/**
 * Secure Job Application Service
 * 
 * Handles both Standard and Easy Apply job applications with:
 * - Custom job-specific questions
 * - File uploads and attachments
 * - Security validation and audit logging
 * - Duplicate prevention
 * - Analytics tracking
 */
class SecureJobApplicationService
{
    private PDO $db;
    private FileUploadService $fileUploadService;
    private EmailManager $emailManager;
    private NotificationManager $notificationManager;
    private array $config;

    public function __construct(
        PDO $db, 
        FileUploadService $fileUploadService, 
        EmailManager $emailManager, 
        NotificationManager $notificationManager,
        array $config = []
    ) {
        $this->db = $db;
        $this->fileUploadService = $fileUploadService;
        $this->emailManager = $emailManager;
        $this->notificationManager = $notificationManager;
        $this->config = array_merge([
            'max_file_size' => 10485760, // 10MB
            'allowed_file_types' => ['pdf', 'doc', 'docx', 'txt'],
            'max_attachments' => 5,
            'enable_analytics' => true,
            'require_authentication' => true
        ], $config);
    }

    /**
     * Submit a standard job application with custom questions
     */
    public function submitStandardApplication(array $data): array
    {
        try {
            $this->validateApplicationData($data);
            
            // Check for duplicate applications
            if ($this->hasExistingApplication($data['user_id'], $data['job_id'])) {
                throw new Exception('You have already applied for this job');
            }

            // Get job application questions
            $questions = $this->getJobApplicationQuestions($data['job_id']);
            
            // Validate custom responses
            $this->validateCustomResponses($data['custom_responses'] ?? [], $questions);

            // Start transaction
            $this->db->beginTransaction();

            // Create application record
            $applicationId = $this->createApplicationRecord($data, 'standard');

            // Store custom responses
            if (!empty($data['custom_responses'])) {
                $this->storeCustomResponses($applicationId, $data['custom_responses']);
            }

            // Handle file uploads
            if (!empty($data['attachments'])) {
                $this->handleFileUploads($applicationId, $data['attachments']);
            }

            // Log status change
            $this->logStatusChange($applicationId, null, 'pending', $data['user_id']);

            // Update analytics
            if ($this->config['enable_analytics']) {
                $this->updateApplicationAnalytics($data['job_id'], 'standard');
            }

            // Send notifications
            $this->sendApplicationNotifications($applicationId, $data);

            $this->db->commit();

            return [
                'success' => true,
                'application_id' => $applicationId,
                'message' => 'Application submitted successfully'
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Submit an easy apply application using user profile data
     */
    public function submitEasyApplyApplication(array $data): array
    {
        try {
            $this->validateApplicationData($data);
            
            // Check for duplicate applications
            if ($this->hasExistingApplication($data['user_id'], $data['job_id'])) {
                throw new Exception('You have already applied for this job');
            }

            // Check if job supports easy apply
            if (!$this->jobSupportsEasyApply($data['job_id'])) {
                throw new Exception('This job does not support Easy Apply');
            }

            // Get user profile data
            $userProfile = $this->getUserProfileData($data['user_id']);
            
            // Prepare application data with profile information
            $applicationData = $this->prepareEasyApplyData($data, $userProfile);

            // Start transaction
            $this->db->beginTransaction();

            // Create application record
            $applicationId = $this->createApplicationRecord($applicationData, 'easy_apply');

            // Handle optional file uploads
            if (!empty($data['attachments'])) {
                $this->handleFileUploads($applicationId, $data['attachments']);
            }

            // Log status change
            $this->logStatusChange($applicationId, null, 'pending', $data['user_id']);

            // Update analytics
            if ($this->config['enable_analytics']) {
                $this->updateApplicationAnalytics($data['job_id'], 'easy_apply');
            }

            // Send notifications
            $this->sendApplicationNotifications($applicationId, $data);

            $this->db->commit();

            return [
                'success' => true,
                'application_id' => $applicationId,
                'message' => 'Easy Apply submitted successfully'
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Get user's applications
     */
    public function getUserApplications(int $userId, array $filters = []): array
    {
        $sql = "
            SELECT 
                ja.*,
                j.title as job_title,
                j.location,
                j.job_type,
                c.name as company_name,
                c.logo as company_logo,
                COUNT(att.id) as attachment_count
            FROM job_applications ja
            JOIN jobs j ON ja.job_id = j.id
            LEFT JOIN companies c ON j.company_id = c.id
            LEFT JOIN application_attachments att ON ja.id = att.application_id
            WHERE ja.user_id = ?
        ";

        $params = [$userId];

        // Add filters
        if (!empty($filters['status'])) {
            $sql .= " AND ja.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['application_type'])) {
            $sql .= " AND ja.application_type = ?";
            $params[] = $filters['application_type'];
        }

        if (!empty($filters['date_from'])) {
            $sql .= " AND ja.applied_at >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND ja.applied_at <= ?";
            $params[] = $filters['date_to'];
        }

        $sql .= " GROUP BY ja.id ORDER BY ja.applied_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }

    /**
     * Get applications for a specific job (for employers)
     */
    public function getJobApplications(int $jobId, int $employerId, array $filters = []): array
    {
        // Verify employer owns the job
        $stmt = $this->db->prepare("
            SELECT j.company_id FROM jobs j 
            JOIN companies c ON j.company_id = c.id 
            WHERE j.id = ? AND c.user_id = ?
        ");
        $stmt->execute([$jobId, $employerId]);
        
        if (!$stmt->fetch()) {
            throw new Exception('Unauthorized access to job applications');
        }

        $sql = "
            SELECT 
                ja.*,
                u.first_name,
                u.last_name,
                u.email,
                u.phone,
                up.headline,
                up.about,
                u.skills as user_skills,
                u.experience as user_experience,
                u.education as user_education,
                COUNT(att.id) as attachment_count
            FROM job_applications ja
            JOIN users u ON ja.user_id = u.id
            LEFT JOIN user_profiles up ON u.id = up.user_id
            LEFT JOIN application_attachments att ON ja.id = att.application_id
            WHERE ja.job_id = ?
        ";

        $params = [$jobId];

        // Add filters
        if (!empty($filters['status'])) {
            $sql .= " AND ja.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['application_type'])) {
            $sql .= " AND ja.application_type = ?";
            $params[] = $filters['application_type'];
        }

        $sql .= " GROUP BY ja.id ORDER BY ja.applied_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }

    /**
     * Update application status
     */
    public function updateApplicationStatus(int $applicationId, string $newStatus, int $reviewerId, string $notes = null): array
    {
        try {
            // Get current application
            $stmt = $this->db->prepare("SELECT * FROM job_applications WHERE id = ?");
            $stmt->execute([$applicationId]);
            $application = $stmt->fetch();

            if (!$application) {
                throw new Exception('Application not found');
            }

            $oldStatus = $application['status'];

            // Start transaction
            $this->db->beginTransaction();

            // Update application status
            $stmt = $this->db->prepare("
                UPDATE job_applications 
                SET status = ?, reviewed_at = NOW(), reviewed_by = ?, review_notes = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$newStatus, $reviewerId, $notes, $applicationId]);

            // Log status change
            $this->logStatusChange($applicationId, $oldStatus, $newStatus, $reviewerId, $notes);

            // Send notification to applicant
            $this->sendStatusUpdateNotification($applicationId, $newStatus);

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Application status updated successfully'
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Get application details with all related data
     */
    public function getApplicationDetails(int $applicationId): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                ja.*,
                j.title as job_title,
                j.description as job_description,
                j.location,
                j.job_type,
                c.name as company_name,
                c.logo as company_logo,
                u.first_name,
                u.last_name,
                u.email,
                u.phone,
                up.headline,
                up.about,
                u.skills as user_skills,
                u.experience as user_experience,
                u.education as user_education
            FROM job_applications ja
            JOIN jobs j ON ja.job_id = j.id
            LEFT JOIN companies c ON j.company_id = c.id
            JOIN users u ON ja.user_id = u.id
            LEFT JOIN user_profiles up ON u.id = up.user_id
            WHERE ja.id = ?
        ");
        $stmt->execute([$applicationId]);
        $application = $stmt->fetch();

        if (!$application) {
            throw new Exception('Application not found');
        }

        // Get attachments
        $stmt = $this->db->prepare("SELECT * FROM application_attachments WHERE application_id = ?");
        $stmt->execute([$applicationId]);
        $application['attachments'] = $stmt->fetchAll();

        // Get status history
        $stmt = $this->db->prepare("
            SELECT ash.*, u.first_name, u.last_name 
            FROM application_status_history ash
            LEFT JOIN users u ON ash.changed_by = u.id
            WHERE ash.application_id = ?
            ORDER BY ash.changed_at DESC
        ");
        $stmt->execute([$applicationId]);
        $application['status_history'] = $stmt->fetchAll();

        return $application;
    }

    /**
     * Get job application questions
     */
    public function getJobApplicationQuestions(int $jobId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM job_application_questions 
            WHERE job_id = ? 
            ORDER BY order_index ASC
        ");
        $stmt->execute([$jobId]);
        return $stmt->fetchAll();
    }

    /**
     * Check if job supports easy apply
     */
    public function jobSupportsEasyApply(int $jobId): bool
    {
        $stmt = $this->db->prepare("
            SELECT jeas.enable_easy_apply 
            FROM job_easy_apply_settings jeas
            WHERE jeas.job_id = ?
        ");
        $stmt->execute([$jobId]);
        $result = $stmt->fetch();
        
        return $result ? (bool)$result['enable_easy_apply'] : true; // Default to true
    }

    /**
     * Get application analytics for a job
     */
    public function getJobApplicationAnalytics(int $jobId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM application_analytics WHERE job_id = ?");
        $stmt->execute([$jobId]);
        $analytics = $stmt->fetch();

        if (!$analytics) {
            // Initialize analytics if not exists
            $this->initializeJobAnalytics($jobId);
            $stmt->execute([$jobId]);
            $analytics = $stmt->fetch();
        }

        return $analytics;
    }

    // Private helper methods

    private function validateApplicationData(array $data): void
    {
        if (empty($data['user_id']) || empty($data['job_id'])) {
            throw new Exception('User ID and Job ID are required');
        }

        if (!is_numeric($data['user_id']) || !is_numeric($data['job_id'])) {
            throw new Exception('Invalid user ID or job ID');
        }
    }

    private function hasExistingApplication(int $userId, int $jobId): bool
    {
        $stmt = $this->db->prepare("
            SELECT id FROM job_applications 
            WHERE user_id = ? AND job_id = ? AND status != 'withdrawn'
        ");
        $stmt->execute([$userId, $jobId]);
        return $stmt->rowCount() > 0;
    }

    private function validateCustomResponses(array $responses, array $questions): void
    {
        foreach ($questions as $question) {
            if ($question['is_required'] && empty($responses[$question['id']])) {
                throw new Exception("Required question '{$question['question_text']}' not answered");
            }
        }
    }

    private function createApplicationRecord(array $data, string $type): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO job_applications (
                user_id, job_id, application_type, status, custom_responses,
                additional_notes, resume_path, cover_letter_path, application_source,
                ip_address, user_agent, applied_at
            ) VALUES (?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $stmt->execute([
            $data['user_id'],
            $data['job_id'],
            $type,
            json_encode($data['custom_responses'] ?? []),
            $data['additional_notes'] ?? null,
            $data['resume_path'] ?? null,
            $data['cover_letter_path'] ?? null,
            $data['application_source'] ?? 'web',
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);

        return $this->db->lastInsertId();
    }

    private function storeCustomResponses(int $applicationId, array $responses): void
    {
        // Custom responses are stored as JSON in the application record
        // This method can be extended for more complex response handling
    }

    private function handleFileUploads(int $applicationId, array $files): void
    {
        foreach ($files as $file) {
            if ($file['error'] === UPLOAD_ERR_OK) {
                $uploadResult = $this->fileUploadService->uploadFile(
                    $file,
                    'applications',
                    $this->config['allowed_file_types'],
                    $this->config['max_file_size']
                );

                if ($uploadResult['success']) {
                    $stmt = $this->db->prepare("
                        INSERT INTO application_attachments (
                            application_id, file_name, file_path, file_type, file_size, mime_type
                        ) VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $applicationId,
                        $uploadResult['file_name'],
                        $uploadResult['file_path'],
                        $uploadResult['file_type'],
                        $uploadResult['file_size'],
                        $uploadResult['mime_type']
                    ]);
                }
            }
        }
    }

    private function logStatusChange(int $applicationId, ?string $oldStatus, string $newStatus, int $changedBy, string $reason = null): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO application_status_history (
                application_id, old_status, new_status, changed_by, change_reason
            ) VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$applicationId, $oldStatus, $newStatus, $changedBy, $reason]);
    }

    private function updateApplicationAnalytics(int $jobId, string $type): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO application_analytics (job_id, total_applications, easy_apply_count, standard_apply_count)
            VALUES (?, 1, ?, ?)
            ON DUPLICATE KEY UPDATE
            total_applications = total_applications + 1,
            easy_apply_count = easy_apply_count + ?,
            standard_apply_count = standard_apply_count + ?
        ");

        $easyApplyCount = $type === 'easy_apply' ? 1 : 0;
        $standardCount = $type === 'standard' ? 1 : 0;

        $stmt->execute([$jobId, $easyApplyCount, $standardCount, $easyApplyCount, $standardCount]);
    }

    private function sendApplicationNotifications(int $applicationId, array $data): void
    {
        // Send email notification to employer
        $this->emailManager->sendApplicationNotification($applicationId);
        
        // Send in-app notification
        $this->notificationManager->createNotification([
            'type' => 'new_application',
            'user_id' => $data['employer_id'] ?? null,
            'title' => 'New Job Application',
            'message' => 'A new application has been submitted for your job posting',
            'data' => ['application_id' => $applicationId]
        ]);
    }

    private function sendStatusUpdateNotification(int $applicationId, string $newStatus): void
    {
        // Get application details
        $application = $this->getApplicationDetails($applicationId);
        
        // Send email to applicant
        $this->emailManager->sendStatusUpdateNotification($applicationId, $newStatus);
        
        // Send in-app notification
        $this->notificationManager->createNotification([
            'type' => 'application_status_update',
            'user_id' => $application['user_id'],
            'title' => 'Application Status Update',
            'message' => "Your application status has been updated to: {$newStatus}",
            'data' => ['application_id' => $applicationId, 'status' => $newStatus]
        ]);
    }

    private function getUserProfileData(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                u.id as user_id,
                u.first_name,
                u.last_name,
                u.email,
                u.phone,
                u.location,
                u.bio,
                u.resume_path,
                u.default_resume_path,
                u.profile_picture,
                u.skills as user_skills,
                u.experience as user_experience,
                u.education as user_education,
                up.headline,
                up.about,
                up.profile_photo,
                up.website,
                up.phone as profile_phone,
                up.location as profile_location,
                -- Work experience summary
                (SELECT GROUP_CONCAT(
                    CONCAT(we.title, ' at ', we.company, ' (', 
                           DATE_FORMAT(we.start_date, '%Y'), '-', 
                           COALESCE(DATE_FORMAT(we.end_date, '%Y'), 'Present'), ')')
                    ORDER BY we.start_date DESC
                    SEPARATOR '; '
                ) FROM work_experience we WHERE we.user_id = u.id AND we.visibility = 'public') as experience_summary,
                -- Education summary
                (SELECT GROUP_CONCAT(
                    CONCAT(ed.degree, ' in ', ed.field_of_study, ' from ', ed.institution, ' (', 
                           DATE_FORMAT(ed.start_date, '%Y'), '-', 
                           COALESCE(DATE_FORMAT(ed.end_date, '%Y'), 'Present'), ')')
                    ORDER BY ed.start_date DESC
                    SEPARATOR '; '
                ) FROM education ed WHERE ed.user_id = u.id AND ed.visibility = 'public') as education_summary,
                -- Skills summary
                (SELECT GROUP_CONCAT(
                    CONCAT(s.skill_name, ' (', s.proficiency_level, ')')
                    ORDER BY s.sort_order, s.skill_name
                    SEPARATOR ', '
                ) FROM skills s WHERE s.user_id = u.id AND s.visibility = 'public') as skills_summary
            FROM users u
            LEFT JOIN user_profiles up ON u.id = up.user_id
            WHERE u.id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: [];
    }

    private function prepareEasyApplyData(array $data, array $userProfile): array
    {
        return array_merge($data, [
            'resume_path' => $userProfile['default_resume_path'] ?? $userProfile['resume_path'] ?? null,
            'additional_notes' => $data['custom_message'] ?? null
        ]);
    }

    private function initializeJobAnalytics(int $jobId): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO application_analytics (job_id, total_applications, easy_apply_count, standard_apply_count)
            VALUES (?, 0, 0, 0)
        ");
        $stmt->execute([$jobId]);
    }
}
