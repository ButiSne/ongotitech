<?php
/**
 * Ongoti Tech Self-Service Portal
 * Ticket Handler - CRUD Operations
 */

class TicketHandler {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Create new ticket
     */
    public function createTicket($user_id, $subject, $description, $service, $priority, $attachments = [], $ticket_type = 'support', $is_hr_related = false) {
        try {
            // Generate ticket number
            $ticket_number = $this->generateTicketNumber();

            // Prepare statement
            $stmt = $this->db->prepare(
                "INSERT INTO tickets (ticket_number, user_id, subject, description, service, priority, status, ticket_type, is_hr_related, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
            );

            $status = TICKET_STATUS_OPEN;
            $stmt->bind_param(
                'sisssssii',
                $ticket_number,
                $user_id,
                $subject,
                $description,
                $service,
                $priority,
                $status,
                $ticket_type,
                $is_hr_related
            );

            if (!$stmt->execute()) {
                throw new Exception('Failed to create ticket: ' . $stmt->error);
            }

            $ticket_id = $this->db->insert_id;

            // Handle attachments
            if (!empty($attachments)) {
                $this->attachFiles($ticket_id, $attachments);
            }

            return $ticket_id;
        } catch (Exception $e) {
            error_log('Ticket creation error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get ticket by ID
     */
    public function getTicket($ticket_id) {
        $stmt = $this->db->prepare("
            SELECT t.*, u.name, u.email, u.phone
            FROM tickets t
            JOIN users u ON t.user_id = u.id
            WHERE t.id = ?
        ");
        $stmt->bind_param('i', $ticket_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get ticket by number
     */
    public function getTicketByNumber($ticket_number) {
        $stmt = $this->db->prepare("
            SELECT t.*, u.name, u.email, u.phone
            FROM tickets t
            JOIN users u ON t.user_id = u.id
            WHERE t.ticket_number = ?
        ");
        $stmt->bind_param('s', $ticket_number);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Get tickets for user
     */
    public function getUserTickets($user_id, $page = 1, $limit = ITEMS_PER_PAGE) {
        $offset = ($page - 1) * $limit;

        $stmt = $this->db->prepare("
            SELECT id, ticket_number, subject, service, priority, status, created_at, updated_at
            FROM tickets
            WHERE user_id = ?
            ORDER BY updated_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->bind_param('iii', $user_id, $limit, $offset);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get all tickets (admin)
     */
    public function getAllTickets($filters = [], $page = 1, $limit = ITEMS_PER_PAGE) {
        $where = "WHERE 1=1";
        $params = [];
        $types = '';

        if (!empty($filters['status'])) {
            $where .= " AND status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }

        if (!empty($filters['service'])) {
            $where .= " AND service = ?";
            $params[] = $filters['service'];
            $types .= 's';
        }

        if (!empty($filters['priority'])) {
            $where .= " AND priority = ?";
            $params[] = $filters['priority'];
            $types .= 's';
        }

        if (!empty($filters['assigned_to'])) {
            $where .= " AND assigned_to = ?";
            $params[] = $filters['assigned_to'];
            $types .= 'i';
        }

        if (!empty($filters['ticket_type'])) {
            $where .= " AND ticket_type = ?";
            $params[] = $filters['ticket_type'];
            $types .= 's';
        }

        if (!empty($filters['search'])) {
            $where .= " AND (ticket_number LIKE ? OR subject LIKE ? OR description LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= 'sss';
        }

        $offset = ($page - 1) * $limit;
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';

        $query = "
            SELECT t.*, u.name, u.email, s.name as staff_name
            FROM tickets t
            JOIN users u ON t.user_id = u.id
            LEFT JOIN users s ON t.assigned_to = s.id
            $where
            ORDER BY t.updated_at DESC
            LIMIT ? OFFSET ?
        ";

        $stmt = $this->db->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Update ticket status
     */
    public function updateStatus($ticket_id, $status, $admin_id = null) {
        try {
            $stmt = $this->db->prepare("
                UPDATE tickets
                SET status = ?, assigned_to = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->bind_param('sii', $status, $admin_id, $ticket_id);

            if (!$stmt->execute()) {
                throw new Exception('Failed to update ticket status');
            }

            return true;
        } catch (Exception $e) {
            error_log('Status update error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update ticket priority
     */
    public function updatePriority($ticket_id, $priority) {
        try {
            $stmt = $this->db->prepare("
                UPDATE tickets
                SET priority = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->bind_param('si', $priority, $ticket_id);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Priority update error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Add comment to ticket
     */
    public function addComment($ticket_id, $user_id, $comment, $is_internal = false) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO ticket_comments (ticket_id, user_id, comment, is_internal, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->bind_param('iisi', $ticket_id, $user_id, $comment, $is_internal);

            if (!$stmt->execute()) {
                throw new Exception('Failed to add comment');
            }

            // Update ticket updated_at
            $stmt = $this->db->prepare("UPDATE tickets SET updated_at = NOW() WHERE id = ?");
            $stmt->bind_param('i', $ticket_id);
            $stmt->execute();

            return $this->db->insert_id;
        } catch (Exception $e) {
            error_log('Comment error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get ticket comments
     */
    public function getComments($ticket_id, $include_internal = false) {
        $where = "WHERE tc.ticket_id = ?";
        if (!$include_internal) {
            $where .= " AND tc.is_internal = 0";
        }

        $stmt = $this->db->prepare("
            SELECT tc.*, u.name, u.role
            FROM ticket_comments tc
            JOIN users u ON tc.user_id = u.id
            $where
            ORDER BY tc.created_at DESC
        ");
        $stmt->bind_param('i', $ticket_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Search tickets
     */
    public function searchTickets($query, $user_id = null, $limit = 10) {
        $search = '%' . $query . '%';

        $where = "WHERE (ticket_number LIKE ? OR subject LIKE ? OR description LIKE ?)";
        $types = 'sss';
        $params = [$search, $search, $search];

        if ($user_id) {
            $where .= " AND user_id = ?";
            $types .= 'i';
            $params[] = $user_id;
        }

        $types .= 'i';
        $params[] = $limit;

        $sql = "
            SELECT id, ticket_number, subject, service, priority, status, created_at
            FROM tickets
            $where
            ORDER BY updated_at DESC
            LIMIT ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Close ticket
     */
    public function closeTicket($ticket_id, $resolution = '') {
        try {
            $stmt = $this->db->prepare("
                UPDATE tickets
                SET status = ?, resolution = ?, closed_at = NOW(), updated_at = NOW()
                WHERE id = ?
            ");
            $status = TICKET_STATUS_CLOSED;
            $stmt->bind_param('ssi', $status, $resolution, $ticket_id);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Close ticket error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get ticket statistics
     */
    public function getStats($user_id = null) {
        $where = "";
        $params = [];
        $types = '';

        if ($user_id) {
            $where = "WHERE user_id = ?";
            $params[] = $user_id;
            $types = 'i';
        }

        $stats = [];

        $statuses = [TICKET_STATUS_OPEN, TICKET_STATUS_IN_PROGRESS, TICKET_STATUS_WAITING_CLIENT, TICKET_STATUS_RESOLVED, TICKET_STATUS_CLOSED];

        foreach ($statuses as $status) {
            $query = "SELECT COUNT(*) as count FROM tickets WHERE status = ?" . ($where ? " AND user_id = ?" : "");
            $stmt = $this->db->prepare($query);
            if ($user_id) {
                $stmt->bind_param('si', $status, $user_id);
            } else {
                $stmt->bind_param('s', $status);
            }
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $stats[$status] = $result['count'];
        }

        return $stats;
    }

    /**
     * Generate ticket number
     */
    private function generateTicketNumber() {
        $date = date('Ymd');
        $count = 1;

        // Get last ticket number for today
        $stmt = $this->db->prepare("
            SELECT MAX(ticket_number) as last_number
            FROM tickets
            WHERE DATE(created_at) = CURDATE()
        ");
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if ($result['last_number']) {
            preg_match('/(\d+)$/', $result['last_number'], $matches);
            $count = intval($matches[1]) + 1;
        }

        return TICKET_NUMBER_PREFIX . '-' . $date . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Attach files to ticket
     */
    private function attachFiles($ticket_id, $attachments) {
        foreach ($attachments as $attachment) {
            $stmt = $this->db->prepare("
                INSERT INTO ticket_attachments (ticket_id, filename, file_path, file_size, uploaded_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->bind_param('issi', $ticket_id, $attachment['filename'], $attachment['path'], $attachment['size']);
            $stmt->execute();
        }
    }
}
