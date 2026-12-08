<?php
require __DIR__ . '/staff-only.php';
require 'db.php';
$editing = isset($_GET['id']);
$name = $assetTag = '';
$categoryId = 0;
if ($editing) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $lookup = $pdo->prepare('SELECT name, asset_tag, category_id FROM equipment WHERE equipment_id = ?');
    $lookup->execute([$id ?: 0]);
    $item = $lookup->fetch(PDO::FETCH_ASSOC);
    if (!$item) {
        http_response_code(404);
        exit('Equipment not found.');
    }
    $name = $item['name'];
    $assetTag = $item['asset_tag'];
    $categoryId = $item['category_id'];
}
$title = $editing ? 'Edit Equipment' : 'Add Equipment';

$categories = $pdo->query(
    'SELECT category_id, name FROM categories ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['token'], $_POST['token'])) {
        http_response_code(403);
        exit('Please reopen the form.');
    }
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $assetTag = is_string($_POST['asset_tag'] ?? null) ? trim($_POST['asset_tag']) : '';
    $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);

    $validCategories = array_column($categories, 'category_id');

    if ($name === '' || $assetTag === '') {
        $error = 'Enter a name and asset tag.';
    } elseif (strlen($name) > 150 || strlen($assetTag) > 50) {
        $error = 'Name or asset tag is too long.';
    } elseif (!in_array($categoryId, $validCategories)) {
        $error = 'Choose a valid category.';
    } else {
        try {
            if ($editing) {
                $stmt = $pdo->prepare('UPDATE equipment SET category_id = ?, asset_tag = ?, name = ? WHERE equipment_id = ?');
                $stmt->execute([$categoryId, $assetTag, $name, $id]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO equipment (category_id, asset_tag, name) VALUES (?, ?, ?)');
                $stmt->execute([$categoryId, $assetTag, $name]);
            }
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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?> | University of Central Chicago</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php $section = 'index'; require __DIR__ . '/nav.php'; ?>
<main class="content">
    <h1><?= $title ?></h1>
    <p><?= htmlspecialchars($error) ?></p>
    <form class="form-card" method="post">
        <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
        <p>
            <label>Name:
                <input name="name" value="<?= htmlspecialchars($name) ?>" maxlength="150" required>
            </label>
        </p>
        <p>
            <label>Asset Tag:
                <input name="asset_tag" value="<?= htmlspecialchars($assetTag) ?>" maxlength="50" required>
            </label>
        </p>
        <p>
            <label>Category:
                <select name="category_id" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['category_id'] ?>" <?= $categoryId == $category['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </p>
        <button type="submit">Save Equipment</button>
    </form>
    <p><a href="index.php">Back to Equipment List</a></p>
</main>
</body>
</html>
