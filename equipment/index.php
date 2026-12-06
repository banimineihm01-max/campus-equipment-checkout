<?php
$equipment = [];
$error = '';

try {
    require 'db.php';

    $equipment = $pdo->query(
        'SELECT equipment_id, asset_tag, name, service_status
         FROM equipment
         ORDER BY equipment_id'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Equipment list failed: ' . $e->getMessage());
    $error = 'Could not load the equipment list. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>University of Central Chicago Equipment Checkout</title>
</head>
<body>
    <h1>University of Central Chicago Equipment Checkout</h1>
    <h2>Equipment List</h2>
    <p><a href="create.php">Add Equipment</a> | <a href="returns.php">Returns</a></p>
    <?php if ($error): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <table border="1" cellpadding="8">
        <tr>
            <th>ID</th>
            <th>Asset Tag</th>
            <th>Name</th>
            <th>Service Status</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($equipment as $item): ?>
            <tr>
                <td><?= (int) $item['equipment_id'] ?></td>
                <td><?= htmlspecialchars($item['asset_tag']) ?></td>
                <td><?= htmlspecialchars($item['name']) ?></td>
                <td><?= htmlspecialchars($item['service_status']) ?></td>
                <td><a href="create.php?id=<?= (int) $item['equipment_id'] ?>">Edit</a>
                    <a href="delete.php?id=<?= (int) $item['equipment_id'] ?>">Delete</a></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php if (!$equipment && !$error): ?>
        <p>No equipment has been added yet.</p>
    <?php endif; ?>
</body>
</html>
