<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}
require_once 'config/db.php';
require_once 'config/functions.php';
$db = getDB();

$query = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : [];
$waktu = isset($_GET['waktu']) ? $_GET['waktu'] : [];
$kesulitan = isset($_GET['kesulitan']) ? $_GET['kesulitan'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'relevan';

$sql = "SELECT r.id, r.title, r.category, r.prep_time + r.cook_time AS total_time, 
               r.difficulty, r.rating_avg, r.rating_count, r.image, u.name AS author_name
        FROM recipes r LEFT JOIN users u ON r.author_id = u.id WHERE 1=1";
$params = [];

if($query) {
  $sql .= " AND (r.title LIKE ? OR r.description LIKE ?)";
  $params[] = "%$query%";
  $params[] = "%$query%";
}
if(!empty($kategori)) {
  $placeholders = implode(',', array_fill(0, count($kategori), '?'));
  $sql .= " AND r.category IN ($placeholders)";
  $params = array_merge($params, $kategori);
}
if($kesulitan) {
  $sql .= " AND r.difficulty = ?";
  $params[] = $kesulitan;
}

$orderMap = ['relevan'=>'r.rating_avg DESC','terpopuler'=>'r.rating_count DESC',
             'tercepat'=>'total_time ASC','termudah'=>"FIELD(r.difficulty,'Mudah','Sedang','Sulit')"];
$sql .= " ORDER BY " . ($orderMap[$sort] ?? 'r.rating_avg DESC');

$stmt = $db->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

$pageTitle = "Pencarian Resep - DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include 'partials/head.php'; ?>
<style>
    .recipe-card-shadow { box-shadow: 0 4px 20px rgba(232,98,26,0.08); }
</style>
<body class="bg-surface text-on-surface">

<?php $activePage = 'kategori'; include 'partials/navbar.php'; ?>

<main class="max-w-[1200px] mx-auto px-md md:px-lg py-xl">
<!-- Search Section -->
<section class="mb-xl">
<form action="search.php" method="GET">
<div class="max-w-3xl mx-auto relative group">
<div class="absolute inset-y-0 left-md flex items-center">
<span class="material-symbols-outlined text-primary" data-icon="search">search</span>
</div>
<input name="q" class="w-full pl-[52px] pr-xl py-md rounded-full bg-[#FFF0E0] border-none focus:ring-2 focus:ring-primary shadow-sm font-body-md text-on-surface" placeholder="Cari resep..." type="text" value="<?= $query ?>"/>
<button type="submit" class="absolute inset-y-2 right-2 px-lg bg-primary text-on-primary rounded-full font-bold flex items-center gap-xs">
<span class="material-symbols-outlined text-[20px]" data-icon="tune">tune</span>
<span class="hidden md:inline">Cari</span>
</button>
</div>
</form>
</section>

<form method="GET" action="search.php">
<input type="hidden" name="q" value="<?= $query ?>">

<!-- Results Header -->
<section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-md mb-lg">
<div>
<h1 class="font-headline-lg text-headline-lg text-on-surface">Menampilkan <?= count($results) ?> hasil untuk '<?= $query ?>'</h1>
<p class="font-body-md text-on-surface-variant">Temukan inspirasi memasak ayam terbaik hari ini.</p>
</div>
<div class="flex items-center gap-sm">
<span class="font-label-md text-on-surface-variant">Urutkan:</span>
<select name="sort" class="bg-surface-container border-none rounded-lg font-body-md text-on-surface focus:ring-2 focus:ring-primary py-xs pr-lg" onchange="this.form.submit()">
<option value="relevan" <?= $sort == 'relevan' ? 'selected' : '' ?>>Relevan</option>
<option value="terpopuler" <?= $sort == 'terpopuler' ? 'selected' : '' ?>>Terpopuler</option>
<option value="tercepat" <?= $sort == 'tercepat' ? 'selected' : '' ?>>Tercepat</option>
<option value="termudah" <?= $sort == 'termudah' ? 'selected' : '' ?>>Termudah</option>
</select>
</div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-xl">
<!-- Left Sidebar: Filter Panel -->
<aside class="lg:col-span-3 space-y-lg">
<div class="bg-surface-container-low p-lg rounded-xl shadow-sm border border-outline-variant/30">
<div class="flex items-center justify-between mb-md">
<h2 class="font-headline-sm text-headline-sm text-on-surface">Filter</h2>
<a href="search.php<?= $query ? '?q='.urlencode($query) : '' ?>" class="text-primary text-sm font-bold hover:underline">Reset</a>
</div>
<!-- Categories -->
<div class="space-y-sm mb-lg">
<p class="font-label-md text-primary uppercase tracking-wider">Kategori</p>
<div class="space-y-xs">
<?php
$cat_options = ['Sarapan', 'Makan Siang', 'Makan Malam', 'Snack', 'Minuman', 'Dessert', 'Vegetarian'];
foreach($cat_options as $cat): ?>
<label class="flex items-center gap-sm cursor-pointer group">
<input name="kategori[]" value="<?= htmlspecialchars($cat) ?>" <?= in_array($cat, $kategori) ? 'checked' : '' ?> class="rounded text-primary focus:ring-primary" type="checkbox"/>
<span class="font-body-md text-on-surface-variant group-hover:text-on-surface"><?= htmlspecialchars($cat) ?></span>
</label>
<?php endforeach; ?>
</div>
</div>
<!-- Time -->
<div class="space-y-sm mb-lg">
<p class="font-label-md text-primary uppercase tracking-wider">Waktu Masak</p>
<div class="space-y-xs">
<?php
$time_options = ['< 15 menit', '15-30 menit', '30-60 menit'];
foreach($time_options as $t): ?>
<label class="flex items-center gap-sm cursor-pointer group">
<input name="waktu[]" value="<?= htmlspecialchars($t) ?>" <?= in_array($t, $waktu) ? 'checked' : '' ?> class="rounded text-primary focus:ring-primary" type="checkbox"/>
<span class="font-body-md text-on-surface-variant group-hover:text-on-surface"><?= htmlspecialchars($t) ?></span>
</label>
<?php endforeach; ?>
</div>
</div>
<!-- Difficulty -->
<div class="space-y-sm mb-lg">
<p class="font-label-md text-primary uppercase tracking-wider">Tingkat Kesulitan</p>
<div class="space-y-xs">
<?php
$diff_options = ['Mudah', 'Sedang', 'Sulit'];
foreach($diff_options as $d): ?>
<label class="flex items-center gap-sm cursor-pointer group">
<input name="kesulitan" value="<?= htmlspecialchars($d) ?>" <?= $kesulitan == $d ? 'checked' : '' ?> class="text-primary focus:ring-primary" type="radio"/>
<span class="font-body-md text-on-surface-variant group-hover:text-on-surface"><?= htmlspecialchars($d) ?></span>
</label>
<?php endforeach; ?>
</div>
</div>
<!-- Avoidance -->
<div class="space-y-sm mb-lg">
<p class="font-label-md text-primary uppercase tracking-wider">Bahan yang dihindari</p>
<div class="relative">
<input name="hindari" class="w-full bg-[#FFF0E0] border-none rounded-lg p-sm font-body-md focus:ring-1 focus:ring-primary" placeholder="Contoh: Kacang, Telur" type="text" value="<?= isset($_GET['hindari']) ? htmlspecialchars($_GET['hindari']) : '' ?>"/>
</div>
<div class="flex flex-wrap gap-xs mt-sm">
<span class="bg-[#F4A261]/20 text-on-surface-variant px-sm py-[2px] rounded-full text-xs font-medium flex items-center gap-xs">
                                MSG <span class="material-symbols-outlined text-[14px] cursor-pointer" data-icon="close">close</span>
</span>
</div>
</div>
<button type="submit" class="w-full bg-primary text-on-primary py-md rounded-full font-bold shadow-md hover:brightness-110 active:scale-95 transition-all">Terapkan Filter</button>
</div>
</aside>

<!-- Main Content: Recipe Grid -->
<div class="lg:col-span-9">
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-lg">

<?php foreach($results as $recipe): ?>
<!-- Card -->
<div class="bg-surface rounded-[16px] overflow-hidden shadow-[0_4px_20px_rgba(232,98,26,0.08)] group hover:-translate-y-1 transition-transform duration-300">
<div class="relative h-48">
<img alt="<?= htmlspecialchars($recipe['title']) ?>" class="w-full h-full object-cover" src="<?= htmlspecialchars($recipe['image']) ?>"/>
<button data-recipe-id="<?= $recipe['id'] ?>" class="btn-favorite absolute top-md right-md bg-white/90 backdrop-blur-sm px-md py-sm rounded-full text-on-surface-variant hover:text-primary shadow-sm hover:scale-105 transition-all flex items-center gap-xs">
<span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 0;">favorite</span>
<span class="font-label-md font-bold favorite-text hidden md:inline">Simpan</span>
</button>
</div>
<div class="p-md space-y-sm">
<div class="flex gap-xs flex-wrap">
<span class="bg-[#F4A261]/15 text-on-surface-variant px-sm py-[2px] rounded-full text-[12px] font-bold"><?= htmlspecialchars($recipe['total_time']) ?> Menit</span>
<span class="bg-[#F4A261]/15 text-on-surface-variant px-sm py-[2px] rounded-full text-[12px] font-bold"><?= htmlspecialchars($recipe['difficulty']) ?></span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface">
    <a href="detail.php?id=<?= $recipe['id'] ?>"><?= htmlspecialchars($recipe['title']) ?></a>
</h3>
<div class="flex items-center justify-between">
<div class="flex items-center gap-xs text-[#FFB000]">
<span class="material-symbols-outlined text-[18px] fill-1">star</span>
<span class="text-on-surface font-bold"><?= formatRating($recipe['rating_avg']) ?></span>
<span class="text-on-surface-variant font-normal text-xs">(<?= htmlspecialchars($recipe['rating_count']) ?>)</span>
</div>
<span class="text-primary font-bold"><?= htmlspecialchars($recipe['author_name'] ?? 'Anonim') ?></span>
</div>
</div>
</div>
<?php endforeach; ?>

</div>

<!-- Pagination -->
<nav class="flex justify-center items-center gap-sm mt-xl">
<button type="button" class="w-10 h-10 flex items-center justify-center rounded-full bg-surface-container-low text-on-surface-variant hover:bg-primary/10 transition-colors">
<span class="material-symbols-outlined" data-icon="chevron_left">chevron_left</span>
</button>
<button type="button" class="w-10 h-10 flex items-center justify-center rounded-full bg-primary text-on-primary font-bold">1</button>
<button type="button" class="w-10 h-10 flex items-center justify-center rounded-full bg-surface text-on-surface-variant hover:bg-primary/10 transition-colors font-medium">2</button>
<button type="button" class="w-10 h-10 flex items-center justify-center rounded-full bg-surface text-on-surface-variant hover:bg-primary/10 transition-colors font-medium">3</button>
<span class="px-xs text-on-surface-variant">...</span>
<button type="button" class="w-10 h-10 flex items-center justify-center rounded-full bg-surface text-on-surface-variant hover:bg-primary/10 transition-colors font-medium">5</button>
<button type="button" class="w-10 h-10 flex items-center justify-center rounded-full bg-surface-container-low text-on-surface-variant hover:bg-primary/10 transition-colors">
<span class="material-symbols-outlined" data-icon="chevron_right">chevron_right</span>
</button>
</nav>
</div>
</div>
</form>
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
            icon.style.fontVariationSettings = "'FILL' 1";
            btn.classList.add('text-primary');
            btn.classList.remove('text-on-surface-variant');
            if(text) text.innerText = 'Tersimpan';
        } else {
            icon.style.fontVariationSettings = "'FILL' 0";
            btn.classList.remove('text-primary');
            btn.classList.add('text-on-surface-variant');
            if(text) text.innerText = 'Simpan';
        }
    });
});
</script>

</body>
</html>
