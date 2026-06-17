<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    header("Location: /smart-expense-tracker/dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username_email = trim($_POST['username_email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username_email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            // Find user by username or email
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$username_email, $username_email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Generate fresh session to prevent session fixation
                session_regenerate_id(true);
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                
                // Add a welcome notification
                add_notification($pdo, $user['id'], "Welcome back to Smart Expense Tracker!", "general");
                
                header("Location: /smart-expense-tracker/dashboard.php");
                exit;
            } else {
                $error = "Invalid username/email or password.";
            }
        } catch (PDOException $e) {
            $error = "System error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Smart Expense Tracker</title>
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
        <h3 class="fw-bold text-dark">Welcome Back</h3>
        <p class="text-muted small">Sign in to manage your family accounts</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger d-flex align-items-center small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <div><?php echo h($error); ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label for="username_email" class="form-label small fw-semibold">Username or Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                <input type="text" class="form-control bg-light border-start-0" id="username_email" name="username_email" placeholder="Enter username or email" required>
            </div>
        </div>
        
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label small fw-semibold mb-0">Password</label>
                <a href="/smart-expense-tracker/forgot-password.php" class="text-decoration-none small text-primary">Forgot Password?</a>
            </div>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                <input type="password" class="form-control bg-light border-start-0" id="password" name="password" placeholder="Enter password" required>
            </div>
        </div>

        <button type="submit" name="login" class="btn btn-primary-custom w-100 py-2.5 mt-2">
            <i class="bi bi-box-arrow-in-right me-2"></i> Sign In
        </button>
    </form>

    <div class="text-center mt-4 border-top pt-3">
        <span class="text-muted small">New to Smart Saver?</span>
        <a href="/smart-expense-tracker/register.php" class="text-decoration-none small fw-semibold text-primary ms-1">Create an account</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
