<?php
require 'includes/config.php';
require 'includes/db.php';
require 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}

$expense_id = $_GET['id'];

// Verify the expense belongs to the logged-in user before deleting
$stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
$stmt->execute([$expense_id, $_SESSION['user_id']]);

$_SESSION['success_message'] = 'Expense deleted successfully';
header('Location: dashboard.php');
exit;
?>