<?php
require 'includes/config.php';
require 'includes/db.php';
require 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$month = isset($_GET['month']) ? (int)$_GET['month'] : date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

$stmt = $pdo->prepare("SELECT expense_date, title, category, amount, description 
                      FROM expenses 
                      WHERE user_id = ? AND MONTH(expense_date) = ? AND YEAR(expense_date) = ? 
                      ORDER BY expense_date DESC");
$stmt->execute([$_SESSION['user_id'], $month, $year]);
$expenses = $stmt->fetchAll();

header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename=expenses_' . $month . '_' . $year . '.csv');
$output = fopen('php://output', 'w');
fputcsv($output, ['Date', 'Title', 'Category', 'Amount', 'Description']);
foreach ($expenses as $expense) {
    fputcsv($output, [
        $expense['expense_date'],
        $expense['title'],
        $expense['category'],
        getCurrencySymbol() . number_format($expense['amount'], 2),
        $expense['description']
    ]);
}
fclose($output);
exit;
?>