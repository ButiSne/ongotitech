<?php
/**
 * Ongoti Tech Self-Service Portal
 * User Registration
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/email.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'dashboard');
    exit;
}

$db = getDBConnection();
$error = '';
$success = '';
$csrf_token = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $validator = new Validator();

        $name = $validator->validateRequired($_POST['name'] ?? '', 'name');
        $email = $validator->validateEmail($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        $phone = $validator->validatePhone($_POST['phone'] ?? '');

        if (!$name) {
            $error = 'Please enter your full name';
        } elseif (!$email) {
            $error = 'Please enter a valid email address';
        } elseif (!$validator->validatePassword($password)) {
            $error = $validator->getError('password')[0] ?? 'Invalid password';
        } elseif ($password !== $password_confirm) {
            $error = 'Passwords do not match';
        } elseif (emailExists($email)) {
            $error = 'Email already registered';
        } else {
            // Create user
            $hashed_password = hashPassword($password);
            $stmt = $db->prepare("
                INSERT INTO users (name, email, password, phone, role, is_active)
                VALUES (?, ?, ?, ?, ?, 1)
            ");

            $role = ROLE_CLIENT;
            $stmt->bind_param('sssss', $name, $email, $hashed_password, $phone, $role);

            if ($stmt->execute()) {
                // Send welcome email
                $emailer = new EmailHandler();
                $emailer->sendWelcome($email, $name);

                $success = 'Registration successful! You can now <a href="' . BASE_URL . 'login">login</a> to your account.';
            } else {
                $error = 'Registration failed. Please try again.';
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
    <title>Register - <?php echo APP_NAME; ?></title>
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

    <!-- Registration Form -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="card shadow-lg border-0">
                        <div class="card-body p-5">
                            <h3 class="card-title text-center mb-4">Create Account</h3>

                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <?php echo escape($error); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <?php echo $success; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">

                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>

                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>

                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone">
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label">Password *</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <small class="form-text text-muted">
                                        At least 8 chars, 1 uppercase, 1 lowercase, 1 number, 1 special char
                                    </small>
                                </div>

                                <div class="mb-3">
                                    <label for="password_confirm" class="form-label">Confirm Password *</label>
                                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                                </div>

                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="terms" required>
                                    <label class="form-check-label" for="terms">
                                        I agree to the <a href="<?php echo BASE_URL; ?>compliance/standard-terms-and-conditions.html">Terms and Conditions</a>
                                    </label>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 mb-3">Create Account</button>
                            </form>

                            <hr>

                            <p class="text-center">Already have an account? <a href="<?php echo BASE_URL; ?>login">Login here</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
