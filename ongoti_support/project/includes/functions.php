<?php
/**
 * Ongoti Tech Self-Service Portal
 * Helper Functions
 */

/**
 * Database connection
 */
function getDBConnection() {
    static $conn = null;

    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        if ($conn->connect_error) {
            die('Database connection failed: ' . $conn->connect_error);
        }

        $conn->set_charset(DB_CHARSET);
    }

    return $conn;
}

/**
 * Generate secure token
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Generate ticket number
 */
function generateTicketNumber() {
    $db = getDBConnection();
    $date = date('Ymd');
    $count = 1;

    $stmt = $db->prepare("
        SELECT MAX(SUBSTRING(ticket_number, -5)) as last_count
        FROM tickets
        WHERE DATE(created_at) = CURDATE()
    ");
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result['last_count']) {
        $count = intval($result['last_count']) + 1;
    }

    return TICKET_NUMBER_PREFIX . '-' . $date . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'Y-m-d H:i:s') {
    if (!$date) return '-';
    return date($format, strtotime($date));
}

/**
 * Format date to relative time (e.g., "2 hours ago")
 */
function formatRelativeTime($date) {
    $timestamp = strtotime($date);
    $now = time();
    $diff = $now - $timestamp;

    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('Y-m-d', $timestamp);
    }
}

/**
 * Escape HTML output
 */
function escape($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize string
 */
function sanitize($text) {
    return htmlspecialchars(strip_tags(trim($text)), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to URL
 */
function redirect($url, $code = 302) {
    http_response_code($code);
    header('Location: ' . $url);
    exit;
}

/**
 * Get service name
 */
function getServiceName($service) {
    return SERVICES[$service] ?? ucfirst(str_replace('_', ' ', $service));
}

/**
 * Get priority badge HTML
 */
function getPriorityBadge($priority) {
    $badges = [
        'low' => '<span class="badge bg-success">Low</span>',
        '1' => '<span class="badge bg-success">Low</span>',
        'medium' => '<span class="badge bg-info">Medium</span>',
        '2' => '<span class="badge bg-info">Medium</span>',
        'high' => '<span class="badge bg-warning">High</span>',
        '3' => '<span class="badge bg-warning">High</span>',
        'urgent' => '<span class="badge bg-danger">Urgent</span>',
        '4' => '<span class="badge bg-danger">Urgent</span>',
    ];

    return $badges[$priority] ?? '<span class="badge bg-secondary">Unknown</span>';
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status) {
    $badges = [
        'open' => '<span class="badge bg-primary">Open</span>',
        'in_progress' => '<span class="badge bg-info">In Progress</span>',
        'waiting_client' => '<span class="badge bg-warning">Waiting Client</span>',
        'resolved' => '<span class="badge bg-success">Resolved</span>',
        'closed' => '<span class="badge bg-secondary">Closed</span>',
    ];

    return $badges[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}

/**
 * Get role name
 */
function getRoleName($role) {
    return USER_ROLES[$role] ?? ucfirst($role);
}

/**
 * Upload file
 */
function uploadFile($file, $folder = 'documents') {
    try {
        // Validate file
        $validator = new Validator();
        if (!$validator->validateFile($file)) {
            return ['success' => false, 'error' => 'Invalid file'];
        }

        // Create upload directory
        $upload_dir = UPLOAD_DIR . $folder . '/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Generate unique filename
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = generateToken(16) . '.' . $ext;
        $filepath = $upload_dir . $filename;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            return ['success' => false, 'error' => 'Failed to upload file'];
        }

        return [
            'success' => true,
            'filename' => $filename,
            'path' => $filepath,
            'size' => $file['size'],
            'original_name' => $file['name']
        ];
    } catch (Exception $e) {
        error_log('Upload error: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Upload failed'];
    }
}

/**
 * Delete file
 */
function deleteFile($filepath) {
    try {
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        return false;
    } catch (Exception $e) {
        error_log('Delete file error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Send JSON response
 */
function sendJSON($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Paginate results
 */
function paginate($current_page, $total_items, $items_per_page = ITEMS_PER_PAGE) {
    $total_pages = ceil($total_items / $items_per_page);
    $current_page = max(1, min($current_page, $total_pages));

    return [
        'current_page' => $current_page,
        'total_pages' => $total_pages,
        'total_items' => $total_items,
        'items_per_page' => $items_per_page,
        'offset' => ($current_page - 1) * $items_per_page,
        'has_prev' => $current_page > 1,
        'has_next' => $current_page < $total_pages,
        'prev_page' => $current_page - 1,
        'next_page' => $current_page + 1
    ];
}

/**
 * Generate pagination HTML
 */
function getPaginationHTML($pagination, $url_base) {
    $html = '<nav aria-label="Page navigation"><ul class="pagination">';

    if ($pagination['has_prev']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $url_base . '?page=' . $pagination['prev_page'] . '">Previous</a></li>';
    }

    for ($i = 1; $i <= $pagination['total_pages']; $i++) {
        $active = $i === $pagination['current_page'] ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $url_base . '?page=' . $i . '">' . $i . '</a></li>';
    }

    if ($pagination['has_next']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $url_base . '?page=' . $pagination['next_page'] . '">Next</a></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Check if email exists
 */
function emailExists($email) {
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return !empty($result);
}

/**
 * Get user by email
 */
function getUserByEmail($email) {
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get user by ID
 */
function getUserByID($id) {
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Is production environment
 */
function isProduction() {
    return APP_ENV === 'production';
}

/**
 * Is development environment
 */
function isDevelopment() {
    return APP_ENV === 'development';
}

/**
 * Log error
 */
function logError($error, $context = []) {
    $message = "[" . date('Y-m-d H:i:s') . "] ERROR: " . $error;
    if (!empty($context)) {
        $message .= " | " . json_encode($context);
    }
    error_log($message);
}

/**
 * Log info
 */
function logInfo($message, $context = []) {
    $log = "[" . date('Y-m-d H:i:s') . "] INFO: " . $message;
    if (!empty($context)) {
        $log .= " | " . json_encode($context);
    }
    error_log($log);
}

/**
 * Cache helper
 */
function getCached($key, $callback, $ttl = 3600) {
    $cache_file = sys_get_temp_dir() . '/portal_cache_' . md5($key);

    if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $ttl) {
        return unserialize(file_get_contents($cache_file));
    }

    $value = $callback();
    file_put_contents($cache_file, serialize($value));

    return $value;
}

/**
 * Clear cache
 */
function clearCache($key) {
    $cache_file = sys_get_temp_dir() . '/portal_cache_' . md5($key);
    if (file_exists($cache_file)) {
        unlink($cache_file);
    }
}
