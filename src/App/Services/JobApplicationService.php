<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;

/**
 * Comprehensive Job Application Service
 * 
 * Provides complete job application functionality including:
 * - Resume upload and management
 * - Cover letter templates and customization
 * - Application tracking and status updates
 * - Interview scheduling
 * - Application analytics
 * - One-click applications
 */
class JobApplicationService
{
    private PDO $db;
    private FileUploadService $fileUploadService;
    private EmailManager $emailManager;
    private NotificationManager $notificationManager;
    private array $config;

    public function __construct(PDO $db, FileUploadService $fileUploadService, EmailManager $emailManager, NotificationManager $notificationManager, array $config = [])
    {
        $this->db = $db;
        $this->fileUploadService = $fileUploadService;
        $this->emailManager = $emailManager;
        $this->notificationManager = $notificationManager;
        $this->config = array_merge([
            'max_resume_size' => 5242880, // 5MB
            'allowed_resume_types' => ['pdf', 'doc', 'docx'],
            'max_cover_letter_length' => 2000,
            'enable_auto_save' => true,
            'enable_interview_scheduling' => true
        ], $config);
    }

    /**
     * Submit a job application
     */
    public function submitApplication(array $applicationData): array
    {
        try {
            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                return [
                    'success' => false,
                    'error' => 'User not authenticated'
                ];
            }

            // Validate required fields
            $validation = $this->validateApplicationData($applicationData);
            if (!$validation['valid']) {
                return [
                    'success' => false,
                    'errors' => $validation['errors']
                ];
            }

            // Check if user already applied to this job
            if ($this->hasUserApplied($userId, $applicationData['job_id'])) {
                return [
                    'success' => false,
                    'error' => 'You have already applied to this job'
                ];
            }

            // Handle resume upload if provided
            $resumePath = null;
            if (isset($applicationData['resume_file']) && $applicationData['resume_file']['error'] === 0) {
                $resumeUpload = $this->uploadResume($applicationData['resume_file'], $userId);
                if (!$resumeUpload['success']) {
                    return [
                        'success' => false,
                        'error' => $resumeUpload['error']
                    ];
                }
                $resumePath = $resumeUpload['path'];
            } else {
                // Use existing resume if no new one uploaded
                $resumePath = $this->getUserResume($userId);
            }

            // Generate cover letter if template is used
            $coverLetter = $applicationData['cover_letter'] ?? '';
            if (isset($applicationData['cover_letter_template']) && $applicationData['cover_letter_template']) {
                $coverLetter = $this->generateCoverLetter($applicationData['cover_letter_template'], $applicationData, $userId);
            }

            // Insert application into database
            $stmt = $this->db->prepare("
                INSERT INTO applications (
                    user_id, job_id, resume_path, cover_letter, status, 
                    applied_at, source, ip_address, user_agent
                ) VALUES (?, ?, ?, ?, 'pending', NOW(), ?, ?, ?)
            ");

            $stmt->execute([
                $userId,
                $applicationData['job_id'],
                $resumePath,
                $coverLetter,
                $applicationData['source'] ?? 'website',
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);

            $applicationId = $this->db->lastInsertId();

            // Send notifications
            $this->sendApplicationNotifications($applicationId, $userId, $applicationData['job_id']);

            // Log application analytics
            $this->logApplicationAnalytics($applicationId, $userId, $applicationData);

            return [
                'success' => true,
                'application_id' => $applicationId,
                'message' => 'Application submitted successfully'
            ];

        } catch (PDOException $e) {
            error_log("Application submission error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to submit application. Please try again.'
            ];
        }
    }

    /**
     * Validate application data
     */
    private function validateApplicationData(array $data): array
    {
        $errors = [];

        // Required fields
        if (empty($data['job_id'])) {
            $errors[] = 'Job ID is required';
        }

        // Validate resume file if uploaded
        if (isset($data['resume_file']) && $data['resume_file']['error'] === 0) {
            $fileValidation = $this->validateResumeFile($data['resume_file']);
            if (!$fileValidation['valid']) {
                $errors = array_merge($errors, $fileValidation['errors']);
            }
        }

        // Validate cover letter length
        if (!empty($data['cover_letter']) && strlen($data['cover_letter']) > $this->config['max_cover_letter_length']) {
            $errors[] = 'Cover letter is too long';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Validate resume file
     */
    private function validateResumeFile(array $file): array
    {
        $errors = [];

        // Check file size
        if ($file['size'] > $this->config['max_resume_size']) {
            $errors[] = 'Resume file is too large';
        }

        // Check file type
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->config['allowed_resume_types'])) {
            $errors[] = 'Invalid file type. Only PDF, DOC, and DOCX files are allowed';
        }

        // Check MIME type
        $allowedMimes = [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (isset($allowedMimes[$extension]) && $mimeType !== $allowedMimes[$extension]) {
            $errors[] = 'File MIME type does not match extension';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Upload resume file
     */
    private function uploadResume(array $file, int $userId): array
    {
        try {
            $uploadDir = "public/uploads/resumes/{$userId}/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = 'resume_' . time() . '_' . uniqid() . '.' . $extension;
            $filePath = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                // Update user's resume path
                $this->updateUserResumePath($userId, $filePath);
                
                return [
                    'success' => true,
                    'path' => $filePath
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Failed to upload resume'
                ];
            }

        } catch (Exception $e) {
            error_log("Resume upload error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to upload resume'
            ];
        }
    }

    /**
     * Update user's resume path
     */
    private function updateUserResumePath(int $userId, string $resumePath): void
    {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET resume_path = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$resumePath, $userId]);
    }

    /**
     * Get user's current resume
     */
    private function getUserResume(int $userId): ?string
    {
        $stmt = $this->db->prepare("SELECT resume_path FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result ? $result['resume_path'] : null;
    }

    /**
     * Check if user has already applied to a job
     */
    private function hasUserApplied(int $userId, int $jobId): bool
    {
        $stmt = $this->db->prepare("
            SELECT id FROM applications 
            WHERE user_id = ? AND job_id = ? AND status != 'withdrawn'
        ");
        $stmt->execute([$userId, $jobId]);
        
        return $stmt->fetch() !== false;
    }

    /**
     * Generate cover letter from template
     */
    private function generateCoverLetter(string $templateId, array $applicationData, int $userId): string
    {
        try {
            // Get template
            $stmt = $this->db->prepare("
                SELECT content FROM cover_letter_templates 
                WHERE id = ? AND active = 1
            ");
            $stmt->execute([$templateId]);
            $template = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$template) {
                return $applicationData['cover_letter'] ?? '';
            }

            // Get user and job data for personalization
            $userData = $this->getUserData($userId);
            $jobData = $this->getJobData($applicationData['job_id']);

            // Replace placeholders
            $coverLetter = $template['content'];
            $placeholders = [
                '{user_name}' => $userData['first_name'] . ' ' . $userData['last_name'],
                '{user_email}' => $userData['email'],
                '{user_phone}' => $userData['phone'] ?? '',
                '{job_title}' => $jobData['title'],
                '{company_name}' => $jobData['company_name'],
                '{job_location}' => $jobData['location'],
                '{custom_message}' => $applicationData['custom_message'] ?? ''
            ];

            return str_replace(array_keys($placeholders), array_values($placeholders), $coverLetter);

        } catch (Exception $e) {
            error_log("Cover letter generation error: " . $e->getMessage());
            return $applicationData['cover_letter'] ?? '';
        }
    }

    /**
     * Get user data
     */
    private function getUserData(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT first_name, last_name, email, phone 
            FROM users WHERE id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get job data
     */
    private function getJobData(int $jobId): array
    {
        $stmt = $this->db->prepare("
            SELECT j.title, j.location, c.name as company_name
            FROM jobs j
            LEFT JOIN companies c ON j.company_id = c.id
            WHERE j.id = ?
        ");
        $stmt->execute([$jobId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Send application notifications
     */
    private function sendApplicationNotifications(int $applicationId, int $userId, int $jobId): void
    {
        try {
            // Get application details
            $stmt = $this->db->prepare("
                SELECT a.*, u.first_name, u.last_name, u.email, j.title as job_title, c.name as company_name
                FROM applications a
                JOIN users u ON a.user_id = u.id
                JOIN jobs j ON a.job_id = j.id
                LEFT JOIN companies c ON j.company_id = c.id
                WHERE a.id = ?
            ");
            $stmt->execute([$applicationId]);
            $application = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$application) return;

            // Send email to job seeker
            $this->sendApplicationConfirmationEmail($application);

            // Send email to employer
            $this->sendApplicationNotificationToEmployer($application);

            // Create in-app notification
            $this->notificationManager->createNotification([
                'user_id' => $userId,
                'type' => 'application_submitted',
                'title' => 'Application Submitted',
                'message' => "Your application for {$application['job_title']} at {$application['company_name']} has been submitted successfully.",
                'data' => json_encode(['application_id' => $applicationId, 'job_id' => $jobId])
            ]);

        } catch (Exception $e) {
            error_log("Application notification error: " . $e->getMessage());
        }
    }

    /**
     * Send application confirmation email to job seeker
     */
    private function sendApplicationConfirmationEmail(array $application): void
    {
        $subject = "Application Submitted - {$application['job_title']} at {$application['company_name']}";
        
        $body = "
            <h2>Application Confirmation</h2>
            <p>Dear {$application['first_name']},</p>
            <p>Thank you for applying to the <strong>{$application['job_title']}</strong> position at <strong>{$application['company_name']}</strong>.</p>
            
            <div style='background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3>Application Details:</h3>
                <ul>
                    <li><strong>Job Title:</strong> {$application['job_title']}</li>
                    <li><strong>Company:</strong> {$application['company_name']}</li>
                    <li><strong>Applied Date:</strong> " . date('F j, Y', strtotime($application['applied_at'])) . "</li>
                    <li><strong>Status:</strong> Pending Review</li>
                </ul>
            </div>
            
            <p>We will review your application and get back to you soon. You can track your application status in your dashboard.</p>
            
            <p>Best regards,<br>The Jobkash Team</p>
        ";
        
        $this->emailManager->sendEmail($application['email'], $subject, $body);
    }

    /**
     * Send application notification to employer
     */
    private function sendApplicationNotificationToEmployer(array $application): void
    {
        // Get employer email
        $stmt = $this->db->prepare("
            SELECT u.email, u.first_name, u.last_name
            FROM users u
            JOIN companies c ON u.company_id = c.id
            JOIN jobs j ON c.id = j.company_id
            WHERE j.id = ? AND u.role = 'employer'
        ");
        $stmt->execute([$application['job_id']]);
        $employer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$employer) return;

        $subject = "New Application Received - {$application['job_title']}";
        
        $body = "
            <h2>New Job Application</h2>
            <p>Dear {$employer['first_name']},</p>
            <p>You have received a new application for the <strong>{$application['job_title']}</strong> position.</p>
            
            <div style='background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3>Applicant Details:</h3>
                <ul>
                    <li><strong>Name:</strong> {$application['first_name']} {$application['last_name']}</li>
                    <li><strong>Email:</strong> {$application['email']}</li>
                    <li><strong>Applied Date:</strong> " . date('F j, Y', strtotime($application['applied_at'])) . "</li>
                </ul>
            </div>
            
            <p>Please log in to your employer dashboard to review the full application and resume.</p>
            
            <p>Best regards,<br>The Jobkash Team</p>
        ";
        
        $this->emailManager->sendEmail($employer['email'], $subject, $body);
    }

    /**
     * Log application analytics
     */
    private function logApplicationAnalytics(int $applicationId, int $userId, array $applicationData): void
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO application_analytics (
                    application_id, user_id, job_id, source, 
                    has_resume, has_cover_letter, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $applicationId,
                $userId,
                $applicationData['job_id'],
                $applicationData['source'] ?? 'website',
                !empty($applicationData['resume_file']) ? 1 : 0,
                !empty($applicationData['cover_letter']) ? 1 : 0
            ]);

        } catch (Exception $e) {
            error_log("Application analytics error: " . $e->getMessage());
        }
    }

    /**
     * Get user's applications
     */
    public function getUserApplications(int $userId, array $filters = []): array
    {
        try {
            $whereConditions = ["a.user_id = ?"];
            $params = [$userId];

            // Add status filter
            if (!empty($filters['status'])) {
                $whereConditions[] = "a.status = ?";
                $params[] = $filters['status'];
            }

            // Add date filter
            if (!empty($filters['date_from'])) {
                $whereConditions[] = "a.applied_at >= ?";
                $params[] = $filters['date_from'];
            }

            if (!empty($filters['date_to'])) {
                $whereConditions[] = "a.applied_at <= ?";
                $params[] = $filters['date_to'];
            }

            $whereClause = implode(" AND ", $whereConditions);

            $stmt = $this->db->prepare("
                SELECT 
                    a.id, a.job_id, a.status, a.applied_at, a.updated_at,
                    j.title as job_title, j.location, j.job_type,
                    c.name as company_name, c.logo as company_logo,
                    a.resume_path, a.cover_letter
                FROM applications a
                JOIN jobs j ON a.job_id = j.id
                LEFT JOIN companies c ON j.company_id = c.id
                WHERE {$whereClause}
                ORDER BY a.applied_at DESC
            ");

            $stmt->execute($params);
            $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Format applications
            return array_map(function($app) {
                return [
                    'id' => $app['id'],
                    'job_id' => $app['job_id'],
                    'job_title' => $app['job_title'],
                    'company_name' => $app['company_name'],
                    'company_logo' => $app['company_logo'],
                    'location' => $app['location'],
                    'job_type' => $app['job_type'],
                    'status' => $app['status'],
                    'applied_at' => $app['applied_at'],
                    'updated_at' => $app['updated_at'],
                    'has_resume' => !empty($app['resume_path']),
                    'has_cover_letter' => !empty($app['cover_letter']),
                    'url' => "/jobs/{$app['job_id']}"
                ];
            }, $applications);

        } catch (PDOException $e) {
            error_log("Get user applications error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Update application status
     */
    public function updateApplicationStatus(int $applicationId, string $status, string $notes = ''): array
    {
        try {
            $validStatuses = ['pending', 'reviewed', 'shortlisted', 'interviewed', 'offered', 'rejected', 'withdrawn'];
            if (!in_array($status, $validStatuses)) {
                return [
                    'success' => false,
                    'error' => 'Invalid status'
                ];
            }

            $stmt = $this->db->prepare("
                UPDATE applications 
                SET status = ?, notes = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$status, $notes, $applicationId]);

            if ($stmt->rowCount() > 0) {
                // Send notification to job seeker
                $this->notifyStatusChange($applicationId, $status);
                
                return [
                    'success' => true,
                    'message' => 'Application status updated successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Application not found'
                ];
            }

        } catch (PDOException $e) {
            error_log("Update application status error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to update status'
            ];
        }
    }

    /**
     * Notify user of status change
     */
    private function notifyStatusChange(int $applicationId, string $status): void
    {
        try {
            $stmt = $this->db->prepare("
                SELECT a.user_id, j.title as job_title, c.name as company_name
                FROM applications a
                JOIN jobs j ON a.job_id = j.id
                LEFT JOIN companies c ON j.company_id = c.id
                WHERE a.id = ?
            ");
            $stmt->execute([$applicationId]);
            $application = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$application) return;

            $statusMessages = [
                'reviewed' => 'Your application has been reviewed',
                'shortlisted' => 'Congratulations! You have been shortlisted',
                'interviewed' => 'Your interview has been completed',
                'offered' => 'Congratulations! You have received a job offer',
                'rejected' => 'Unfortunately, your application was not successful this time'
            ];

            $message = $statusMessages[$status] ?? 'Your application status has been updated';
            $message .= " for {$application['job_title']} at {$application['company_name']}.";

            $this->notificationManager->createNotification([
                'user_id' => $application['user_id'],
                'type' => 'application_status_update',
                'title' => 'Application Status Update',
                'message' => $message,
                'data' => json_encode(['application_id' => $applicationId, 'status' => $status])
            ]);

        } catch (Exception $e) {
            error_log("Status change notification error: " . $e->getMessage());
        }
    }

    /**
     * Get cover letter templates
     */
    public function getCoverLetterTemplates(): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT id, name, description, content, active
                FROM cover_letter_templates 
                WHERE active = 1
                ORDER BY name ASC
            ");
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Get cover letter templates error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Schedule interview
     */
    public function scheduleInterview(int $applicationId, array $interviewData): array
    {
        try {
            // Validate interview data
            if (empty($interviewData['interview_date']) || empty($interviewData['interview_time'])) {
                return [
                    'success' => false,
                    'error' => 'Interview date and time are required'
                ];
            }

            $interviewDateTime = $interviewData['interview_date'] . ' ' . $interviewData['interview_time'];
            
            $stmt = $this->db->prepare("
                INSERT INTO interviews (
                    application_id, interview_date, interview_type, 
                    location, notes, status, created_at
                ) VALUES (?, ?, ?, ?, ?, 'scheduled', NOW())
            ");

            $stmt->execute([
                $applicationId,
                $interviewDateTime,
                $interviewData['interview_type'] ?? 'in_person',
                $interviewData['location'] ?? '',
                $interviewData['notes'] ?? ''
            ]);

            $interviewId = $this->db->lastInsertId();

            // Update application status
            $this->updateApplicationStatus($applicationId, 'interview_scheduled');

            // Send interview notification
            $this->sendInterviewNotification($interviewId);

            return [
                'success' => true,
                'interview_id' => $interviewId,
                'message' => 'Interview scheduled successfully'
            ];

        } catch (PDOException $e) {
            error_log("Schedule interview error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to schedule interview'
            ];
        }
    }

    /**
     * Send interview notification
     */
    private function sendInterviewNotification(int $interviewId): void
    {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    i.*, a.user_id, u.first_name, u.last_name, u.email,
                    j.title as job_title, c.name as company_name
                FROM interviews i
                JOIN applications a ON i.application_id = a.id
                JOIN users u ON a.user_id = u.id
                JOIN jobs j ON a.job_id = j.id
                LEFT JOIN companies c ON j.company_id = c.id
                WHERE i.id = ?
            ");
            $stmt->execute([$interviewId]);
            $interview = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$interview) return;

            $subject = "Interview Scheduled - {$interview['job_title']} at {$interview['company_name']}";
            
            $body = "
                <h2>Interview Scheduled</h2>
                <p>Dear {$interview['first_name']},</p>
                <p>We are pleased to inform you that an interview has been scheduled for the <strong>{$interview['job_title']}</strong> position at <strong>{$interview['company_name']}</strong>.</p>
                
                <div style='background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <h3>Interview Details:</h3>
                    <ul>
                        <li><strong>Date:</strong> " . date('F j, Y', strtotime($interview['interview_date'])) . "</li>
                        <li><strong>Time:</strong> " . date('g:i A', strtotime($interview['interview_date'])) . "</li>
                        <li><strong>Type:</strong> " . ucfirst(str_replace('_', ' ', $interview['interview_type'])) . "</li>
                        <li><strong>Location:</strong> {$interview['location']}</li>
                    </ul>
                </div>
                
                " . (!empty($interview['notes']) ? "<p><strong>Additional Notes:</strong><br>{$interview['notes']}</p>" : "") . "
                
                <p>Please confirm your attendance and let us know if you have any questions.</p>
                
                <p>Best regards,<br>The {$interview['company_name']} Team</p>
            ";
            
            $this->emailManager->sendEmail($interview['email'], $subject, $body);

            // Create in-app notification
            $this->notificationManager->createNotification([
                'user_id' => $interview['user_id'],
                'type' => 'interview_scheduled',
                'title' => 'Interview Scheduled',
                'message' => "An interview has been scheduled for {$interview['job_title']} at {$interview['company_name']}.",
                'data' => json_encode(['interview_id' => $interviewId, 'application_id' => $interview['application_id']])
            ]);

        } catch (Exception $e) {
            error_log("Interview notification error: " . $e->getMessage());
        }
    }

    /**
     * Get application analytics
     */
    public function getApplicationAnalytics(int $userId, int $days = 30): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(*) as total_applications,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_applications,
                    COUNT(CASE WHEN status = 'reviewed' THEN 1 END) as reviewed_applications,
                    COUNT(CASE WHEN status = 'shortlisted' THEN 1 END) as shortlisted_applications,
                    COUNT(CASE WHEN status = 'interviewed' THEN 1 END) as interviewed_applications,
                    COUNT(CASE WHEN status = 'offered' THEN 1 END) as offered_applications,
                    COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_applications,
                    AVG(CASE WHEN status = 'offered' THEN 1 ELSE 0 END) * 100 as success_rate
                FROM applications 
                WHERE user_id = ? AND applied_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ");
            $stmt->execute([$userId, $days]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        } catch (PDOException $e) {
            error_log("Get application analytics error: " . $e->getMessage());
            return [];
        }
    }
}
