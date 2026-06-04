<?php

namespace App\Services;

use App\Services\DatabaseService;
use App\Services\ConfigurationManager;

/**
 * Centralized Communication Manager
 * Handles all communication-related functionality including emails, notifications, and messaging
 */
class CommunicationManager
{
    private $db;
    private $config;
    private $emailManager;
    private $notificationManager;
    
    public function __construct(DatabaseService $db, ConfigurationManager $config = null)
    {
        $this->db = $db;
        $this->config = $config ?? new ConfigurationManager($db);
        $this->emailManager = new EmailManager($this->config);
        $this->notificationManager = new NotificationManager($db);
    }
    
    /**
     * Send welcome email to new user
     */
    public function sendWelcomeEmail(string $email, string $name, string $userType): bool
    {
        try {
            $subject = "Welcome to Jobkash!";
            $template = $this->getEmailTemplate('welcome', [
                'name' => $name,
                'user_type' => $userType,
                'dashboard_url' => $this->getDashboardUrl($userType)
            ]);
            
            return $this->emailManager->sendEmail($email, $subject, $template);
            
        } catch (\Exception $e) {
            error_log("Welcome email error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send job application confirmation
     */
    public function sendApplicationConfirmation(string $email, string $jobTitle, string $companyName): bool
    {
        try {
            $subject = "Application Confirmation - {$jobTitle}";
            $template = $this->getEmailTemplate('application_confirmation', [
                'job_title' => $jobTitle,
                'company_name' => $companyName,
                'application_url' => $this->config->get('app.url') . '/jobseeker/applications'
            ]);
            
            return $this->emailManager->sendEmail($email, $subject, $template);
            
        } catch (\Exception $e) {
            error_log("Application confirmation email error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send job application notification to employer
     */
    public function sendApplicationNotificationToEmployer(string $email, string $jobTitle, string $applicantName): bool
    {
        try {
            $subject = "New Application for {$jobTitle}";
            $template = $this->getEmailTemplate('application_notification', [
                'job_title' => $jobTitle,
                'applicant_name' => $applicantName,
                'applications_url' => $this->config->get('app.url') . '/employer/applications'
            ]);
            
            return $this->emailManager->sendEmail($email, $subject, $template);
            
        } catch (\Exception $e) {
            error_log("Application notification email error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send job status update notification
     */
    public function sendJobStatusUpdate(string $email, string $jobTitle, string $status): bool
    {
        try {
            $subject = "Job Status Update - {$jobTitle}";
            $template = $this->getEmailTemplate('job_status_update', [
                'job_title' => $jobTitle,
                'status' => $status,
                'jobs_url' => $this->config->get('app.url') . '/jobs'
            ]);
            
            return $this->emailManager->sendEmail($email, $subject, $template);
            
        } catch (\Exception $e) {
            error_log("Job status update email error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send password reset email
     */
    public function sendPasswordResetEmail(string $email, string $resetToken): bool
    {
        try {
            $subject = "Password Reset Request";
            $resetUrl = $this->config->get('app.url') . '/auth/reset-password?token=' . $resetToken;
            $template = $this->getEmailTemplate('password_reset', [
                'reset_url' => $resetUrl,
                'expiry_time' => '1 hour'
            ]);
            
            return $this->emailManager->sendEmail($email, $subject, $template);
            
        } catch (\Exception $e) {
            error_log("Password reset email error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send job alert notification
     */
    public function sendJobAlert(string $email, array $jobs, string $alertName): bool
    {
        try {
            $subject = "Job Alert: {$alertName}";
            $template = $this->getEmailTemplate('job_alert', [
                'alert_name' => $alertName,
                'jobs' => $jobs,
                'jobs_url' => $this->config->get('app.url') . '/jobs'
            ]);
            
            return $this->emailManager->sendEmail($email, $subject, $template);
            
        } catch (\Exception $e) {
            error_log("Job alert email error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send system notification
     */
    public function sendSystemNotification(int $userId, string $title, string $message, string $type = 'info'): bool
    {
        try {
            return $this->notificationManager->createNotification($userId, $title, $message, $type);
            
        } catch (\Exception $e) {
            error_log("System notification error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send bulk notifications
     */
    public function sendBulkNotifications(array $userIds, string $title, string $message, string $type = 'info'): int
    {
        $successCount = 0;
        
        foreach ($userIds as $userId) {
            if ($this->sendSystemNotification($userId, $title, $message, $type)) {
                $successCount++;
            }
        }
        
        return $successCount;
    }
    
    /**
     * Send job recommendation
     */
    public function sendJobRecommendation(int $userId, array $jobs): bool
    {
        try {
            $user = $this->getUserById($userId);
            if (!$user) {
                return false;
            }
            
            $subject = "Recommended Jobs for You";
            $template = $this->getEmailTemplate('job_recommendation', [
                'name' => $user['first_name'],
                'jobs' => $jobs,
                'jobs_url' => $this->config->get('app.url') . '/jobs'
            ]);
            
            return $this->emailManager->sendEmail($user['email'], $subject, $template);
            
        } catch (\Exception $e) {
            error_log("Job recommendation email error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send company update notification
     */
    public function sendCompanyUpdateNotification(int $companyId, string $updateType, array $data): bool
    {
        try {
            $company = $this->getCompanyById($companyId);
            if (!$company) {
                return false;
            }
            
            $subject = "Company Update: {$updateType}";
            $template = $this->getEmailTemplate('company_update', [
                'company_name' => $company['name'],
                'update_type' => $updateType,
                'data' => $data,
                'company_url' => $this->config->get('app.url') . '/companies/' . $companyId
            ]);
            
            return $this->emailManager->sendEmail($company['email'], $subject, $template);
            
        } catch (\Exception $e) {
            error_log("Company update notification error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get email template
     */
    private function getEmailTemplate(string $templateName, array $data): string
    {
        $templates = [
            'welcome' => $this->getWelcomeTemplate(),
            'application_confirmation' => $this->getApplicationConfirmationTemplate(),
            'application_notification' => $this->getApplicationNotificationTemplate(),
            'job_status_update' => $this->getJobStatusUpdateTemplate(),
            'password_reset' => $this->getPasswordResetTemplate(),
            'job_alert' => $this->getJobAlertTemplate(),
            'job_recommendation' => $this->getJobRecommendationTemplate(),
            'company_update' => $this->getCompanyUpdateTemplate()
        ];
        
        $template = $templates[$templateName] ?? '';
        
        // Replace placeholders with actual data
        foreach ($data as $key => $value) {
            $template = str_replace("{{$key}}", $value, $template);
        }
        
        return $template;
    }
    
    /**
     * Get dashboard URL based on user type
     */
    private function getDashboardUrl(string $userType): string
    {
        $baseUrl = $this->config->get('app.url');
        
        switch ($userType) {
            case 'admin':
            case 'super_admin':
            case 'moderator':
                return $baseUrl . '/admin/dashboard';
            case 'employer':
                return $baseUrl . '/employer/dashboard';
            case 'jobseeker':
                return $baseUrl . '/jobseeker/dashboard';
            default:
                return $baseUrl . '/';
        }
    }
    
    /**
     * Get user by ID
     */
    private function getUserById(int $userId): ?array
    {
        try {
            $users = $this->db->query("SELECT * FROM users WHERE id = ?", [$userId]);
            return $users[0] ?? null;
        } catch (\Exception $e) {
            error_log("Get user by ID error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get company by ID
     */
    private function getCompanyById(int $companyId): ?array
    {
        try {
            $companies = $this->db->query("SELECT * FROM companies WHERE id = ?", [$companyId]);
            return $companies[0] ?? null;
        } catch (\Exception $e) {
            error_log("Get company by ID error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Email Templates
     */
    private function getWelcomeTemplate(): string
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #2563eb;'>Welcome to Jobkash, {{name}}!</h2>
            <p>Thank you for joining Jobkash as a {{user_type}}. We're excited to have you on board!</p>
            <p>You can now access your dashboard and start {{user_type === 'employer' ? 'posting jobs' : 'finding your dream job'}}.</p>
            <a href='{{dashboard_url}}' style='background-color: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0;'>Access Dashboard</a>
            <p>If you have any questions, feel free to contact our support team.</p>
            <p>Best regards,<br>The Jobkash Team</p>
        </body>
        </html>";
    }
    
    private function getApplicationConfirmationTemplate(): string
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #2563eb;'>Application Confirmation</h2>
            <p>Your application for <strong>{{job_title}}</strong> at <strong>{{company_name}}</strong> has been submitted successfully.</p>
            <p>You can track your application status in your dashboard.</p>
            <a href='{{application_url}}' style='background-color: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0;'>View Applications</a>
            <p>Good luck with your application!</p>
            <p>Best regards,<br>The Jobkash Team</p>
        </body>
        </html>";
    }
    
    private function getApplicationNotificationTemplate(): string
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #2563eb;'>New Job Application</h2>
            <p>You have received a new application for <strong>{{job_title}}</strong> from <strong>{{applicant_name}}</strong>.</p>
            <a href='{{applications_url}}' style='background-color: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0;'>Review Application</a>
            <p>Best regards,<br>The Jobkash Team</p>
        </body>
        </html>";
    }
    
    private function getJobStatusUpdateTemplate(): string
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #2563eb;'>Job Status Update</h2>
            <p>The status of <strong>{{job_title}}</strong> has been updated to <strong>{{status}}</strong>.</p>
            <a href='{{jobs_url}}' style='background-color: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0;'>View Jobs</a>
            <p>Best regards,<br>The Jobkash Team</p>
        </body>
        </html>";
    }
    
    private function getPasswordResetTemplate(): string
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #2563eb;'>Password Reset Request</h2>
            <p>You have requested to reset your password. Click the link below to reset it:</p>
            <a href='{{reset_url}}' style='background-color: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0;'>Reset Password</a>
            <p>This link will expire in {{expiry_time}}.</p>
            <p>If you didn't request this, please ignore this email.</p>
            <p>Best regards,<br>The Jobkash Team</p>
        </body>
        </html>";
    }
    
    private function getJobAlertTemplate(): string
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #2563eb;'>Job Alert: {{alert_name}}</h2>
            <p>We found some jobs that match your criteria:</p>
            <ul>
                {{#each jobs}}
                <li style='margin: 10px 0; padding: 10px; border: 1px solid #e5e7eb; border-radius: 5px;'>
                    <strong>{{title}}</strong> at {{company_name}}<br>
                    <small>{{location}} - {{job_type}}</small>
                </li>
                {{/each}}
            </ul>
            <a href='{{jobs_url}}' style='background-color: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0;'>View All Jobs</a>
            <p>Best regards,<br>The Jobkash Team</p>
        </body>
        </html>";
    }
    
    private function getJobRecommendationTemplate(): string
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #2563eb;'>Recommended Jobs for You</h2>
            <p>Hi {{name}},</p>
            <p>Based on your profile and preferences, we've found some jobs that might interest you:</p>
            <ul>
                {{#each jobs}}
                <li style='margin: 10px 0; padding: 10px; border: 1px solid #e5e7eb; border-radius: 5px;'>
                    <strong>{{title}}</strong> at {{company_name}}<br>
                    <small>{{location}} - {{job_type}}</small>
                </li>
                {{/each}}
            </ul>
            <a href='{{jobs_url}}' style='background-color: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0;'>View All Jobs</a>
            <p>Best regards,<br>The Jobkash Team</p>
        </body>
        </html>";
    }
    
    private function getCompanyUpdateTemplate(): string
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #2563eb;'>Company Update: {{update_type}}</h2>
            <p>Your company profile has been updated with the following changes:</p>
            <ul>
                {{#each data}}
                <li><strong>{{key}}:</strong> {{value}}</li>
                {{/each}}
            </ul>
            <a href='{{company_url}}' style='background-color: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0;'>View Company Profile</a>
            <p>Best regards,<br>The Jobkash Team</p>
        </body>
        </html>";
    }
}
