<?php
$basePath = '../';
session_start();
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$db = getDB();
$stmt = $db->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

$pageTitle = "Kelola Kategori - DapurCari";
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
        <div class="flex justify-between items-center">
            <div>
                <h1 class="font-headline-xl text-primary mb-xs">Kelola Kategori</h1>
                <p class="text-on-surface-variant">Tambahkan, ubah, atau hapus kategori hidangan.</p>
            </div>
            <a href="create-category.php" class="bg-primary text-on-primary px-xl py-md rounded-full font-bold flex items-center gap-sm active:scale-95 transition-transform">
                <span class="material-symbols-outlined">add</span> Tambah Kategori
            </a>
        </div>
    </div>

    <?php if(empty($categories)): ?>
        <div class="text-center py-20 bg-white rounded-3xl border border-outline-variant shadow-sm">
            <span class="material-symbols-outlined text-[80px] text-outline mb-md">category</span>
            <p class="text-on-surface-variant text-lg">Belum ada kategori yang dibuat.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto bg-white rounded-3xl border border-outline-variant shadow-sm">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="p-lg font-bold text-on-surface-variant">Icon</th>
                        <th class="p-lg font-bold text-on-surface-variant">Nama Kategori</th>
                        <th class="p-lg font-bold text-on-surface-variant">Slug</th>
                        <th class="p-lg font-bold text-on-surface-variant text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($categories as $cat): ?>
                    <tr class="border-b border-outline-variant hover:bg-surface-container-lowest transition-colors">
                        <td class="p-lg">
                            <span class="material-symbols-outlined text-primary"><?= htmlspecialchars($cat['icon'] ?? 'category') ?></span>
                        </td>
                        <td class="p-lg font-bold text-on-surface">
                            <?= htmlspecialchars($cat['name']) ?>
                        </td>
                        <td class="p-lg font-mono text-sm text-on-surface-variant">
                            <?= htmlspecialchars($cat['slug']) ?>
                        </td>
                        <td class="p-lg text-right">
                            <div class="flex items-center justify-end gap-sm">
                                <a href="edit-category.php?id=<?= $cat['id'] ?>" class="p-xs text-secondary bg-secondary/10 rounded-lg hover:bg-secondary/20" title="Edit"><span class="material-symbols-outlined text-[20px]">edit</span></a>
                                <a href="delete-category.php?id=<?= $cat['id'] ?>" onclick="return confirm('Yakin ingin menghapus kategori ini? Semua resep dalam kategori ini akan terpengaruh.')" class="p-xs text-error bg-error/10 rounded-lg hover:bg-error/20" title="Hapus"><span class="material-symbols-outlined text-[20px]">delete</span></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php include '../partials/footer.php'; ?>
</body>
</html>
