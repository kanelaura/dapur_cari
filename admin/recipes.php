<?php
$basePath = '../';
session_start();
if(!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit; }
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$db = getDB();
$user_id = $_SESSION['user']['id'];

$stmt = $db->prepare("SELECT id, title, category, rating_avg, created_at, image FROM recipes WHERE author_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$recipes = $stmt->fetchAll();

$pageTitle = "DapurCari - Resep Saya";
?>
<!DOCTYPE html>
<html lang="id">
<?php include '../partials/head.php'; ?>
<body class="bg-surface text-on-surface">
<?php $activePage = 'my-recipes'; include '../partials/navbar.php'; ?>

<main class="max-w-container-max mx-auto px-lg py-xl min-h-screen">
    <div class="flex justify-between items-center mb-xl">
        <div>
            <h1 class="font-headline-xl text-primary mb-xs">Resep Saya</h1>
            <p class="text-on-surface-variant">Kelola resep yang telah dibagikan.</p>
        </div>
        <a href="create-recipe.php" class="bg-primary text-on-primary px-xl py-md rounded-full font-bold flex items-center gap-sm active:scale-95 transition-transform">
            <span class="material-symbols-outlined">add</span> Buat Resep
        </a>
    </div>

    <?php if(empty($recipes)): ?>
        <div class="text-center py-20 bg-surface-container-low rounded-2xl">
            <span class="material-symbols-outlined text-[80px] text-outline mb-md">restaurant_menu</span>
            <p class="text-on-surface-variant text-lg">Anda belum membuat resep apapun.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto bg-white rounded-2xl shadow-sm border border-outline-variant">
            <table class="w-full text-left border-collapse min-w-[800px]">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="p-md font-bold text-on-surface-variant">Resep</th>
                        <th class="p-md font-bold text-on-surface-variant">Kategori</th>
                        <th class="p-md font-bold text-on-surface-variant">Rating</th>
                        <th class="p-md font-bold text-on-surface-variant">Tanggal Dibuat</th>
                        <th class="p-md font-bold text-on-surface-variant text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recipes as $r): ?>
                    <tr class="border-b border-outline-variant hover:bg-surface-container-lowest transition-colors">
                        <td class="p-md">
                            <div class="flex items-center gap-md">
                                <img src="../<?= htmlspecialchars($r['image']) ?>" class="w-16 h-16 rounded-lg object-cover" alt="Image">
                                <span class="font-bold"><?= htmlspecialchars($r['title']) ?></span>
                            </div>
                        </td>
                        <td class="p-md"><?= htmlspecialchars($r['category']) ?></td>
                        <td class="p-md">
                            <div class="flex items-center gap-xs text-[#FFB000]">
                                <span class="material-symbols-outlined text-[18px] fill-1">star</span>
                                <span class="font-bold text-on-surface"><?= formatRating($r['rating_avg']) ?></span>
                            </div>
                        </td>
                        <td class="p-md"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                        <td class="p-md text-right">
                            <div class="flex items-center justify-end gap-sm">
                                <a href="../detail.php?id=<?= $r['id'] ?>" class="p-xs text-primary bg-primary/10 rounded-lg hover:bg-primary/20" title="Lihat"><span class="material-symbols-outlined text-[20px]">visibility</span></a>
                                <a href="edit-recipe.php?id=<?= $r['id'] ?>" class="p-xs text-secondary bg-secondary/10 rounded-lg hover:bg-secondary/20" title="Edit"><span class="material-symbols-outlined text-[20px]">edit</span></a>
                                <a href="delete-recipe.php?id=<?= $r['id'] ?>" onclick="return confirm('Yakin ingin menghapus resep ini?')" class="p-xs text-error bg-error/10 rounded-lg hover:bg-error/20" title="Hapus"><span class="material-symbols-outlined text-[20px]">delete</span></a>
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
