<?php
require_once __DIR__ . '/includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];

// Default date filters (current month)
$filter_type = $_GET['filter_type'] ?? 'monthly';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Adjust dates based on filter type presets
if (isset($_GET['apply_preset'])) {
    $preset = $_GET['filter_type'];
    if ($preset === 'daily') {
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
    } elseif ($preset === 'weekly') {
        $start_date = date('Y-m-d', strtotime('monday this week'));
        $end_date = date('Y-m-d', strtotime('sunday this week'));
    } elseif ($preset === 'monthly') {
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
    } elseif ($preset === 'yearly') {
        $start_date = date('Y-01-01');
        $end_date = date('Y-12-31');
    }
}

// Fetch all transactions in the range
$transactions = [];
$total_income = 0.00;
$total_expense = 0.00;

try {
    $stmt = $pdo->prepare("
        (SELECT 'income' as type, source as name, amount, date, 'Income' as category, '#2ecc71' as color, 'bi-cash-stack' as icon, NULL as member_name FROM income WHERE user_id = :uid AND date BETWEEN :start AND :end)
        UNION ALL
        (SELECT 'expense' as type, expense_name as name, amount, date, c.name as category, c.color, c.icon, fm.member_name FROM expenses e JOIN categories c ON e.category_id = c.id LEFT JOIN family_members fm ON e.family_member_id = fm.id WHERE e.user_id = :uid AND e.date BETWEEN :start AND :end)
        ORDER BY date DESC, type DESC
    ");
    $stmt->execute([
        'uid' => $user_id,
        'start' => $start_date,
        'end' => $end_date
    ]);
    $transactions = $stmt->fetchAll();
    
    foreach ($transactions as $tx) {
        if ($tx['type'] === 'income') {
            $total_income += (float)$tx['amount'];
        } else {
            $total_expense += (float)$tx['amount'];
        }
    }
} catch (PDOException $e) {
    // Fail silently
}

// category breakdown (for expenses in this date range)
$cat_labels = [];
$cat_data = [];
$cat_colors = [];
try {
    $stmt = $pdo->prepare("
        SELECT c.name, SUM(e.amount) as total, c.color 
        FROM expenses e 
        JOIN categories c ON e.category_id = c.id 
        WHERE e.user_id = ? AND e.date BETWEEN ? AND ? 
        GROUP BY e.category_id
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $cat_breakdown = $stmt->fetchAll();
    foreach ($cat_breakdown as $row) {
        $cat_labels[] = $row['name'];
        $cat_data[] = (float)$row['total'];
        $cat_colors[] = $row['color'];
    }
} catch (PDOException $e) {}

// Daily trend points for Line chart
$trend_labels = [];
$trend_data = [];
try {
    $stmt = $pdo->prepare("
        SELECT date, SUM(amount) as total 
        FROM expenses 
        WHERE user_id = ? AND date BETWEEN ? AND ? 
        GROUP BY date 
        ORDER BY date ASC
    ");
    $stmt->execute([$user_id, $start_date, $end_date]);
    $trend_records = $stmt->fetchAll();
    foreach ($trend_records as $row) {
        $trend_labels[] = date('M d', strtotime($row['date']));
        $trend_data[] = (float)$row['total'];
    }
} catch (PDOException $e) {}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark">Reports & Analytics</h1>
    <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2 no-print">
        <button onclick="exportToExcel()" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Export to Excel</button>
        <button onclick="window.print()" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer me-1"></i> Print PDF</button>
    </div>
</div>

<!-- Search & Filter Options Panel -->
<div class="card border-0 custom-card p-4 mb-4 bg-white no-print">
    <h6 class="fw-bold mb-3"><i class="bi bi-funnel text-primary me-2"></i> Report Filter Options</h6>
    <form method="GET" action="" class="row g-3">
        <input type="hidden" name="apply_preset" value="1">
        
        <div class="col-md-3">
            <label for="filter_type" class="form-label small fw-semibold">Report Period</label>
            <select class="form-select bg-light" id="filter_type" name="filter_type">
                <option value="daily" <?php echo $filter_type === 'daily' ? 'selected' : ''; ?>>Daily Report</option>
                <option value="weekly" <?php echo $filter_type === 'weekly' ? 'selected' : ''; ?>>Weekly Report</option>
                <option value="monthly" <?php echo $filter_type === 'monthly' ? 'selected' : ''; ?>>Monthly Report</option>
                <option value="yearly" <?php echo $filter_type === 'yearly' ? 'selected' : ''; ?>>Yearly Report</option>
                <option value="custom" <?php echo $filter_type === 'custom' ? 'selected' : ''; ?>>Custom Range</option>
            </select>
        </div>
        
        <div class="col-md-3">
            <label for="start_date" class="form-label small fw-semibold">From Date</label>
            <input type="date" class="form-control bg-light" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
        </div>
        
        <div class="col-md-3">
            <label for="end_date" class="form-label small fw-semibold">To Date</label>
            <input type="date" class="form-control bg-light" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
        </div>
        
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary-custom w-100">
                <i class="bi bi-filter-circle me-1"></i> Generate Report
            </button>
        </div>
    </form>
</div>

<!-- Print-Only Heading -->
<div class="d-none d-print-block mb-4 text-center">
    <h2 class="fw-bold mb-1">Financial Report Details</h2>
    <p class="text-muted">Generated for range: <strong><?php echo date('M d, Y', strtotime($start_date)); ?></strong> to <strong><?php echo date('M d, Y', strtotime($end_date)); ?></strong></p>
</div>

<!-- Summary Figures Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card border-0 custom-card p-3 bg-white text-center">
            <span class="text-muted small fw-semibold text-uppercase">Total Income in Period</span>
            <h4 class="fw-bold text-success mt-1 mb-0"><?php echo format_amount($total_income); ?></h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 custom-card p-3 bg-white text-center">
            <span class="text-muted small fw-semibold text-uppercase">Total Expenses in Period</span>
            <h4 class="fw-bold text-danger mt-1 mb-0"><?php echo format_amount($total_expense); ?></h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 custom-card p-3 bg-white text-center">
            <span class="text-muted small fw-semibold text-uppercase">Net Savings in Period</span>
            <h4 class="fw-bold text-info mt-1 mb-0"><?php echo format_amount($total_income - $total_expense); ?></h4>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <!-- Trend Chart -->
    <div class="col-lg-8">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-graph-down text-danger me-2"></i> Spending Trend</h5>
            <div style="height: 250px; position: relative;">
                <?php if (empty($trend_labels)): ?>
                    <div class="text-center text-muted small py-5">
                        <i class="bi bi-graph-down-fill fs-1 d-block mb-2 opacity-50"></i>
                        No data points recorded for this period.
                    </div>
                <?php else: ?>
                    <canvas id="expenseTrendsChart"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Doughnut Category Breakdown -->
    <div class="col-lg-4">
        <div class="card border-0 custom-card p-4 bg-white h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart text-primary me-2"></i> Category Breakdown</h5>
            <div style="height: 250px; position: relative;" class="d-flex align-items-center justify-content-center">
                <?php if (empty($cat_labels)): ?>
                    <div class="text-center text-muted small py-5">
                        <i class="bi bi-pie-chart-fill fs-1 d-block mb-2 opacity-50"></i>
                        No expenses logged.
                    </div>
                <?php else: ?>
                    <canvas id="categoryChart"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Transaction Ledger List -->
<div class="card border-0 custom-card p-4 bg-white mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-list-ul text-primary me-2"></i> Ledger Entries</h5>
    <div class="table-responsive">
        <table class="table table-hover table-custom border-top mb-0" id="reports-ledger-table">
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
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No records found within specified range.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td>
                                <?php if ($tx['type'] === 'income'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success">Income</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger">Expense</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold"><?php echo h($tx['name']); ?></td>
                            <td>
                                <?php if ($tx['member_name']): ?>
                                    <span class="badge bg-light text-dark"><i class="bi bi-person me-1"></i> <?php echo h($tx['member_name']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">Primary</span>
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

<!-- Load Chart Script bindings -->
<script src="/smart-expense-tracker/js/charts.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Doughnut category breakdown
    <?php if (!empty($cat_labels)): ?>
    initCategoryChart(
        'categoryChart',
        <?php echo json_encode($cat_labels); ?>,
        <?php echo json_encode($cat_data); ?>,
        <?php echo json_encode($cat_colors); ?>
    );
    <?php endif; ?>

    // 2. Line spending trend
    <?php if (!empty($trend_labels)): ?>
    initExpenseTrendsChart(
        'expenseTrendsChart',
        <?php echo json_encode($trend_labels); ?>,
        <?php echo json_encode($trend_data); ?>
    );
    <?php endif; ?>
});

// Client-side spreadsheet export helper
function exportToExcel() {
    let csv = [];
    let rows = document.querySelectorAll("#reports-ledger-table tr");
    
    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll("td, th");
        
        for (let j = 0; j < cols.length; j++) {
            // Clean up content by stripping inner whitespace/newlines
            let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, "").replace(/(\s\s+)/gm, " ");
            data = data.replace(/"/g, '""'); // Escape double quotes
            row.push('"' + data + '"');
        }
        csv.push(row.join(","));
    }
    
    // Create download link
    let csvFile = new Blob([csv.join("\n")], {type: "text/csv;charset=utf-8;"});
    let downloadLink = document.createElement("a");
    downloadLink.download = "Smart_Saver_Ledger_Report.csv";
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
