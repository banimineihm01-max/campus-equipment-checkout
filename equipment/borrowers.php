<?php
require __DIR__ . '/staff-only.php';
require __DIR__ . '/db.php';
$error = '';
$borrowers = [];
try {
    $borrowers = $pdo->query('SELECT borrower_id, student_number, first_name, last_name, email, phone FROM borrowers ORDER BY last_name, first_name, borrower_id')->fetchAll();
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    $error = 'Could not load borrowers.';
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1"><title>Borrowers</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php $section = 'borrowers'; require __DIR__ . '/nav.php'; ?>
<main class="content">
<header class="page-header"><h1>Borrowers</h1><a class="button" href="borrower.php">Add Borrower</a></header>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<div class="table-scroll"><table>
<tr><th>Student Number</th><th>Name</th><th>Email</th><th>Phone</th><th>Actions</th></tr>
<?php foreach ($borrowers as $row): ?>
<tr>
    <td><?= e($row['student_number']) ?></td>
    <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
    <td><?= e($row['email']) ?></td>
    <td><?= e($row['phone'] ?? '') ?></td>
    <td><a href="borrower.php?id=<?= (int) $row['borrower_id'] ?>">Edit</a>
        <a class="delete-link" href="borrower.php?id=<?= (int) $row['borrower_id'] ?>&amp;delete=1">Delete</a></td>
</tr>
<?php endforeach; ?>
</table></div>
<?php if (!$borrowers && !$error): ?><p>No borrowers yet.</p><?php endif; ?>
</main>
</body>
</html>
