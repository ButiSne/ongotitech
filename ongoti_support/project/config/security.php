<?php
/**
 * Ongoti Tech Self-Service Portal
 * Security Configuration
 */

// Generate CSRF Token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validate CSRF Token
function validateCSRFToken($token) {
    if (empty($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

// Security Headers
function setSecurityHeaders() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' cdn.jsdelivr.net; style-src \'self\' \'unsafe-inline\' cdn.jsdelivr.net; img-src \'self\' data:;');
}

// Initialize Session Security
function initializeSessionSecurity() {
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_lifetime', COOKIE_LIFETIME ?? 0);
    ini_set('session.cookie_secure', !APP_DEBUG);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);

    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Regenerate session ID periodically
    if (empty($_SESSION['last_regeneration'])) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 300) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
}

// Password Hashing
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

// Verify Password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Needs Password Rehash
function needsPasswordRehash($hash) {
    return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12]);
}

// IP Address Security
function getClientIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        // CloudFlare
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // Proxy
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    } else {
        $ip = '0.0.0.0';
    }

    // Validate IP
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        return $ip;
    }
    return '0.0.0.0';
}

// Rate Limiter
class RateLimiter {
    private $db;
    private $user_id;
    private $ip;

    public function __construct($db, $user_id = null) {
        $this->db = $db;
        $this->user_id = $user_id;
        $this->ip = getClientIP();
    }

    public function isAllowed($action = 'api_call', $limit = RATE_LIMIT_REQUESTS, $window = RATE_LIMIT_WINDOW) {
        if (!RATE_LIMIT_ENABLED) {
            return true;
        }

        $identifier = $this->user_id ?? $this->ip;
        $key = md5($action . ':' . $identifier);
        $time_window = time() - $window;

        try {
            // Get count from database
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM rate_limits WHERE action = ? AND identifier = ? AND created_at > FROM_UNIXTIME(?)");
            $stmt->bind_param('ssi', $action, $identifier, $time_window);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();

            if ($result['count'] >= $limit) {
                return false;
            }

            // Record this action
            $stmt = $this->db->prepare("INSERT INTO rate_limits (action, identifier, created_at) VALUES (?, ?, NOW())");
            $stmt->bind_param('ss', $action, $identifier);
            $stmt->execute();

            return true;
        } catch (Exception $e) {
            // Log error but don't block
            error_log('Rate limiter error: ' . $e->getMessage());
            return true;
        }
    }
}

// Brute Force Protection
class BruteForceProtection {
    private $db;
    private $ip;

    public function __construct($db) {
        $this->db = $db;
        $this->ip = getClientIP();
    }

    public function recordFailure() {
        $stmt = $this->db->prepare("INSERT INTO login_attempts (ip, created_at) VALUES (?, NOW())");
        $stmt->bind_param('s', $this->ip);
        return $stmt->execute();
    }

    public function recordSuccess() {
        $stmt = $this->db->prepare("DELETE FROM login_attempts WHERE ip = ?");
        $stmt->bind_param('s', $this->ip);
        return $stmt->execute();
    }

    public function isBlocked() {
        $time_limit = time() - LOCKOUT_TIME;
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM login_attempts WHERE ip = ? AND created_at > FROM_UNIXTIME(?)");
        $stmt->bind_param('si', $this->ip, $time_limit);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        return $result['count'] >= MAX_LOGIN_ATTEMPTS;
    }

    public function getBlockedTime() {
        $stmt = $this->db->prepare("SELECT MAX(created_at) as last_attempt FROM login_attempts WHERE ip = ?");
        $stmt->bind_param('s', $this->ip);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if ($result['last_attempt']) {
            $time = strtotime($result['last_attempt']);
            $remaining = LOCKOUT_TIME - (time() - $time);
            return $remaining > 0 ? $remaining : 0;
        }
        return 0;
    }
}
