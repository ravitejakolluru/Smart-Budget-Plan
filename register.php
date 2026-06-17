<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header("Location: /smart-expense-tracker/dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        try {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Username or Email already registered.";
            } else {
                // Insert User
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
                $stmt->execute([$username, $email, $password_hash]);
                
                // Get newly inserted user id
                $new_id = $pdo->lastInsertId();
                
                // Add first notification
                add_notification($pdo, $new_id, "Welcome to Smart Expense Tracker! Start by adding your income and expenses.", "general");
                
                $success = "Registration successful! You can now log in.";
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Smart Expense Tracker</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/smart-expense-tracker/css/style.css" rel="stylesheet">
    <style>
        .strength-bar {
            height: 5px;
            transition: all 0.3s ease;
            border-radius: 4px;
        }
    </style>
</head>
<body class="auth-wrapper">

<div class="card border-0 custom-card auth-card shadow-lg p-4 bg-white">
    <div class="text-center mb-4">
        <a href="/smart-expense-tracker/index.php" class="d-flex align-items-center justify-content-center text-decoration-none fw-bold fs-4 text-primary mb-3">
            <i class="bi bi-wallet2 text-info me-2"></i> Smart Saver
        </a>
        <h3 class="fw-bold text-dark">Create Account</h3>
        <p class="text-muted small">Start optimizing family savings today</p>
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
            <div><?php echo $success; ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label for="username" class="form-label small fw-semibold">Username</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                <input type="text" class="form-control bg-light border-start-0" id="username" name="username" placeholder="Choose username" value="<?php echo isset($_POST['username']) ? h($_POST['username']) : ''; ?>" required>
            </div>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" class="form-control bg-light border-start-0" id="email" name="email" placeholder="name@example.com" value="<?php echo isset($_POST['email']) ? h($_POST['email']) : ''; ?>" required>
            </div>
        </div>
        
        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                <input type="password" class="form-control bg-light border-start-0" id="password" name="password" placeholder="Create password" required>
            </div>
            <!-- Live Strength Indicator -->
            <div class="progress mt-2" style="height: 5px;">
                <div id="strength-indicator" class="progress-bar strength-bar bg-danger" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <div id="strength-text" class="small text-muted mt-1" style="font-size: 0.75rem;">Password must be at least 6 characters.</div>
        </div>

        <div class="mb-3">
            <label for="confirm_password" class="form-label small fw-semibold">Confirm Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock-fill text-muted"></i></span>
                <input type="password" class="form-control bg-light border-start-0" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
            </div>
        </div>

        <button type="submit" name="register" class="btn btn-primary-custom w-100 py-2.5 mt-2">
            <i class="bi bi-person-plus me-2"></i> Register Account
        </button>
    </form>

    <div class="text-center mt-4 border-top pt-3">
        <span class="text-muted small">Already have an account?</span>
        <a href="/smart-expense-tracker/login.php" class="text-decoration-none small fw-semibold text-primary ms-1">Sign In</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('password');
    const strengthIndicator = document.getElementById('strength-indicator');
    const strengthText = document.getElementById('strength-text');

    passwordInput.addEventListener('input', function() {
        const val = passwordInput.value;
        let score = 0;
        
        if (val.length >= 6) score += 20;
        if (val.length >= 10) score += 20;
        if (/[A-Z]/.test(val)) score += 20;
        if (/[0-9]/.test(val)) score += 20;
        if (/[^A-Za-z0-9]/.test(val)) score += 20;

        strengthIndicator.style.width = score + '%';
        
        if (score === 0) {
            strengthIndicator.className = 'progress-bar strength-bar bg-danger';
            strengthText.textContent = 'Password must be at least 6 characters.';
        } else if (score <= 40) {
            strengthIndicator.className = 'progress-bar strength-bar bg-danger';
            strengthText.textContent = 'Weak password';
        } else if (score <= 80) {
            strengthIndicator.className = 'progress-bar strength-bar bg-warning';
            strengthText.textContent = 'Moderate password';
        } else {
            strengthIndicator.className = 'progress-bar strength-bar bg-success';
            strengthText.textContent = 'Strong password';
        }
    });
});
</script>
</body>
</html>
