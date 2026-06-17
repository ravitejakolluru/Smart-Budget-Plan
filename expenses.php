<?php
require_once __DIR__ . '/includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Helper to check budgets and trigger alerts
function check_budget_limit($pdo, $user_id, $category_id, $date, $added_amount = 0.00) {
    try {
        $month_year = date('Y-m', strtotime($date));
        
        // 1. Fetch budget for this category
        $stmt = $pdo->prepare("SELECT amount FROM budgets WHERE user_id = ? AND category_id = ? AND month_year = ?");
        $stmt->execute([$user_id, $category_id, $month_year]);
        $budget_limit = $stmt->fetchColumn();
        
        if ($budget_limit !== false) {
            $budget_limit = (float)$budget_limit;
            
            // 2. Fetch total spent in this category for this month
            $stmt_spent = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE user_id = ? AND category_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?");
            $stmt_spent->execute([$user_id, $category_id, $month_year]);
            $current_spent = (float)$stmt_spent->fetchColumn();
            
            $total_spent = $current_spent + $added_amount;
            
            // Get category name
            $stmt_cat = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
            $stmt_cat->execute([$category_id]);
            $cat_name = $stmt_cat->fetchColumn();
            
            if ($total_spent >= $budget_limit) {
                $msg = "ALERT: You have exceeded the monthly budget of " . format_amount($budget_limit) . " for category '$cat_name'. Total spent: " . format_amount($total_spent);
                // Check if notification already exists to avoid duplication
                $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND message = ? AND is_read = 0");
                $stmt_check->execute([$user_id, $msg]);
                if ($stmt_check->fetchColumn() == 0) {
                    add_notification($pdo, $user_id, $msg, 'budget_alert');
                }
            } elseif ($total_spent >= ($budget_limit * 0.8)) {
                $msg = "WARNING: You have utilized over 80% of your monthly budget for category '$cat_name'. Limit: " . format_amount($budget_limit) . ", Spent: " . format_amount($total_spent);
                $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND message = ? AND is_read = 0");
                $stmt_check->execute([$user_id, $msg]);
                if ($stmt_check->fetchColumn() == 0) {
                    add_notification($pdo, $user_id, $msg, 'budget_alert');
                }
            }
        }
    } catch (PDOException $e) {
        // Fail silently
    }
}

// Handle Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. ADD EXPENSE
    if (isset($_POST['add_expense'])) {
        $expense_name = trim($_POST['expense_name'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $category_id = (int)($_POST['category_id'] ?? 0);
        $date = $_POST['date'] ?? '';
        $notes = trim($_POST['notes'] ?? '');
        $family_member_id = $_POST['family_member_id'] !== '' ? (int)$_POST['family_member_id'] : null;
        
        if (empty($expense_name) || $amount <= 0 || $category_id <= 0 || empty($date)) {
            $error = "Please fill in all required fields and ensure the amount is positive.";
        } else {
            try {
                // Check budget alert before inserting
                check_budget_limit($pdo, $user_id, $category_id, $date, $amount);
                
                $stmt = $pdo->prepare("INSERT INTO expenses (user_id, family_member_id, expense_name, amount, category_id, date, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $family_member_id, $expense_name, $amount, $category_id, $date, $notes]);
                
                $success = "Expense entry added successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
    
    // 2. EDIT EXPENSE
    if (isset($_POST['edit_expense'])) {
        $id = (int)($_POST['id'] ?? 0);
        $expense_name = trim($_POST['expense_name'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $category_id = (int)($_POST['category_id'] ?? 0);
        $date = $_POST['date'] ?? '';
        $notes = trim($_POST['notes'] ?? '');
        $family_member_id = $_POST['family_member_id'] !== '' ? (int)$_POST['family_member_id'] : null;
        
        if ($id <= 0 || empty($expense_name) || $amount <= 0 || $category_id <= 0 || empty($date)) {
            $error = "Invalid inputs. Please verify your data.";
        } else {
            try {
                // Check budget warning (passing amount as addition)
                check_budget_limit($pdo, $user_id, $category_id, $date, $amount);
                
                $stmt = $pdo->prepare("UPDATE expenses SET family_member_id = ?, expense_name = ?, amount = ?, category_id = ?, date = ?, notes = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$family_member_id, $expense_name, $amount, $category_id, $date, $notes, $id, $user_id]);
                
                $success = "Expense entry updated successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
    
    // 3. DELETE EXPENSE
    if (isset($_POST['delete_expense'])) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
                $stmt->execute([$id, $user_id]);
                $success = "Expense entry deleted successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch Expense Categories
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM categories WHERE type='expense' ORDER BY name ASC");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {}

// Fetch Family Members
$members = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM family_members WHERE user_id = ? ORDER BY member_name ASC");
    $stmt->execute([$user_id]);
    $members = $stmt->fetchAll();
} catch (PDOException $e) {}

// Fetch Expense Ledger Records
$expenses = [];
try {
    $stmt = $pdo->prepare("
        SELECT e.*, c.name as category_name, c.color, c.icon, fm.member_name 
        FROM expenses e 
        JOIN categories c ON e.category_id = c.id 
        LEFT JOIN family_members fm ON e.family_member_id = fm.id 
        WHERE e.user_id = ? 
        ORDER BY e.date DESC
    ");
    $stmt->execute([$user_id]);
    $expenses = $stmt->fetchAll();
} catch (PDOException $e) {}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark">Expense Ledger</h1>
    <div>
        <button class="btn btn-primary-custom btn-sm" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
            <i class="bi bi-plus-circle me-1"></i> Add Expense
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

<!-- Search Filter Input -->
<div class="card border-0 custom-card p-3 mb-4 bg-white">
    <div class="row align-items-center">
        <div class="col-md-6 mb-2 mb-md-0">
            <h6 class="fw-bold mb-0">Expense Ledger Records</h6>
        </div>
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" class="form-control bg-light border-start-0" id="table-search" placeholder="Type here to search expense, category, member, or notes...">
            </div>
        </div>
    </div>
</div>

<!-- Ledger Table -->
<div class="card border-0 custom-card p-4 bg-white mb-4">
    <div class="table-responsive">
        <table class="table table-hover table-custom border-top mb-0">
            <thead>
                <tr>
                    <th>Expense Name</th>
                    <th>Family Member</th>
                    <th>Category</th>
                    <th>Date</th>
                    <th>Notes</th>
                    <th class="text-end">Amount</th>
                    <th class="text-end no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($expenses)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No expenses found. Record an expense to see details.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($expenses as $exp): ?>
                        <tr>
                            <td class="fw-semibold"><?php echo h($exp['expense_name']); ?></td>
                            <td>
                                <?php if ($exp['member_name']): ?>
                                    <span class="badge bg-light text-dark border"><i class="bi bi-person me-1"></i> <?php echo h($exp['member_name']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">None (Primary)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="d-flex align-items-center">
                                    <i class="bi <?php echo h($exp['icon']); ?> me-2" style="color: <?php echo h($exp['color']); ?>;"></i>
                                    <?php echo h($exp['category_name']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($exp['date'])); ?></td>
                            <td class="text-muted small"><?php echo h($exp['notes'] ? $exp['notes'] : 'N/A'); ?></td>
                            <td class="text-end fw-bold text-danger">-<?php echo format_amount($exp['amount']); ?></td>
                            <td class="text-end no-print">
                                <button onclick="openEditExpenseModal(<?php echo $exp['id']; ?>, '<?php echo h(addslashes($exp['expense_name'])); ?>', <?php echo $exp['amount']; ?>, <?php echo $exp['category_id']; ?>, '<?php echo $exp['date']; ?>', '<?php echo h(addslashes($exp['notes'])); ?>', '<?php echo $exp['family_member_id']; ?>')" class="btn btn-sm btn-outline-primary me-1">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                                <button onclick="confirmDelete(<?php echo $exp['id']; ?>)" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Expense Modal -->
<div class="modal fade" id="addExpenseModal" tabindex="-1" aria-labelledby="addExpenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="addExpenseModalLabel">Add Expense Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="add-name" class="form-label small fw-semibold">Expense Name *</label>
                        <input type="text" class="form-control bg-light" id="add-name" name="expense_name" placeholder="e.g. Weekly Groceries, Electricity Bill" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="add-amount" class="form-label small fw-semibold">Amount ($) *</label>
                            <input type="number" step="0.01" class="form-control bg-light" id="add-amount" name="amount" placeholder="0.00" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="add-date" class="form-label small fw-semibold">Date *</label>
                            <input type="date" class="form-control bg-light" id="add-date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="add-category" class="form-label small fw-semibold">Category *</label>
                            <select class="form-select bg-light" id="add-category" name="category_id" required>
                                <option value="" disabled selected>Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo h($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="add-member" class="form-label small fw-semibold">Assign Family Member</label>
                            <select class="form-select bg-light" id="add-member" name="family_member_id">
                                <option value="">None (Primary Account)</option>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?php echo $m['id']; ?>"><?php echo h($m['member_name']); ?> (<?php echo h($m['relationship']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="add-notes" class="form-label small fw-semibold">Notes</label>
                        <textarea class="form-control bg-light" id="add-notes" name="notes" rows="2" placeholder="Describe the expense details..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_expense" class="btn btn-primary-custom btn-sm">Add Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Expense Modal -->
<div class="modal fade" id="editExpenseModal" tabindex="-1" aria-labelledby="editExpenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="editExpenseModalLabel">Edit Expense Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="edit-id" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit-name" class="form-label small fw-semibold">Expense Name *</label>
                        <input type="text" class="form-control bg-light" id="edit-name" name="expense_name" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="edit-amount" class="form-label small fw-semibold">Amount ($) *</label>
                            <input type="number" step="0.01" class="form-control bg-light" id="edit-amount" name="amount" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="edit-date" class="form-label small fw-semibold">Date *</label>
                            <input type="date" class="form-control bg-light" id="edit-date" name="date" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="edit-category" class="form-label small fw-semibold">Category *</label>
                            <select class="form-select bg-light" id="edit-category" name="category_id" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo h($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="edit-member" class="form-label small fw-semibold">Assign Family Member</label>
                            <select class="form-select bg-light" id="edit-member" name="family_member_id">
                                <option value="">None (Primary Account)</option>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?php echo $m['id']; ?>"><?php echo h($m['member_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit-notes" class="form-label small fw-semibold">Notes</label>
                        <textarea class="form-control bg-light" id="edit-notes" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_expense" class="btn btn-primary-custom btn-sm">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Delete Expense?</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="delete-id" name="id">
                <div class="modal-body py-2">
                    Are you sure you want to delete this expense record?
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_expense" class="btn btn-danger btn-sm">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditExpenseModal(id, name, amount, category_id, date, notes, family_member_id) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-name').value = name;
    document.getElementById('edit-amount').value = amount;
    document.getElementById('edit-category').value = category_id;
    document.getElementById('edit-date').value = date;
    document.getElementById('edit-notes').value = notes;
    document.getElementById('edit-member').value = family_member_id === 'null' ? '' : family_member_id;
    
    const editModal = new bootstrap.Modal(document.getElementById('editExpenseModal'));
    editModal.show();
}

function confirmDelete(id) {
    document.getElementById('delete-id').value = id;
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
    deleteModal.show();
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
