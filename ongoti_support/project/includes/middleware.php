<?php
/**
 * Ongoti Tech Self-Service Portal
 * Middleware - Route Protection & Security
 */

class Middleware {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Require authentication
     */
    public function requireLogin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            $_SESSION['redirect_to'] = $_SERVER['REQUEST_URI'];
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        // Check session timeout
        if (!empty($_SESSION['last_activity'])) {
            if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
                session_destroy();
                header('Location: ' . BASE_URL . 'login.php?session_expired=1');
                exit;
            }
        }

        $_SESSION['last_activity'] = time();
        return true;
    }

    /**
     * Require admin role
     */
    public function requireAdmin() {
        $this->requireLogin();

        if ($_SESSION['user_role'] !== ROLE_ADMIN) {
            http_response_code(403);
            die('Access Denied');
        }

        return true;
    }

    /**
     * Require specific role
     */
    public function requireRole($required_roles) {
        $this->requireLogin();

        if (!is_array($required_roles)) {
            $required_roles = [$required_roles];
        }

        if (!in_array($_SESSION['user_role'], $required_roles)) {
            http_response_code(403);
            die('Access Denied');
        }

        return true;
    }

    /**
     * Validate CSRF token
     */
    public function validateCSRF($token = null) {
        $this->requireLogin();

        if ($token === null) {
            $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? null;
        }

        if (empty($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
            http_response_code(403);
            die('Invalid CSRF Token');
        }

        return true;
    }

    /**
     * Rate limit
     */
    public function rateLimit($limit = RATE_LIMIT_REQUESTS, $window = RATE_LIMIT_WINDOW) {
        if (!RATE_LIMIT_ENABLED) {
            return true;
        }

        $ip = getClientIP();
        $user_id = $_SESSION['user_id'] ?? null;
        $identifier = $user_id ?? $ip;

        try {
            // Clean up old entries
            $old_time = time() - $window;
            $stmt = $this->db->prepare("DELETE FROM rate_limits WHERE created_at < FROM_UNIXTIME(?)");
            $stmt->bind_param('i', $old_time);
            $stmt->execute();

            // Check current count
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count FROM rate_limits
                WHERE identifier = ? AND created_at > FROM_UNIXTIME(?)
            ");
            $stmt->bind_param('si', $identifier, $old_time);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();

            if ($result['count'] >= $limit) {
                http_response_code(429);
                die('Too many requests. Please try again later.');
            }

            // Record this request
            $stmt = $this->db->prepare("INSERT INTO rate_limits (identifier, created_at) VALUES (?, NOW())");
            $stmt->bind_param('s', $identifier);
            $stmt->execute();

            return true;
        } catch (Exception $e) {
            error_log('Rate limit error: ' . $e->getMessage());
            return true; // Don't block on error
        }
    }

    /**
     * Check if user is owner of resource
     */
    public function checkResourceOwnership($resource_id, $resource_type = 'ticket') {
        $this->requireLogin();

        try {
            if ($resource_type === 'ticket') {
                $stmt = $this->db->prepare("SELECT user_id FROM tickets WHERE id = ?");
            } elseif ($resource_type === 'comment') {
                $stmt = $this->db->prepare("SELECT user_id FROM ticket_comments WHERE id = ?");
            } else {
                return false;
            }

            $stmt->bind_param('i', $resource_id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();

            if (!$result) {
                return false;
            }

            // Allow admin to access any resource
            if ($_SESSION['user_role'] === ROLE_ADMIN) {
                return true;
            }

            return $result['user_id'] === $_SESSION['user_id'];
        } catch (Exception $e) {
            error_log('Resource ownership check error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Log security event
     */
    public function logSecurityEvent($event_type, $description, $severity = 'warning') {
        try {
            $user_id = $_SESSION['user_id'] ?? null;
            $ip = getClientIP();

            $stmt = $this->db->prepare("
                INSERT INTO security_audit_log (event_type, description, severity, ip_address, user_id, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param('ssssi', $event_type, $description, $severity, $ip, $user_id);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Security log error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Check IP whitelist
     */
    public function checkIPWhitelist() {
        try {
            $ip = getClientIP();

            $stmt = $this->db->prepare("
                SELECT id FROM ip_whitelist
                WHERE ip = ? OR ip = 'any'
                LIMIT 1
            ");
            $stmt->bind_param('s', $ip);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();

            return !empty($result);
        } catch (Exception $e) {
            error_log('IP whitelist check error: ' . $e->getMessage());
            return true; // Allow on error
        }
    }

    /**
     * Check 2FA if enabled
     */
    public function require2FA($user_id) {
        try {
            $stmt = $this->db->prepare("SELECT two_factor_enabled FROM users WHERE id = ?");
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();

            if ($result && $result['two_factor_enabled']) {
                if (empty($_SESSION['2fa_verified'])) {
                    header('Location: ' . BASE_URL . 'verify-2fa.php');
                    exit;
                }
            }

            return true;
        } catch (Exception $e) {
            error_log('2FA check error: ' . $e->getMessage());
            return true;
        }
    }

    /**
     * Log user activity
     */
    public function logActivity($action, $description = '', $entity_type = null, $entity_id = null) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user_id = $_SESSION['user_id'] ?? null;
        $ip = getClientIP();

        try {
            $stmt = $this->db->prepare("
                INSERT INTO activity_log (user_id, action, description, entity_type, entity_id, ip_address, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param('isssis', $user_id, $action, $description, $entity_type, $entity_id, $ip);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Activity log error: ' . $e->getMessage());
            return false;
        }
    }
}

/**
 * Quick middleware functions
 */

function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['user_id'])) {
        $_SESSION['redirect_to'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }

    // Check session timeout
    if (!empty($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
            session_destroy();
            header('Location: ' . BASE_URL . 'login.php?session_expired=1');
            exit;
        }
    }

    $_SESSION['last_activity'] = time();
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['user_role'] !== ROLE_ADMIN) {
        http_response_code(403);
        die('Access Denied');
    }
}

function requireRole($roles) {
    requireLogin();
    if (!in_array($_SESSION['user_role'], (array)$roles)) {
        http_response_code(403);
        die('Access Denied');
    }
}

function getUser() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'role' => $_SESSION['user_role'] ?? null,
        'email' => $_SESSION['user_email'] ?? null,
        'name' => $_SESSION['user_name'] ?? null
    ];
}
