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
    if (isset($_POST['action']) && $_POST['action'] === 'generate_api_key') {
        try {
            $new_key = bin2hex(random_bytes(32));
            $stmt = $db->prepare("UPDATE users SET api_key = ? WHERE id = ?");
            $stmt->execute([$new_key, $user_id]);
            $success = 'API Key baru berhasil dibuat!';
            // Reload user data
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } catch(Exception $e) {
            $error = 'Gagal membuat API Key: ' . $e->getMessage();
        }
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password     = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'Semua kolom password harus diisi.';
        } elseif (!password_verify($current_password, $user['password'])) {
            $error = 'Password saat ini tidak sesuai.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Konfirmasi password baru tidak cocok.';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password baru minimal 6 karakter.';
        } else {
            try {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hash, $user_id]);
                $success = 'Password berhasil diperbarui!';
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

$pageTitle = "Pengaturan - DapurCari";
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
            <img alt="Avatar"
                 class="w-24 h-24 rounded-full object-cover border-4 border-primary shadow-sm mb-sm"
                 src="<?= htmlspecialchars($avatarUrl) ?>"/>
            <p class="font-bold text-on-surface"><?= htmlspecialchars($user['name']) ?></p>
            <p class="text-xs text-on-surface-variant"><?= htmlspecialchars($user['email']) ?></p>
        </div>

        <!-- Nav -->
        <nav class="bg-white rounded-2xl overflow-hidden shadow-sm border border-outline-variant">
            <a href="profile.php"
               class="flex items-center gap-md px-lg py-md text-on-surface-variant hover:bg-surface-container transition-colors border-l-4 border-transparent">
                <span class="material-symbols-outlined">person</span>
                <span class="font-label-md">Profil</span>
            </a>
            <a href="settings.php"
               class="flex items-center gap-md px-lg py-md bg-primary-container text-on-primary-container font-bold border-l-4 border-primary">
                <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">settings</span>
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
        <h1 class="font-headline-xl text-primary mb-xs">Pengaturan</h1>
        <p class="text-on-surface-variant mb-xl">Kelola keamanan dan preferensi akun Anda.</p>

        <?php if($error): ?>
            <div class="bg-error-container text-on-error-container p-md rounded-xl mb-lg font-bold"><?= $error ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="bg-primary-container text-on-primary-container p-md rounded-xl mb-lg font-bold"><?= $success ?></div>
        <?php endif; ?>

        <!-- Change Password -->
        <div class="bg-white p-xl rounded-3xl shadow-sm border border-outline-variant mb-lg">
            <div class="flex items-center gap-sm mb-lg pb-md border-b border-outline-variant">
                <span class="material-symbols-outlined text-primary text-[28px]">lock</span>
                <div>
                    <h2 class="font-headline-sm text-on-surface">Ubah Password</h2>
                    <p class="text-xs text-on-surface-variant">Perbarui password untuk keamanan akun Anda.</p>
                </div>
            </div>

            <form method="POST" action="" class="space-y-md">
                <div>
                    <label class="block font-bold text-sm mb-xs">Password Saat Ini</label>
                    <input type="password" name="current_password" placeholder="••••••••"
                           required class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-sm mb-xs">Password Baru</label>
                    <input type="password" name="new_password" placeholder="••••••••"
                           required minlength="6" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                    <p class="text-xs text-on-surface-variant mt-xs">Minimal 6 karakter.</p>
                </div>
                <div>
                    <label class="block font-bold text-sm mb-xs">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" placeholder="••••••••"
                           required class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                </div>

                <div class="pt-md flex justify-end">
                    <button type="submit"
                            class="bg-primary text-on-primary px-xl py-md rounded-full font-bold shadow-lg active:scale-[0.98] transition-all">
                        Simpan Password
                    </button>
                </div>
            </form>
        </div>

        <!-- API Key Management -->
        <div class="bg-white p-xl rounded-3xl shadow-sm border border-outline-variant">
            <div class="flex items-center gap-sm mb-lg pb-md border-b border-outline-variant">
                <span class="material-symbols-outlined text-primary text-[28px]">key</span>
                <div>
                    <h2 class="font-headline-sm text-on-surface">API Key Pengguna</h2>
                    <p class="text-xs text-on-surface-variant">Gunakan API Key ini untuk mengakses data melalui endpoint REST API.</p>
                </div>
            </div>

            <div class="space-y-md">
                <div>
                    <label class="block font-bold text-sm mb-xs">API Key Anda</label>
                    <div class="flex gap-sm">
                        <input type="text" readonly id="api-key-input" 
                               value="<?= htmlspecialchars($user['api_key'] ?? 'Belum digenerate') ?>" 
                               class="flex-1 rounded-xl border-outline-variant bg-surface-container-low focus:ring-0 focus:border-outline-variant font-mono text-sm px-md py-sm">
                        <button type="button" onclick="copyApiKey()" 
                                class="bg-secondary text-on-secondary px-lg py-sm rounded-xl font-bold hover:bg-secondary-container transition-colors flex items-center gap-xs">
                            <span class="material-symbols-outlined text-[18px]">content_copy</span> Salin
                        </button>
                    </div>
                    <p class="text-xs text-outline mt-sm">Harap jaga kerahasiaan API Key Anda. Siapa pun yang memiliki kunci ini dapat mengakses data atas nama Anda.</p>
                </div>

                <form method="POST" action="" class="pt-md border-t border-outline-variant flex justify-between items-center">
                    <input type="hidden" name="action" value="generate_api_key">
                    <span class="text-xs text-on-surface-variant">Ingin mengganti API Key Anda?</span>
                    <button type="submit" onclick="return confirm('Apakah Anda yakin ingin mengganti API Key? Kunci lama tidak akan bisa digunakan lagi.')" 
                            class="bg-primary-container text-on-primary-container px-lg py-sm rounded-full font-bold hover:bg-primary/20 transition-all flex items-center gap-xs">
                        <span class="material-symbols-outlined text-[18px]">refresh</span> Generate API Key Baru
                    </button>
                </form>
            </div>
        </div>

        <script>
        function copyApiKey() {
            const copyText = document.getElementById("api-key-input");
            if (copyText.value === 'Belum digenerate') {
                alert('Silakan generate API Key terlebih dahulu.');
                return;
            }
            copyText.select();
            copyText.setSelectionRange(0, 99999); // For mobile devices
            navigator.clipboard.writeText(copyText.value).then(() => {
                alert("API Key berhasil disalin ke clipboard!");
            });
        }
        </script>
    </section>
</main>

<?php include 'partials/footer.php'; ?>
</body>
</html>
