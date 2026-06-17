<?php
session_start();
if(!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit; }
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user']['id'];

if ($id > 0) {
    $db = getDB();
    
    // Optional: Delete local image if it exists
    $stmt = $db->prepare("SELECT image FROM recipes WHERE id = ? AND author_id = ?");
    $stmt->execute([$id, $user_id]);
    $img = $stmt->fetchColumn();
    if ($img && strpos($img, 'uploads/recipes/') === 0) {
        @unlink(dirname(__DIR__) . '/' . $img);
    }
    
    $stmt = $db->prepare("DELETE FROM recipes WHERE id = ? AND author_id = ?");
    $stmt->execute([$id, $user_id]);
}

header("Location: recipes.php");
exit;
