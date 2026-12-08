<?php
require __DIR__ . '/session.php';
if (isset($_SESSION['staff_id'])) {
    go('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        require __DIR__ . '/db.php';
        $stmt = $pdo->prepare('SELECT staff_id, password_hash FROM staff WHERE email = ?');
        $stmt->execute([field('email')]);
        $staff = $stmt->fetch();
        $password = $_POST['password'] ?? null;
        if ($staff && is_string($password) && password_verify($password, $staff['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION = ['staff_id' => (int) $staff['staff_id'], 'token' => bin2hex(random_bytes(32))];
            go('index.php');
        }
        $error = 'Incorrect email or password.';
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = 'Sign-in is temporarily unavailable.';
    }
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Staff sign-in</title><link rel="stylesheet" href="style.css"></head>
<body>
<h1>University of Central Chicago Equipment Checkout</h1>
<h2>Staff sign-in</h2>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post">
    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <p><label>Email <input type="email" name="email" autocomplete="username" required></label></p>
    <p><label>Password <input type="password" name="password" autocomplete="current-password" required></label></p>
    <button>Sign in</button>
</form>
</body>
</html>
