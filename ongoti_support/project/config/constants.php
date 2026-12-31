<?php
/**
 * Ongoti Tech Self-Service Portal
 * Configuration Constants
 */

// Application Settings
define('APP_NAME', 'Ongoti Tech Support Portal');
define('APP_VERSION', '1.0.0');
define('APP_ENV', getenv('APP_ENV') ?: 'production');
define('APP_DEBUG', APP_ENV === 'development');

// Base URL
define('BASE_URL', 'https://support.ongotitech.co.za/');
define('ADMIN_URL', BASE_URL . 'admin/');

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'ongoti_support');
define('DB_USER', getenv('DB_USER') ?: 'ongoti_support_user');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Email Configuration
define('MAIL_FROM', 'support@ongotitech.co.za');
define('MAIL_FROM_NAME', 'Ongoti Tech Support');
define('ADMIN_EMAIL', 'support.admin@ongotitech.co.za');
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'mail.ongotitech.co.za');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USER', getenv('SMTP_USER') ?: 'support@ongotitech.co.za');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_ENCRYPTION', 'tls');

// Security Settings
define('SESSION_TIMEOUT', 3600); // 1 hour
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 1800); // 30 minutes

// Rate Limiting
define('RATE_LIMIT_ENABLED', true);
define('RATE_LIMIT_REQUESTS', 100);
define('RATE_LIMIT_WINDOW', 3600); // 1 hour

// Ticket Settings
define('TICKET_NUMBER_PREFIX', 'ONGOTI');
define('TICKET_PRIORITY_LOW', 1);
define('TICKET_PRIORITY_MEDIUM', 2);
define('TICKET_PRIORITY_HIGH', 3);
define('TICKET_PRIORITY_URGENT', 4);

define('TICKET_STATUS_OPEN', 'open');
define('TICKET_STATUS_IN_PROGRESS', 'in_progress');
define('TICKET_STATUS_WAITING_CLIENT', 'waiting_client');
define('TICKET_STATUS_RESOLVED', 'resolved');
define('TICKET_STATUS_CLOSED', 'closed');

// Service Categories
define('SERVICES', [
    'web_hosting' => 'Web Hosting',
    'domain_registration' => 'Domain Registration',
    'email_hosting' => 'Email Hosting',
    'ssl_certificates' => 'SSL Certificates',
    'backup_recovery' => 'Backup & Recovery',
    'security' => 'Security',
    'technical_support' => 'Technical Support',
    'hr' => 'HR',
    'compliance' => 'Compliance',
    'internal_operations' => 'Internal Operations'
]);

// User Roles
define('ROLE_CLIENT', 'client');
define('ROLE_STAFF', 'staff');
define('ROLE_ADMIN', 'admin');
define('ROLE_HR_OFFICER', 'hr_officer');
define('ROLE_COMPLIANCE_OFFICER', 'compliance_officer');
define('ROLE_LEGAL_OFFICER', 'legal_officer');

define('USER_ROLES', [
    'client' => 'Client',
    'staff' => 'Support Staff',
    'admin' => 'Administrator',
    'hr_officer' => 'HR Officer',
    'compliance_officer' => 'Compliance Officer',
    'legal_officer' => 'Legal Officer'
]);

// Compliance Settings
define('COMPLIANCE_CATEGORIES', [
    'code_of_conduct' => 'Code of Conduct',
    'policy_violation' => 'Policy Violation',
    'data_privacy' => 'Data Privacy',
    'security_incident' => 'Security Incident',
    'complaint' => 'Complaint',
    'investigation' => 'Investigation'
]);

// File Upload Settings
define('UPLOAD_MAX_SIZE', 10485760); // 10MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'txt', 'zip']);
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');

// Pagination
define('ITEMS_PER_PAGE', 20);

// Log Settings
define('LOG_DIR', dirname(__DIR__) . '/logs/');
define('AUDIT_LOG_RETENTION', 90); // days

// Status Page Configuration
define('STATUS_COMPONENTS', [
    'web_hosting' => ['name' => 'Web Hosting Service', 'status' => 'operational'],
    'domain_registration' => ['name' => 'Domain Registration', 'status' => 'operational'],
    'email_hosting' => ['name' => 'Email Hosting', 'status' => 'operational'],
    'ssl_certificates' => ['name' => 'SSL Certificates', 'status' => 'operational'],
    'backup_recovery' => ['name' => 'Backup & Recovery', 'status' => 'operational'],
    'security' => ['name' => 'Security Systems', 'status' => 'operational'],
    'technical_support' => ['name' => 'Technical Support', 'status' => 'operational'],
    'internal_operations' => ['name' => 'Internal Operations', 'status' => 'operational']
]);

// Timezone
date_default_timezone_set('Africa/Johannesburg');

// Error Reporting
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}
