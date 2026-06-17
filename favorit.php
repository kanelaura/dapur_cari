<?php
session_start();
if(!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}
require_once 'config/db.php';
require_once 'config/functions.php';
$db = getDB();
$user = $_SESSION['user'];

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'favorit';

if (isset($_GET['hapus'])) {
    $hapus = (int)$_GET['hapus'];
    $stmt = $db->prepare("DELETE FROM favorites WHERE user_id = ? AND recipe_id = ?");
    $stmt->execute([$user['id'], $hapus]);
    header('Location: favorit.php?tab=favorit');
    exit;
}

$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'terbaru';

// --- Favorites ---
$sql = "SELECT r.* FROM favorites f 
        JOIN recipes r ON f.recipe_id = r.id 
        WHERE f.user_id = ?";
$params = [$user['id']];

if ($cari !== '') {
    $sql .= " AND r.title LIKE ?";
    $params[] = "%$cari%";
}

if ($sort === 'populer') {
    $sql .= " ORDER BY r.rating_count DESC";
} elseif ($sort === 'nama') {
    $sql .= " ORDER BY r.title ASC";
} else {
    $sql .= " ORDER BY f.created_at DESC";
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$favorites = $stmt->fetchAll();

foreach ($favorites as &$fav) {
    $stmt_tags = $db->prepare("SELECT tag FROM recipe_tags WHERE recipe_id = ?");
    $stmt_tags->execute([$fav['id']]);
    $fav['tags'] = $stmt_tags->fetchAll(PDO::FETCH_COLUMN) ?: [];
}
unset($fav);

// --- Viewing History (recipes the user has rated or favorited, most recent first) ---
// Wrap in subquery to avoid DISTINCT + ORDER BY column-not-in-SELECT conflict in MySQL
$stmt_history = $db->prepare(
    "SELECT * FROM (
        SELECT r.*, MAX(COALESCE(f.created_at, rt.created_at)) AS last_seen
        FROM recipes r
        LEFT JOIN favorites f  ON f.recipe_id  = r.id AND f.user_id  = ?
        LEFT JOIN ratings  rt ON rt.recipe_id = r.id AND rt.user_id = ?
        WHERE f.user_id = ? OR rt.user_id = ?
        GROUP BY r.id
     ) sub
     ORDER BY last_seen DESC
     LIMIT 12"
);
$stmt_history->execute([$user['id'], $user['id'], $user['id'], $user['id']]);
$history = $stmt_history->fetchAll();

foreach ($history as &$h) {
    $stmt_tags = $db->prepare("SELECT tag FROM recipe_tags WHERE recipe_id = ?");
    $stmt_tags->execute([$h['id']]);
    $h['tags'] = $stmt_tags->fetchAll(PDO::FETCH_COLUMN) ?: [];
}
unset($h);

// Build a fast lookup: Set of recipe IDs the user has favorited
$stmt_fav_ids = $db->prepare("SELECT recipe_id FROM favorites WHERE user_id = ?");
$stmt_fav_ids->execute([$user['id']]);
$fav_ids = array_flip($stmt_fav_ids->fetchAll(PDO::FETCH_COLUMN)); // use array_flip for O(1) isset()

$pageTitle = "DapurCari - Resep Favorit Saya";
?>
<!DOCTYPE html>
<html lang="id">
<?php include 'partials/head.php'; ?>
<style>
    body { background-color: #fcf9f8; }
    .recipe-card-shadow { box-shadow: 0 4px 20px rgba(232, 98, 26, 0.08); }
</style>
<body class="font-body-md text-on-surface">

<?php $activePage = 'favorit'; include 'partials/navbar.php'; ?>

<main class="max-w-container-max mx-auto px-lg py-xl flex flex-col md:flex-row gap-xl min-h-screen">

<!-- Sidebar — two tabs only -->
<aside class="w-full md:w-60 flex-shrink-0">
    <nav class="bg-white rounded-2xl overflow-hidden recipe-card-shadow sticky top-24">
        <a href="favorit.php?tab=favorit"
           class="flex items-center gap-md px-lg py-md transition-colors
                  <?= $tab === 'favorit'
                      ? 'bg-primary-container text-on-primary-container font-bold border-l-4 border-primary'
                      : 'text-on-surface-variant hover:bg-surface-container border-l-4 border-transparent' ?>">
            <span class="material-symbols-outlined <?= $tab === 'favorit' ? 'fill-1' : '' ?>">favorite</span>
            <span class="font-label-md text-label-md">Resep Favorit</span>
            <span class="ml-auto bg-primary/10 text-primary text-xs font-bold px-sm py-[2px] rounded-full"><?= count($favorites) ?></span>
        </a>
        <a href="favorit.php?tab=riwayat"
           class="flex items-center gap-md px-lg py-md transition-colors
                  <?= $tab === 'riwayat'
                      ? 'bg-primary-container text-on-primary-container font-bold border-l-4 border-primary'
                      : 'text-on-surface-variant hover:bg-surface-container border-l-4 border-transparent' ?>">
            <span class="material-symbols-outlined <?= $tab === 'riwayat' ? 'fill-1' : '' ?>">history</span>
            <span class="font-label-md text-label-md">Riwayat Dilihat</span>
            <span class="ml-auto bg-primary/10 text-primary text-xs font-bold px-sm py-[2px] rounded-full"><?= count($history) ?></span>
        </a>
    </nav>
</aside>

<!-- Main Content -->
<section class="flex-1 min-w-0">

<?php if ($tab === 'favorit'): ?>
<!-- ===== FAVORITES TAB ===== -->
<div class="flex flex-col md:flex-row md:items-end justify-between gap-md mb-xl">
    <div>
        <h1 class="font-headline-xl text-headline-xl text-primary mb-xs">Resep Favorit Saya</h1>
        <p class="font-body-lg text-body-lg text-on-surface-variant">Menyimpan <?= count($favorites) ?> resep lezat untuk dicoba.</p>
    </div>
</div>

<!-- Search & Sort -->
<form action="favorit.php" method="GET" class="flex flex-col sm:flex-row gap-md mb-lg">
<input type="hidden" name="tab" value="favorit">
<div class="relative flex-1">
    <span class="material-symbols-outlined absolute left-md top-1/2 -translate-y-1/2 text-primary">search</span>
    <input name="cari" value="<?= htmlspecialchars($cari) ?>" class="w-full pl-[48px] pr-md py-md bg-[#FFF0E0] border-none rounded-full focus:ring-2 focus:ring-primary font-body-md placeholder:text-outline" placeholder="Cari di favorit..." type="text"/>
</div>
<div class="relative min-w-[160px]">
    <span class="material-symbols-outlined absolute left-md top-1/2 -translate-y-1/2 text-on-surface-variant">sort</span>
    <select name="sort" onchange="this.form.submit()" class="w-full pl-[48px] pr-md py-md bg-surface-container-low border-none rounded-full focus:ring-2 focus:ring-primary font-label-md appearance-none cursor-pointer">
        <option value="terbaru" <?= $sort == 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
        <option value="nama"    <?= $sort == 'nama'    ? 'selected' : '' ?>>Nama (A-Z)</option>
        <option value="populer" <?= $sort == 'populer' ? 'selected' : '' ?>>Paling Populer</option>
    </select>
</div>
</form>

<!-- Recipe Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-lg">
<?php foreach ($favorites as $fav): ?>
<div class="bg-white rounded-xl overflow-hidden recipe-card-shadow group transition-all hover:-translate-y-1">
    <div class="relative h-48">
        <a href="detail.php?id=<?= $fav['id'] ?>">
            <img alt="<?= htmlspecialchars($fav['title']) ?>" class="w-full h-full object-cover" src="<?= htmlspecialchars($fav['image']) ?>"/>
        </a>
        <button data-recipe-id="<?= $fav['id'] ?>" class="btn-favorite absolute top-md right-md bg-white/90 backdrop-blur-sm px-md py-sm rounded-full text-primary hover:scale-105 transition-all flex items-center gap-xs shadow-sm">
            <span class="material-symbols-outlined text-[18px] fill-1">favorite</span>
            <span class="font-label-md font-bold favorite-text hidden md:inline">Tersimpan</span>
        </button>
    </div>
    <div class="p-md">
        <h3 class="font-headline-sm text-headline-sm text-on-surface mb-sm">
            <a href="detail.php?id=<?= $fav['id'] ?>"><?= htmlspecialchars($fav['title']) ?></a>
        </h3>
        <div class="flex flex-wrap gap-xs mb-md">
            <?php foreach ($fav['tags'] as $tag): ?>
            <span class="px-sm py-1 bg-[#F4A26126] text-on-surface-variant rounded-full text-xs font-bold uppercase tracking-wider"><?= htmlspecialchars($tag) ?></span>
            <?php endforeach; ?>
        </div>
        <a href="favorit.php?hapus=<?= $fav['id'] ?>&tab=favorit" class="block w-full text-center py-sm border border-primary text-primary rounded-full font-label-md hover:bg-primary/5 transition-colors active:scale-95">
            Hapus dari Favorit
        </a>
    </div>
</div>
<?php endforeach; ?>

<?php if (empty($favorites)): ?>
<div class="col-span-1 md:col-span-2 lg:col-span-3 text-center py-xl">
    <span class="material-symbols-outlined text-[64px] text-outline mb-md block">favorite_border</span>
    <p class="text-on-surface-variant">Belum ada resep favorit. Jelajahi resep dan simpan favoritmu!</p>
</div>
<?php endif; ?>
</div>

<?php else: ?>
<!-- ===== HISTORY TAB ===== -->
<div class="mb-xl">
    <h1 class="font-headline-xl text-headline-xl text-primary mb-xs">Riwayat Dilihat</h1>
    <p class="font-body-lg text-body-lg text-on-surface-variant">Resep yang pernah kamu beri rating atau simpan.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-lg">
<?php foreach ($history as $h): ?>
<div class="bg-white rounded-xl overflow-hidden recipe-card-shadow group transition-all hover:-translate-y-1">
    <div class="relative h-48">
        <a href="detail.php?id=<?= $h['id'] ?>">
            <img alt="<?= htmlspecialchars($h['title']) ?>" class="w-full h-full object-cover" src="<?= htmlspecialchars($h['image']) ?>"/>
        </a>
        <?php $is_fav = isset($fav_ids[$h['id']]); ?>
        <button data-recipe-id="<?= $h['id'] ?>" class="btn-favorite absolute top-md right-md bg-white/90 backdrop-blur-sm px-md py-sm rounded-full shadow-sm hover:scale-105 transition-all flex items-center gap-xs <?= $is_fav ? 'text-primary' : 'text-on-surface-variant hover:text-primary' ?>">
            <span class="material-symbols-outlined text-[18px] <?= $is_fav ? 'fill-1' : '' ?>">favorite</span>
            <span class="font-label-md font-bold favorite-text hidden md:inline"><?= $is_fav ? 'Tersimpan' : 'Simpan' ?></span>
        </button>
    </div>
    <div class="p-md">
        <span class="text-xs font-bold text-primary bg-primary/10 px-sm py-[2px] rounded-full"><?= htmlspecialchars($h['category']) ?></span>
        <h3 class="font-headline-sm text-headline-sm text-on-surface mt-sm mb-sm">
            <a href="detail.php?id=<?= $h['id'] ?>"><?= htmlspecialchars($h['title']) ?></a>
        </h3>
        <div class="flex flex-wrap gap-xs mb-md">
            <?php foreach ($h['tags'] as $tag): ?>
            <span class="px-sm py-1 bg-[#F4A26126] text-on-surface-variant rounded-full text-xs font-bold uppercase tracking-wider"><?= htmlspecialchars($tag) ?></span>
            <?php endforeach; ?>
        </div>
        <div class="flex items-center justify-between text-sm text-on-surface-variant">
            <div class="flex items-center gap-xs">
                <span class="material-symbols-outlined text-[16px]">schedule</span>
                <?= ($h['prep_time'] + $h['cook_time']) ?> Menit
            </div>
            <div class="flex items-center gap-xs text-[#F4A261] font-bold">
                <span class="material-symbols-outlined text-[16px] fill-1">star</span>
                <?= formatRating($h['rating_avg']) ?>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php if (empty($history)): ?>
<div class="col-span-1 md:col-span-2 lg:col-span-3 text-center py-xl">
    <span class="material-symbols-outlined text-[64px] text-outline mb-md block">history</span>
    <p class="text-on-surface-variant">Belum ada riwayat. Mulai jelajahi resep!</p>
</div>
<?php endif; ?>
</div>

<?php endif; ?>

</section>
</main>

<?php include 'partials/footer.php'; ?>

<script>
  document.querySelectorAll('.btn-favorite').forEach(btn => {
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const res = await fetch('api/toggle-favorite.php', {
        method:'POST', body: (() => { const f=new FormData(); f.append('recipe_id',btn.dataset.recipeId); return f; })()
      });
      const data = await res.json();
      if(!data.success && data.message === 'Login diperlukan') window.location='auth.php';

      const icon = btn.querySelector('.material-symbols-outlined');
      const text = btn.querySelector('.favorite-text');

      if(data.action === 'added') {
          icon.classList.add('fill-1');
          btn.classList.add('text-primary');
          btn.classList.remove('text-on-surface-variant');
          if(text) text.innerText = 'Tersimpan';
      } else {
          icon.classList.remove('fill-1');
          btn.classList.remove('text-primary');
          btn.classList.add('text-on-surface-variant');
          if(text) text.innerText = 'Simpan';
      }
    });
  });
</script>

</body>
</html>
