<?php
session_start();
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$admin_id = $_SESSION['user']['id'];

if ($id > 0 && $id !== $admin_id) {
    $db = getDB();
    try {
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
    } catch (Exception $e) {
        // Log error
    }
}

header("Location: users.php");
exit;
