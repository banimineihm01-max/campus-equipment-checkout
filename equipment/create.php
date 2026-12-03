<?php
require 'db.php';

$categories = $pdo->query(
    'SELECT category_id, name FROM categories ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $assetTag = trim($_POST['asset_tag'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);

    $validCategories = array_column($categories, 'category_id');

    if ($name === '' || $assetTag === '') {
        $error = 'Enter a name and asset tag.';
    } elseif (strlen($name) > 150 || strlen($assetTag) > 50) {
        $error = 'Name or asset tag is too long.';
    } elseif (!in_array($categoryId, $validCategories)) {
        $error = 'Choose a valid category.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO equipment (category_id, asset_tag, name)
                 VALUES (?, ?, ?)'
            );
            $stmt->execute([$categoryId, $assetTag, $name]);
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $error = $e->errorInfo[1] == 1062
                ? 'That asset tag already exists. Use a different one.'
                : 'Could not save equipment. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Equipment</title>
</head>
<body>
    <h1>Add Equipment</h1>
    <p><?= htmlspecialchars($error) ?></p>
    <form method="post">
        <p>
            <label>Name:
                <input name="name" maxlength="150" required>
            </label>
        </p>
        <p>
            <label>Asset Tag:
                <input name="asset_tag" maxlength="50" required>
            </label>
        </p>
        <p>
            <label>Category:
                <select name="category_id" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['category_id'] ?>">
                            <?= htmlspecialchars($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </p>
        <button type="submit">Save Equipment</button>
    </form>
    <p><a href="index.php">Back to Equipment List</a></p>
</body>
</html>
