<?php
session_start();

$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'smart_expense_tracker';

$status_message = '';
$status_type = 'info';
$setup_complete = false;

// If request to set up DB is received
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_setup'])) {
    try {
        // Connect to server (without DB)
        $pdo_raw = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        // Create Database
        $pdo_raw->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo_raw->exec("USE `$db_name`");

        // Execute SQL script
        $sql = file_get_contents('setup.sql');
        
        // Split SQL statements by semicolon
        // Simple parser that handles basic scripts
        $queries = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($queries as $query) {
            if (!empty($query)) {
                $pdo_raw->exec($query);
            }
        }

        // Add a default admin account if not exists
        $stmt = $pdo_raw->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $admin_password_hash = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $pdo_raw->prepare("INSERT INTO users (username, email, password_hash, role) VALUES ('admin', 'admin@tracker.com', ?, 'admin')");
            $stmt->execute([$admin_password_hash]);
        }

        // Seed some demo family members for the default admin to make dashboard look rich immediately
        $stmt = $pdo_raw->prepare("SELECT id FROM users WHERE username = 'admin' LIMIT 1");
        $stmt->execute();
        $admin_id = $stmt->fetchColumn();

        $stmt = $pdo_raw->prepare("SELECT COUNT(*) FROM family_members WHERE user_id = ?");
        $stmt->execute([$admin_id]);
        if ($stmt->fetchColumn() == 0) {
            // Seed family members
            $stmt_insert = $pdo_raw->prepare("INSERT INTO family_members (user_id, member_name, relationship, age, contact_details) VALUES (?, ?, ?, ?, ?)");
            $stmt_insert->execute([$admin_id, 'Sarah', 'Spouse', 34, 'sarah@family.com']);
            $stmt_insert->execute([$admin_id, 'Leo', 'Son', 8, 'N/A']);
            $stmt_insert->execute([$admin_id, 'Emily', 'Mother', 62, 'emily@family.com']);
            
            // Seed a few demo transactions to make the dashboard look alive instantly!
            // First get category IDs
            $cat_salary = $pdo_raw->query("SELECT id FROM categories WHERE name='Salary'")->fetchColumn();
            $cat_invest = $pdo_raw->query("SELECT id FROM categories WHERE name='Investments'")->fetchColumn();
            $cat_food = $pdo_raw->query("SELECT id FROM categories WHERE name='Food'")->fetchColumn();
            $cat_utilities = $pdo_raw->query("SELECT id FROM categories WHERE name='Utilities'")->fetchColumn();
            $cat_transport = $pdo_raw->query("SELECT id FROM categories WHERE name='Transport'")->fetchColumn();
            
            // Insert Incomes
            $stmt_inc = $pdo_raw->prepare("INSERT INTO income (user_id, source, amount, date, description) VALUES (?, ?, ?, ?, ?)");
            $stmt_inc->execute([$admin_id, 'Monthly Salary', 5800.00, date('Y-m-d'), 'Primary salary payment']);
            $stmt_inc->execute([$admin_id, 'Stock Dividend', 350.00, date('Y-m-05'), 'Quarterly payout']);
            
            // Get family member IDs
            $fm_sarah = $pdo_raw->query("SELECT id FROM family_members WHERE member_name='Sarah'")->fetchColumn();
            $fm_leo = $pdo_raw->query("SELECT id FROM family_members WHERE member_name='Leo'")->fetchColumn();

            // Insert Expenses
            $stmt_exp = $pdo_raw->prepare("INSERT INTO expenses (user_id, family_member_id, expense_name, amount, category_id, date, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt_exp->execute([$admin_id, null, 'Grocery shopping', 245.50, $cat_food, date('Y-m-d'), 'Whole Foods grocery stock']);
            $stmt_exp->execute([$admin_id, $fm_sarah, 'Electricity Bill', 120.00, $cat_utilities, date('Y-m-02'), 'AC heavy usage summer bill']);
            $stmt_exp->execute([$admin_id, $fm_leo, 'School Textbooks', 85.00, $pdo_raw->query("SELECT id FROM categories WHERE name='Education'")->fetchColumn(), date('Y-m-10'), 'Primary school reading list']);
            $stmt_exp->execute([$admin_id, null, 'Gas Refuel', 45.00, $cat_transport, date('Y-m-d'), 'Car fuel']);
            
            // Insert Savings Goals
            $stmt_save = $pdo_raw->prepare("INSERT INTO savings_goals (user_id, goal_name, target_amount, current_amount, deadline) VALUES (?, ?, ?, ?, ?)");
            $stmt_save->execute([$admin_id, 'Emergency Fund', 10000.00, 3500.00, date('Y-12-31')]);
            $stmt_save->execute([$admin_id, 'Summer Vacation Fund', 4000.00, 1200.00, date('Y-08-15')]);
            
            // Insert Budget
            $stmt_bud = $pdo_raw->prepare("INSERT INTO budgets (user_id, category_id, amount, month_year) VALUES (?, ?, ?, ?)");
            $stmt_bud->execute([$admin_id, $cat_food, 500.00, date('Y-m')]);
            $stmt_bud->execute([$admin_id, $cat_utilities, 300.00, date('Y-m')]);
        }

        $status_message = "Database setup completed successfully! Default admin user created (Username: <strong>admin</strong>, Password: <strong>admin123</strong>).";
        $status_type = "success";
        $setup_complete = true;
    } catch (PDOException $e) {
        $status_message = "Database Setup Failed: " . htmlspecialchars($e->getMessage());
        $status_type = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - Smart Expense Tracker</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #0f83ff;
            --success: #2ecc71;
            --bg-gradient: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            --card-bg: rgba(255, 255, 255, 0.9);
            --text-main: #2d3748;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-gradient);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-main);
        }
        .setup-card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 16px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.08);
            max-width: 520px;
            width: 100%;
            padding: 2.5rem;
        }
        .icon-box {
            width: 70px;
            height: 70px;
            background: rgba(15, 131, 255, 0.1);
            color: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1.5rem;
        }
        .btn-setup {
            background: linear-gradient(135deg, #0f83ff 0%, #00d28a 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.8rem 2rem;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        .btn-setup:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(15, 131, 255, 0.4);
            opacity: 0.95;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="setup-card text-center">
                <div class="icon-box">
                    <i class="bi bi-database-fill-gear"></i>
                </div>
                <h2 class="fw-bold mb-3">Database Setup Wizard</h2>
                <p class="text-muted mb-4">
                    Welcome to <strong>Smart Expense Tracker</strong>! Let's initialize your MySQL database and set up the default tables and metrics.
                </p>

                <?php if ($status_message): ?>
                    <div class="alert alert-<?php echo $status_type; ?> text-start mb-4 shadow-sm" role="alert">
                        <div class="d-flex">
                            <div class="me-2">
                                <?php if ($status_type === 'success'): ?>
                                    <i class="bi bi-check-circle-fill fs-4 text-success"></i>
                                <?php else: ?>
                                    <i class="bi bi-exclamation-triangle-fill fs-4 text-danger"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php echo $status_message; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!$setup_complete): ?>
                    <div class="text-start mb-4">
                        <h5 class="fw-semibold">Default Configuration Checked:</h5>
                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                Database Host <span><code>127.0.0.1</code></span>
                            </li>
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                Database Name <span><code>smart_expense_tracker</code></span>
                            </li>
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                Default User / Password <span><code>root</code> / <em>(none)</em></span>
                            </li>
                        </ul>
                        <div class="alert alert-warning small mt-3 mb-0" role="alert">
                            <i class="bi bi-info-circle-fill"></i> Make sure your local MySQL database server (like MySQL Community Server or Apache/MySQL via XAMPP) is running!
                        </div>
                    </div>
                    
                    <form method="POST">
                        <button type="submit" name="run_setup" class="btn btn-setup w-100 py-3">
                            <i class="bi bi-arrow-right-circle me-2"></i> Initialize Database & Demo Data
                        </button>
                    </form>
                <?php else: ?>
                    <div class="d-grid gap-2">
                        <a href="/smart-expense-tracker/login.php" class="btn btn-success py-3 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Proceed to Login
                        </a>
                        <span class="text-muted small mt-2">Default Credentials: <strong>admin</strong> / <strong>admin123</strong></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
