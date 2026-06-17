<?php
$basePath = '../';
session_start();
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$db = getDB();
$error = '';
$success = '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: users.php");
    exit;
}

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: users.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $role = sanitize($_POST['role'] ?? 'user');
    
    if (empty($name) || empty($email)) {
        $error = 'Nama dan email tidak boleh kosong.';
    } elseif (!in_array($role, ['user', 'admin'])) {
        $error = 'Role tidak valid.';
    } else {
        try {
            // Check if email already exists in OTHER users
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) {
                $error = 'Email sudah digunakan oleh pengguna lain.';
            } else {
                $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([$name, $email, $role, $id]);
                
                // If updating currently logged in user role, update session
                if ($id === $_SESSION['user']['id']) {
                    $_SESSION['user']['name'] = $name;
                    $_SESSION['user']['email'] = $email;
                    $_SESSION['user']['role'] = $role;
                }
                
                header("Location: users.php");
                exit;
            }
        } catch (Exception $e) {
            $error = 'Gagal memperbarui pengguna: ' . $e->getMessage();
        }
    }
}

$pageTitle = "Edit Pengguna - DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include '../partials/head.php'; ?>
<body class="bg-surface text-on-surface">
<?php $activePage = 'admin-dashboard'; include '../partials/navbar.php'; ?>

<main class="max-w-xl mx-auto px-lg py-xl min-h-screen">
    <div class="mb-lg">
        <a href="users.php" class="text-primary flex items-center gap-xs hover:underline mb-md font-bold">
            <span class="material-symbols-outlined">arrow_back</span> Kembali
        </a>
        <h1 class="font-headline-xl text-headline-xl text-primary mb-xs">Edit Pengguna</h1>
        <p class="text-on-surface-variant">Ubah profil dan hak akses pengguna.</p>
    </div>

    <?php if($error): ?>
        <div class="bg-error-container text-on-error-container p-md rounded-xl mb-lg font-bold"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="" class="space-y-lg bg-white p-xl rounded-3xl shadow-sm border border-outline-variant">
        <div>
            <label class="block font-bold text-sm mb-xs">Nama Lengkap <span class="text-error">*</span></label>
            <input type="text" name="name" required value="<?= htmlspecialchars($user['name']) ?>"
                   class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
        </div>

        <div>
            <label class="block font-bold text-sm mb-xs">Email <span class="text-error">*</span></label>
            <input type="email" name="email" required value="<?= htmlspecialchars($user['email']) ?>"
                   class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
        </div>

        <div>
            <label class="block font-bold text-sm mb-xs">Hak Akses / Role <span class="text-error">*</span></label>
            <select name="role" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary" 
                    <?= ($id === $_SESSION['user']['id']) ? 'disabled' : '' ?>>
                <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User (Pengguna Biasa)</option>
                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin (Pengelola)</option>
            </select>
            <?php if($id === $_SESSION['user']['id']): ?>
                <input type="hidden" name="role" value="<?= htmlspecialchars($user['role']) ?>">
                <p class="text-xs text-outline mt-xs">Anda tidak dapat mengubah role Anda sendiri untuk menghindari kehilangan hak akses admin.</p>
            <?php endif; ?>
        </div>

        <div class="pt-lg flex justify-end">
            <button type="submit" class="bg-primary text-on-primary px-xl py-md rounded-full font-bold shadow-lg active:scale-[0.98] transition-all">
                Simpan Perubahan
            </button>
        </div>
    </form>
</main>

<?php include '../partials/footer.php'; ?>
</body>
</html>
