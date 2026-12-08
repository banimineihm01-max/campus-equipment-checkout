<?php
require __DIR__ . '/staff-only.php';
$equipment = [];
$error = '';
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$availableOnly = isset($_GET['available']);

try {
    require 'db.php';

    $stmt = $pdo->prepare(
        "SELECT e.equipment_id, e.asset_tag, e.name, e.service_status, cat.name AS category,
                c.checkout_id IS NOT NULL AS on_loan
         FROM equipment e
         JOIN categories cat ON cat.category_id = e.category_id
         LEFT JOIN checkouts c ON c.active_equipment_id = e.equipment_id
         WHERE (e.name LIKE ? OR e.asset_tag LIKE ? OR cat.name LIKE ?)
           AND (? = 0 OR (e.service_status = 'in_service' AND c.checkout_id IS NULL))
         ORDER BY e.equipment_id"
    );
    $term = '%' . $search . '%';
    $stmt->execute([$term, $term, $term, (int) $availableOnly]);
    $equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Equipment list failed: ' . $e->getMessage());
    $error = 'Could not load the equipment list. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>University of Central Chicago Equipment Checkout</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php $section = 'index'; require __DIR__ . '/nav.php'; ?>
<main class="content">
    <header class="page-header">
        <h1>Equipment List</h1>
        <a class="button" href="create.php">Add Equipment</a>
    </header>
    <?php if ($error): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <form class="filters" method="get">
        <label>Search equipment <input name="q" value="<?= e($search) ?>"></label>
        <label><input type="checkbox" name="available" value="1" <?= $availableOnly ? 'checked' : '' ?>> Available only</label>
        <button>Search</button>
        <?php if ($search !== '' || $availableOnly): ?><a href="index.php">Clear filters</a><?php endif; ?>
    </form>
    <div class="table-scroll"><table>
        <tr>
            <th>ID</th>
            <th>Asset Tag</th>
            <th>Name</th>
            <th>Category</th><th>Availability</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($equipment as $item): ?>
            <tr>
                <td><?= (int) $item['equipment_id'] ?></td>
                <td><?= htmlspecialchars($item['asset_tag']) ?></td>
                <td><?= htmlspecialchars($item['name']) ?></td>
                <td><?= e($item['category']) ?></td>
                <td><span class="badge <?= $item['on_loan'] ? 'on-loan' : ($item['service_status'] === 'in_service' ? 'available' : '') ?>"><?= $item['on_loan'] ? 'Checked out' : ($item['service_status'] === 'in_service' ? 'Available' : e(ucfirst($item['service_status']))) ?></span></td>
                <td><a href="create.php?id=<?= (int) $item['equipment_id'] ?>">Edit</a>
                    <a class="delete-link" href="delete.php?id=<?= (int) $item['equipment_id'] ?>">Delete</a></td>
            </tr>
        <?php endforeach; ?>
    </table></div>

    <?php if (!$equipment && !$error): ?>
        <p>No equipment matches.</p>
    <?php endif; ?>
</main>
</body>
</html>
