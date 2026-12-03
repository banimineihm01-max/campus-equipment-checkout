<?php
$pdo = new PDO(
    'mysql:host=localhost;dbname=campus_equipment_checkout;charset=utf8mb4',
    'equipment_app',
    'YOUR_PASSWORD',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
