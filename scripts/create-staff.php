<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc !== 4 || !filter_var($argv[3], FILTER_VALIDATE_EMAIL)
    || strlen($argv[3]) > 255 || trim($argv[1]) === '' || trim($argv[2]) === ''
    || strlen($argv[1]) > 50 || strlen($argv[2]) > 50) {
    fwrite(STDERR, "Usage: php scripts/create-staff.php FIRST LAST EMAIL\n");
    exit(1);
}
$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
    fwrite(STDERR, "Enter a password of 12 to 72 bytes.\n");
    exit(1);
}
try {
    require __DIR__ . '/../equipment/db.php';
    $stmt = $pdo->prepare('INSERT INTO staff (first_name, last_name, email, password_hash) VALUES (?, ?, ?, ?)');
    $stmt->execute([trim($argv[1]), trim($argv[2]), $argv[3], password_hash($password, PASSWORD_DEFAULT)]);
    echo "Staff account created.\n";
} catch (PDOException $exception) {
    fwrite(STDERR, "Could not create staff account. Check the database connection and whether the email already exists.\n");
    exit(1);
}
