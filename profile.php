<?php
require_once __DIR__ . '/includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// 1. DATA BACKUP LOGIC (JSON Dowload)
if (isset($_GET['action']) && $_GET['action'] === 'backup') {
    try {
        $backup = [
            'backup_date' => date('Y-m-d H:i:s'),
            'user_id' => $user_id,
            'family_members' => [],
            'income' => [],
            'expenses' => [],
            'budgets' => [],
            'savings_goals' => []
        ];
        
        // Fetch family members
        $stmt = $pdo->prepare("SELECT * FROM family_members WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $backup['family_members'] = $stmt->fetchAll();
        
        // Fetch Income records
        $stmt = $pdo->prepare("SELECT * FROM income WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $backup['income'] = $stmt->fetchAll();
        
        // Fetch Expenses records
        $stmt = $pdo->prepare("SELECT * FROM expenses WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $backup['expenses'] = $stmt->fetchAll();
        
        // Fetch Budgets
        $stmt = $pdo->prepare("SELECT * FROM budgets WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $backup['budgets'] = $stmt->fetchAll();
        
        // Fetch Savings Goals
        $stmt = $pdo->prepare("SELECT * FROM savings_goals WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $backup['savings_goals'] = $stmt->fetchAll();
        
        // Output file as download
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="SmartSaver_Backup_' . date('Ymd_His') . '.json"');
        echo json_encode($backup, JSON_PRETTY_PRINT);
        exit;
    } catch (PDOException $e) {
        $error = "Backup failed: " . $e->getMessage();
    }
}

// 2. DATA RESTORE LOGIC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_backup'])) {
    if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
        $file_content = file_get_contents($_FILES['backup_file']['tmp_name']);
        $data = json_decode($file_content, true);
        
        if ($data === null) {
            $error = "Failed to parse backup file. Please make sure it is a valid JSON file.";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Clear existing records for safety
                $pdo->prepare("DELETE FROM expenses WHERE user_id = ?")->execute([$user_id]);
                $pdo->prepare("DELETE FROM income WHERE user_id = ?")->execute([$user_id]);
                $pdo->prepare("DELETE FROM budgets WHERE user_id = ?")->execute([$user_id]);
                $pdo->prepare("DELETE FROM savings_goals WHERE user_id = ?")->execute([$user_id]);
                $pdo->prepare("DELETE FROM family_members WHERE user_id = ?")->execute([$user_id]);
                
                // Map old family member IDs to new family member IDs because they are auto-incremented
                $fm_mapping = [];
                if (isset($data['family_members']) && is_array($data['family_members'])) {
                    $stmt = $pdo->prepare("INSERT INTO family_members (user_id, member_name, relationship, age, contact_details) VALUES (?, ?, ?, ?, ?)");
                    foreach ($data['family_members'] as $fm) {
                        $stmt->execute([$user_id, $fm['member_name'], $fm['relationship'], $fm['age'], $fm['contact_details']]);
                        $fm_mapping[$fm['id']] = $pdo->lastInsertId();
                    }
                }
                
                // Restore Income
                if (isset($data['income']) && is_array($data['income'])) {
                    $stmt = $pdo->prepare("INSERT INTO income (user_id, source, amount, date, description) VALUES (?, ?, ?, ?, ?)");
                    foreach ($data['income'] as $inc) {
                        $stmt->execute([$user_id, $inc['source'], $inc['amount'], $inc['date'], $inc['description']]);
                    }
                }
                
                // Restore Budgets
                if (isset($data['budgets']) && is_array($data['budgets'])) {
                    $stmt = $pdo->prepare("INSERT INTO budgets (user_id, category_id, amount, month_year) VALUES (?, ?, ?, ?)");
                    foreach ($data['budgets'] as $b) {
                        // Check if category_id exists, since categories are seeded on setup
                        $stmt_cat = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE id = ?");
                        $stmt_cat->execute([$b['category_id']]);
                        if ($stmt_cat->fetchColumn() > 0) {
                            $stmt->execute([$user_id, $b['category_id'], $b['amount'], $b['month_year']]);
                        }
                    }
                }
                
                // Restore Savings Goals
                if (isset($data['savings_goals']) && is_array($data['savings_goals'])) {
                    $stmt = $pdo->prepare("INSERT INTO savings_goals (user_id, goal_name, target_amount, current_amount, deadline, status) VALUES (?, ?, ?, ?, ?, ?)");
                    foreach ($data['savings_goals'] as $sg) {
                        $stmt->execute([$user_id, $sg['goal_name'], $sg['target_amount'], $sg['current_amount'], $sg['deadline'], $sg['status']]);
                    }
                }
                
                // Restore Expenses
                if (isset($data['expenses']) && is_array($data['expenses'])) {
                    $stmt = $pdo->prepare("INSERT INTO expenses (user_id, family_member_id, expense_name, amount, category_id, date, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    foreach ($data['expenses'] as $exp) {
                        $new_fm_id = null;
                        if ($exp['family_member_id'] && isset($fm_mapping[$exp['family_member_id']])) {
                            $new_fm_id = $fm_mapping[$exp['family_member_id']];
                        }
                        
                        // Check category
                        $stmt_cat = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE id = ?");
                        $stmt_cat->execute([$exp['category_id']]);
                        if ($stmt_cat->fetchColumn() > 0) {
                            $stmt->execute([$user_id, $new_fm_id, $exp['expense_name'], $exp['amount'], $exp['category_id'], $exp['date'], $exp['notes']]);
                        }
                    }
                }
                
                $pdo->commit();
                $success = "Database restored successfully! All tables loaded.";
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = "Restore failed: " . $e->getMessage();
            }
        }
    } else {
        $error = "Please upload a valid backup file.";
    }
}

// 3. PROFILE DETAILS LOGIC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            // Check if email already in use
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Email address is already in use.";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
                $stmt->execute([$email, $user_id]);
                $success = "Profile details updated.";
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// 4. PASSWORD ALTERATION LOGIC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old_pass = $_POST['old_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';
    
    if (empty($old_pass) || empty($new_pass) || empty($confirm_pass)) {
        $error = "Please fill in all password fields.";
    } elseif ($new_pass !== $confirm_pass) {
        $error = "New passwords do not match.";
    } elseif (strlen($new_pass) < 6) {
        $error = "New password must be at least 6 characters long.";
    } else {
        try {
            // Check old password
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$user_id]);
            $current_hash = $stmt->fetchColumn();
            
            if (password_verify($old_pass, $current_hash)) {
                $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_hash, $user_id]);
                $success = "Password changed successfully!";
            } else {
                $error = "Current password is incorrect.";
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch current user details
$user = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} catch (PDOException $e) {}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark">Profile Management</h1>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo h($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> <?php echo h($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <!-- Account Settings -->
    <div class="col-md-6 col-lg-7">
        <div class="card border-0 custom-card p-4 bg-white mb-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-person-gear text-primary me-2"></i> Account Settings</h5>
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" class="form-control bg-light" value="<?php echo h($user['username']); ?>" readonly disabled>
                    <div class="form-text text-muted" style="font-size: 0.75rem;">Username cannot be modified.</div>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Email Address *</label>
                    <input type="email" class="form-control bg-light" id="email" name="email" value="<?php echo h($user['email']); ?>" required>
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary-custom btn-sm">Update Profile</button>
            </form>
        </div>

        <div class="card border-0 custom-card p-4 bg-white">
            <h5 class="fw-bold mb-3"><i class="bi bi-key text-primary me-2"></i> Change Password</h5>
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="old_password" class="form-label small fw-semibold">Current Password *</label>
                    <input type="password" class="form-control bg-light" id="old_password" name="old_password" required>
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label small fw-semibold">New Password *</label>
                    <input type="password" class="form-control bg-light" id="new_password" name="new_password" required>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label small fw-semibold">Confirm New Password *</label>
                    <input type="password" class="form-control bg-light" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-outline-primary btn-sm">Change Password</button>
            </form>
        </div>
    </div>

    <!-- Data Backup Controls -->
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 custom-card p-4 bg-white mb-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-database-down text-info me-2"></i> Data Backup</h5>
            <p class="text-muted small">
                Export all your family transactions, category budgets, family members list, and savings progress directly to a local JSON backup file.
            </p>
            <div class="d-grid">
                <a href="?action=backup" class="btn btn-success-custom">
                    <i class="bi bi-download me-1"></i> Export Data Backup
                </a>
            </div>
        </div>

        <div class="card border-0 custom-card p-4 bg-white">
            <h5 class="fw-bold mb-3"><i class="bi bi-database-up text-info me-2"></i> Data Restore</h5>
            <p class="text-muted small">
                Upload a previously generated <code>.json</code> backup file to restore your database. 
            </p>
            <div class="alert alert-warning small py-2 border-warning" role="alert" style="font-size: 0.75rem;">
                <i class="bi bi-exclamation-triangle-fill text-warning"></i> <strong>Warning:</strong> Restoring data will overwrite your current ledger and configurations for this account!
            </div>
            
            <form method="POST" enctype="multipart/form-data" action="">
                <div class="mb-3">
                    <label for="backup_file" class="form-label small fw-semibold">Select Backup JSON File</label>
                    <input class="form-control form-control-sm bg-light" type="file" id="backup_file" name="backup_file" accept=".json" required>
                </div>
                <button type="submit" name="restore_backup" class="btn btn-sm btn-outline-danger w-100" onclick="return confirm('Are you sure you want to overwrite your existing family ledger?')">
                    <i class="bi bi-arrow-clockwise me-1"></i> Restore from File
                </button>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
