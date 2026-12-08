<?php
require __DIR__ . '/staff-only.php';
require __DIR__ . '/db.php';
$error = '';
require __DIR__ . '/dates.php';

$equipmentId = 0;
$borrowerId = 0;
$dueInput = default_due_input();
$items = $borrowers = [];
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $equipmentId = filter_input(INPUT_POST, 'equipment_id', FILTER_VALIDATE_INT);
        $borrowerId = filter_input(INPUT_POST, 'borrower_id', FILTER_VALIDATE_INT);
        $dueInput = field('due_at');
        $start = app_now();
        $due = parse_due_input($dueInput, $start);
        $error = $due['error'];
        if (!$equipmentId || !$borrowerId || $equipmentId < 1 || $borrowerId < 1) {
            $error = 'Select equipment and a borrower.';
        }
        if ($error === '') {
            $stmt = $pdo->prepare(
                "INSERT INTO checkouts (equipment_id, borrower_id, staff_id, checked_out_at, due_at)
                 SELECT equipment_id, ?, ?, ?, ?
                 FROM equipment WHERE equipment_id = ? AND service_status = 'in_service'"
            );
            $stmt->execute([$borrowerId, $_SESSION['staff_id'], $start->format('Y-m-d H:i:s'), $due['value'], $equipmentId]);
            if ($stmt->rowCount() === 1) {
                go('returns.php');
            }
            $error = 'That item is unavailable.';
        }
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    $error = match ((int) ($exception->errorInfo[1] ?? 0)) {
        1062 => 'That item already has an active checkout.',
        1452 => 'The borrower or staff record no longer exists.',
        default => 'Could not record the checkout.',
    };
}
try {
    $items = $pdo->query(
        "SELECT equipment_id, asset_tag, name FROM equipment e
         WHERE service_status = 'in_service'
           AND NOT EXISTS (SELECT 1 FROM checkouts c WHERE c.active_equipment_id = e.equipment_id)
         ORDER BY name, asset_tag"
    )->fetchAll();
    $borrowers = $pdo->query('SELECT borrower_id, student_number, first_name, last_name FROM borrowers ORDER BY last_name, first_name')->fetchAll();
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    $error = $error ?: 'Could not load checkout options.';
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1"><title>New Checkout</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php $section = 'checkout'; require __DIR__ . '/nav.php'; ?>
<main class="content">
<h1>New Checkout</h1>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if (!$items): ?><p>No equipment is available.</p><?php endif; ?>
<?php if (!$borrowers): ?><p><a href="borrower.php">Add a borrower</a> before starting a checkout.</p><?php endif; ?>
<?php if ($items && $borrowers): ?>
<form class="form-card" method="post">
    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <p><label>Equipment <select name="equipment_id" required>
        <option value="">Choose an item</option>
        <?php foreach ($items as $item): ?>
            <option value="<?= (int) $item['equipment_id'] ?>" <?= (int) $item['equipment_id'] === $equipmentId ? 'selected' : '' ?>><?= e($item['name'] . ' (' . $item['asset_tag'] . ')') ?></option>
        <?php endforeach; ?>
    </select></label></p>
    <p><label>Borrower <select name="borrower_id" required>
        <option value="">Choose a borrower</option>
        <?php foreach ($borrowers as $borrower): ?>
            <option value="<?= (int) $borrower['borrower_id'] ?>" <?= (int) $borrower['borrower_id'] === $borrowerId ? 'selected' : '' ?>><?= e($borrower['first_name'] . ' ' . $borrower['last_name'] . ' (' . $borrower['student_number'] . ')') ?></option>
        <?php endforeach; ?>
    </select></label></p>
    <p><label>Due date and time (Chicago) <input type="datetime-local" name="due_at" value="<?= e($dueInput) ?>" required></label></p>
    <button>Check Out</button>
</form>
<?php endif; ?>
</main>
</body>
</html>
