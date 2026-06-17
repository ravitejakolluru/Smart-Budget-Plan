<?php
require_once __DIR__ . '/includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. ADD SAVINGS GOAL
    if (isset($_POST['add_goal'])) {
        $goal_name = trim($_POST['goal_name'] ?? '');
        $target_amount = (float)($_POST['target_amount'] ?? 0);
        $deadline = $_POST['deadline'] ?? '';
        
        if (empty($goal_name) || $target_amount <= 0 || empty($deadline)) {
            $error = "Please fill in all fields and ensure the target is positive.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO savings_goals (user_id, goal_name, target_amount, current_amount, deadline) VALUES (?, ?, ?, 0.00, ?)");
                $stmt->execute([$user_id, $goal_name, $target_amount, $deadline]);
                $success = "Savings goal '$goal_name' created successfully!";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
    
    // 2. LOG CONTRIBUTION (Deposit / Withdraw)
    if (isset($_POST['update_progress'])) {
        $goal_id = (int)($_POST['goal_id'] ?? 0);
        $amount_change = (float)($_POST['amount_change'] ?? 0);
        $type = $_POST['type'] ?? 'deposit'; // deposit or withdraw
        
        if ($goal_id <= 0 || $amount_change <= 0) {
            $error = "Please specify a valid contribution amount.";
        } else {
            try {
                // Fetch current details of the goal
                $stmt = $pdo->prepare("SELECT * FROM savings_goals WHERE id = ? AND user_id = ?");
                $stmt->execute([$goal_id, $user_id]);
                $goal = $stmt->fetch();
                
                if ($goal) {
                    $current = (float)$goal['current_amount'];
                    $target = (float)$goal['target_amount'];
                    
                    if ($type === 'deposit') {
                        $new_amount = $current + $amount_change;
                    } else {
                        $new_amount = max(0.00, $current - $amount_change);
                    }
                    
                    $status = ($new_amount >= $target) ? 'completed' : 'active';
                    
                    $stmt_update = $pdo->prepare("UPDATE savings_goals SET current_amount = ?, status = ? WHERE id = ? AND user_id = ?");
                    $stmt_update->execute([$new_amount, $status, $goal_id, $user_id]);
                    
                    // Trigger savings achievement notification
                    if ($new_amount >= $target && $goal['status'] === 'active') {
                        $msg = "🎉 CONGRATULATIONS! You have successfully achieved your savings goal: '" . h($goal['goal_name']) . "' of " . format_amount($target) . "!";
                        add_notification($pdo, $user_id, $msg, 'savings_goal');
                    }
                    
                    $success = "Contributions updated successfully.";
                } else {
                    $error = "Goal not found.";
                }
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
    
    // 3. DELETE GOAL
    if (isset($_POST['delete_goal'])) {
        $goal_id = (int)($_POST['goal_id'] ?? 0);
        if ($goal_id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM savings_goals WHERE id = ? AND user_id = ?");
                $stmt->execute([$goal_id, $user_id]);
                $success = "Savings goal deleted successfully.";
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch savings goals
$goals = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM savings_goals WHERE user_id = ? ORDER BY deadline ASC");
    $stmt->execute([$user_id]);
    $goals = $stmt->fetchAll();
} catch (PDOException $e) {}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark">Savings Goal Manager</h1>
    <div>
        <button class="btn btn-primary-custom btn-sm" data-bs-toggle="modal" data-bs-target="#addGoalModal">
            <i class="bi bi-plus-circle me-1"></i> Create Goal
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

<!-- Savings Goals Cards -->
<div class="row g-4 mb-4">
    <?php if (empty($goals)): ?>
        <div class="col-12">
            <div class="card border-0 custom-card text-center py-5 bg-white">
                <i class="bi bi-piggy-bank fs-1 text-muted opacity-50 mb-3"></i>
                <h5 class="fw-bold text-dark">No Savings Goals</h5>
                <p class="text-muted">Create savings targets like vacation funds, emergency reserves, or house purchase goals.</p>
                <div>
                    <button class="btn btn-sm btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addGoalModal">Setup Goal Now</button>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($goals as $goal): 
            $percent = $goal['target_amount'] > 0 ? ($goal['current_amount'] / $goal['target_amount']) * 100 : 0;
            $percent_capped = min($percent, 100);
            
            // Days remaining calculation
            $today = new DateTime();
            $target_date = new DateTime($goal['deadline']);
            $interval = $today->diff($target_date);
            $days_left = $interval->invert ? 0 : $interval->days;
            
            $is_complete = $goal['status'] === 'completed' || $percent >= 100;
        ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 custom-card p-4 bg-white h-100 position-relative">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0 text-dark"><?php echo h($goal['goal_name']); ?></h6>
                        <?php if ($is_complete): ?>
                            <span class="badge bg-success-subtle text-success border border-success">Completed 🎉</span>
                        <?php else: ?>
                            <span class="badge bg-info-subtle text-info border border-info">Active</span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-baseline mb-1">
                            <h4 class="fw-bold mb-0 text-dark"><?php echo format_amount($goal['current_amount']); ?></h4>
                            <span class="text-muted small">Target: <?php echo format_amount($goal['target_amount']); ?></span>
                        </div>
                        
                        <!-- Progress bar -->
                        <div class="progress" style="height: 10px; border-radius: 5px;">
                            <div class="progress-bar <?php echo $is_complete ? 'bg-success' : 'bg-info'; ?>" 
                                 role="progressbar" 
                                 style="width: <?php echo $percent_capped; ?>%">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between small text-muted mb-3">
                        <span><?php echo number_format($percent, 0); ?>% Completed</span>
                        <span>
                            <?php if ($is_complete): ?>
                                Done!
                            <?php else: ?>
                                <i class="bi bi-clock me-1"></i> <?php echo $days_left; ?> days left
                            <?php endif; ?>
                        </span>
                    </div>

                    <!-- Deposit/Withdraw Controls -->
                    <div class="d-flex gap-2 border-top pt-3 no-print">
                        <button onclick="openContributionModal(<?php echo $goal['id']; ?>, 'deposit')" class="btn btn-sm btn-outline-success flex-grow-1">
                            <i class="bi bi-plus-circle me-1"></i> Deposit
                        </button>
                        <button onclick="openContributionModal(<?php echo $goal['id']; ?>, 'withdraw')" class="btn btn-sm btn-outline-secondary flex-grow-1">
                            <i class="bi bi-dash-circle me-1"></i> Withdraw
                        </button>
                        <form method="POST" action="" onsubmit="return confirm('Delete this savings goal?')">
                            <input type="hidden" name="goal_id" value="<?php echo $goal['id']; ?>">
                            <button type="submit" name="delete_goal" class="btn btn-sm btn-outline-danger" title="Delete Goal">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Create Goal Modal -->
<div class="modal fade" id="addGoalModal" tabindex="-1" aria-labelledby="addGoalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="addGoalModalLabel">Create Savings Goal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="goal-name" class="form-label small fw-semibold">Goal Name *</label>
                        <input type="text" class="form-control bg-light" id="goal-name" name="goal_name" placeholder="e.g. Vacation Fund, House Purchase Fund" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="goal-target" class="form-label small fw-semibold">Target Amount ($) *</label>
                            <input type="number" step="0.01" class="form-control bg-light" id="goal-target" name="target_amount" placeholder="0.00" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="goal-deadline" class="form-label small fw-semibold">Deadline *</label>
                            <input type="date" class="form-control bg-light" id="goal-deadline" name="deadline" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_goal" class="btn btn-primary-custom btn-sm">Create Goal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Contribution Modal -->
<div class="modal fade" id="contributionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="contributionTitle">Deposit Funds</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="contrib-goal-id" name="goal_id">
                <input type="hidden" id="contrib-type" name="type">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="contrib-amount" class="form-label small fw-semibold">Enter Amount ($) *</label>
                        <input type="number" step="0.01" class="form-control bg-light" id="contrib-amount" name="amount_change" placeholder="0.00" required>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_progress" id="contrib-submit-btn" class="btn btn-success-custom btn-sm">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openContributionModal(goalId, type) {
    document.getElementById('contrib-goal-id').value = goalId;
    document.getElementById('contrib-type').value = type;
    
    const title = document.getElementById('contributionTitle');
    const submitBtn = document.getElementById('contrib-submit-btn');
    
    if (type === 'deposit') {
        title.textContent = 'Deposit Funds';
        submitBtn.className = 'btn btn-success-custom btn-sm';
        submitBtn.textContent = 'Confirm Deposit';
    } else {
        title.textContent = 'Withdraw Funds';
        submitBtn.className = 'btn btn-secondary btn-sm';
        submitBtn.textContent = 'Confirm Withdrawal';
    }
    
    const contribModal = new bootstrap.Modal(document.getElementById('contributionModal'));
    contribModal.show();
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
