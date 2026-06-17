<?php
require_once __DIR__ . '/includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Default to current month if not selected
$selected_month = $_GET['month'] ?? date('Y-m');

// Handle Budget Creation / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_budget'])) {
    $category_id = (int)($_POST['category_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $month = $_POST['month'] ?? date('Y-m');
    
    if ($category_id <= 0 || $amount <= 0 || empty($month)) {
        $error = "Please choose a category, specify a valid amount, and select a month.";
    } else {
        try {
            // Check if budget already exists for this category and month.
            // Unique key constraint helps, but let's run ON DUPLICATE KEY UPDATE to make it robust.
            $stmt = $pdo->prepare("
                INSERT INTO budgets (user_id, category_id, amount, month_year) 
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE amount = VALUES(amount)
            ");
            $stmt->execute([$user_id, $category_id, $amount, $month]);
            $success = "Budget allocated successfully.";
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// Handle Budget Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_budget'])) {
    $budget_id = (int)($_POST['budget_id'] ?? 0);
    if ($budget_id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM budgets WHERE id = ? AND user_id = ?");
            $stmt->execute([$budget_id, $user_id]);
            $success = "Budget allocation deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch Expense Categories
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM categories WHERE type='expense' ORDER BY name ASC");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {}

// Fetch Budgets with actual spent for selected month
$budgets = [];
$total_allocated = 0.00;
$total_spent = 0.00;

try {
    $stmt = $pdo->prepare("
        SELECT b.*, c.name as category_name, c.color, c.icon,
        COALESCE((SELECT SUM(amount) FROM expenses WHERE category_id = b.category_id AND user_id = b.user_id AND DATE_FORMAT(date, '%Y-%m') = b.month_year), 0) as spent_amount
        FROM budgets b 
        JOIN categories c ON b.category_id = c.id 
        WHERE b.user_id = ? AND b.month_year = ?
        ORDER BY c.name ASC
    ");
    $stmt->execute([$user_id, $selected_month]);
    $budgets = $stmt->fetchAll();
    
    foreach ($budgets as $b) {
        $total_allocated += (float)$b['amount'];
        $total_spent += (float)$b['spent_amount'];
    }
} catch (PDOException $e) {
    // Fail silently
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark">Budget Planner</h1>
    <div class="d-flex align-items-center gap-2">
        <!-- Month Selector -->
        <form method="GET" class="d-flex align-items-center gap-1 no-print">
            <input type="month" name="month" class="form-control form-control-sm bg-white" value="<?php echo $selected_month; ?>" onchange="this.form.submit()">
        </form>
        <button class="btn btn-success-custom btn-sm" data-bs-toggle="modal" data-bs-target="#addBudgetModal">
            <i class="bi bi-plus-circle me-1"></i> Allocate Budget
        </button>
    </div>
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

<!-- Overall Month Progress Card -->
<div class="card border-0 custom-card p-4 mb-4 bg-white">
    <div class="row align-items-center">
        <div class="col-md-4 mb-3 mb-md-0">
            <span class="text-muted small fw-semibold text-uppercase">Budget Summary for <?php echo date('F Y', strtotime($selected_month . '-01')); ?></span>
            <h4 class="fw-bold mt-1 mb-0">
                <span class="text-primary"><?php echo format_amount($total_spent); ?></span> Spent of <?php echo format_amount($total_allocated); ?>
            </h4>
        </div>
        <div class="col-md-8">
            <?php 
            $overall_util = $total_allocated > 0 ? ($total_spent / $total_allocated) * 100 : 0;
            $overall_util_capped = min($overall_util, 100);
            $bar_class = 'bg-success';
            if ($overall_util >= 100) {
                $bar_class = 'bg-danger';
            } elseif ($overall_util >= 80) {
                $bar_class = 'bg-warning';
            }
            ?>
            <div class="d-flex justify-content-between small mb-1 fw-semibold">
                <span>Overall Budget Utilization</span>
                <span><?php echo number_format($overall_util, 1); ?>%</span>
            </div>
            <div class="progress" style="height: 12px; border-radius: 6px;">
                <div class="progress-bar <?php echo $bar_class; ?>" role="progressbar" style="width: <?php echo $overall_util_capped; ?>%"></div>
            </div>
        </div>
    </div>
</div>

<!-- Category Budget Performance Cards Grid -->
<div class="row g-4 mb-4">
    <?php if (empty($budgets)): ?>
        <div class="col-12">
            <div class="card border-0 custom-card text-center py-5 bg-white">
                <i class="bi bi-sliders fs-1 text-muted opacity-50 mb-3"></i>
                <h5 class="fw-bold text-dark">No Budgets Set</h5>
                <p class="text-muted">You haven't allocated budgets for <?php echo date('F Y', strtotime($selected_month . '-01')); ?> yet.</p>
                <div>
                    <button class="btn btn-sm btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addBudgetModal">Set Budgets Now</button>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($budgets as $b): 
            $util = $b['amount'] > 0 ? ($b['spent_amount'] / $b['amount']) * 100 : 0;
            $util_capped = min($util, 100);
            
            // Badge color & title
            $badge_color = 'bg-success-subtle text-success border-success';
            $status_text = 'Safe';
            if ($util >= 100) {
                $badge_color = 'bg-danger-subtle text-danger border-danger';
                $status_text = 'Overspent';
            } elseif ($util >= 80) {
                $badge_color = 'bg-warning-subtle text-warning border-warning';
                $status_text = 'Warning';
            }
        ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 custom-card p-4 bg-white h-100 position-relative <?php echo $util >= 100 ? 'budget-overspent' : ''; ?>">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center">
                            <div class="metric-icon me-3" style="background-color: <?php echo h($b['color']); ?>20; color: <?php echo h($b['color']); ?>; width: 40px; height: 40px; border-radius: 10px;">
                                <i class="bi <?php echo h($b['icon']); ?> fs-5"></i>
                            </div>
                            <h6 class="fw-bold mb-0 text-dark"><?php echo h($b['category_name']); ?></h6>
                        </div>
                        <span class="badge border <?php echo $badge_color; ?>" style="font-size: 0.75rem;"><?php echo $status_text; ?></span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Spent</span>
                            <span>Limit</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <h5 class="fw-bold mb-0 text-dark"><?php echo format_amount($b['spent_amount']); ?></h5>
                            <span class="text-muted small">/ <?php echo format_amount($b['amount']); ?></span>
                        </div>
                    </div>

                    <!-- Progress bar -->
                    <div class="progress mb-3" style="height: 8px;">
                        <div class="progress-bar budget-progress" role="progressbar" 
                             style="width: <?php echo $util_capped; ?>%" 
                             aria-valuenow="<?php echo $b['spent_amount']; ?>" 
                             aria-valuemax="<?php echo $b['amount']; ?>">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-top pt-2">
                        <span class="small text-muted"><?php echo number_format($util, 1); ?>% Utilized</span>
                        <!-- Actions -->
                        <form method="POST" action="" class="no-print" onsubmit="return confirm('Delete this budget limit?')">
                            <input type="hidden" name="budget_id" value="<?php echo $b['id']; ?>">
                            <button type="submit" name="delete_budget" class="btn btn-link text-danger p-0 small text-decoration-none">
                                <i class="bi bi-trash me-1"></i> Remove
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Add/Allocate Budget Modal -->
<div class="modal fade" id="addBudgetModal" tabindex="-1" aria-labelledby="addBudgetModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="addBudgetModalLabel">Allocate Category Budget</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="budget-category" class="form-label small fw-semibold">Select Category *</label>
                        <select class="form-select bg-light" id="budget-category" name="category_id" required>
                            <option value="" disabled selected>Choose a category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo h($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="budget-amount" class="form-label small fw-semibold">Budget Limit ($) *</label>
                            <input type="number" step="0.01" class="form-control bg-light" id="budget-amount" name="amount" placeholder="0.00" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="budget-month" class="form-label small fw-semibold">Month *</label>
                            <input type="month" class="form-control bg-light" id="budget-month" name="month" value="<?php echo $selected_month; ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_budget" class="btn btn-success-custom btn-sm">Allocate</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
