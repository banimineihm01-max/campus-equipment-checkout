<?php
require __DIR__ . '/staff-only.php';
require 'db.php';
require 'dates.php';

$error = '';
$message = isset($_GET['returned']) ? 'Return recorded.' : '';
$loans = [];
$overdueOnly = isset($_GET['overdue']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['token'], $_POST['token'])) {
        http_response_code(403);
        exit('Please reopen the form.');
    }
    $checkoutId = filter_input(INPUT_POST, 'checkout_id', FILTER_VALIDATE_INT);
    if (!$checkoutId) {
        $error = 'Choose a valid checkout.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'UPDATE checkouts SET returned_at = ?
                 WHERE checkout_id = ? AND returned_at IS NULL'
            );
            $stmt->execute([now_for_db(), $checkoutId]);
            if ($stmt->rowCount() === 1) {
                header('Location: returns.php?returned=1');
                exit;
            }
            $error = 'That item was already returned or does not exist.';
        } catch (PDOException $e) {
            error_log('Return failed: ' . $e->getMessage());
            $error = 'Could not record the return. Please try again.';
        }
    }
}

try {
    $loans = $pdo->query(
        'SELECT c.checkout_id, c.checked_out_at, c.due_at, c.returned_at,
                e.asset_tag, e.name AS equipment_name,
                b.first_name, b.last_name, b.student_number
         FROM checkouts c
         JOIN equipment e ON e.equipment_id = c.equipment_id
         JOIN borrowers b ON b.borrower_id = c.borrower_id
         WHERE c.returned_at IS NULL
         ORDER BY c.due_at'
    )->fetchAll(PDO::FETCH_ASSOC);
    if ($overdueOnly) {
        $loans = array_filter($loans, fn ($loan) => is_overdue($loan['due_at'], $loan['returned_at']));
    }
} catch (PDOException $e) {
    error_log('Loan list failed: ' . $e->getMessage());
    $error = $error ?: 'Could not load the active loans. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Returns | University of Central Chicago</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php $section = 'returns'; require __DIR__ . '/nav.php'; ?>
<main class="content">
    <h1>Returns</h1>
    <p><a href="returns.php">All active loans</a> | <a href="returns.php?overdue=1">Overdue only</a></p>
    <p><a href="index.php">Back to Equipment List</a></p>
    <?php if ($message): ?><p><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if ($error): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <div class="table-scroll"><table>
        <tr>
            <th>Asset Tag</th>
            <th>Item</th>
            <th>Borrower</th>
            <th>Checked Out</th>
            <th>Due</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        <?php foreach ($loans as $loan): ?>
            <?php $late = days_overdue($loan['due_at'], $loan['returned_at']); ?>
            <tr>
                <td><?= htmlspecialchars($loan['asset_tag']) ?></td>
                <td><?= htmlspecialchars($loan['equipment_name']) ?></td>
                <td><?= htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']) ?>
                    (<?= htmlspecialchars($loan['student_number']) ?>)</td>
                <td><?= htmlspecialchars(format_datetime($loan['checked_out_at'])) ?></td>
                <td><?= htmlspecialchars(format_datetime($loan['due_at'])) ?></td>
                <td><?= htmlspecialchars(loan_status($loan['due_at'], $loan['returned_at'])) ?>
                    <?= $late > 0 ? '(' . $late . ' day(s) late)' : '' ?></td>
                <td>
                    <form method="post">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['token']) ?>">
                        <input type="hidden" name="checkout_id" value="<?= (int) $loan['checkout_id'] ?>">
                        <button type="submit">Mark Returned</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table></div>

    <?php if (!$loans && !$error): ?>
        <p>No equipment is currently checked out.</p>
    <?php endif; ?>
</main>
</body>
</html>
