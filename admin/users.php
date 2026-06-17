<?php
$basePath = '../';
session_start();
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$db = getDB();
$admin_id = $_SESSION['user']['id'];

$stmt = $db->query("SELECT id, name, email, role, created_at, api_key FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

$pageTitle = "Kelola Pengguna - DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include '../partials/head.php'; ?>
<body class="bg-surface text-on-surface">
<?php $activePage = 'admin-dashboard'; include '../partials/navbar.php'; ?>

<main class="max-w-container-max mx-auto px-lg py-xl min-h-screen">
    <div class="mb-lg">
        <a href="dashboard.php" class="text-primary flex items-center gap-xs hover:underline mb-md font-bold">
            <span class="material-symbols-outlined">arrow_back</span> Kembali ke Panel Admin
        </a>
        <div>
            <h1 class="font-headline-xl text-primary mb-xs">Kelola Pengguna</h1>
            <p class="text-on-surface-variant">Daftar pengguna terdaftar di sistem. Anda dapat merubah role atau menghapus akun.</p>
        </div>
    </div>

    <div class="overflow-x-auto bg-white rounded-3xl border border-outline-variant shadow-sm">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-surface-container-low border-b border-outline-variant">
                    <th class="p-lg font-bold text-on-surface-variant">Nama</th>
                    <th class="p-lg font-bold text-on-surface-variant">Email</th>
                    <th class="p-lg font-bold text-on-surface-variant">Role</th>
                    <th class="p-lg font-bold text-on-surface-variant">API Key</th>
                    <th class="p-lg font-bold text-on-surface-variant">Tanggal Terdaftar</th>
                    <th class="p-lg font-bold text-on-surface-variant text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr class="border-b border-outline-variant hover:bg-surface-container-lowest transition-colors">
                    <td class="p-lg font-bold text-on-surface">
                        <?= htmlspecialchars($u['name']) ?>
                    </td>
                    <td class="p-lg text-on-surface-variant">
                        <?= htmlspecialchars($u['email']) ?>
                    </td>
                    <td class="p-lg">
                        <span class="px-sm py-xs text-xs font-bold rounded-full <?= $u['role'] === 'admin' ? 'bg-primary/10 text-primary' : 'bg-secondary-container/20 text-secondary' ?>">
                            <?= strtoupper($u['role']) ?>
                        </span>
                    </td>
                    <td class="p-lg font-mono text-xs text-outline">
                        <?php if($u['api_key']): ?>
                            <?= substr($u['api_key'], 0, 10) ?>...
                        <?php else: ?>
                            <span class="italic text-outline">tidak ada</span>
                        <?php endif; ?>
                    </td>
                    <td class="p-lg text-sm text-on-surface-variant">
                        <?= date('d M Y H:i', strtotime($u['created_at'])) ?>
                    </td>
                    <td class="p-lg text-right">
                        <div class="flex items-center justify-end gap-sm">
                            <a href="edit-user.php?id=<?= $u['id'] ?>" class="p-xs text-secondary bg-secondary/10 rounded-lg hover:bg-secondary/20" title="Edit"><span class="material-symbols-outlined text-[20px]">edit</span></a>
                            
                            <?php if($u['id'] !== $admin_id): ?>
                                <a href="delete-user.php?id=<?= $u['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini? Semua resep dan ulasan mereka juga akan dihapus secara permanen.')" class="p-xs text-error bg-error/10 rounded-lg hover:bg-error/20" title="Hapus"><span class="material-symbols-outlined text-[20px]">delete</span></a>
                            <?php else: ?>
                                <span class="p-xs text-outline cursor-not-allowed bg-surface-container rounded-lg" title="Anda tidak bisa menghapus diri sendiri"><span class="material-symbols-outlined text-[20px]">block</span></span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<?php include '../partials/footer.php'; ?>
</body>
</html>
