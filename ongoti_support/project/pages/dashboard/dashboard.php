<?php
/**
 * Ongoti Tech Self-Service Portal
 * Client Dashboard
 */

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/middleware.php';

requireLogin();

$db = getDBConnection();
$user = getUser();

// Get ticket statistics
$stmt = $db->prepare("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
    FROM tickets
    WHERE user_id = ?
");
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get recent tickets
$stmt = $db->prepare("
    SELECT id, ticket_number, subject, service, priority, status, updated_at
    FROM tickets
    WHERE user_id = ?
    ORDER BY updated_at DESC
    LIMIT 5
");
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$recent_tickets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?php echo BASE_URL; ?>">
                <i class="fas fa-headset"></i> Ongoti Tech Support
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>status">Service Status</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>kb">Knowledge Base</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userMenu" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo escape($_SESSION['user_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>profile.php">Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>settings.php">Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Sidebar + Main -->
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="<?php echo BASE_URL; ?>dashboard">
                                <i class="fas fa-home"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>dashboard/create-ticket">
                                <i class="fas fa-plus-circle"></i> Create Ticket
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>dashboard/tickets">
                                <i class="fas fa-list"></i> My Tickets
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>kb">
                                <i class="fas fa-book"></i> Knowledge Base
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 col-lg-10 px-md-4">
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Welcome, <?php echo escape($_SESSION['user_name']); ?></h1>
                    <a href="<?php echo BASE_URL; ?>dashboard/create-ticket" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Ticket
                    </a>
                </div>

                <!-- Statistics -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="text-muted mb-1">Total Tickets</p>
                                        <h3 class="mb-0"><?php echo $stats['total'] ?? 0; ?></h3>
                                    </div>
                                    <i class="fas fa-ticket-alt fs-2 text-primary opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="text-muted mb-1">Open</p>
                                        <h3 class="mb-0 text-primary"><?php echo $stats['open'] ?? 0; ?></h3>
                                    </div>
                                    <i class="fas fa-circle-notch fs-2 text-info opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="text-muted mb-1">In Progress</p>
                                        <h3 class="mb-0 text-info"><?php echo $stats['in_progress'] ?? 0; ?></h3>
                                    </div>
                                    <i class="fas fa-cog fs-2 text-warning opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="text-muted mb-1">Resolved</p>
                                        <h3 class="mb-0 text-success"><?php echo $stats['resolved'] ?? 0; ?></h3>
                                    </div>
                                    <i class="fas fa-check-circle fs-2 text-success opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Tickets -->
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">Recent Tickets</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Ticket #</th>
                                    <th>Subject</th>
                                    <th>Service</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Updated</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_tickets)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">No tickets yet. <a href="<?php echo BASE_URL; ?>dashboard/create-ticket">Create one now</a></td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_tickets as $ticket): ?>
                                        <tr>
                                            <td><strong><?php echo escape($ticket['ticket_number']); ?></strong></td>
                                            <td><?php echo escape(substr($ticket['subject'], 0, 40)); ?></td>
                                            <td><?php echo getServiceName($ticket['service']); ?></td>
                                            <td><?php echo getPriorityBadge($ticket['priority']); ?></td>
                                            <td><?php echo getStatusBadge($ticket['status']); ?></td>
                                            <td><?php echo formatRelativeTime($ticket['updated_at']); ?></td>
                                            <td>
                                                <a href="<?php echo BASE_URL; ?>dashboard/ticket-detail?id=<?php echo $ticket['ticket_number']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
