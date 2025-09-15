<?php
require '../includes/config.php';
require '../includes/db.php';
require '../includes/auth.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}
 <a href="export_csv.php?month=<?php echo $month; ?>&year=<?php echo $year; ?>" class="btn btn-primary"><i class="fas fa-download me-2"></i>Export CSV</a>
// Default to current month and year
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Validate month and year
if ($month < 1 || $month > 12) $month = date('m');
if ($year < 2000 || $year > 2100) $year = date('Y');

// Get total expenses for the selected month
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM expenses 
                      WHERE user_id = ? AND MONTH(expense_date) = ? AND YEAR(expense_date) = ?");
$stmt->execute([$_SESSION['user_id'], $month, $year]);
$total_expenses = $stmt->fetch()['total'] ?? 0;

// Get expenses by category for the selected month
$stmt = $pdo->prepare("SELECT c.name as category, SUM(e.amount) as total 
                      FROM expenses e 
                      JOIN categories c ON e.category = c.name 
                      WHERE e.user_id = ? AND MONTH(e.expense_date) = ? AND YEAR(e.expense_date) = ?
                      GROUP BY e.category");
$stmt->execute([$_SESSION['user_id'], $month, $year]);
$expenses_by_category = $stmt->fetchAll();

// Get all expenses for the selected month
$stmt = $pdo->prepare("SELECT * FROM expenses 
                      WHERE user_id = ? AND MONTH(expense_date) = ? AND YEAR(expense_date) = ?
                      ORDER BY expense_date DESC");
$stmt->execute([$_SESSION['user_id'], $month, $year]);
$expenses = $stmt->fetchAll();

// Generate months and years for dropdowns
$months = [];
for ($i = 1; $i <= 12; $i++) {
    $months[$i] = date('F', mktime(0, 0, 0, $i, 1));
}

$years = range(2020, date('Y') + 5);

require '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Monthly Report</h2>
        <hr>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-5">
                <select name="month" class="form-select">
                    <?php foreach ($months as $key => $name): ?>
                        <option value="<?php echo $key; ?>" <?php echo $key == $month ? 'selected' : ''; ?>>
                            <?php echo $name; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <select name="year" class="form-select">
                    <?php foreach ($years as $y): ?>
                        <option value="<?php echo $y; ?>" <?php echo $y == $year ? 'selected' : ''; ?>>
                            <?php echo $y; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
        </form>
    </div>
    <div class="col-md-6 text-end">
        <h4>Total for <?php echo $months[$month] . ' ' . $year; ?>: 
            <strong><?php echo getCurrencySymbol() . number_format($total_expenses, 2); ?></strong>
        </h4>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Expenses by Category</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" height="250"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Category Breakdown</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Amount</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($expenses_by_category as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['category']); ?></td>
                                    <td><?php echo getCurrencySymbol() . number_format($item['total'], 2); ?></td>
                                    <td><?php echo $total_expenses > 0 ? number_format(($item['total'] / $total_expenses) * 100, 2) . '%' : '0%'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">All Expenses</h5>
            </div>
            <div class="card-body">
                <?php if (empty($expenses)): ?>
                    <p>No expenses recorded for this period.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Amount</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($expenses as $expense): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($expense['expense_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($expense['title']); ?></td>
                                        <td><?php echo htmlspecialchars($expense['category']); ?></td>
                                        <td><?php echo getCurrencySymbol() . number_format($expense['amount'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($expense['description']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    
    // Chart.js configuration
    const ctx = document.getElementById('categoryChart').getContext('2d');
    const categoryChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode(array_column($expenses_by_category, 'category')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($expenses_by_category, 'total')); ?>,
                backgroundColor: [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF',
                    '#FF9F40', '#8AC24A', '#607D8B', '#E91E63'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
</script>

<?php require '../includes/footer.php'; ?>