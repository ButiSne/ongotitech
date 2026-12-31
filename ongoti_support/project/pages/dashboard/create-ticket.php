<?php
/**
 * Ongoti Tech Self-Service Portal
 * Create Ticket
 */

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/middleware.php';
require_once __DIR__ . '/../../includes/validators.php';
require_once __DIR__ . '/../../includes/ticket-handler.php';
require_once __DIR__ . '/../../includes/email.php';
require_once __DIR__ . '/../../config/security.php';

requireLogin();

$db = getDBConnection();
$user = getUser();
$error = '';
$success = '';
$csrf_token = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $validator = new Validator();

        $subject = $validator->validateRequired($_POST['subject'] ?? '', 'subject');
        $description = $validator->validateRequired($_POST['description'] ?? '', 'description');
        $service = $validator->validateRequired($_POST['service'] ?? '', 'service');
        $priority = $_POST['priority'] ?? '2';

        if (!$subject || !$description || !$service) {
            $error = 'Please fill in all required fields';
        } else {
            // Handle file upload
            $attachments = [];
            if (!empty($_FILES['attachment']['tmp_name'])) {
                $upload = uploadFile($_FILES['attachment']);
                if ($upload['success']) {
                    $attachments[] = $upload;
                }
            }

            // Create ticket
            $ticket_handler = new TicketHandler($db);
            $ticket_id = $ticket_handler->createTicket(
                $user['id'],
                $subject,
                $description,
                $service,
                $priority,
                $attachments
            );

            if ($ticket_id) {
                // Get ticket
                $ticket = $ticket_handler->getTicket($ticket_id);

                // Send confirmation email
                $email = new EmailHandler();
                $email->sendTicketConfirmation(
                    $_SESSION['user_email'],
                    $_SESSION['user_name'],
                    $ticket['ticket_number'],
                    $subject
                );

                // Log activity
                $middleware = new Middleware($db);
                $middleware->logActivity('ticket_created', 'User created a new ticket', 'ticket', $ticket_id);

                $success = 'Ticket created successfully! Ticket #: ' . $ticket['ticket_number'];

                // Redirect after 2 seconds
                header('refresh:2;url=' . BASE_URL . 'dashboard/tickets');
            } else {
                $error = 'Failed to create ticket. Please try again.';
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
    <title>Create Ticket - <?php echo APP_NAME; ?></title>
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

    <!-- Main Content -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h1 class="mb-4">Create a New Support Ticket</h1>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo escape($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo escape($success); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4">
                            <form method="POST" enctype="multipart/form-data" id="ticketForm">
                                <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">

                                <div class="mb-3">
                                    <label for="service" class="form-label">Service Category *</label>
                                    <select class="form-select" id="service" name="service" required>
                                        <option value="">-- Select a service --</option>
                                        <?php foreach (SERVICES as $key => $name): ?>
                                            <option value="<?php echo $key; ?>"><?php echo escape($name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="subject" class="form-label">Subject *</label>
                                    <input type="text" class="form-control" id="subject" name="subject" required maxlength="255">
                                    <small class="form-text text-muted">Brief description of your issue</small>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Description *</label>
                                    <textarea class="form-control" id="description" name="description" rows="6" required></textarea>
                                    <small class="form-text text-muted">Please provide detailed information about your issue</small>
                                </div>

                                <div class="mb-3">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-select" id="priority" name="priority">
                                        <option value="1">Low</option>
                                        <option value="2" selected>Medium</option>
                                        <option value="3">High</option>
                                        <option value="4">Urgent</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="attachment" class="form-label">Attachment (optional)</label>
                                    <input type="file" class="form-control" id="attachment" name="attachment">
                                    <small class="form-text text-muted">Max 10MB. Allowed: PDF, DOC, XLS, JPG, PNG, etc.</small>
                                </div>

                                <div class="d-grid gap-2 d-sm-flex justify-content-sm-end">
                                    <a href="<?php echo BASE_URL; ?>dashboard" class="btn btn-outline-secondary">Cancel</a>
                                    <button type="submit" class="btn btn-primary">Create Ticket</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
