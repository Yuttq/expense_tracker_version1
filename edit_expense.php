<?php
require 'includes/config.php';
require 'includes/db.php';
require 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Check if expense ID is provided
if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}

$expense_id = $_GET['id'];

// Get categories for dropdown
$stmt = $pdo->query("SELECT name FROM categories");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get the expense to edit
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
$stmt->execute([$expense_id, $_SESSION['user_id']]);
$expense = $stmt->fetch();

if (!$expense) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$title = $expense['title'];
$amount = $expense['amount'];
$category = $expense['category'];
$expense_date = $expense['expense_date'];
$description = $expense['description'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $amount = trim($_POST['amount']);
    $category = $_POST['category'];
    $expense_date = $_POST['expense_date'];
    $description = trim($_POST['description']);

    // Validation
    if (empty($title)) {
        $errors['title'] = 'Title is required';
    }

    if (empty($amount)) {
        $errors['amount'] = 'Amount is required';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $errors['amount'] = 'Amount must be a positive number';
    }

    if (empty($category)) {
        $errors['category'] = 'Category is required';
    } elseif (!in_array($category, $categories)) {
        $errors['category'] = 'Invalid category';
    }

    if (empty($expense_date)) {
        $errors['expense_date'] = 'Date is required';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE expenses SET title = ?, amount = ?, category = ?, 
                              expense_date = ?, description = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$title, $amount, $category, $expense_date, $description, $expense_id, $_SESSION['user_id']])) {
            $_SESSION['success_message'] = 'Expense updated successfully!';
            header('Location: dashboard.php');
            exit;
        } else {
            $errors['general'] = 'Failed to update expense. Please try again.';
        }
    }
}

require 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <h2>Edit Expense</h2>
        
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?php echo $errors['general']; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label for="title" class="form-label">Title</label>
                <input type="text" class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>" 
                       id="title" name="title" value="<?php echo htmlspecialchars($title); ?>">
                <?php if (isset($errors['title'])): ?>
                    <div class="invalid-feedback"><?php echo $errors['title']; ?></div>
                <?php endif; ?>
            </div>
            
            <div class="mb-3">
                <label for="amount" class="form-label">Amount (<?php echo getCurrencySymbol(); ?>)</label>
                <input type="number" step="0.01" class="form-control <?php echo isset($errors['amount']) ? 'is-invalid' : ''; ?>" 
                       id="amount" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
                <?php if (isset($errors['amount'])): ?>
                    <div class="invalid-feedback"><?php echo $errors['amount']; ?></div>
                <?php endif; ?>
            </div>
            
            <div class="mb-3">
                <label for="category" class="form-label">Category</label>
                <select class="form-select <?php echo isset($errors['category']) ? 'is-invalid' : ''; ?>" 
                        id="category" name="category">
                    <option value="">Select a category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat; ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo $cat; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category'])): ?>
                    <div class="invalid-feedback"><?php echo $errors['category']; ?></div>
                <?php endif; ?>
            </div>
            
            <div class="mb-3">
                <label for="expense_date" class="form-label">Date</label>
                <input type="date" class="form-control <?php echo isset($errors['expense_date']) ? 'is-invalid' : ''; ?>" 
                       id="expense_date" name="expense_date" value="<?php echo htmlspecialchars($expense_date); ?>">
                <?php if (isset($errors['expense_date'])): ?>
                    <div class="invalid-feedback"><?php echo $errors['expense_date']; ?></div>
                <?php endif; ?>
            </div>
            
            <div class="mb-3">
                <label for="description" class="form-label">Description (Optional)</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($description); ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Update Expense</button>
            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>