<?php
/**
 * Ongoti Tech Self-Service Portal
 * 404 Not Found
 */

require_once __DIR__ . '/../config/constants.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Not Found - <?php echo APP_NAME; ?></title>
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
        </div>
    </nav>

    <!-- 404 Content -->
    <section class="py-5">
        <div class="container">
            <div class="text-center">
                <h1 class="display-1 fw-bold">404</h1>
                <h2 class="mb-4">Page Not Found</h2>
                <p class="lead mb-4">Sorry, the page you're looking for doesn't exist or has been moved.</p>

                <a href="<?php echo BASE_URL; ?>" class="btn btn-primary btn-lg">Go Home</a>
                <a href="<?php echo BASE_URL; ?>status" class="btn btn-outline-primary btn-lg">Service Status</a>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
