<?php
require __DIR__ . '/staff-only.php';
require 'db.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare('SELECT name, asset_tag FROM equipment WHERE equipment_id = ?');
$stmt->execute([$id ?: 0]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$item) {
    http_response_code(404);
    exit('Equipment not found.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['token'], $_POST['token'])) {
        http_response_code(403);
        exit('Please reopen the form.');
    }
    try {
        $stmt = $pdo->prepare('DELETE FROM equipment WHERE equipment_id = ?');
        $stmt->execute([$id]);
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        $error = ($e->errorInfo[1] ?? null) == 1451
            ? 'This item has checkout history and must be kept.'
            : 'Could not delete the item.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1"><title>Delete Equipment | University of Central Chicago</title>    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php $section = 'index'; require __DIR__ . '/nav.php'; ?>
<main class="content">
    <h1>Delete Equipment</h1>
    <p>Delete <?= htmlspecialchars($item['name']) ?> (<?= htmlspecialchars($item['asset_tag']) ?>)?</p>
    <?php if ($error): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form class="form-card" method="post">
        <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
        <button class="danger" type="submit">Delete Equipment</button>
    </form>
    <p><a href="index.php">Back to Equipment List</a></p>
</main>
</body>
</html>
