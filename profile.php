<?php
session_start();
if(!isset($_SESSION['user'])) { header('Location: auth.php'); exit; }
require_once 'config/db.php';
require_once 'config/functions.php';

$db      = getDB();
$user_id = $_SESSION['user']['id'];
$error   = '';
$success = '';

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $avatar_path = $user['avatar']; // keep existing by default

    // Handle file upload
    if (!empty($_FILES['avatar_file']['name'])) {
        $file     = $_FILES['avatar_file'];
        $allowed  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 2 * 1024 * 1024; // 2 MB

        if (!in_array($file['type'], $allowed)) {
            $error = 'Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP.';
        } elseif ($file['size'] > $max_size) {
            $error = 'Ukuran file terlalu besar. Maksimal 2 MB.';
        } else {
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
            $dest     = __DIR__ . '/uploads/avatars/' . $filename;

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                // Delete old avatar file if it's a local upload
                if ($user['avatar'] && str_starts_with($user['avatar'], 'uploads/')) {
                    @unlink(__DIR__ . '/' . $user['avatar']);
                }
                $avatar_path = 'uploads/avatars/' . $filename;
            } else {
                $error = 'Gagal mengunggah foto. Silakan coba lagi.';
            }
        }
    }

    if (empty($error)) {
        if (empty($name)) {
            $error = 'Nama tidak boleh kosong.';
        } else {
            try {
                $stmt = $db->prepare("UPDATE users SET name = ?, avatar = ? WHERE id = ?");
                $stmt->execute([$name, $avatar_path, $user_id]);

                $_SESSION['user']['name']   = $name;
                $_SESSION['user']['avatar'] = $avatar_path;

                $success       = 'Profil berhasil diperbarui!';
                $user['name']  = $name;
                $user['avatar']= $avatar_path;
            } catch(Exception $e) {
                $error = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
}

// Avatar display URL
$avatarUrl = $user['avatar']
    ? (str_starts_with($user['avatar'], 'http') ? $user['avatar'] : '/' . ltrim($user['avatar'], '/'))
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&background=A03C00&color=fff&size=128';

$pageTitle = "Profil Saya - DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include 'partials/head.php'; ?>
<body class="bg-surface text-on-surface">
<?php $activePage = ''; include 'partials/navbar.php'; ?>

<main class="max-w-container-max mx-auto px-lg py-xl flex flex-col md:flex-row gap-xl min-h-screen">

    <!-- Sidebar -->
    <aside class="w-full md:w-60 flex-shrink-0">
        <!-- Avatar preview -->
        <div class="bg-white rounded-2xl p-lg flex flex-col items-center text-center shadow-[0_4px_20px_rgba(232,98,26,0.08)] mb-lg">
            <img id="avatar-preview" alt="Avatar"
                 class="w-24 h-24 rounded-full object-cover border-4 border-primary shadow-sm mb-sm"
                 src="<?= htmlspecialchars($avatarUrl) ?>"/>
            <p class="font-bold text-on-surface"><?= htmlspecialchars($user['name']) ?></p>
            <p class="text-xs text-on-surface-variant"><?= htmlspecialchars($user['email']) ?></p>
        </div>

        <!-- Nav -->
        <nav class="bg-white rounded-2xl overflow-hidden shadow-sm border border-outline-variant">
            <a href="profile.php"
               class="flex items-center gap-md px-lg py-md bg-primary-container text-on-primary-container font-bold border-l-4 border-primary">
                <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">person</span>
                <span class="font-label-md">Profil</span>
            </a>
            <a href="settings.php"
               class="flex items-center gap-md px-lg py-md text-on-surface-variant hover:bg-surface-container transition-colors border-l-4 border-transparent">
                <span class="material-symbols-outlined">settings</span>
                <span class="font-label-md">Pengaturan</span>
            </a>
            <div class="h-px bg-outline-variant mx-lg my-sm"></div>
            <a href="logout.php"
               class="flex items-center gap-md px-lg py-md text-error hover:bg-error/10 transition-colors">
                <span class="material-symbols-outlined">logout</span>
                <span class="font-label-md">Keluar</span>
            </a>
        </nav>
    </aside>

    <!-- Content -->
    <section class="flex-1 min-w-0">
        <h1 class="font-headline-xl text-primary mb-xs">Profil Saya</h1>
        <p class="text-on-surface-variant mb-xl">Perbarui nama dan foto profil Anda.</p>

        <?php if($error): ?>
            <div class="bg-error-container text-on-error-container p-md rounded-xl mb-lg font-bold"><?= $error ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="bg-primary-container text-on-primary-container p-md rounded-xl mb-lg font-bold"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data"
              class="bg-white p-xl rounded-3xl shadow-sm border border-outline-variant space-y-lg">

            <!-- Photo upload -->
            <div class="flex flex-col items-center gap-md pb-lg border-b border-outline-variant">
                <img id="form-avatar-preview" alt="Preview"
                     class="w-28 h-28 rounded-full object-cover border-4 border-primary shadow-md"
                     src="<?= htmlspecialchars($avatarUrl) ?>"/>
                <label for="avatar_file"
                       class="cursor-pointer bg-primary/10 hover:bg-primary/20 text-primary font-bold px-lg py-sm rounded-full transition-colors flex items-center gap-xs">
                    <span class="material-symbols-outlined text-[18px]">upload</span>
                    Pilih Foto
                </label>
                <input type="file" id="avatar_file" name="avatar_file"
                       accept="image/jpeg,image/png,image/gif,image/webp"
                       class="hidden" onchange="previewAvatar(event)">
                <p class="text-xs text-on-surface-variant">JPG, PNG, GIF atau WebP · Maks. 2 MB</p>
            </div>

            <!-- Name -->
            <div>
                <label class="block font-bold text-sm mb-xs">Nama Lengkap</label>
                <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>"
                       required class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
            </div>

            <!-- Email (read-only) -->
            <div>
                <label class="block font-bold text-sm mb-xs">
                    Email <span class="text-outline text-xs font-normal">(Tidak dapat diubah)</span>
                </label>
                <input type="email" value="<?= htmlspecialchars($user['email']) ?>"
                       disabled class="w-full rounded-xl border-outline-variant bg-surface-container cursor-not-allowed opacity-70">
            </div>

            <div class="pt-lg flex justify-end">
                <button type="submit"
                        class="bg-primary text-on-primary px-xl py-md rounded-full font-bold shadow-lg active:scale-95 transition-transform">
                    Simpan Profil
                </button>
            </div>
        </form>
    </section>
</main>

<?php include 'partials/footer.php'; ?>

<script>
function previewAvatar(event) {
    const file = event.target.files[0];
    if (!file) return;
    const url = URL.createObjectURL(file);
    document.getElementById('form-avatar-preview').src = url;
    document.getElementById('avatar-preview').src = url;
}
</script>
</body>
</html>
