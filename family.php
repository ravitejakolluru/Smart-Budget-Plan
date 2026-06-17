<?php
require_once __DIR__ . '/includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. ADD FAMILY MEMBER
    if (isset($_POST['add_member'])) {
        $name = trim($_POST['member_name'] ?? '');
        $relationship = trim($_POST['relationship'] ?? '');
        $age = $_POST['age'] !== '' ? (int)$_POST['age'] : null;
        $contact = trim($_POST['contact_details'] ?? '');
        
        if (empty($name) || empty($relationship)) {
            $error = "Name and Relationship are required.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO family_members (user_id, member_name, relationship, age, contact_details) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $name, $relationship, $age, $contact]);
                $success = "Family member '$name' added successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
    
    // 2. DELETE FAMILY MEMBER
    if (isset($_POST['delete_member'])) {
        $member_id = (int)($_POST['member_id'] ?? 0);
        if ($member_id > 0) {
            try {
                // Check and delete relative
                $stmt = $pdo->prepare("DELETE FROM family_members WHERE id = ? AND user_id = ?");
                $stmt->execute([$member_id, $user_id]);
                $success = "Family member removed successfully. Associated expenses were unassigned.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch family members & calculate their total expenditures
$members = [];
$family_labels = [];
$family_data = [];

try {
    // Shared expenditure (unassigned expenses)
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE user_id = ? AND family_member_id IS NULL");
    $stmt->execute([$user_id]);
    $unassigned_total = (float)$stmt->fetchColumn();
    if ($unassigned_total > 0) {
        $family_labels[] = 'Shared / Primary';
        $family_data[] = $unassigned_total;
    }
    
    // Fetch members list
    $stmt = $pdo->prepare("
        SELECT fm.*, 
        COALESCE((SELECT SUM(amount) FROM expenses WHERE family_member_id = fm.id), 0) as total_spent
        FROM family_members fm 
        WHERE fm.user_id = ? 
        ORDER BY fm.member_name ASC
    ");
    $stmt->execute([$user_id]);
    $members = $stmt->fetchAll();
    
    foreach ($members as $m) {
        if ((float)$m['total_spent'] > 0) {
            $family_labels[] = $m['member_name'];
            $family_data[] = (float)$m['total_spent'];
        }
    }
} catch (PDOException $e) {
    // Fail silently
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark">Family Members</h1>
    <div>
        <button class="btn btn-primary-custom btn-sm" data-bs-toggle="modal" data-bs-target="#addMemberModal">
            <i class="bi bi-person-plus me-1"></i> Add Member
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

<div class="row g-4 mb-4">
    <!-- Family Spending Distribution Chart -->
    <div class="col-lg-5">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart text-primary me-2"></i> Family Spending Share</h5>
            <div style="height: 250px; position: relative;" class="d-flex align-items-center justify-content-center">
                <?php if (empty($family_labels)): ?>
                    <div class="text-center text-muted small py-5">
                        <i class="bi bi-people-fill fs-1 d-block mb-2 opacity-50"></i>
                        No assigned expense entries logged.
                    </div>
                <?php else: ?>
                    <canvas id="familySpendingChart"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick stats overview -->
    <div class="col-lg-7">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-people text-primary me-2"></i> Registered Members</h5>
            
            <?php if (empty($members)): ?>
                <div class="text-center text-muted py-5 small">
                    <i class="bi bi-person-exclamation fs-1 d-block mb-2 opacity-50"></i>
                    No family members added. Add members to assign their respective daily expenses.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-custom border-top mb-0">
                        <thead>
                            <tr>
                                <th>Relative Name</th>
                                <th>Relationship</th>
                                <th>Age</th>
                                <th>Contact Details</th>
                                <th class="text-end">Total Spent</th>
                                <th class="text-end no-print">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($members as $m): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?php echo h($m['member_name']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo h($m['relationship']); ?></span></td>
                                    <td><?php echo $m['age'] ? $m['age'] : '<span class="text-muted small">N/A</span>'; ?></td>
                                    <td class="text-muted small"><?php echo h($m['contact_details'] ? $m['contact_details'] : 'N/A'); ?></td>
                                    <td class="text-end fw-semibold text-danger"><?php echo format_amount($m['total_spent']); ?></td>
                                    <td class="text-end no-print">
                                        <form method="POST" action="" onsubmit="return confirm('Remove relative from system? Associated expenses will remain as unassigned.')" style="display:inline-block;">
                                            <input type="hidden" name="member_id" value="<?php echo $m['id']; ?>">
                                            <button type="submit" name="delete_member" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1" aria-labelledby="addMemberModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="addMemberModalLabel">Add Family Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="member-name" class="form-label small fw-semibold">Relative Name *</label>
                        <input type="text" class="form-control bg-light" id="member-name" name="member_name" placeholder="e.g. Sarah, Emily, Leo" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="relationship" class="form-label small fw-semibold">Relationship *</label>
                            <select class="form-select bg-light" id="relationship" name="relationship" required>
                                <option value="" disabled selected>Choose relation</option>
                                <option value="Spouse">Spouse</option>
                                <option value="Son">Son</option>
                                <option value="Daughter">Daughter</option>
                                <option value="Mother">Mother</option>
                                <option value="Father">Father</option>
                                <option value="Sibling">Sibling</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="age" class="form-label small fw-semibold">Age</label>
                            <input type="number" class="form-control bg-light" id="age" name="age" min="1" max="120" placeholder="e.g. 34">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="contact" class="form-label small fw-semibold">Contact Details</label>
                        <input type="text" class="form-control bg-light" id="contact" name="contact_details" placeholder="e.g. email or phone number">
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_member" class="btn btn-primary-custom btn-sm">Add Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Load Charting engine scripts -->
<script src="/smart-expense-tracker/js/charts.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($family_labels)): ?>
    initFamilySpendingChart(
        'familySpendingChart',
        <?php echo json_encode($family_labels); ?>,
        <?php echo json_encode($family_data); ?>
    );
    <?php endif; ?>
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
