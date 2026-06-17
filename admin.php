<?php
require_once __DIR__ . '/includes/header.php';
require_admin();

$admin_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Admin Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. ADD CATEGORY
    if (isset($_POST['add_category'])) {
        $name = trim($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'expense';
        $icon = trim($_POST['icon'] ?? 'bi-tag');
        $color = trim($_POST['color'] ?? '#007bff');
        
        if (empty($name)) {
            $error = "Category name cannot be empty.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO categories (name, type, icon, color) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $type, $icon, $color]);
                $success = "Category '$name' created successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
    
    // 2. DELETE CATEGORY
    if (isset($_POST['delete_category'])) {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        if ($cat_id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$cat_id]);
                $success = "Category deleted successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
    
    // 3. TOGGLE USER ROLE
    if (isset($_POST['toggle_role'])) {
        $target_user_id = (int)($_POST['target_user_id'] ?? 0);
        $new_role = $_POST['new_role'] ?? 'user';
        
        if ($target_user_id === $admin_id) {
            $error = "Safety Check: You cannot change your own admin role!";
        } elseif ($target_user_id > 0 && ($new_role === 'user' || $new_role === 'admin')) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                $stmt->execute([$new_role, $target_user_id]);
                $success = "User role modified successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
    
    // 4. DELETE USER
    if (isset($_POST['delete_user'])) {
        $target_user_id = (int)($_POST['target_user_id'] ?? 0);
        
        if ($target_user_id === $admin_id) {
            $error = "Safety Check: You cannot delete your own admin account!";
        } elseif ($target_user_id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$target_user_id]);
                $success = "User account and all associated data deleted.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch Global System Statistics
$sys_users_count = 0;
$sys_income_sum = 0.00;
$sys_expense_sum = 0.00;
$sys_goals_count = 0;

try {
    $sys_users_count = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $sys_income_sum = (float)$pdo->query("SELECT SUM(amount) FROM income")->fetchColumn();
    $sys_expense_sum = (float)$pdo->query("SELECT SUM(amount) FROM expenses")->fetchColumn();
    $sys_goals_count = (int)$pdo->query("SELECT COUNT(*) FROM savings_goals")->fetchColumn();
} catch (PDOException $e) {}

// Fetch All Registered Users
$users_list = [];
try {
    $stmt = $pdo->query("
        SELECT u.*, 
        (SELECT COUNT(*) FROM family_members WHERE user_id = u.id) as family_count,
        (SELECT SUM(amount) FROM expenses WHERE user_id = u.id) as total_spent
        FROM users u 
        ORDER BY u.created_at DESC
    ");
    $users_list = $stmt->fetchAll();
} catch (PDOException $e) {}

// Fetch Categories List
$categories_list = [];
try {
    $categories_list = $pdo->query("SELECT * FROM categories ORDER BY type DESC, name ASC")->fetchAll();
} catch (PDOException $e) {}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark">System Admin Panel</h1>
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

<!-- System Stat Widgets -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 custom-card p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Total Users</span>
                    <h3 class="fw-bold text-dark mt-1 mb-0"><?php echo $sys_users_count; ?></h3>
                </div>
                <div class="metric-icon blue-bg">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 custom-card p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Platform Income</span>
                    <h3 class="fw-bold text-dark mt-1 mb-0"><?php echo format_amount($sys_income_sum); ?></h3>
                </div>
                <div class="metric-icon green-bg">
                    <i class="bi bi-cash-coin"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 custom-card p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Platform Expenses</span>
                    <h3 class="fw-bold text-dark mt-1 mb-0"><?php echo format_amount($sys_expense_sum); ?></h3>
                </div>
                <div class="metric-icon red-bg">
                    <i class="bi bi-cart-check-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 custom-card p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Savings Goals Active</span>
                    <h3 class="fw-bold text-dark mt-1 mb-0"><?php echo $sys_goals_count; ?></h3>
                </div>
                <div class="metric-icon teal-bg">
                    <i class="bi bi-piggy-bank-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- User Management List -->
    <div class="col-lg-8">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-person-lines-fill text-primary me-2"></i> Manage Registered Users</h5>
            <div class="table-responsive">
                <table class="table table-hover table-custom border-top mb-0">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Relatives</th>
                            <th>Total Spent</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users_list as $u): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?php echo h($u['username']); ?></td>
                                <td class="small"><?php echo h($u['email']); ?></td>
                                <td>
                                    <span class="badge <?php echo $u['role'] === 'admin' ? 'bg-primary' : 'bg-secondary'; ?>">
                                        <?php echo h($u['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo $u['family_count']; ?></td>
                                <td class="fw-semibold text-danger"><?php echo format_amount($u['total_spent']); ?></td>
                                <td class="text-end">
                                    <?php if ($u['id'] !== $admin_id): ?>
                                        <!-- Role Toggle Form -->
                                        <form method="POST" action="" style="display:inline-block;" class="me-1">
                                            <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                            <input type="hidden" name="new_role" value="<?php echo $u['role'] === 'admin' ? 'user' : 'admin'; ?>">
                                            <button type="submit" name="toggle_role" class="btn btn-xs btn-outline-warning py-1 px-2 small" title="Toggle Admin Access">
                                                <i class="bi bi-shield-shaded"></i> Toggle
                                            </button>
                                        </form>
                                        <!-- Delete Form -->
                                        <form method="POST" action="" style="display:inline-block;" onsubmit="return confirm('Completely remove this user and all data?')">
                                            <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" name="delete_user" class="btn btn-xs btn-outline-danger py-1 px-2 small">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small italic">Logged Admin</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Category Manager -->
    <div class="col-lg-4">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-tags text-primary me-2"></i> Categories</h5>
            
            <!-- Add Category Quick Form -->
            <form method="POST" action="" class="mb-4 p-3 border rounded bg-light">
                <h6 class="fw-bold mb-2 small text-uppercase text-muted">Add New Category</h6>
                <div class="mb-2">
                    <input type="text" name="name" class="form-control form-control-sm bg-white" placeholder="Category Name" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <select name="type" class="form-select form-select-sm bg-white">
                            <option value="expense">Expense</option>
                            <option value="income">Income</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <input type="color" name="color" class="form-control form-control-sm bg-white p-0 h-100" value="#0f83ff" title="Pick color">
                    </div>
                </div>
                <div class="mb-2">
                    <select name="icon" id="category-icon-select" class="form-select form-select-sm bg-white">
                        <option value="bi-tag">Default Tag</option>
                        <option value="bi-cart4">Shopping Cart</option>
                        <option value="bi-egg-fried">Food / Diner</option>
                        <option value="bi-car-front">Car / Transport</option>
                        <option value="bi-book">Book / Education</option>
                        <option value="bi-heart-pulse">Heart / Health</option>
                        <option value="bi-controller">Gamepad / Fun</option>
                        <option value="bi-lightning-charge">Volt / Utilities</option>
                        <option value="bi-cash-stack">Cash / Salary</option>
                        <option value="bi-laptop">Laptop / Tech</option>
                        <option value="bi-shop">Shop / Business</option>
                        <option value="bi-gift">Gift / Present</option>
                    </select>
                </div>
                <button type="submit" name="add_category" class="btn btn-sm btn-success-custom w-100">Create Category</button>
            </form>
            
            <!-- Categories Scroll List -->
            <div style="max-height: 250px; overflow-y: auto;" class="pe-1">
                <div class="list-group list-group-flush small">
                    <?php foreach ($categories_list as $cat): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-1 bg-transparent">
                            <div class="d-flex align-items-center">
                                <span class="me-2 d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; border-radius: 6px; background-color: <?php echo $cat['color']; ?>20; color: <?php echo $cat['color']; ?>;">
                                    <i class="bi <?php echo h($cat['icon']); ?>"></i>
                                </span>
                                <div>
                                    <span class="fw-semibold"><?php echo h($cat['name']); ?></span>
                                    <span class="text-muted" style="font-size: 0.7rem; display:block; text-transform:uppercase;"><?php echo h($cat['type']); ?></span>
                                </div>
                            </div>
                            <!-- Delete action -->
                            <form method="POST" action="" onsubmit="return confirm('Delete category? Logged items will lose this reference.')">
                                <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                <button type="submit" name="delete_category" class="btn btn-link text-danger p-0" title="Delete Category">
                                    <i class="bi bi-x-circle-fill"></i>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
