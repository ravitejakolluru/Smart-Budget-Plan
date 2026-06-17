<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header("Location: /smart-expense-tracker/dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_request'])) {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            // Check if email exists in db
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user_id = $stmt->fetchColumn();
            
            // For security, always show the success message so hackers can't harvest active emails.
            // But if user exists, write a mock notification or set up mock data
            if ($user_id) {
                // Here we would normally email a recovery link. Since it's a local demo system, we can write a recovery notification
                add_notification($pdo, $user_id, "A password reset link was requested for your account.", "general");
            }
            
            $success = "If the email exists in our system, you will receive password reset instructions shortly.";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Smart Expense Tracker</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/smart-expense-tracker/css/style.css" rel="stylesheet">
</head>
<body class="auth-wrapper">

<div class="card border-0 custom-card auth-card shadow-lg p-4 bg-white">
    <div class="text-center mb-4">
        <a href="/smart-expense-tracker/index.php" class="d-flex align-items-center justify-content-center text-decoration-none fw-bold fs-4 text-primary mb-3">
            <i class="bi bi-wallet2 text-info me-2"></i> Smart Saver
        </a>
        <h3 class="fw-bold text-dark">Reset Password</h3>
        <p class="text-muted small">We'll send you recovery details</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger d-flex align-items-center small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <div><?php echo h($error); ?></div>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success d-flex align-items-center small" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <div><?php echo h($success); ?></div>
        </div>
    <?php endif; ?>

    <?php if (!$success): ?>
        <form method="POST" action="">
            <div class="mb-4">
                <label for="email" class="form-label small fw-semibold">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                    <input type="email" class="form-control bg-light border-start-0" id="email" name="email" placeholder="name@example.com" required>
                </div>
                <div class="form-text small text-muted mt-2" style="font-size: 0.75rem;">
                    We will send a recovery token to this address if it's connected to an account.
                </div>
            </div>

            <button type="submit" name="reset_request" class="btn btn-primary-custom w-100 py-2.5">
                <i class="bi bi-envelope-check me-2"></i> Send Reset Link
            </button>
        </form>
    <?php endif; ?>

    <div class="text-center mt-4 border-top pt-3">
        <a href="/smart-expense-tracker/login.php" class="text-decoration-none small fw-semibold text-primary"><i class="bi bi-arrow-left me-1"></i> Back to Sign In</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
