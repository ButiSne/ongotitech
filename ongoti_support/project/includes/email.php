<?php
/**
 * Ongoti Tech Self-Service Portal
 * Email Handler - Notifications
 */

class EmailHandler {
    private $from_email;
    private $from_name;

    public function __construct() {
        $this->from_email = MAIL_FROM;
        $this->from_name = MAIL_FROM_NAME;
    }

    /**
     * Send email
     */
    public function send($to, $subject, $body, $headers = []) {
        try {
            $email_headers = "From: " . $this->from_name . " <" . $this->from_email . ">\r\n";
            $email_headers .= "Reply-To: " . $this->from_email . "\r\n";
            $email_headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $email_headers .= "X-Mailer: Ongoti Tech Support Portal\r\n";

            foreach ($headers as $key => $value) {
                $email_headers .= $key . ": " . $value . "\r\n";
            }

            // For production with SMTP
            if (defined('SMTP_HOST') && SMTP_HOST !== 'localhost') {
                return $this->sendSMTP($to, $subject, $body, $email_headers);
            }

            // Use native PHP mail
            $result = mail($to, $subject, $body, $email_headers);

            if ($result) {
                error_log("Email sent to: $to | Subject: $subject");
            } else {
                error_log("Failed to send email to: $to | Subject: $subject");
            }

            return $result;
        } catch (Exception $e) {
            error_log('Email error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send via SMTP (if needed)
     */
    private function sendSMTP($to, $subject, $body, $headers) {
        try {
            // For cPanel, usually localhost mail works fine
            // This is a fallback if needed
            $result = mail($to, $subject, $body, $headers);
            return $result;
        } catch (Exception $e) {
            error_log('SMTP error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send ticket confirmation email
     */
    public function sendTicketConfirmation($user_email, $user_name, $ticket_number, $subject) {
        $body = $this->getTicketConfirmationTemplate($user_name, $ticket_number, $subject);
        return $this->send($user_email, 'Ticket Confirmation - ' . $ticket_number, $body);
    }

    /**
     * Send ticket update email
     */
    public function sendTicketUpdate($user_email, $user_name, $ticket_number, $status, $message) {
        $body = $this->getTicketUpdateTemplate($user_name, $ticket_number, $status, $message);
        return $this->send($user_email, 'Ticket Update - ' . $ticket_number, $body);
    }

    /**
     * Send ticket comment notification
     */
    public function sendCommentNotification($user_email, $user_name, $ticket_number, $comment, $commenter_name) {
        $body = $this->getCommentTemplate($user_name, $ticket_number, $comment, $commenter_name);
        return $this->send($user_email, 'New Comment on Ticket - ' . $ticket_number, $body);
    }

    /**
     * Send password reset email
     */
    public function sendPasswordReset($user_email, $user_name, $reset_token) {
        $reset_link = BASE_URL . 'reset-password.php?token=' . urlencode($reset_token);
        $body = $this->getPasswordResetTemplate($user_name, $reset_link);
        return $this->send($user_email, 'Password Reset Request', $body);
    }

    /**
     * Send welcome email
     */
    public function sendWelcome($user_email, $user_name) {
        $body = $this->getWelcomeTemplate($user_name);
        return $this->send($user_email, 'Welcome to Ongoti Tech Support Portal', $body);
    }

    /**
     * Send admin notification
     */
    public function sendAdminNotification($subject, $message, $admin_email = ADMIN_EMAIL) {
        $body = $this->getAdminNotificationTemplate($message);
        return $this->send($admin_email, '[Admin] ' . $subject, $body);
    }

    /**
     * Email templates
     */
    private function getTicketConfirmationTemplate($user_name, $ticket_number, $subject) {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #2c3e50;'>Ticket Confirmation</h2>
                <p>Dear $user_name,</p>

                <p>Thank you for submitting your support ticket. We have received your request and will respond as soon as possible.</p>

                <div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #007bff; margin: 20px 0;'>
                    <p><strong>Ticket Number:</strong> $ticket_number</p>
                    <p><strong>Subject:</strong> $subject</p>
                    <p><strong>Received:</strong> " . date('Y-m-d H:i:s') . "</p>
                </div>

                <p>You can track your ticket status anytime by logging into your account.</p>

                <p>If you have any questions, please reply to this email.</p>

                <hr style='margin: 20px 0; border: none; border-top: 1px solid #ddd;'>
                <p style='font-size: 12px; color: #666;'>
                    Ongoti Tech Support Portal<br>
                    support@ongotitech.co.za
                </p>
            </div>
        </body>
        </html>
        ";
    }

    private function getTicketUpdateTemplate($user_name, $ticket_number, $status, $message) {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #2c3e50;'>Ticket Update</h2>
                <p>Dear $user_name,</p>

                <p>Your support ticket has been updated:</p>

                <div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #28a745; margin: 20px 0;'>
                    <p><strong>Ticket Number:</strong> $ticket_number</p>
                    <p><strong>New Status:</strong> <span style='color: #28a745; font-weight: bold;'>" . ucfirst($status) . "</span></p>
                    <p><strong>Message:</strong></p>
                    <p>" . nl2br($message) . "</p>
                </div>

                <p><a href='" . BASE_URL . "dashboard/ticket-detail.php?id=$ticket_number' style='color: #007bff; text-decoration: none;'>View Ticket →</a></p>

                <hr style='margin: 20px 0; border: none; border-top: 1px solid #ddd;'>
                <p style='font-size: 12px; color: #666;'>
                    Ongoti Tech Support Portal<br>
                    support@ongotitech.co.za
                </p>
            </div>
        </body>
        </html>
        ";
    }

    private function getCommentTemplate($user_name, $ticket_number, $comment, $commenter_name) {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #2c3e50;'>New Comment on Your Ticket</h2>
                <p>Dear $user_name,</p>

                <p>$commenter_name has added a comment to your ticket:</p>

                <div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #17a2b8; margin: 20px 0;'>
                    <p><strong>Ticket Number:</strong> $ticket_number</p>
                    <p><strong>Comment:</strong></p>
                    <p>" . nl2br($comment) . "</p>
                </div>

                <p><a href='" . BASE_URL . "dashboard/ticket-detail.php?id=$ticket_number' style='color: #007bff; text-decoration: none;'>View Full Ticket →</a></p>

                <hr style='margin: 20px 0; border: none; border-top: 1px solid #ddd;'>
                <p style='font-size: 12px; color: #666;'>
                    Ongoti Tech Support Portal<br>
                    support@ongotitech.co.za
                </p>
            </div>
        </body>
        </html>
        ";
    }

    private function getPasswordResetTemplate($user_name, $reset_link) {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #2c3e50;'>Password Reset Request</h2>
                <p>Dear $user_name,</p>

                <p>We received a request to reset your password. Click the link below to proceed:</p>

                <p style='text-align: center; margin: 30px 0;'>
                    <a href='$reset_link' style='background: #007bff; color: white; padding: 12px 30px; text-decoration: none; border-radius: 4px; display: inline-block;'>Reset Password</a>
                </p>

                <p style='font-size: 12px; color: #666;'>This link will expire in 24 hours.</p>

                <p>If you didn't request this, you can safely ignore this email.</p>

                <hr style='margin: 20px 0; border: none; border-top: 1px solid #ddd;'>
                <p style='font-size: 12px; color: #666;'>
                    Ongoti Tech Support Portal<br>
                    support@ongotitech.co.za
                </p>
            </div>
        </body>
        </html>
        ";
    }

    private function getWelcomeTemplate($user_name) {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #2c3e50;'>Welcome to Ongoti Tech Support</h2>
                <p>Dear $user_name,</p>

                <p>Your account has been successfully created. You can now log in and access our support services.</p>

                <div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #28a745; margin: 20px 0;'>
                    <h4>What you can do:</h4>
                    <ul>
                        <li>Submit support tickets</li>
                        <li>Track ticket status in real-time</li>
                        <li>Browse our knowledge base</li>
                        <li>View service status</li>
                        <li>Manage your account settings</li>
                    </ul>
                </div>

                <p><a href='" . BASE_URL . "login.php' style='color: #007bff; text-decoration: none;'>Log In Now →</a></p>

                <hr style='margin: 20px 0; border: none; border-top: 1px solid #ddd;'>
                <p style='font-size: 12px; color: #666;'>
                    Ongoti Tech Support Portal<br>
                    support@ongotitech.co.za
                </p>
            </div>
        </body>
        </html>
        ";
    }

    private function getAdminNotificationTemplate($message) {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #2c3e50;'>Admin Notification</h2>
                <div style='background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 20px 0;'>
                    " . nl2br($message) . "
                </div>
                <p style='font-size: 12px; color: #666;'>
                    Ongoti Tech Support Portal<br>
                    " . date('Y-m-d H:i:s') . "
                </p>
            </div>
        </body>
        </html>
        ";
    }
}
