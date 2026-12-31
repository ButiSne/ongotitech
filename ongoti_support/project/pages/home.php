<?php
/**
 * Ongoti Tech Self-Service Portal
 * Public Homepage
 */

// Check if user is already logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$is_logged_in = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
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
                    <?php if ($is_logged_in): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>dashboard">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>login">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link btn btn-primary btn-sm text-white ms-2" href="<?php echo BASE_URL; ?>register">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section bg-gradient py-5">
        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">24/7 Support Portal</h1>
                    <p class="lead mb-4">Get help anytime, anywhere. Track your tickets, browse our knowledge base, and connect with our support team.</p>
                    <div class="d-flex gap-3">
                        <?php if ($is_logged_in): ?>
                            <a href="<?php echo BASE_URL; ?>dashboard/create-ticket" class="btn btn-primary btn-lg">Create Ticket</a>
                            <a href="<?php echo BASE_URL; ?>dashboard" class="btn btn-outline-primary btn-lg">My Dashboard</a>
                        <?php else: ?>
                            <a href="<?php echo BASE_URL; ?>register" class="btn btn-primary btn-lg">Get Started</a>
                            <a href="<?php echo BASE_URL; ?>login" class="btn btn-outline-primary btn-lg">Sign In</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="<?php echo BASE_URL; ?>assets/images/support-hero.png" alt="Support" class="img-fluid rounded shadow" onerror="this.style.display='none'">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Why Choose Ongoti Tech Support?</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body text-center">
                            <i class="fas fa-clock text-primary fs-1 mb-3"></i>
                            <h5 class="card-title">24/7 Support</h5>
                            <p class="card-text">Get help anytime, day or night. Our support team is always available.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body text-center">
                            <i class="fas fa-search text-success fs-1 mb-3"></i>
                            <h5 class="card-title">Knowledge Base</h5>
                            <p class="card-text">Find answers to common questions instantly with our comprehensive knowledge base.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body text-center">
                            <i class="fas fa-history text-info fs-1 mb-3"></i>
                            <h5 class="card-title">Track Progress</h5>
                            <p class="card-text">Monitor your tickets in real-time and stay updated with every step.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Service Status -->
    <section class="py-5">
        <div class="container">
            <h2 class="mb-4">Service Status</h2>
            <div class="row g-3">
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Web Hosting</h6>
                                <span class="badge bg-success">Operational</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Email Hosting</h6>
                                <span class="badge bg-success">Operational</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">SSL Certificates</h6>
                                <span class="badge bg-success">Operational</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-center mt-4">
                <a href="<?php echo BASE_URL; ?>status" class="btn btn-outline-primary">View Full Status Page</a>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5 bg-primary text-white">
        <div class="container text-center">
            <h2 class="mb-4">Ready to Get Support?</h2>
            <p class="lead mb-4">Join thousands of satisfied customers using our support portal</p>
            <?php if (!$is_logged_in): ?>
                <a href="<?php echo BASE_URL; ?>register" class="btn btn-light btn-lg">Create Account Now</a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>dashboard/create-ticket" class="btn btn-light btn-lg">Submit a Ticket</a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0">
                    <h6 class="mb-3">About</h6>
                    <p>Ongoti Tech Support Portal - Your one-stop solution for all technical support needs.</p>
                </div>
                <div class="col-md-4 mb-4 mb-md-0">
                    <h6 class="mb-3">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo BASE_URL; ?>status" class="text-white-50 text-decoration-none">Service Status</a></li>
                        <li><a href="<?php echo BASE_URL; ?>kb" class="text-white-50 text-decoration-none">Knowledge Base</a></li>
                        <li><a href="<?php echo BASE_URL; ?>compliance/privacy-policy.html" class="text-white-50 text-decoration-none">Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 class="mb-3">Contact</h6>
                    <p class="text-white-50">Email: support@ongotitech.co.za<br>Phone: +27 (0) 10 000 0000</p>
                </div>
            </div>
            <hr class="bg-secondary">
            <div class="text-center text-white-50">
                <p>&copy; 2024 Ongoti Tech. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
</body>
</html>
