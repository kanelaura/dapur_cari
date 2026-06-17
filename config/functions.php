<?php
function sanitize($input) {
    return htmlspecialchars(trim($input));
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60) return 'Baru saja';
    if ($diff < 3600) return round($diff / 60) . ' menit yang lalu';
    if ($diff < 86400) return round($diff / 3600) . ' jam yang lalu';
    if ($diff < 604800) return round($diff / 86400) . ' hari yang lalu';
    if ($diff < 2592000) return round($diff / 604800) . ' minggu yang lalu';
    if ($diff < 31536000) return round($diff / 2592000) . ' bulan yang lalu';
    return round($diff / 31536000) . ' tahun yang lalu';
}

function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    if (empty($text)) {
        return 'n-a';
    }
    return $text;
}

function formatRating($float) {
    return number_format((float)$float, 1);
}

function getDifficultyClass($level) {
    switch (strtolower($level)) {
        case 'mudah':
            return 'bg-secondary-container/20 text-secondary';
        case 'sedang':
            return 'bg-primary-container/20 text-primary';
        case 'sulit':
            return 'bg-error/10 text-error';
        default:
            return 'bg-surface-variant text-on-surface-variant';
    }
}

/**
 * Returns the currently logged-in user (from session or HTTP_X_API_KEY).
 */
function getCurrentUser() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check session first
    if (isset($_SESSION['user'])) {
        return $_SESSION['user'];
    }

    // Check X-API-Key header
    $apiKey = null;
    if (isset($_SERVER['HTTP_X_API_KEY'])) {
        $apiKey = $_SERVER['HTTP_X_API_KEY'];
    } elseif (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (isset($headers['X-API-Key'])) {
            $apiKey = $headers['X-API-Key'];
        } elseif (isset($headers['x-api-key'])) {
            $apiKey = $headers['x-api-key'];
        }
    }

    if ($apiKey) {
        require_once __DIR__ . '/db.php';
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT id, name, email, role FROM users WHERE api_key = ?");
            $stmt->execute([$apiKey]);
            $user = $stmt->fetch();
            if ($user) {
                return $user;
            }
        } catch (PDOException $e) {
            // Ignore DB error or handle gracefully
        }
    }

    return null;
}

/**
 * Returns true if the currently logged-in user has the 'admin' role.
 */
function isAdmin(): bool {
    $user = getCurrentUser();
    return $user && isset($user['role']) && $user['role'] === 'admin';
}

/**
 * Redirects non-admins to the homepage with a 403 status (or returns 403 JSON for API).
 * Call this at the top of any admin-only page.
 */
function requireAdmin(): void {
    if (!isAdmin()) {
        // If it's an API request, return JSON
        $isApi = (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) || 
                 (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
        
        if ($isApi) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses ditolak: Hanya admin yang diperbolehkan']);
            exit;
        } else {
            http_response_code(403);
            header('Location: index.php');
            exit;
        }
    }
}
?>
