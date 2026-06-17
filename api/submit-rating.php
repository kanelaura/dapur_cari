<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Login diperlukan']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metode tidak valid']);
    exit;
}

$db = getDB();
$user_id = $_SESSION['user']['id'];
$recipe_id = isset($_POST['recipe_id']) ? (int)$_POST['recipe_id'] : 0;
$score = isset($_POST['score']) ? (int)$_POST['score'] : 0;
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

if ($recipe_id <= 0 || $score < 1 || $score > 5) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

try {
    $db->beginTransaction();

    // Check if user already rated
    $stmt = $db->prepare("SELECT id FROM ratings WHERE user_id = ? AND recipe_id = ?");
    $stmt->execute([$user_id, $recipe_id]);
    if ($stmt->fetch()) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Anda sudah memberikan ulasan untuk resep ini']);
        exit;
    }

    // Insert rating
    $stmt = $db->prepare("INSERT INTO ratings (user_id, recipe_id, score, comment) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $recipe_id, $score, $comment]);

    // Update recipe rating_avg and rating_count
    $stmt = $db->prepare("SELECT AVG(score) as avg, COUNT(id) as count FROM ratings WHERE recipe_id = ?");
    $stmt->execute([$recipe_id]);
    $stats = $stmt->fetch();

    $stmt = $db->prepare("UPDATE recipes SET rating_avg = ?, rating_count = ? WHERE id = ?");
    $stmt->execute([$stats['avg'], $stats['count'], $recipe_id]);

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'Ulasan berhasil disimpan']);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem']);
}
