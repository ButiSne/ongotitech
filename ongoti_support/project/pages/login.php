<?php
/**
 * Ongoti Tech Self-Service Portal
 * Client Login
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validators.php';

// If already logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'dashboard');
    exit;
}

$db = getDBConnection();
$error = '';
$csrf_token = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $validator = new Validator();
        $email = $validator->validateEmail($email);

        if (!$email) {
            $error = 'Please enter a valid email address';
        } else {
            // Check brute force
            $brute_force = new BruteForceProtection($db);
            if ($brute_force->isBlocked()) {
                $remaining = $brute_force->getBlockedTime();
                $error = 'Too many login attempts. Please try again in ' . ceil($remaining / 60) . ' minutes.';
            } else {
                // Get user
                $stmt = $db->prepare("SELECT id, name, email, password, role, is_active FROM users WHERE email = ?");
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();

                if (!$user || !verifyPassword($password, $user['password'])) {
                    $brute_force->recordFailure();
                    $error = 'Invalid email or password';
                } elseif (!$user['is_active']) {
                    $error = 'Your account has been deactivated';
                } else {
                    // Successful login
                    $brute_force->recordSuccess();

                    // Update last login
                    $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $stmt->bind_param('i', $user['id']);
                    $stmt->execute();

                    // Set session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['last_activity'] = time();

                    // Redirect
                    $redirect = $_SESSION['redirect_to'] ?? (BASE_URL . 'dashboard');
                    unset($_SESSION['redirect_to']);
                    header('Location: ' . $redirect);
                    exit;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?php echo BASE_URL; ?>">
                <i class="fas fa-headset"></i> Ongoti Tech Support
            </a>
        </div>
    </nav>

    <!-- Login Form -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="card shadow-lg border-0">
                        <div class="card-body p-5">
                            <h3 class="card-title text-center mb-4">Login to Your Account</h3>

                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <?php echo escape($error); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($_GET['session_expired'])): ?>
                                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                                    Your session has expired. Please login again.
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">

                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" required autofocus>
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>

                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 mb-3">Login</button>
                            </form>

                            <hr>

                            <p class="text-center mb-3">Don't have an account? <a href="<?php echo BASE_URL; ?>register">Create one</a></p>
                            <p class="text-center"><a href="<?php echo BASE_URL; ?>forgot-password">Forgot password?</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
