<?php
require_once __DIR__ . '/includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];
$curr_month = date('Y-m');

// 1. Fetch Total Income
try {
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM income WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_income = (float)$stmt->fetchColumn();
} catch (PDOException $e) {
    $total_income = 0.00;
}

// 2. Fetch Total Expenses
try {
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_expenses = (float)$stmt->fetchColumn();
} catch (PDOException $e) {
    $total_expenses = 0.00;
}

// 3. Compute Savings
$total_savings = $total_income - $total_expenses;
$savings_rate = $total_income > 0 ? ($total_savings / $total_income) * 100 : 0;

// 4. Fetch Category Expenses for Pie Chart
$cat_labels = [];
$cat_data = [];
$cat_colors = [];
try {
    $stmt = $pdo->prepare("SELECT c.name, SUM(e.amount) as total, c.color FROM expenses e JOIN categories c ON e.category_id = c.id WHERE e.user_id = ? GROUP BY e.category_id");
    $stmt->execute([$user_id]);
    $cat_expenses = $stmt->fetchAll();
    foreach ($cat_expenses as $row) {
        $cat_labels[] = $row['name'];
        $cat_data[] = (float)$row['total'];
        $cat_colors[] = $row['color'];
    }
} catch (PDOException $e) {
    // Fail silently
}

// 5. Fetch Family Roster Spending
$family_labels = [];
$family_data = [];
try {
    // Shared spending (unassigned to a member)
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE user_id = ? AND family_member_id IS NULL");
    $stmt->execute([$user_id]);
    $unassigned = (float)$stmt->fetchColumn();
    if ($unassigned > 0) {
        $family_labels[] = 'Shared/Primary';
        $family_data[] = $unassigned;
    }
    
    // Member specific spending
    $stmt = $pdo->prepare("SELECT fm.member_name, SUM(e.amount) as total FROM expenses e JOIN family_members fm ON e.family_member_id = fm.id WHERE e.user_id = ? GROUP BY e.family_member_id");
    $stmt->execute([$user_id]);
    $family_members = $stmt->fetchAll();
    foreach ($family_members as $fm) {
        $family_labels[] = $fm['member_name'];
        $family_data[] = (float)$fm['total'];
    }
} catch (PDOException $e) {
    // Fail silently
}

// 6. Fetch 6 Months History for Bar Chart
$history_months = [];
$history_income = [];
$history_expenses = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-$i months"));
    $history_months[] = date('M Y', strtotime("-$i months"));
    
    // Fetch income for this month
    $stmt_inc = $pdo->prepare("SELECT SUM(amount) FROM income WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?");
    $stmt_inc->execute([$user_id, $m]);
    $history_income[] = (float)$stmt_inc->fetchColumn();
    
    // Fetch expenses for this month
    $stmt_exp = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?");
    $stmt_exp->execute([$user_id, $m]);
    $history_expenses[] = (float)$stmt_exp->fetchColumn();
}

// 7. Recent Transactions (merged logs)
$recent_transactions = [];
try {
    $stmt = $pdo->prepare("
        (SELECT 'income' as type, source as name, amount, date, 'Income' as category, '#2ecc71' as color, 'bi-cash-stack' as icon, NULL as fm_name FROM income WHERE user_id = :uid)
        UNION ALL
        (SELECT 'expense' as type, expense_name as name, amount, date, c.name as category, c.color, c.icon, fm.member_name as fm_name FROM expenses e JOIN categories c ON e.category_id = c.id LEFT JOIN family_members fm ON e.family_member_id = fm.id WHERE e.user_id = :uid)
        ORDER BY date DESC, type DESC LIMIT 5
    ");
    $stmt->execute(['uid' => $user_id]);
    $recent_transactions = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}

// 8. Fetch Savings Goals Progress
$savings_goals = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM savings_goals WHERE user_id = ? ORDER BY deadline ASC LIMIT 3");
    $stmt->execute([$user_id]);
    $savings_goals = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}

// 9. Fetch Budget Utilization (Category-wise)
$budgets = [];
try {
    $stmt = $pdo->prepare("
        SELECT b.amount as budget_amount, c.name as category_name, c.color,
        COALESCE((SELECT SUM(amount) FROM expenses WHERE category_id = b.category_id AND user_id = b.user_id AND DATE_FORMAT(date, '%Y-%m') = b.month_year), 0) as spent_amount
        FROM budgets b 
        JOIN categories c ON b.category_id = c.id 
        WHERE b.user_id = ? AND b.month_year = ?
    ");
    $stmt->execute([$user_id, $curr_month]);
    $budgets = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark">Financial Dashboard</h1>
    <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
        <a href="/smart-expense-tracker/expenses.php" class="btn btn-sm btn-danger d-flex align-items-center"><i class="bi bi-dash-circle me-1"></i> Add Expense</a>
        <a href="/smart-expense-tracker/income.php" class="btn btn-sm btn-success d-flex align-items-center"><i class="bi bi-plus-circle me-1"></i> Add Income</a>
    </div>
</div>

<!-- Key Stat Cards -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 custom-card metric-card income-metric p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Total Income</span>
                    <h3 class="fw-bold text-dark mt-1 mb-0"><?php echo format_amount($total_income); ?></h3>
                </div>
                <div class="metric-icon green-bg">
                    <i class="bi bi-arrow-up-right-circle-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 custom-card metric-card expense-metric p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Total Expenses</span>
                    <h3 class="fw-bold text-dark mt-1 mb-0"><?php echo format_amount($total_expenses); ?></h3>
                </div>
                <div class="metric-icon red-bg">
                    <i class="bi bi-arrow-down-left-circle-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 custom-card metric-card savings-metric p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Total Savings</span>
                    <h3 class="fw-bold text-dark mt-1 mb-0"><?php echo format_amount($total_savings); ?></h3>
                </div>
                <div class="metric-icon teal-bg">
                    <i class="bi bi-piggy-bank-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 custom-card metric-card p-3 bg-white">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Savings Rate</span>
                    <h3 class="fw-bold text-dark mt-1 mb-0"><?php echo number_format($savings_rate, 1); ?>%</h3>
                </div>
                <div class="metric-icon blue-bg">
                    <i class="bi bi-percent"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-4 mb-4">
    <!-- Monthly Spending Bar Chart -->
    <div class="col-lg-8">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-bar-chart-line text-primary me-2"></i> Monthly Cash Flow</h5>
            <div style="height: 300px; position: relative;">
                <canvas id="monthlySpendingChart"></canvas>
            </div>
        </div>
    </div>
    <!-- Category Doughnut Chart -->
    <div class="col-lg-4">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart text-primary me-2"></i> Expense Categories</h5>
            <div style="height: 250px; position: relative;" class="d-flex align-items-center justify-content-center">
                <?php if (empty($cat_labels)): ?>
                    <div class="text-center text-muted small py-5">
                        <i class="bi bi-pie-chart-fill fs-1 d-block mb-2 opacity-50"></i>
                        No expenses logged yet.
                    </div>
                <?php else: ?>
                    <canvas id="categoryChart"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Budget Utilization Progress -->
    <div class="col-md-6 col-lg-4">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-sliders text-success me-2"></i> Budgets (<?php echo date('M Y'); ?>)</h5>
            <?php if (empty($budgets)): ?>
                <div class="text-center text-muted py-5 small">
                    <i class="bi bi-patch-exclamation-fill fs-2 d-block mb-2 opacity-50"></i>
                    No budgets configured for this month.<br>
                    <a href="/smart-expense-tracker/budgets.php" class="btn btn-sm btn-link text-decoration-none p-0">Setup Budgets</a>
                </div>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($budgets as $budget): 
                        $util = $budget['budget_amount'] > 0 ? ($budget['spent_amount'] / $budget['budget_amount']) * 100 : 0;
                        $util_capped = min($util, 100);
                        $is_over = $util > 100;
                    ?>
                        <div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold"><?php echo h($budget['category_name']); ?></span>
                                <span class="text-muted">
                                    <strong><?php echo format_amount($budget['spent_amount']); ?></strong> / <?php echo format_amount($budget['budget_amount']); ?>
                                </span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar budget-progress" role="progressbar" 
                                     style="width: <?php echo $util_capped; ?>%" 
                                     aria-valuenow="<?php echo $budget['spent_amount']; ?>" 
                                     aria-valuemax="<?php echo $budget['budget_amount']; ?>">
                                </div>
                            </div>
                            <?php if ($is_over): ?>
                                <span class="text-danger small mt-1 d-block" style="font-size: 0.75rem;"><i class="bi bi-exclamation-circle-fill"></i> Limit Exceeded!</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Savings Goals Status -->
    <div class="col-md-6 col-lg-4">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-piggy-bank text-info me-2"></i> Savings Goals</h5>
            <?php if (empty($savings_goals)): ?>
                <div class="text-center text-muted py-5 small">
                    <i class="bi bi-piggy-bank-fill fs-2 d-block mb-2 opacity-50"></i>
                    No savings goals defined.<br>
                    <a href="/smart-expense-tracker/savings.php" class="btn btn-sm btn-link text-decoration-none p-0">Create Goal</a>
                </div>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($savings_goals as $goal): 
                        $percent = $goal['target_amount'] > 0 ? ($goal['current_amount'] / $goal['target_amount']) * 100 : 0;
                        $percent_capped = min($percent, 100);
                    ?>
                        <div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold"><?php echo h($goal['goal_name']); ?></span>
                                <span class="text-muted"><strong><?php echo number_format($percent, 0); ?>%</strong></span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-info" role="progressbar" style="width: <?php echo $percent_capped; ?>%"></div>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mt-1" style="font-size: 0.75rem;">
                                <span><?php echo format_amount($goal['current_amount']); ?> saved</span>
                                <span>Target: <?php echo format_amount($goal['target_amount']); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Family Members summary -->
    <div class="col-lg-4">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-people text-danger me-2"></i> Family Spending</h5>
            <?php if (empty($family_labels)): ?>
                <div class="text-center text-muted py-5 small">
                    <i class="bi bi-people-fill fs-2 d-block mb-2 opacity-50"></i>
                    No family spending tracked.<br>
                    <a href="/smart-expense-tracker/family.php" class="btn btn-sm btn-link text-decoration-none p-0">Setup Family Roster</a>
                </div>
            <?php else: ?>
                <div style="height: 180px; position: relative;">
                    <canvas id="familySpendingChart"></canvas>
                </div>
                <div class="mt-3 small text-muted text-center">Breakdown of total spending across family members.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Transactions -->
<div class="card border-0 custom-card p-4 bg-white mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i> Recent Activity</h5>
        <div class="d-flex gap-2">
            <a href="/smart-expense-tracker/income.php" class="btn btn-sm btn-outline-secondary">All Income</a>
            <a href="/smart-expense-tracker/expenses.php" class="btn btn-sm btn-outline-secondary">All Expenses</a>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table table-hover table-custom border-top mb-0">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Name / Source</th>
                    <th>Family Member</th>
                    <th>Category</th>
                    <th>Date</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_transactions)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No recent activity recorded.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recent_transactions as $tx): ?>
                        <tr>
                            <td>
                                <?php if ($tx['type'] === 'income'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success"><i class="bi bi-arrow-up-right me-1"></i> Income</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger"><i class="bi bi-arrow-down-left me-1"></i> Expense</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold"><?php echo h($tx['name']); ?></td>
                            <td>
                                <?php if ($tx['fm_name']): ?>
                                    <span class="badge bg-light text-dark"><i class="bi bi-person me-1"></i> <?php echo h($tx['fm_name']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">None</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="d-flex align-items-center">
                                    <i class="bi <?php echo h($tx['icon']); ?> me-2" style="color: <?php echo h($tx['color']); ?>;"></i>
                                    <?php echo h($tx['category']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($tx['date'])); ?></td>
                            <td class="text-end fw-bold <?php echo $tx['type'] === 'income' ? 'text-success' : 'text-danger'; ?>">
                                <?php echo $tx['type'] === 'income' ? '+' : '-'; ?><?php echo format_amount($tx['amount']); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Load Charts JS scripts -->
<script src="/smart-expense-tracker/js/charts.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Render doughut categories chart
    <?php if (!empty($cat_labels)): ?>
    initCategoryChart(
        'categoryChart',
        <?php echo json_encode($cat_labels); ?>,
        <?php echo json_encode($cat_data); ?>,
        <?php echo json_encode($cat_colors); ?>
    );
    <?php endif; ?>

    // Render bar history chart
    initMonthlySpendingChart(
        'monthlySpendingChart',
        <?php echo json_encode($history_months); ?>,
        <?php echo json_encode($history_income); ?>,
        <?php echo json_encode($history_expenses); ?>
    );

    // Render family distribution chart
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
