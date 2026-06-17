<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

// Fetch user notifications if logged in
$notifications = [];
$unread_count = 0;
if (is_logged_in()) {
    try {
        $stmt_notif = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmt_notif->execute([$_SESSION['user_id']]);
        $notifications = $stmt_notif->fetchAll();
        
        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt_count->execute([$_SESSION['user_id']]);
        $unread_count = $stmt_count->fetchColumn();
    } catch (PDOException $e) {
        // Fail silently
    }
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Expense Tracker - Family Savings Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom CSS -->
    <link href="/smart-expense-tracker/css/style.css" rel="stylesheet">
</head>
<body>

<?php if (is_logged_in() && $current_page !== 'index.php'): ?>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigation -->
        <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block sidebar collapse no-print">
            <div class="position-sticky pt-3">
                <div class="px-3 py-4 text-center border-bottom border-secondary mb-3">
                    <div class="d-flex align-items-center justify-content-center mb-2">
                        <i class="bi bi-wallet2 fs-3 text-info me-2"></i>
                        <span class="fs-5 fw-bold text-light">Smart Saver</span>
                    </div>
                    <span class="badge bg-success small"><?php echo h($_SESSION['user_role']); ?> Account</span>
                </div>
                
                <ul class="nav flex-column px-2">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>" href="/smart-expense-tracker/dashboard.php">
                            <i class="bi bi-speedometer2 me-2"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'income.php' ? 'active' : ''; ?>" href="/smart-expense-tracker/income.php">
                            <i class="bi bi-cash-stack me-2"></i>
                            Income Ledger
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'expenses.php' ? 'active' : ''; ?>" href="/smart-expense-tracker/expenses.php">
                            <i class="bi bi-cart4 me-2"></i>
                            Expense Ledger
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'budgets.php' ? 'active' : ''; ?>" href="/smart-expense-tracker/budgets.php">
                            <i class="bi bi-pie-chart me-2"></i>
                            Budget Planning
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'savings.php' ? 'active' : ''; ?>" href="/smart-expense-tracker/savings.php">
                            <i class="bi bi-piggy-bank me-2"></i>
                            Savings Goals
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'reports.php' ? 'active' : ''; ?>" href="/smart-expense-tracker/reports.php">
                            <i class="bi bi-graph-up-arrow me-2"></i>
                            Reports & Analytics
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'family.php' ? 'active' : ''; ?>" href="/smart-expense-tracker/family.php">
                            <i class="bi bi-people me-2"></i>
                            Family Members
                        </a>
                    </li>
                </ul>

                <h6 class="sidebar-heading px-3 mt-4 mb-1 text-muted">
                    <span>Personal</span>
                </h6>
                <ul class="nav flex-column px-2 mb-2">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>" href="/smart-expense-tracker/profile.php">
                            <i class="bi bi-person-gear me-2"></i>
                            My Profile
                        </a>
                    </li>
                    <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page === 'admin.php' ? 'active' : ''; ?>" href="/smart-expense-tracker/admin.php">
                                <i class="bi bi-shield-lock me-2"></i>
                                Admin Panel
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item mt-4">
                        <a class="nav-link text-danger" href="/smart-expense-tracker/logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i>
                            Sign Out
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Main Content Wrapper -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
            <!-- Navbar Header -->
            <header class="navbar main-navbar sticky-top flex-md-nowrap p-3 mb-4 shadow-sm align-items-center no-print">
                <button class="navbar-toggler d-md-none collapsed me-2" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                
                <h4 class="h5 mb-0 fw-semibold text-truncate d-none d-sm-block">
                    Welcome back, <span class="text-primary"><?php echo h($_SESSION['user_username']); ?></span>
                </h4>
                
                <div class="d-flex align-items-center ms-auto">
                    <!-- Notifications Dropdown -->
                    <div class="dropdown me-3">
                        <button class="btn btn-outline-secondary position-relative rounded-circle p-2" type="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-bell-fill"></i>
                            <?php if ($unread_count > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?php echo $unread_count; ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-2" aria-labelledby="notifDropdown" style="width: 290px; border-radius: 12px;">
                            <li class="dropdown-header fw-bold border-bottom pb-2">Notifications</li>
                            <?php if (empty($notifications)): ?>
                                <li><span class="dropdown-item text-muted text-center py-3">No notifications</span></li>
                            <?php else: ?>
                                <?php foreach ($notifications as $notif): ?>
                                    <li class="p-2 border-bottom">
                                        <div class="small fw-semibold text-wrap"><?php echo h($notif['message']); ?></div>
                                        <div class="text-muted small mt-1" style="font-size: 0.75rem;"><?php echo date('M d, H:i', strtotime($notif['created_at'])); ?></div>
                                    </li>
                                <?php endforeach; ?>
                                <li class="text-center pt-2">
                                    <button onclick="clearNotifications()" class="btn btn-sm btn-link text-primary text-decoration-none py-0">Mark all as read</button>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <!-- Theme Toggler -->
                    <button class="theme-toggle-btn me-3" id="theme-toggle" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Toggle Theme">
                        <i class="bi bi-moon-stars-fill"></i>
                    </button>
                    
                    <!-- Quick Profile Dropdown -->
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px;">
                                <?php echo strtoupper(substr($_SESSION['user_username'], 0, 1)); ?>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userMenu" style="border-radius: 12px;">
                            <li><a class="dropdown-item" href="/smart-expense-tracker/profile.php"><i class="bi bi-gear me-2"></i> Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="/smart-expense-tracker/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Log out</a></li>
                        </ul>
                    </div>
                </div>
            </header>
<?php else: ?>
    <!-- Landing / Public Page Navigation -->
    <nav class="navbar navbar-expand-lg main-navbar py-3 no-print">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center fw-bold text-primary" href="/smart-expense-tracker/index.php">
                <i class="bi bi-wallet2 fs-3 text-info me-2"></i>
                Smart Expense Tracker
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="publicNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link me-3 fw-medium" href="/smart-expense-tracker/index.php#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link me-3 fw-medium" href="/smart-expense-tracker/index.php#testimonials">Testimonials</a></li>
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item"><a class="btn btn-primary-custom" href="/smart-expense-tracker/dashboard.php">Go to Dashboard</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link me-3 fw-semibold text-primary" href="/smart-expense-tracker/login.php">Sign In</a></li>
                        <li class="nav-item"><a class="btn btn-primary-custom" href="/smart-expense-tracker/register.php">Get Started Free</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
<?php endif; ?>
