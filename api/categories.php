<?php
require_once '../config/db.php';
require_once '../config/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// Helper to get JSON input
function getJsonInput() {
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?? [];
}

try {
    switch ($method) {
        case 'GET':
            // 1. Get single category
            if (isset($_GET['id'])) {
                $id = (int)$_GET['id'];
                $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $category = $stmt->fetch();
                
                if (!$category) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Kategori tidak ditemukan']);
                    exit;
                }
                echo json_encode(['success' => true, 'data' => $category]);
            } else {
                // 2. Get list of categories
                $stmt = $db->query("SELECT * FROM categories ORDER BY name ASC");
                $categories = $stmt->fetchAll();
                echo json_encode(['success' => true, 'count' => count($categories), 'data' => $categories]);
            }
            break;
            
        case 'POST':
            $user = getCurrentUser();
            if (!$user || $user['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Akses ditolak: Hanya admin terotentikasi yang diperbolehkan']);
                exit;
            }
            
            $input = getJsonInput();
            $name = sanitize($input['name'] ?? '');
            $icon = sanitize($input['icon'] ?? 'category');
            
            if (empty($name)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Nama kategori wajib diisi']);
                exit;
            }
            
            $slug = slugify($name);
            
            // Check existence
            $stmt = $db->prepare("SELECT id FROM categories WHERE name = ? OR slug = ?");
            $stmt->execute([$name, $slug]);
            if ($stmt->fetch()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Kategori dengan nama tersebut sudah ada']);
                exit;
            }
            
            $stmt = $db->prepare("INSERT INTO categories (name, slug, icon) VALUES (?, ?, ?)");
            $stmt->execute([$name, $slug, $icon]);
            $category_id = $db->lastInsertId();
            
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Kategori berhasil dibuat', 'category_id' => $category_id]);
            break;
            
        case 'PUT':
            $user = getCurrentUser();
            if (!$user || $user['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Akses ditolak: Hanya admin terotentikasi yang diperbolehkan']);
                exit;
            }
            
            $input = getJsonInput();
            $id = (int)($input['id'] ?? ($_GET['id'] ?? 0));
            $name = sanitize($input['name'] ?? '');
            $icon = sanitize($input['icon'] ?? 'category');
            
            if ($id <= 0 || empty($name)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID Kategori dan Nama Kategori wajib diisi']);
                exit;
            }
            
            // Check existence of target
            $stmt = $db->prepare("SELECT id FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Kategori tidak ditemukan']);
                exit;
            }
            
            $slug = slugify($name);
            
            // Check collision with other categories
            $stmt = $db->prepare("SELECT id FROM categories WHERE (name = ? OR slug = ?) AND id != ?");
            $stmt->execute([$name, $slug, $id]);
            if ($stmt->fetch()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Kategori dengan nama atau slug tersebut sudah digunakan']);
                exit;
            }
            
            $stmt = $db->prepare("UPDATE categories SET name = ?, slug = ?, icon = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $icon, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Kategori berhasil diperbarui']);
            break;
            
        case 'DELETE':
            $user = getCurrentUser();
            if (!$user || $user['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Akses ditolak: Hanya admin terotentikasi yang diperbolehkan']);
                exit;
            }
            
            $input = getJsonInput();
            $id = (int)($input['id'] ?? ($_GET['id'] ?? 0));
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID Kategori tidak valid']);
                exit;
            }
            
            // Check existence
            $stmt = $db->prepare("SELECT id FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Kategori tidak ditemukan']);
                exit;
            }
            
            $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Kategori berhasil dihapus']);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
