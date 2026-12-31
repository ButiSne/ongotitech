<?php
/**
 * Ongoti Tech Self-Service Portal
 * Main Router
 */

// Load configuration and core files
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/validators.php';
require_once __DIR__ . '/includes/middleware.php';
require_once __DIR__ . '/includes/ticket-handler.php';
require_once __DIR__ . '/includes/email.php';
require_once __DIR__ . '/includes/audit-log.php';

// Initialize session security
initializeSessionSecurity();

// Set security headers
setSecurityHeaders();

// Get database connection
$db = getDBConnection();

// Parse URL
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$request_uri = str_replace('/support', '', $request_uri);
$request_uri = rtrim($request_uri, '/');

// Handle root/home
if ($request_uri === '' || $request_uri === '/') {
    require __DIR__ . '/pages/home.php';
    exit;
}

// Public pages
$public_routes = [
    '/status' => 'pages/status.php',
    '/login' => 'pages/login.php',
    '/register' => 'pages/register.php',
    '/forgot-password' => 'pages/forgot-password.php',
    '/kb' => 'pages/kb.php',
    '/articles' => 'pages/kb.php',
];

// Check public routes
foreach ($public_routes as $route => $file) {
    if (strpos($request_uri, $route) === 0) {
        $file_path = __DIR__ . '/' . $file;
        if (file_exists($file_path)) {
            require $file_path;
            exit;
        }
    }
}

// Protected routes - require login
requireLogin();

// Client dashboard routes
$client_routes = [
    '/dashboard' => 'pages/dashboard/dashboard.php',
    '/dashboard/tickets' => 'pages/dashboard/tickets.php',
    '/dashboard/ticket-detail' => 'pages/dashboard/ticket-detail.php',
    '/dashboard/create-ticket' => 'pages/dashboard/create-ticket.php',
];

foreach ($client_routes as $route => $file) {
    if (strpos($request_uri, $route) === 0) {
        $file_path = __DIR__ . '/' . $file;
        if (file_exists($file_path)) {
            require $file_path;
            exit;
        }
    }
}

// Admin routes - require admin role
if (strpos($request_uri, '/admin') === 0) {
    requireRole(['admin', 'hr_officer', 'compliance_officer', 'legal_officer']);

    $admin_routes = [
        '/admin' => 'pages/admin/dashboard.php',
        '/admin/dashboard' => 'pages/admin/dashboard.php',
        '/admin/tickets' => 'pages/admin/tickets-mgmt.php',
        '/admin/kb' => 'pages/admin/kb-mgmt.php',
        '/admin/articles' => 'pages/admin/articles.php',
        '/admin/components' => 'pages/admin/components.php',
        '/admin/incidents' => 'pages/admin/incidents.php',
        '/admin/users' => 'pages/admin/users.php',
        '/admin/compliance' => 'pages/admin/compliance.php',
        '/admin/hr' => 'pages/admin/hr.php',
        '/admin/internal-operations' => 'pages/admin/internal-operations.php',
    ];

    foreach ($admin_routes as $route => $file) {
        if (strpos($request_uri, $route) === 0) {
            $file_path = __DIR__ . '/' . $file;
            if (file_exists($file_path)) {
                require $file_path;
                exit;
            }
        }
    }
}

// API routes
if (strpos($request_uri, '/api') === 0) {
    // Rate limiting
    $middleware = new Middleware($db);
    $middleware->rateLimit();

    // API endpoints
    $api_routes = [
        '/api/tickets/create' => 'api/create-ticket.php',
        '/api/tickets/update' => 'api/update-ticket.php',
        '/api/tickets/search' => 'api/search-tickets.php',
        '/api/tickets/list' => 'api/list-tickets.php',
        '/api/comments/add' => 'api/add-comment.php',
        '/api/attachments/upload' => 'api/upload-attachment.php',
        '/api/kb/search' => 'api/search-kb.php',
        '/api/status' => 'api/get-status.php',
    ];

    foreach ($api_routes as $route => $file) {
        if (strpos($request_uri, $route) === 0) {
            $file_path = __DIR__ . '/' . $file;
            if (file_exists($file_path)) {
                require $file_path;
                exit;
            }
        }
    }

    // API not found
    sendJSON(['error' => 'API endpoint not found'], 404);
}

// 404 - Not Found
http_response_code(404);
require __DIR__ . '/pages/404.php';
