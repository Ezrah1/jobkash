<?php

namespace App\Services;

use App\Services\ConfigurationManager;

/**
 * Centralized Email Manager
 * Handles all email-related functionality including sending, templates, and delivery tracking
 */
class EmailManager
{
    private $config;
    private $smtpConfig;
    
    public function __construct(ConfigurationManager $config)
    {
        $this->config = $config;
        $this->smtpConfig = $this->config->getEmailConfig();
    }
    
    /**
     * Send email with HTML content
     */
    public function sendEmail(string $to, string $subject, string $htmlContent, string $textContent = null): bool
    {
        try {
            // Generate text content from HTML if not provided
            if (!$textContent) {
                $textContent = $this->htmlToText($htmlContent);
            }
            
            // Prepare email headers
            $headers = $this->prepareHeaders($to, $subject);
            
            // Send email based on configured driver
            $driver = $this->smtpConfig['driver'] ?? 'mail';
            
            switch ($driver) {
                case 'smtp':
                    return $this->sendViaSMTP($to, $subject, $htmlContent, $textContent, $headers);
                case 'mail':
                default:
                    return $this->sendViaMail($to, $subject, $htmlContent, $textContent, $headers);
            }
            
        } catch (\Exception $e) {
            error_log("Email sending error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send bulk emails
     */
    public function sendBulkEmails(array $recipients, string $subject, string $htmlContent, string $textContent = null): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'errors' => []
        ];
        
        foreach ($recipients as $recipient) {
            if ($this->sendEmail($recipient, $subject, $htmlContent, $textContent)) {
                $results['success']++;
            } else {
                $results['failed']++;
                $results['errors'][] = "Failed to send to: {$recipient}";
            }
        }
        
        return $results;
    }
    
    /**
     * Send email with template
     */
    public function sendTemplateEmail(string $to, string $templateName, array $data, string $subject = null): bool
    {
        try {
            $template = $this->getTemplate($templateName);
            if (!$template) {
                throw new \Exception("Template '{$templateName}' not found");
            }
            
            // Replace template variables
            $htmlContent = $this->replaceTemplateVariables($template['html'], $data);
            $textContent = $this->replaceTemplateVariables($template['text'], $data);
            
            // Use template subject if not provided
            if (!$subject) {
                $subject = $this->replaceTemplateVariables($template['subject'], $data);
            }
            
            return $this->sendEmail($to, $subject, $htmlContent, $textContent);
            
        } catch (\Exception $e) {
            error_log("Template email error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send email via SMTP
     */
    private function sendViaSMTP(string $to, string $subject, string $htmlContent, string $textContent, array $headers): bool
    {
        try {
            // Create multipart message
            $boundary = md5(uniqid(time()));
            $message = $this->createMultipartMessage($htmlContent, $textContent, $boundary);
            
            // Prepare SMTP headers
            $smtpHeaders = $this->prepareSMTPHeaders($to, $subject, $boundary);
            
            // Send via SMTP
            return $this->sendSMTPMessage($to, $subject, $message, $smtpHeaders);
            
        } catch (\Exception $e) {
            error_log("SMTP sending error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send email via PHP mail function
     */
    private function sendViaMail(string $to, string $subject, string $htmlContent, string $textContent, array $headers): bool
    {
        try {
            // Create multipart message
            $boundary = md5(uniqid(time()));
            $message = $this->createMultipartMessage($htmlContent, $textContent, $boundary);
            
            // Prepare headers
            $mailHeaders = $this->prepareMailHeaders($boundary);
            
            // Send email
            return mail($to, $subject, $message, $mailHeaders);
            
        } catch (\Exception $e) {
            error_log("Mail function error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Prepare email headers
     */
    private function prepareHeaders(string $to, string $subject): array
    {
        return [
            'To' => $to,
            'Subject' => $subject,
            'From' => $this->smtpConfig['from_address'] ?? 'noreply@jobkash.com',
            'Reply-To' => $this->smtpConfig['from_address'] ?? 'noreply@jobkash.com',
            'X-Mailer' => 'Jobkash Email System',
            'MIME-Version' => '1.0',
            'Content-Type' => 'multipart/alternative'
        ];
    }
    
    /**
     * Prepare SMTP headers
     */
    private function prepareSMTPHeaders(string $to, string $subject, string $boundary): array
    {
        return [
            'To' => $to,
            'Subject' => $subject,
            'From' => $this->smtpConfig['from_address'] ?? 'noreply@jobkash.com',
            'Reply-To' => $this->smtpConfig['from_address'] ?? 'noreply@jobkash.com',
            'X-Mailer' => 'Jobkash Email System',
            'MIME-Version' => '1.0',
            'Content-Type' => "multipart/alternative; boundary=\"{$boundary}\""
        ];
    }
    
    /**
     * Prepare mail headers
     */
    private function prepareMailHeaders(string $boundary): string
    {
        $from = $this->smtpConfig['from_address'] ?? 'noreply@jobkash.com';
        $fromName = $this->smtpConfig['from_name'] ?? 'Jobkash';
        
        return implode("\r\n", [
            "From: {$fromName} <{$from}>",
            "Reply-To: {$from}",
            "X-Mailer: Jobkash Email System",
            "MIME-Version: 1.0",
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\""
        ]);
    }
    
    /**
     * Create multipart message
     */
    private function createMultipartMessage(string $htmlContent, string $textContent, string $boundary): string
    {
        $message = "--{$boundary}\r\n";
        $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $message .= $textContent . "\r\n\r\n";
        
        $message .= "--{$boundary}\r\n";
        $message .= "Content-Type: text/html; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $message .= $htmlContent . "\r\n\r\n";
        
        $message .= "--{$boundary}--\r\n";
        
        return $message;
    }
    
    /**
     * Send SMTP message
     */
    private function sendSMTPMessage(string $to, string $subject, string $message, array $headers): bool
    {
        try {
            // Create SMTP connection
            $smtp = $this->createSMTPConnection();
            if (!$smtp) {
                return false;
            }
            
            // Send email
            $result = $smtp->send($to, $headers, $message);
            
            // Close connection
            $smtp->quit();
            
            return $result;
            
        } catch (\Exception $e) {
            error_log("SMTP message error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create SMTP connection
     */
    private function createSMTPConnection()
    {
        try {
            $host = $this->smtpConfig['host'] ?? 'localhost';
            $port = $this->smtpConfig['port'] ?? 587;
            $username = $this->smtpConfig['username'] ?? '';
            $password = $this->smtpConfig['password'] ?? '';
            $encryption = $this->smtpConfig['encryption'] ?? 'tls';
            
            // Create SMTP connection using cURL
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "smtp://{$host}:{$port}");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            if ($encryption === 'ssl') {
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            }
            
            if (!empty($username) && !empty($password)) {
                curl_setopt($ch, CURLOPT_USERNAME, $username);
                curl_setopt($ch, CURLOPT_PASSWORD, $password);
            }
            
            $result = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($error) {
                throw new \Exception("SMTP connection error: {$error}");
            }
            
            return $result;
            
        } catch (\Exception $e) {
            error_log("SMTP connection error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Convert HTML to text
     */
    private function htmlToText(string $html): string
    {
        // Remove HTML tags
        $text = strip_tags($html);
        
        // Decode HTML entities
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        
        // Clean up whitespace
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        return $text;
    }
    
    /**
     * Get email template
     */
    private function getTemplate(string $templateName): ?array
    {
        $templates = [
            'welcome' => [
                'subject' => 'Welcome to Jobkash!',
                'html' => $this->getWelcomeTemplate(),
                'text' => $this->getWelcomeTextTemplate()
            ],
            'application_confirmation' => [
                'subject' => 'Application Confirmation',
                'html' => $this->getApplicationConfirmationTemplate(),
                'text' => $this->getApplicationConfirmationTextTemplate()
            ],
            'password_reset' => [
                'subject' => 'Password Reset Request',
                'html' => $this->getPasswordResetTemplate(),
                'text' => $this->getPasswordResetTextTemplate()
            ]
        ];
        
        return $templates[$templateName] ?? null;
    }
    
    /**
     * Replace template variables
     */
    private function replaceTemplateVariables(string $template, array $data): string
    {
        foreach ($data as $key => $value) {
            $template = str_replace("{{$key}}", $value, $template);
        }
        
        return $template;
    }
    
    /**
     * Email Templates
     */
    private function getWelcomeTemplate(): string
    {
        return "
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Welcome to Jobkash</title>
        </head>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9fafb;'>
            <div style='background-color: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                <div style='text-align: center; margin-bottom: 30px;'>
                    <h1 style='color: #2563eb; margin: 0; font-size: 28px;'>Welcome to Jobkash!</h1>
                </div>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>Hi {{name}},</p>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>Thank you for joining Jobkash! We're excited to have you on board.</p>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>You can now access your dashboard and start {{action}}.</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{{dashboard_url}}' style='background-color: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block; font-weight: 600;'>Access Dashboard</a>
                </div>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>If you have any questions, feel free to contact our support team.</p>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>Best regards,<br>The Jobkash Team</p>
            </div>
        </body>
        </html>";
    }
    
    private function getWelcomeTextTemplate(): string
    {
        return "Welcome to Jobkash!\n\nHi {{name}},\n\nThank you for joining Jobkash! We're excited to have you on board.\n\nYou can now access your dashboard and start {{action}}.\n\nDashboard: {{dashboard_url}}\n\nIf you have any questions, feel free to contact our support team.\n\nBest regards,\nThe Jobkash Team";
    }
    
    private function getApplicationConfirmationTemplate(): string
    {
        return "
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Application Confirmation</title>
        </head>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9fafb;'>
            <div style='background-color: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                <div style='text-align: center; margin-bottom: 30px;'>
                    <h1 style='color: #2563eb; margin: 0; font-size: 28px;'>Application Confirmation</h1>
                </div>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>Your application for <strong>{{job_title}}</strong> at <strong>{{company_name}}</strong> has been submitted successfully.</p>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>You can track your application status in your dashboard.</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{{application_url}}' style='background-color: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block; font-weight: 600;'>View Applications</a>
                </div>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>Good luck with your application!</p>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>Best regards,<br>The Jobkash Team</p>
            </div>
        </body>
        </html>";
    }
    
    private function getApplicationConfirmationTextTemplate(): string
    {
        return "Application Confirmation\n\nYour application for {{job_title}} at {{company_name}} has been submitted successfully.\n\nYou can track your application status in your dashboard.\n\nView Applications: {{application_url}}\n\nGood luck with your application!\n\nBest regards,\nThe Jobkash Team";
    }
    
    private function getPasswordResetTemplate(): string
    {
        return "
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Password Reset</title>
        </head>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9fafb;'>
            <div style='background-color: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                <div style='text-align: center; margin-bottom: 30px;'>
                    <h1 style='color: #2563eb; margin: 0; font-size: 28px;'>Password Reset Request</h1>
                </div>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>You have requested to reset your password. Click the link below to reset it:</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{{reset_url}}' style='background-color: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block; font-weight: 600;'>Reset Password</a>
                </div>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>This link will expire in {{expiry_time}}.</p>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>If you didn't request this, please ignore this email.</p>
                <p style='font-size: 16px; line-height: 1.6; color: #374151;'>Best regards,<br>The Jobkash Team</p>
            </div>
        </body>
        </html>";
    }
    
    private function getPasswordResetTextTemplate(): string
    {
        return "Password Reset Request\n\nYou have requested to reset your password. Click the link below to reset it:\n\n{{reset_url}}\n\nThis link will expire in {{expiry_time}}.\n\nIf you didn't request this, please ignore this email.\n\nBest regards,\nThe Jobkash Team";
    }
    
    /**
     * Get email statistics
     */
    public function getEmailStats(): array
    {
        try {
            // This would typically query a database table for email logs
            return [
                'total_sent' => 0,
                'total_failed' => 0,
                'success_rate' => 0,
                'last_sent' => null
            ];
        } catch (\Exception $e) {
            error_log("Email stats error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Test email configuration
     */
    public function testEmailConfig(): array
    {
        try {
            $testEmail = $this->smtpConfig['from_address'] ?? 'test@jobkash.com';
            $subject = 'Test Email Configuration';
            $htmlContent = '<p>This is a test email to verify your email configuration.</p>';
            $textContent = 'This is a test email to verify your email configuration.';
            
            $result = $this->sendEmail($testEmail, $subject, $htmlContent, $textContent);
            
            return [
                'success' => $result,
                'message' => $result ? 'Email configuration is working' : 'Email configuration failed',
                'config' => [
                    'driver' => $this->smtpConfig['driver'] ?? 'mail',
                    'host' => $this->smtpConfig['host'] ?? 'localhost',
                    'port' => $this->smtpConfig['port'] ?? 587,
                    'from_address' => $this->smtpConfig['from_address'] ?? 'noreply@jobkash.com'
                ]
            ];
            
        } catch (\Exception $e) {
            error_log("Email config test error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Email configuration test failed: ' . $e->getMessage(),
                'config' => []
            ];
        }
    }
}
