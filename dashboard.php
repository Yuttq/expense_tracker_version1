<?php
require 'includes/config.php';
require 'includes/db.php';
require 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Get current month and year
$current_month = date('m');
$current_year = date('Y');

// Get total expenses for the current month
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM expenses 
                      WHERE user_id = ? AND MONTH(expense_date) = ? AND YEAR(expense_date) = ?");
$stmt->execute([$_SESSION['user_id'], $current_month, $current_year]);
$total_expenses = $stmt->fetch()['total'] ?? 0;

// Get expenses by category for the current month
$stmt = $pdo->prepare("SELECT c.name as category, SUM(e.amount) as total 
                      FROM expenses e 
                      JOIN categories c ON e.category = c.name 
                      WHERE e.user_id = ? AND MONTH(e.expense_date) = ? AND YEAR(e.expense_date) = ?
                      GROUP BY e.category");
$stmt->execute([$_SESSION['user_id'], $current_month, $current_year]);
$expenses_by_category = $stmt->fetchAll();

// Get recent expenses
$stmt = $pdo->prepare("SELECT e.* FROM expenses e 
                      WHERE e.user_id = ? 
                      ORDER BY e.expense_date DESC, e.created_at DESC 
                      LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_expenses = $stmt->fetchAll();

require 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Dashboard</h2>
        <hr>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Total Expenses This Month</h5>
                <h3 class="card-text"><?php echo getCurrencySymbol() . number_format($total_expenses, 2); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Expenses by Category</h5>
                <canvas id="categoryChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Recent Expenses</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_expenses)): ?>
                    <p>No expenses recorded yet. <a href="add_expense.php">Add your first expense</a></p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Amount</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_expenses as $expense): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($expense['expense_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($expense['title']); ?></td>
                                        <td><?php echo htmlspecialchars($expense['category']); ?></td>
                                        <td><?php echo getCurrencySymbol() . number_format($expense['amount'], 2); ?></td>
                                        <td>
                                            <a href="edit_expense.php?id=<?php echo $expense['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                            <a href="delete_expense.php?id=<?php echo $expense['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <a href="add_expense.php" class="btn btn-primary">Add New Expense</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    // Chart.js configuration
    const ctx = document.getElementById('categoryChart').getContext('2d');
    const categoryChart = new Chart(ctx, {
        type: 'doughnut',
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

<?php require 'includes/footer.php'; ?>