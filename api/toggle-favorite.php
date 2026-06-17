<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Login diperlukan']);
    exit;
}

$db = getDB();
$user_id = $_SESSION['user']['id'];
$method = $_SERVER['REQUEST_METHOD'];

// Explicit handling of 2 different methods
if ($method === 'GET') {
    // Method 1: GET to fetch status
    $recipe_id = isset($_GET['recipe_id']) ? (int)$_GET['recipe_id'] : 0;
    if ($recipe_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID Resep tidak valid']);
        exit;
    }
    
    $stmt = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND recipe_id = ?");
    $stmt->execute([$user_id, $recipe_id]);
    $exists = $stmt->fetch();
    
    echo json_encode(['success' => true, 'is_favorited' => (bool)$exists]);
    exit;

} elseif ($method === 'POST') {
    // Method 2: POST to mutate/change data
    $recipe_id = isset($_POST['recipe_id']) ? (int)$_POST['recipe_id'] : 0;
    if ($recipe_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID Resep tidak valid']);
        exit;
    }

    try {
        $stmt = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND recipe_id = ?");
        $stmt->execute([$user_id, $recipe_id]);
        $exists = $stmt->fetch();

        if ($exists) {
            $stmt = $db->prepare("DELETE FROM favorites WHERE id = ?");
            $stmt->execute([$exists['id']]);
            echo json_encode(['success' => true, 'action' => 'removed']);
        } else {
            $stmt = $db->prepare("INSERT INTO favorites (user_id, recipe_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $recipe_id]);
            echo json_encode(['success' => true, 'action' => 'added']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem']);
    }
    exit;

} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}
