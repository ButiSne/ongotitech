<?php
/**
 * Ongoti Tech Self-Service Portal
 * Admin Dashboard
 */

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/middleware.php';

requireRole(['admin', 'staff']);

$db = getDBConnection();
$user = getUser();

// Get statistics
$stats = [];

// Total tickets
$stmt = $db->prepare("SELECT COUNT(*) as count FROM tickets");
$stmt->execute();
$stats['total_tickets'] = $stmt->get_result()->fetch_assoc()['count'];

// Tickets by status
$statuses = [TICKET_STATUS_OPEN, TICKET_STATUS_IN_PROGRESS, TICKET_STATUS_WAITING_CLIENT, TICKET_STATUS_RESOLVED, TICKET_STATUS_CLOSED];
foreach ($statuses as $status) {
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM tickets WHERE status = ?");
    $stmt->bind_param('s', $status);
    $stmt->execute();
    $stats[$status] = $stmt->get_result()->fetch_assoc()['count'];
}

// Avg response time (mock)
$stats['avg_response_time'] = '2.5 hours';

// Recent tickets
$stmt = $db->prepare("
    SELECT t.*, u.name, u.email
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    ORDER BY t.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recent_tickets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// High priority tickets
$stmt = $db->prepare("
    SELECT t.*, u.name
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    WHERE t.priority >= 3 AND t.status NOT IN ('resolved', 'closed')
    ORDER BY t.priority DESC, t.created_at ASC
    LIMIT 10
");
$stmt->execute();
$high_priority = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="<?php echo BASE_URL; ?>">
                <i class="fas fa-headset"></i> Ongoti Tech Support
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="adminMenu" data-bs-toggle="dropdown">
                            <i class="fas fa-cog"></i> Admin
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin">Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/tickets">Tickets</a></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/kb">Knowledge Base</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/users">Users</a></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/components">Components</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userMenu" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo escape($_SESSION['user_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-md-12">
                <h1 class="mb-4">Admin Dashboard</h1>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-1">Total Tickets</p>
                                <h3 class="mb-0"><?php echo $stats['total_tickets']; ?></h3>
                            </div>
                            <i class="fas fa-ticket-alt fs-2 text-primary opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-1">Open</p>
                                <h3 class="mb-0 text-primary"><?php echo $stats[TICKET_STATUS_OPEN]; ?></h3>
                            </div>
                            <i class="fas fa-circle-notch fs-2 text-info opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-1">In Progress</p>
                                <h3 class="mb-0 text-warning"><?php echo $stats[TICKET_STATUS_IN_PROGRESS]; ?></h3>
                            </div>
                            <i class="fas fa-cog fs-2 text-warning opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-1">Resolved</p>
                                <h3 class="mb-0 text-success"><?php echo $stats[TICKET_STATUS_RESOLVED]; ?></h3>
                            </div>
                            <i class="fas fa-check-circle fs-2 text-success opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- High Priority Tickets -->
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">High Priority Tickets</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Ticket #</th>
                                    <th>Subject</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($high_priority)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-muted">No high priority tickets</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($high_priority as $ticket): ?>
                                        <tr>
                                            <td><?php echo escape($ticket['ticket_number']); ?></td>
                                            <td><?php echo escape(substr($ticket['subject'], 0, 30)); ?></td>
                                            <td><?php echo getPriorityBadge($ticket['priority']); ?></td>
                                            <td><?php echo getStatusBadge($ticket['status']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Tickets -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">Recent Tickets</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Ticket #</th>
                                    <th>Client</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_tickets as $ticket): ?>
                                    <tr>
                                        <td><?php echo escape($ticket['ticket_number']); ?></td>
                                        <td><?php echo escape($ticket['name']); ?></td>
                                        <td><?php echo getStatusBadge($ticket['status']); ?></td>
                                        <td><?php echo formatRelativeTime($ticket['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="<?php echo BASE_URL; ?>admin/tickets" class="btn btn-primary me-2">Manage Tickets</a>
                        <a href="<?php echo BASE_URL; ?>admin/kb" class="btn btn-info me-2">Knowledge Base</a>
                        <a href="<?php echo BASE_URL; ?>admin/users" class="btn btn-success me-2">Manage Users</a>
                        <a href="<?php echo BASE_URL; ?>admin/components" class="btn btn-warning">Service Components</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
