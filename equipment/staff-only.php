<?php
require_once __DIR__ . '/session.php';
if (!isset($_SESSION['staff_id'])) {
    go('login.php');
}
