<?php
/**
 * Ongoti Tech Self-Service Portal
 * Service Status Page
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDBConnection();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Status - <?php echo APP_NAME; ?></title>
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
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo BASE_URL; ?>status">Service Status</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>kb">Knowledge Base</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <section class="py-5">
        <div class="container">
            <h1 class="mb-4">Service Status</h1>

            <!-- Overall Status -->
            <div class="alert alert-success" role="alert">
                <i class="fas fa-check-circle"></i> All Services Operational
            </div>

            <!-- Service Components -->
            <h3 class="mt-5 mb-4">Service Components</h3>
            <div class="row g-3">
                <?php
                $stmt = $db->prepare("SELECT * FROM service_components ORDER BY name");
                $stmt->execute();
                $components = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

                foreach ($components as $component):
                    $status_color = [
                        'operational' => 'success',
                        'degraded' => 'warning',
                        'maintenance' => 'info',
                        'down' => 'danger'
                    ][$component['status']] ?? 'secondary';

                    $status_icon = [
                        'operational' => 'check-circle',
                        'degraded' => 'exclamation-circle',
                        'maintenance' => 'tools',
                        'down' => 'times-circle'
                    ][$component['status']] ?? 'circle';
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h6 class="card-title mb-1"><?php echo escape($component['name']); ?></h6>
                                    <small class="text-muted"><?php echo escape($component['description']); ?></small>
                                </div>
                                <span class="badge bg-<?php echo $status_color; ?>">
                                    <i class="fas fa-<?php echo $status_icon; ?>"></i>
                                    <?php echo ucfirst($component['status']); ?>
                                </span>
                            </div>
                            <?php if ($component['incident_description']): ?>
                                <div class="alert alert-<?php echo $status_color; ?> alert-sm" role="alert">
                                    <?php echo escape($component['incident_description']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Recent Incidents -->
            <h3 class="mt-5 mb-4">Recent Incidents</h3>
            <?php
            $stmt = $db->prepare("
                SELECT * FROM incidents
                WHERE status != 'resolved'
                ORDER BY start_time DESC
                LIMIT 10
            ");
            $stmt->execute();
            $incidents = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            if (empty($incidents)):
            ?>
                <div class="alert alert-info">
                    No active incidents. All services are running smoothly.
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($incidents as $incident): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo escape($incident['title']); ?></h6>
                                    <p class="card-text small"><?php echo escape($incident['description']); ?></p>
                                    <div class="d-flex justify-content-between">
                                        <span class="badge bg-<?php echo $incident['severity']; ?>">
                                            <?php echo ucfirst($incident['severity']); ?>
                                        </span>
                                        <span class="badge bg-info">
                                            <?php echo ucfirst($incident['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Status Explanation -->
            <h3 class="mt-5 mb-4">Status Definitions</h3>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">
                                <span class="badge bg-success">Operational</span>
                            </h6>
                            <p class="card-text">The service is running normally with no known issues.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">
                                <span class="badge bg-warning">Degraded</span>
                            </h6>
                            <p class="card-text">The service is running but with reduced performance or functionality.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">
                                <span class="badge bg-info">Maintenance</span>
                            </h6>
                            <p class="card-text">The service is temporarily unavailable for scheduled maintenance.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">
                                <span class="badge bg-danger">Down</span>
                            </h6>
                            <p class="card-text">The service is currently unavailable. We are working to resolve this.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center text-white-50">
            <p>&copy; 2024 Ongoti Tech. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
