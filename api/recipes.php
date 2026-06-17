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
            // 1. Get single recipe details
            if (isset($_GET['id'])) {
                $id = (int)$_GET['id'];
                $stmt = $db->prepare("SELECT r.*, u.name as author_name FROM recipes r JOIN users u ON u.id = r.author_id WHERE r.id = ?");
                $stmt->execute([$id]);
                $recipe = $stmt->fetch();
                
                if (!$recipe) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Resep tidak ditemukan']);
                    exit;
                }
                
                // Get ingredients
                $stmt = $db->prepare("SELECT text FROM ingredients WHERE recipe_id = ? ORDER BY sort_order ASC");
                $stmt->execute([$id]);
                $recipe['ingredients'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Get steps
                $stmt = $db->prepare("SELECT text FROM steps WHERE recipe_id = ? ORDER BY sort_order ASC");
                $stmt->execute([$id]);
                $recipe['steps'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Get tags
                $stmt = $db->prepare("SELECT tag FROM recipe_tags WHERE recipe_id = ?");
                $stmt->execute([$id]);
                $recipe['tags'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

                echo json_encode(['success' => true, 'data' => $recipe]);
            } else {
                // 2. Get list of recipes (with optional filter/search)
                $category = isset($_GET['category']) ? trim($_GET['category']) : '';
                $search = isset($_GET['q']) ? trim($_GET['q']) : '';
                
                $query = "SELECT r.*, u.name as author_name FROM recipes r JOIN users u ON u.id = r.author_id WHERE 1=1";
                $params = [];
                
                if ($category !== '') {
                    $query .= " AND r.category = ?";
                    $params[] = $category;
                }
                
                if ($search !== '') {
                    $query .= " AND (r.title LIKE ? OR r.description LIKE ?)";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                }
                
                $query .= " ORDER BY r.created_at DESC";
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $recipes = $stmt->fetchAll();
                
                echo json_encode(['success' => true, 'count' => count($recipes), 'data' => $recipes]);
            }
            break;
            
        case 'POST':
            $user = getCurrentUser();
            if (!$user) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Otorisasi gagal: Login diperlukan atau API Key tidak valid']);
                exit;
            }
            
            $input = getJsonInput();
            if (empty($input)) {
                $input = $_POST; // Fallback to form-data
            }
            
            $title = sanitize($input['title'] ?? '');
            $description = sanitize($input['description'] ?? '');
            $category = sanitize($input['category'] ?? '');
            $difficulty = sanitize($input['difficulty'] ?? 'Sedang');
            $prep_time = (int)($input['prep_time'] ?? 15);
            $cook_time = (int)($input['cook_time'] ?? 30);
            $servings = (int)($input['servings'] ?? 2);
            $calories = (int)($input['calories'] ?? 0);
            $protein = (int)($input['protein'] ?? 0);
            $carbs = (int)($input['carbs'] ?? 0);
            $fat = (int)($input['fat'] ?? 0);
            $image = sanitize($input['image'] ?? 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q');
            
            $ingredients = $input['ingredients'] ?? [];
            $steps = $input['steps'] ?? [];
            $tags = $input['tags'] ?? '';
            
            if (empty($title) || empty($category)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Judul dan Kategori wajib diisi']);
                exit;
            }
            
            $db->beginTransaction();
            
            $slug = slugify($title) . '-' . time();
            
            $stmt = $db->prepare("INSERT INTO recipes (title, slug, description, category, difficulty, prep_time, cook_time, servings, calories, protein, carbs, fat, image, author_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $slug, $description, $category, $difficulty, $prep_time, $cook_time, $servings, $calories, $protein, $carbs, $fat, $image, $user['id']]);
            $recipe_id = $db->lastInsertId();
            
            // Ingredients
            if (!empty($ingredients)) {
                if (is_string($ingredients)) $ingredients = explode(',', $ingredients);
                $stmt_ing = $db->prepare("INSERT INTO ingredients (recipe_id, text, sort_order) VALUES (?, ?, ?)");
                foreach ($ingredients as $index => $ing) {
                    if (trim($ing) !== '') {
                        $stmt_ing->execute([$recipe_id, trim($ing), $index]);
                    }
                }
            }
            
            // Steps
            if (!empty($steps)) {
                if (is_string($steps)) $steps = explode(',', $steps);
                $stmt_step = $db->prepare("INSERT INTO steps (recipe_id, text, sort_order) VALUES (?, ?, ?)");
                foreach ($steps as $index => $step) {
                    if (trim($step) !== '') {
                        $stmt_step->execute([$recipe_id, trim($step), $index]);
                    }
                }
            }
            
            // Tags
            if (!empty($tags)) {
                $tagArray = is_array($tags) ? $tags : array_map('trim', explode(',', $tags));
                $stmt_tag = $db->prepare("INSERT INTO recipe_tags (recipe_id, tag) VALUES (?, ?)");
                foreach ($tagArray as $t) {
                    if ($t !== '') $stmt_tag->execute([$recipe_id, $t]);
                }
            }
            
            $db->commit();
            
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Resep berhasil dibuat', 'recipe_id' => $recipe_id]);
            break;
            
        case 'PUT':
            $user = getCurrentUser();
            if (!$user) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Otorisasi gagal: Login diperlukan atau API Key tidak valid']);
                exit;
            }
            
            $input = getJsonInput();
            $recipe_id = (int)($input['id'] ?? ($_GET['id'] ?? 0));
            
            if ($recipe_id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID Resep tidak valid']);
                exit;
            }
            
            // Check ownership/role
            $stmt = $db->prepare("SELECT author_id FROM recipes WHERE id = ?");
            $stmt->execute([$recipe_id]);
            $recipe = $stmt->fetch();
            
            if (!$recipe) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Resep tidak ditemukan']);
                exit;
            }
            
            if ($recipe['author_id'] !== $user['id'] && $user['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Akses ditolak: Anda bukan pemilik resep ini']);
                exit;
            }
            
            $title = sanitize($input['title'] ?? '');
            $description = sanitize($input['description'] ?? '');
            $category = sanitize($input['category'] ?? '');
            $difficulty = sanitize($input['difficulty'] ?? 'Sedang');
            $prep_time = (int)($input['prep_time'] ?? 15);
            $cook_time = (int)($input['cook_time'] ?? 30);
            $servings = (int)($input['servings'] ?? 2);
            $calories = (int)($input['calories'] ?? 0);
            $protein = (int)($input['protein'] ?? 0);
            $carbs = (int)($input['carbs'] ?? 0);
            $fat = (int)($input['fat'] ?? 0);
            $image = sanitize($input['image'] ?? '');
            
            $ingredients = $input['ingredients'] ?? [];
            $steps = $input['steps'] ?? [];
            $tags = $input['tags'] ?? '';
            
            if (empty($title) || empty($category)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Judul dan Kategori wajib diisi']);
                exit;
            }
            
            $db->beginTransaction();
            
            // Update basic info
            if (!empty($image)) {
                $stmt = $db->prepare("UPDATE recipes SET title = ?, description = ?, category = ?, difficulty = ?, prep_time = ?, cook_time = ?, servings = ?, calories = ?, protein = ?, carbs = ?, fat = ?, image = ? WHERE id = ?");
                $stmt->execute([$title, $description, $category, $difficulty, $prep_time, $cook_time, $servings, $calories, $protein, $carbs, $fat, $image, $recipe_id]);
            } else {
                $stmt = $db->prepare("UPDATE recipes SET title = ?, description = ?, category = ?, difficulty = ?, prep_time = ?, cook_time = ?, servings = ?, calories = ?, protein = ?, carbs = ?, fat = ? WHERE id = ?");
                $stmt->execute([$title, $description, $category, $difficulty, $prep_time, $cook_time, $servings, $calories, $protein, $carbs, $fat, $recipe_id]);
            }
            
            // Delete old details
            $db->prepare("DELETE FROM ingredients WHERE recipe_id = ?")->execute([$recipe_id]);
            $db->prepare("DELETE FROM steps WHERE recipe_id = ?")->execute([$recipe_id]);
            $db->prepare("DELETE FROM recipe_tags WHERE recipe_id = ?")->execute([$recipe_id]);
            
            // Insert ingredients
            if (!empty($ingredients)) {
                if (is_string($ingredients)) $ingredients = explode(',', $ingredients);
                $stmt_ing = $db->prepare("INSERT INTO ingredients (recipe_id, text, sort_order) VALUES (?, ?, ?)");
                foreach ($ingredients as $index => $ing) {
                    if (trim($ing) !== '') {
                        $stmt_ing->execute([$recipe_id, trim($ing), $index]);
                    }
                }
            }
            
            // Insert steps
            if (!empty($steps)) {
                if (is_string($steps)) $steps = explode(',', $steps);
                $stmt_step = $db->prepare("INSERT INTO steps (recipe_id, text, sort_order) VALUES (?, ?, ?)");
                foreach ($steps as $index => $step) {
                    if (trim($step) !== '') {
                        $stmt_step->execute([$recipe_id, trim($step), $index]);
                    }
                }
            }
            
            // Insert tags
            if (!empty($tags)) {
                $tagArray = is_array($tags) ? $tags : array_map('trim', explode(',', $tags));
                $stmt_tag = $db->prepare("INSERT INTO recipe_tags (recipe_id, tag) VALUES (?, ?)");
                foreach ($tagArray as $t) {
                    if ($t !== '') $stmt_tag->execute([$recipe_id, $t]);
                }
            }
            
            $db->commit();
            echo json_encode(['success' => true, 'message' => 'Resep berhasil diperbarui']);
            break;
            
        case 'DELETE':
            $user = getCurrentUser();
            if (!$user) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Otorisasi gagal: Login diperlukan atau API Key tidak valid']);
                exit;
            }
            
            $input = getJsonInput();
            $recipe_id = (int)($input['id'] ?? ($_GET['id'] ?? 0));
            
            if ($recipe_id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID Resep tidak valid']);
                exit;
            }
            
            // Check ownership/role
            $stmt = $db->prepare("SELECT author_id FROM recipes WHERE id = ?");
            $stmt->execute([$recipe_id]);
            $recipe = $stmt->fetch();
            
            if (!$recipe) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Resep tidak ditemukan']);
                exit;
            }
            
            if ($recipe['author_id'] !== $user['id'] && $user['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Akses ditolak: Anda bukan pemilik resep ini']);
                exit;
            }
            
            $stmt = $db->prepare("DELETE FROM recipes WHERE id = ?");
            $stmt->execute([$recipe_id]);
            
            echo json_encode(['success' => true, 'message' => 'Resep berhasil dihapus']);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
            break;
    }
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
