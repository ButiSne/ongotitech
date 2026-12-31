<?php
/**
 * Ongoti Tech Self-Service Portal
 * Audit Log - Compliance Logging
 */

class AuditLog {
    private $db;
    private $user_id;
    private $ip;
    private $user_agent;

    public function __construct($db, $user_id = null) {
        $this->db = $db;
        $this->user_id = $user_id;
        $this->ip = getClientIP();
        $this->user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    }

    /**
     * Log action
     */
    public function logAction($action, $description = '', $entity_type = null, $entity_id = null, $severity = 'info') {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO audit_logs (user_id, action, description, entity_type, entity_id, severity, ip_address, user_agent, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param(
                'isssisss',
                $this->user_id,
                $action,
                $description,
                $entity_type,
                $entity_id,
                $severity,
                $this->ip,
                $this->user_agent
            );

            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Audit log error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Log data change
     */
    public function logDataChange($entity_type, $entity_id, $field, $old_value, $new_value, $reason = '') {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO audit_data_changes (user_id, entity_type, entity_id, field, old_value, new_value, reason, ip_address, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param(
                'isisisss',
                $this->user_id,
                $entity_type,
                $entity_id,
                $field,
                $old_value,
                $new_value,
                $reason,
                $this->ip
            );

            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Data change log error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Log compliance event
     */
    public function logComplianceEvent($event_type, $ticket_id, $description, $category = 'general') {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO compliance_audit_log (ticket_id, event_type, category, description, logged_by, logged_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param(
                'issis',
                $ticket_id,
                $event_type,
                $category,
                $description,
                $this->user_id
            );

            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Compliance audit log error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Log security event
     */
    public function logSecurityEvent($event_type, $description, $severity = 'warning') {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO security_audit_log (event_type, description, severity, ip_address, user_id, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param(
                'ssssi',
                $event_type,
                $description,
                $severity,
                $this->ip,
                $this->user_id
            );

            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Security audit log error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get audit trail for entity
     */
    public function getAuditTrail($entity_type, $entity_id) {
        $stmt = $this->db->prepare("
            SELECT al.*, u.name as user_name, u.role
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            WHERE al.entity_type = ? AND al.entity_id = ?
            ORDER BY al.created_at DESC
        ");
        $stmt->bind_param('si', $entity_type, $entity_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get data changes for entity
     */
    public function getDataChanges($entity_type, $entity_id) {
        $stmt = $this->db->prepare("
            SELECT adc.*, u.name as user_name
            FROM audit_data_changes adc
            LEFT JOIN users u ON adc.user_id = u.id
            WHERE adc.entity_type = ? AND adc.entity_id = ?
            ORDER BY adc.created_at DESC
        ");
        $stmt->bind_param('si', $entity_type, $entity_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get user activity log
     */
    public function getUserActivityLog($user_id, $days = 30, $limit = 100) {
        $date_limit = date('Y-m-d H:i:s', strtotime("-$days days"));

        $stmt = $this->db->prepare("
            SELECT *
            FROM audit_logs
            WHERE user_id = ? AND created_at > ?
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param('isi', $user_id, $date_limit, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get compliance audit trail
     */
    public function getComplianceAuditTrail($ticket_id) {
        $stmt = $this->db->prepare("
            SELECT cal.*, u.name as logged_by_name, u.role
            FROM compliance_audit_log cal
            LEFT JOIN users u ON cal.logged_by = u.id
            WHERE cal.ticket_id = ?
            ORDER BY cal.logged_at DESC
        ");
        $stmt->bind_param('i', $ticket_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Generate audit report
     */
    public function generateAuditReport($start_date, $end_date, $filters = []) {
        $where = "WHERE created_at BETWEEN ? AND ?";
        $params = [$start_date, $end_date];
        $types = 'ss';

        if (!empty($filters['user_id'])) {
            $where .= " AND user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }

        if (!empty($filters['action'])) {
            $where .= " AND action = ?";
            $params[] = $filters['action'];
            $types .= 's';
        }

        if (!empty($filters['severity'])) {
            $where .= " AND severity = ?";
            $params[] = $filters['severity'];
            $types .= 's';
        }

        $stmt = $this->db->prepare("
            SELECT al.*, u.name as user_name, u.email
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            $where
            ORDER BY al.created_at DESC
        ");

        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Clean up old logs (retention policy)
     */
    public function cleanupOldLogs() {
        try {
            $retention_days = AUDIT_LOG_RETENTION;
            $date_limit = date('Y-m-d H:i:s', strtotime("-$retention_days days"));

            // Delete old audit logs
            $stmt = $this->db->prepare("DELETE FROM audit_logs WHERE created_at < ?");
            $stmt->bind_param('s', $date_limit);
            $stmt->execute();

            // Delete old data changes
            $stmt = $this->db->prepare("DELETE FROM audit_data_changes WHERE created_at < ?");
            $stmt->bind_param('s', $date_limit);
            $stmt->execute();

            return true;
        } catch (Exception $e) {
            error_log('Cleanup logs error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Check for suspicious activity
     */
    public function checkSuspiciousActivity() {
        // Multiple failed login attempts
        $stmt = $this->db->prepare("
            SELECT user_id, COUNT(*) as failed_attempts
            FROM audit_logs
            WHERE action = 'login_failed' AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            GROUP BY user_id
            HAVING failed_attempts > 3
        ");
        $stmt->execute();
        $failed_logins = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Bulk data access
        $stmt = $this->db->prepare("
            SELECT user_id, COUNT(*) as access_count
            FROM audit_logs
            WHERE action = 'data_access' AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            GROUP BY user_id
            HAVING access_count > 100
        ");
        $stmt->execute();
        $bulk_access = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        return [
            'suspicious_logins' => $failed_logins,
            'bulk_access_attempts' => $bulk_access
        ];
    }
}

// Helper function to get client IP
function getClientIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    } else {
        $ip = '0.0.0.0';
    }

    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        return $ip;
    }
    return '0.0.0.0';
}
