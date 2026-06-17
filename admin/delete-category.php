<?php
session_start();
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $db = getDB();
    try {
        $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
    } catch (Exception $e) {
        // Log error
    }
}

header("Location: categories.php");
exit;
