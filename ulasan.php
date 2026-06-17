<?php
session_start();
if(!isset($_SESSION['user'])) { header('Location: auth.php'); exit; }
require_once 'config/db.php';
require_once 'config/functions.php';

$db      = getDB();
$user_id = $_SESSION['user']['id'];
$admin   = isAdmin();

// Handle Delete Rating
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $review_id = (int)($_GET['id'] ?? 0);
    if ($review_id > 0) {
        $stmt = $db->prepare("SELECT * FROM ratings WHERE id = ?");
        $stmt->execute([$review_id]);
        $rev = $stmt->fetch();
        if ($rev && ($admin || $rev['user_id'] == $user_id)) {
            try {
                $db->beginTransaction();
                
                // Delete review
                $stmt = $db->prepare("DELETE FROM ratings WHERE id = ?");
                $stmt->execute([$review_id]);
                
                // Recalculate stats
                $recipe_id = $rev['recipe_id'];
                $stmt = $db->prepare("SELECT AVG(score) as avg, COUNT(id) as count FROM ratings WHERE recipe_id = ?");
                $stmt->execute([$recipe_id]);
                $stats = $stmt->fetch();
                
                $new_avg = $stats['avg'] ? (float)$stats['avg'] : 0.0;
                $new_count = (int)$stats['count'];
                
                $stmt = $db->prepare("UPDATE recipes SET rating_avg = ?, rating_count = ? WHERE id = ?");
                $stmt->execute([$new_avg, $new_count, $recipe_id]);
                
                $db->commit();
                header("Location: ulasan.php");
                exit;
            } catch(Exception $e) {
                if ($db->inTransaction()) $db->rollBack();
                $error = "Gagal menghapus ulasan: " . $e->getMessage();
            }
        }
    }
}

// Handle Edit Rating
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $review_id = (int)($_POST['id'] ?? 0);
    $score = (int)($_POST['score'] ?? 0);
    $comment = sanitize($_POST['comment'] ?? '');
    
    if ($review_id > 0 && $score >= 1 && $score <= 5) {
        $stmt = $db->prepare("SELECT * FROM ratings WHERE id = ?");
        $stmt->execute([$review_id]);
        $rev = $stmt->fetch();
        if ($rev && ($admin || $rev['user_id'] == $user_id)) {
            try {
                $db->beginTransaction();
                
                // Update review
                $stmt = $db->prepare("UPDATE ratings SET score = ?, comment = ? WHERE id = ?");
                $stmt->execute([$score, $comment, $review_id]);
                
                // Recalculate stats
                $recipe_id = $rev['recipe_id'];
                $stmt = $db->prepare("SELECT AVG(score) as avg, COUNT(id) as count FROM ratings WHERE recipe_id = ?");
                $stmt->execute([$recipe_id]);
                $stats = $stmt->fetch();
                
                $new_avg = $stats['avg'] ? (float)$stats['avg'] : 0.0;
                $new_count = (int)$stats['count'];
                
                $stmt = $db->prepare("UPDATE recipes SET rating_avg = ?, rating_count = ? WHERE id = ?");
                $stmt->execute([$new_avg, $new_count, $recipe_id]);
                
                $db->commit();
                header("Location: ulasan.php");
                exit;
            } catch(Exception $e) {
                if ($db->inTransaction()) $db->rollBack();
                $error = "Gagal memperbarui ulasan: " . $e->getMessage();
            }
        }
    }
}

if ($admin) {
    // Admin: see ALL reviews from all users
    $stmt = $db->prepare(
        "SELECT rt.id, rt.score, rt.comment, rt.created_at,
                r.id AS recipe_id, r.title, r.image, r.category,
                rt.user_id AS reviewer_id, u.name AS reviewer_name, u.email AS reviewer_email, u.avatar AS reviewer_avatar
         FROM ratings rt
         JOIN recipes r ON r.id = rt.recipe_id
         JOIN users   u ON u.id = rt.user_id
         ORDER BY rt.created_at DESC"
    );
    $stmt->execute();
} else {
    // Regular user: own reviews only
    $stmt = $db->prepare(
        "SELECT rt.id, rt.score, rt.comment, rt.created_at,
                r.id AS recipe_id, r.title, r.image, r.category,
                rt.user_id AS reviewer_id
         FROM ratings rt
         JOIN recipes r ON r.id = rt.recipe_id
         WHERE rt.user_id = ?
         ORDER BY rt.created_at DESC"
    );
    $stmt->execute([$user_id]);
}

$reviews = $stmt->fetchAll();

// Stats
$total   = count($reviews);
$avg     = $total ? array_sum(array_column($reviews, 'score')) / $total : 0;
$dist    = array_fill(1, 5, 0);
foreach($reviews as $r) $dist[$r['score']]++;

$pageTitle = $admin ? "Monitor Ulasan - DapurCari" : "Ulasan Saya - DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include 'partials/head.php'; ?>
<style>body { background-color: #fcf9f8; }</style>
<body class="font-body-md text-on-surface">
<?php $activePage = 'ulasan'; include 'partials/navbar.php'; ?>

<main class="max-w-container-max mx-auto px-lg py-xl min-h-screen">

    <!-- Header -->
    <div class="mb-xl">
        <?php if($admin): ?>
        <div class="inline-flex items-center gap-xs bg-primary/10 text-primary px-md py-xs rounded-full text-sm font-bold mb-sm">
            <span class="material-symbols-outlined text-[16px]">admin_panel_settings</span> Mode Admin
        </div>
        <h1 class="font-headline-xl text-headline-xl text-primary mb-xs">Monitor Ulasan Pengguna</h1>
        <p class="text-on-surface-variant">Pantau seluruh ulasan yang diberikan pengguna untuk resep DapurCari.</p>
        <?php else: ?>
        <h1 class="font-headline-xl text-headline-xl text-primary mb-xs">Ulasan Saya</h1>
        <p class="text-on-surface-variant">Semua ulasan yang telah kamu berikan untuk resep-resep DapurCari.</p>
        <?php endif; ?>
    </div>

    <?php if(empty($reviews)): ?>
    <div class="text-center py-20 bg-white rounded-3xl border border-outline-variant shadow-sm">
        <span class="material-symbols-outlined text-[80px] text-outline mb-md block">rate_review</span>
        <h2 class="font-headline-md text-on-surface mb-sm"><?= $admin ? 'Belum Ada Ulasan' : 'Belum Ada Ulasan' ?></h2>
        <p class="text-on-surface-variant mb-xl"><?= $admin ? 'Belum ada pengguna yang memberikan ulasan.' : 'Kamu belum memberikan ulasan apapun. Coba masak dan beri rating sebuah resep!' ?></p>
        <?php if(!$admin): ?>
        <a href="index.php" class="bg-primary text-on-primary px-xl py-md rounded-full font-bold hover:opacity-90 transition-opacity active:scale-95">Jelajahi Resep</a>
        <?php endif; ?>
    </div>

    <?php else: ?>

    <!-- Stats bar -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-md mb-xl">
        <div class="bg-white rounded-2xl p-lg text-center shadow-sm border border-outline-variant">
            <p class="text-[36px] font-bold text-primary leading-none"><?= $total ?></p>
            <p class="text-on-surface-variant text-sm mt-xs"><?= $admin ? 'Total Semua Ulasan' : 'Total Ulasan' ?></p>
        </div>
        <div class="bg-white rounded-2xl p-lg text-center shadow-sm border border-outline-variant">
            <p class="text-[36px] font-bold text-[#F4A261] leading-none"><?= number_format($avg, 1) ?></p>
            <p class="text-on-surface-variant text-sm mt-xs">Rata-rata Rating</p>
        </div>
        <?php if($admin): ?>
        <div class="bg-white rounded-2xl p-lg text-center shadow-sm border border-outline-variant">
            <?php
            $unique_users = count(array_unique(array_column($reviews, 'reviewer_id')));
            $unique_recipes = count(array_unique(array_column($reviews, 'recipe_id')));
            ?>
            <p class="text-[36px] font-bold text-secondary leading-none"><?= $unique_users ?></p>
            <p class="text-on-surface-variant text-sm mt-xs">Pengguna Aktif</p>
        </div>
        <div class="bg-white rounded-2xl p-lg text-center shadow-sm border border-outline-variant">
            <p class="text-[36px] font-bold text-secondary leading-none"><?= $unique_recipes ?></p>
            <p class="text-on-surface-variant text-sm mt-xs">Resep Diulas</p>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-2xl p-lg text-center shadow-sm border border-outline-variant col-span-2">
            <p class="text-sm font-bold text-on-surface mb-sm">Distribusi Bintang</p>
            <div class="space-y-xs">
                <?php for($i = 5; $i >= 1; $i--): $pct = $total ? round($dist[$i] / $total * 100) : 0; ?>
                <div class="flex items-center gap-sm text-xs">
                    <span class="w-4 text-right text-on-surface-variant font-bold"><?= $i ?></span>
                    <div class="w-[70px] flex items-center gap-0 text-[#F4A261] flex-shrink-0">
                        <?php for($s = 1; $s <= $i; $s++): ?>
                        <span class="material-symbols-outlined text-[14px] fill-1">star</span>
                        <?php endfor; ?>
                    </div>
                    <div class="flex-1 bg-outline-variant rounded-full h-2 overflow-hidden">
                        <div class="bg-[#F4A261] h-full rounded-full" style="width:<?= $pct ?>%"></div>
                    </div>
                    <span class="w-6 text-on-surface-variant"><?= $dist[$i] ?></span>
                </div>
                <?php endfor; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Star distribution for admin (full width) -->
    <?php if($admin): ?>
    <div class="bg-white rounded-2xl p-lg shadow-sm border border-outline-variant mb-xl">
        <p class="text-sm font-bold text-on-surface mb-sm">Distribusi Bintang (Semua Ulasan)</p>
        <div class="space-y-xs">
            <?php for($i = 5; $i >= 1; $i--): $pct = $total ? round($dist[$i] / $total * 100) : 0; ?>
            <div class="flex items-center gap-sm text-sm">
                <span class="w-4 text-right text-on-surface-variant font-bold"><?= $i ?></span>
                <div class="w-[80px] flex items-center gap-0 text-[#F4A261] flex-shrink-0">
                    <?php for($s = 1; $s <= $i; $s++): ?>
                    <span class="material-symbols-outlined text-[16px] fill-1">star</span>
                    <?php endfor; ?>
                </div>
                <div class="flex-1 bg-outline-variant rounded-full h-3 overflow-hidden">
                    <div class="bg-[#F4A261] h-full rounded-full transition-all" style="width:<?= $pct ?>%"></div>
                </div>
                <span class="w-8 text-on-surface-variant text-xs"><?= $dist[$i] ?></span>
                <span class="w-10 text-xs text-primary font-bold"><?= $pct ?>%</span>
            </div>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Reviews list -->
    <div class="space-y-lg">
        <?php foreach($reviews as $rev): ?>
        <div class="bg-white rounded-2xl overflow-hidden shadow-sm border border-outline-variant flex flex-col md:flex-row">

            <!-- Recipe thumbnail -->
            <a href="detail.php?id=<?= $rev['recipe_id'] ?>" class="md:w-48 flex-shrink-0">
                <img src="<?= htmlspecialchars($rev['image']) ?>"
                     alt="<?= htmlspecialchars($rev['title']) ?>"
                     class="w-full h-40 md:h-full object-cover hover:opacity-90 transition-opacity">
            </a>

            <!-- Review body -->
            <div class="flex-1 p-lg flex flex-col gap-sm">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-sm">
                    <div class="flex-1">
                        <!-- Reviewer info (admin only) -->
                        <?php if($admin): ?>
                        <div class="flex items-center gap-sm mb-sm">
                            <?php
                            $rv_avatar = $rev['reviewer_avatar'] ?? null;
                            $rv_av_url = $rv_avatar
                                ? (str_starts_with($rv_avatar,'http') ? $rv_avatar : '/'.$rv_avatar)
                                : 'https://ui-avatars.com/api/?name='.urlencode($rev['reviewer_name']).'&background=A03C00&color=fff&size=40';
                            ?>
                            <img src="<?= htmlspecialchars($rv_av_url) ?>"
                                 alt="<?= htmlspecialchars($rev['reviewer_name']) ?>"
                                 class="w-8 h-8 rounded-full object-cover border-2 border-primary/20">
                            <div>
                                <p class="font-bold text-sm text-on-surface leading-none"><?= htmlspecialchars($rev['reviewer_name']) ?></p>
                                <p class="text-xs text-on-surface-variant"><?= htmlspecialchars($rev['reviewer_email']) ?></p>
                            </div>
                            <span class="ml-auto text-xs bg-surface-container px-sm py-[2px] rounded-full text-on-surface-variant">Pengguna</span>
                        </div>
                        <?php endif; ?>

                        <span class="text-xs font-bold text-primary bg-primary/10 px-sm py-[2px] rounded-full"><?= htmlspecialchars($rev['category']) ?></span>
                        <h3 class="font-headline-sm text-on-surface mt-xs">
                            <a href="detail.php?id=<?= $rev['recipe_id'] ?>" class="hover:text-primary transition-colors">
                                <?= htmlspecialchars($rev['title']) ?>
                            </a>
                        </h3>
                    </div>
                    <!-- Stars -->
                    <div class="flex items-center gap-[2px] flex-shrink-0">
                        <?php for($s = 1; $s <= 5; $s++): ?>
                        <span class="material-symbols-outlined text-[20px] <?= $s <= $rev['score'] ? 'text-[#F4A261] fill-1' : 'text-outline' ?>">star</span>
                        <?php endfor; ?>
                        <span class="ml-xs font-bold text-on-surface"><?= $rev['score'] ?>/5</span>
                    </div>
                </div>

                <!-- Comment Display and Edit Form -->
                <div id="review-display-<?= $rev['id'] ?>" class="space-y-sm">
                    <?php if($rev['comment']): ?>
                    <p class="text-on-surface-variant bg-surface-container-low rounded-xl px-md py-sm italic text-sm">
                        "<?= htmlspecialchars($rev['comment']) ?>"
                    </p>
                    <?php else: ?>
                    <p class="text-outline text-sm italic">Tidak ada komentar.</p>
                    <?php endif; ?>

                    <!-- Meta & Actions -->
                    <div class="flex items-center justify-between mt-auto pt-sm border-t border-outline-variant">
                        <span class="text-xs text-on-surface-variant flex items-center gap-xs">
                            <span class="material-symbols-outlined text-[14px]">schedule</span>
                            <?= timeAgo($rev['created_at']) ?>
                        </span>
                        <div class="flex items-center gap-md">
                            <button type="button" onclick="toggleEditForm(<?= $rev['id'] ?>)" class="text-xs text-secondary font-bold flex items-center gap-xs hover:underline">
                                <span class="material-symbols-outlined text-[14px]">edit</span> Edit
                            </button>
                            <a href="ulasan.php?action=delete&id=<?= $rev['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus ulasan ini?')" class="text-xs text-error font-bold flex items-center gap-xs hover:underline">
                                <span class="material-symbols-outlined text-[14px]">delete</span> Hapus
                            </a>
                            <a href="detail.php?id=<?= $rev['recipe_id'] ?>"
                               class="text-xs text-primary font-bold flex items-center gap-xs hover:underline">
                                Lihat Resep <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Hidden Edit Form -->
                <div id="review-edit-form-<?= $rev['id'] ?>" class="hidden mt-sm p-md bg-surface-container rounded-2xl border border-outline-variant">
                    <form method="POST" action="" class="space-y-md">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?= $rev['id'] ?>">
                        
                        <div class="flex flex-col sm:flex-row gap-md sm:items-center">
                            <div class="flex-shrink-0">
                                <label class="block font-bold text-xs mb-xs text-on-surface-variant">Rating Bintang:</label>
                                <select name="score" class="rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary text-sm px-md py-sm">
                                    <option value="5" <?= $rev['score'] == 5 ? 'selected' : '' ?>>⭐⭐⭐⭐⭐ (5)</option>
                                    <option value="4" <?= $rev['score'] == 4 ? 'selected' : '' ?>>⭐⭐⭐⭐ (4)</option>
                                    <option value="3" <?= $rev['score'] == 3 ? 'selected' : '' ?>>⭐⭐⭐ (3)</option>
                                    <option value="2" <?= $rev['score'] == 2 ? 'selected' : '' ?>>⭐⭐ (2)</option>
                                    <option value="1" <?= $rev['score'] == 1 ? 'selected' : '' ?>>⭐ (1)</option>
                                </select>
                            </div>
                            <div class="flex-1">
                                <label class="block font-bold text-xs mb-xs text-on-surface-variant">Ulasan Anda:</label>
                                <textarea name="comment" rows="2" required class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary p-sm text-sm"><?= htmlspecialchars($rev['comment'] ?? '') ?></textarea>
                            </div>
                        </div>
                        
                        <div class="flex justify-end gap-sm pt-sm border-t border-outline-variant">
                            <button type="button" onclick="toggleEditForm(<?= $rev['id'] ?>)" class="px-md py-xs bg-white text-on-surface border border-outline-variant rounded-full text-xs font-bold hover:bg-surface-container-low transition-colors">Batal</button>
                            <button type="submit" class="px-md py-xs bg-primary text-on-primary rounded-full text-xs font-bold hover:opacity-95 transition-opacity">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</main>

<?php include 'partials/footer.php'; ?>
<script>
function toggleEditForm(id) {
    const displayDiv = document.getElementById('review-display-' + id);
    const formDiv = document.getElementById('review-edit-form-' + id);
    if (displayDiv && formDiv) {
        displayDiv.classList.toggle('hidden');
        formDiv.classList.toggle('hidden');
    }
}
</script>
</body>
</html>
