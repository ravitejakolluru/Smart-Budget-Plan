<?php
require_once __DIR__ . '/includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle CRUD Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. ADD INCOME
    if (isset($_POST['add_income'])) {
        $source = trim($_POST['source'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $date = $_POST['date'] ?? '';
        $description = trim($_POST['description'] ?? '');
        
        if (empty($source) || $amount <= 0 || empty($date)) {
            $error = "Please fill in all required fields and ensure the amount is greater than zero.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO income (user_id, source, amount, date, description) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $source, $amount, $date, $description]);
                
                // Fetch user total income to trigger check for notification (e.g. general info)
                $success = "Income entry added successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
    
    // 2. EDIT INCOME
    if (isset($_POST['edit_income'])) {
        $id = (int)($_POST['id'] ?? 0);
        $source = trim($_POST['source'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $date = $_POST['date'] ?? '';
        $description = trim($_POST['description'] ?? '');
        
        if ($id <= 0 || empty($source) || $amount <= 0 || empty($date)) {
            $error = "Invalid inputs. Please verify your data.";
        } else {
            try {
                // Ensure this entry belongs to current user
                $stmt = $pdo->prepare("UPDATE income SET source = ?, amount = ?, date = ?, description = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$source, $amount, $date, $description, $id, $user_id]);
                $success = "Income entry updated successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
    
    // 3. DELETE INCOME
    if (isset($_POST['delete_income'])) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM income WHERE id = ? AND user_id = ?");
                $stmt->execute([$id, $user_id]);
                $success = "Income entry deleted successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch all income records
$incomes = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM income WHERE user_id = ? ORDER BY date DESC");
    $stmt->execute([$user_id]);
    $incomes = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark">Income Ledger</h1>
    <div>
        <button class="btn btn-success-custom btn-sm" data-bs-toggle="modal" data-bs-target="#addIncomeModal">
            <i class="bi bi-plus-circle me-1"></i> Add Income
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
            <h6 class="fw-bold mb-0">Income Entries</h6>
        </div>
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" class="form-control bg-light border-start-0" id="table-search" placeholder="Type here to search source or description...">
            </div>
        </div>
    </div>
</div>

<!-- Income Table -->
<div class="card border-0 custom-card p-4 bg-white mb-4">
    <div class="table-responsive">
        <table class="table table-hover table-custom border-top mb-0">
            <thead>
                <tr>
                    <th>Source</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                    <th class="text-end no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($incomes)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No income records found. Add an entry to get started.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($incomes as $inc): ?>
                        <tr>
                            <td class="fw-semibold"><?php echo h($inc['source']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($inc['date'])); ?></td>
                            <td class="text-muted"><?php echo h($inc['description'] ? $inc['description'] : 'N/A'); ?></td>
                            <td class="text-end fw-bold text-success">+<?php echo format_amount($inc['amount']); ?></td>
                            <td class="text-end no-print">
                                <button onclick="openEditIncomeModal(<?php echo $inc['id']; ?>, '<?php echo h(addslashes($inc['source'])); ?>', <?php echo $inc['amount']; ?>, '<?php echo $inc['date']; ?>', '<?php echo h(addslashes($inc['description'])); ?>')" class="btn btn-sm btn-outline-primary me-1">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                                <button onclick="confirmDelete(<?php echo $inc['id']; ?>)" class="btn btn-sm btn-outline-danger">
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

<!-- Add Income Modal -->
<div class="modal fade" id="addIncomeModal" tabindex="-1" aria-labelledby="addIncomeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="addIncomeModalLabel">Add Income Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="add-source" class="form-label small fw-semibold">Income Source *</label>
                        <input type="text" class="form-control bg-light" id="add-source" name="source" placeholder="e.g. Salary, Freelance, Dividend" required>
                    </div>
                    <div class="mb-3">
                        <label for="add-amount" class="form-label small fw-semibold">Amount ($) *</label>
                        <input type="number" step="0.01" class="form-control bg-light" id="add-amount" name="amount" placeholder="0.00" required>
                    </div>
                    <div class="mb-3">
                        <label for="add-date" class="form-label small fw-semibold">Date *</label>
                        <input type="date" class="form-control bg-light" id="add-date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="add-description" class="form-label small fw-semibold">Description</label>
                        <textarea class="form-control bg-light" id="add-description" name="description" rows="3" placeholder="Optional comments..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_income" class="btn btn-success-custom btn-sm">Add Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Income Modal -->
<div class="modal fade" id="editIncomeModal" tabindex="-1" aria-labelledby="editIncomeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="editIncomeModalLabel">Edit Income Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="edit-id" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit-source" class="form-label small fw-semibold">Income Source *</label>
                        <input type="text" class="form-control bg-light" id="edit-source" name="source" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit-amount" class="form-label small fw-semibold">Amount ($) *</label>
                        <input type="number" step="0.01" class="form-control bg-light" id="edit-amount" name="amount" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit-date" class="form-label small fw-semibold">Date *</label>
                        <input type="date" class="form-control bg-light" id="edit-date" name="date" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit-description" class="form-label small fw-semibold">Description</label>
                        <textarea class="form-control bg-light" id="edit-description" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_income" class="btn btn-primary-custom btn-sm">Save Changes</button>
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
                <h6 class="modal-title fw-bold">Delete Record?</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="delete-id" name="id">
                <div class="modal-body py-2">
                    Are you sure you want to delete this income entry? This action cannot be undone.
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_income" class="btn btn-danger btn-sm">Confirm Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditIncomeModal(id, source, amount, date, description) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-source').value = source;
    document.getElementById('edit-amount').value = amount;
    document.getElementById('edit-date').value = date;
    document.getElementById('edit-description').value = description;
    
    const editModal = new bootstrap.Modal(document.getElementById('editIncomeModal'));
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
