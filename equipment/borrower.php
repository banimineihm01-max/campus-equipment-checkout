<?php
require __DIR__ . '/staff-only.php';
require __DIR__ . '/db.php';
$error = '';
$fields = [
    'student_number' => ['Student Number', 30],
    'first_name' => ['First Name', 50],
    'last_name' => ['Last Name', 50],
    'email' => ['Email', 255],
    'phone' => ['Phone', 25],
];
$values = array_fill_keys(array_keys($fields), '');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$deleting = isset($_GET['delete']);
if (isset($_GET['id']) || $deleting) {
    $stmt = $pdo->prepare('SELECT student_number, first_name, last_name, email, phone FROM borrowers WHERE borrower_id = ?');
    $stmt->execute([$id ?: 0]);
    $values = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$values) {
        http_response_code(404);
        exit('Borrower not found.');
    }
}
$title = $deleting ? 'Delete Borrower' : ($id ? 'Edit Borrower' : 'Add Borrower');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$deleting) {
        foreach ($fields as $key => [$label, $limit]) {
            $values[$key] = field($key);
            if (strlen($values[$key]) > $limit || ($key !== 'phone' && $values[$key] === '')) {
                $error = 'Enter valid borrower details and complete the required fields.';
            }
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        }
    }
    if ($error === '') {
        try {
            if ($deleting) {
                $pdo->prepare('DELETE FROM borrowers WHERE borrower_id = ?')->execute([$id]);
            } else {
                $params = array_map(fn ($key) => $values[$key], array_keys($fields));
                if ($id) {
                    $params[] = $id;
                    $sql = 'UPDATE borrowers SET student_number = ?, first_name = ?, last_name = ?, email = ?, phone = ? WHERE borrower_id = ?';
                } else {
                    $sql = 'INSERT INTO borrowers (student_number, first_name, last_name, email, phone) VALUES (?, ?, ?, ?, ?)';
                }
                $pdo->prepare($sql)->execute($params);
            }
            go('borrowers.php');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = match ((int) ($exception->errorInfo[1] ?? 0)) {
                1062 => 'That student number or email is already in use.',
                1451 => 'This borrower has checkout history and must be kept.',
                default => 'Could not save the borrower change.',
            };
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title) ?></title><link rel="stylesheet" href="style.css"></head>
<body>
<?php $section = 'borrowers'; require __DIR__ . '/nav.php'; ?>
<main class="content">
<h1><?= e($title) ?></h1>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<form class="form-card" method="post">
    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <?php if ($deleting): ?>
        <p>Delete <?= e($values['first_name'] . ' ' . $values['last_name']) ?> (<?= e($values['student_number']) ?>)?</p>
    <?php else: ?>
        <?php foreach ($fields as $key => [$label, $limit]): ?>
            <p><label><?= e($label) ?>
                <input name="<?= e($key) ?>" type="<?= $key === 'email' ? 'email' : 'text' ?>" maxlength="<?= $limit ?>" value="<?= e($values[$key] ?? '') ?>" <?= $key === 'phone' ? '' : 'required' ?>>
            </label></p>
        <?php endforeach; ?>
    <?php endif; ?>
    <button class="<?= $deleting ? 'danger' : '' ?>"><?= $deleting ? 'Delete Borrower' : 'Save Borrower' ?></button>
    <a href="borrowers.php">Cancel</a>
</form>
</main>
</body>
</html>
