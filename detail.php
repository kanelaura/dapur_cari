<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}
require_once 'config/db.php';
require_once 'config/functions.php';
$db = getDB();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Main recipe
$stmt = $db->prepare("SELECT r.*, u.name AS author_name, u.avatar AS author_image 
                       FROM recipes r 
                       LEFT JOIN users u ON r.author_id = u.id 
                       WHERE r.id = ?");
$stmt->execute([$id]);
$recipe = $stmt->fetch();

if(!$recipe) { header('Location: index.php'); exit; }

// Ingredients
$stmt = $db->prepare("SELECT text FROM ingredients WHERE recipe_id = ? ORDER BY sort_order");
$stmt->execute([$id]);
$recipe['ingredients'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Steps
$stmt = $db->prepare("SELECT text, image FROM steps WHERE recipe_id = ? ORDER BY sort_order");
$stmt->execute([$id]);
$recipe['steps'] = $stmt->fetchAll();

// Comments
$stmt = $db->prepare("SELECT r.comment, r.score, r.created_at, u.name, u.avatar 
                       FROM ratings r 
                       JOIN users u ON r.user_id = u.id 
                       WHERE r.recipe_id = ? 
                       ORDER BY r.created_at DESC LIMIT 10");
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

// Related recipes (same category)
$stmt = $db->prepare("SELECT id, title, prep_time + cook_time AS total_time, difficulty, 
                              rating_avg, image 
                       FROM recipes 
                       WHERE category = ? AND id != ? LIMIT 3");
$stmt->execute([$recipe['category'], $id]);
$related = $stmt->fetchAll();

$pageTitle = $recipe['title'] . " - DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include 'partials/head.php'; ?>
<style>
    body {
        background-color: #FFF8F0;
    }
    .recipe-shadow {
        box-shadow: 0 4px 20px rgba(232, 98, 26, 0.08);
    }
</style>
<body class="font-body-md text-on-surface">

<?php $activePage = ''; include 'partials/navbar.php'; ?>

<main class="max-w-container-max mx-auto px-margin-mobile md:px-lg py-xl">
<!-- Hero Section -->
<section class="flex flex-col md:flex-row gap-lg mb-xl items-stretch">
<div class="w-full md:w-3/5 rounded-[32px] overflow-hidden relative min-h-[400px]">
<img class="absolute inset-0 w-full h-full object-cover" src="<?= htmlspecialchars($recipe['image']) ?>" alt="<?= htmlspecialchars($recipe['title']) ?>"/>
</div>
<div class="w-full md:w-2/5 bg-white rounded-[32px] p-lg recipe-shadow flex flex-col justify-between">
<div>
<h1 class="font-headline-xl text-headline-xl text-on-surface mb-md"><?= htmlspecialchars($recipe['title']) ?></h1>
<div class="flex items-center gap-sm mb-lg">
<div class="w-10 h-10 rounded-full overflow-hidden bg-surface-container flex items-center justify-center font-bold text-primary">
<?= strtoupper(substr($recipe['author_name'] ?? 'A', 0, 1)) ?>
</div>
<div>
<p class="text-label-md text-on-surface-variant italic">oleh</p>
<p class="font-body-md font-bold text-on-surface"><?= htmlspecialchars($recipe['author_name'] ?? 'Anonim') ?></p>
</div>
<div class="ml-auto flex items-center gap-xs">
<span class="material-symbols-outlined text-[#F4A261] fill-1">star</span>
<span class="font-bold text-on-surface"><?= formatRating($recipe['rating_avg']) ?></span>
<span class="text-on-surface-variant text-sm">(<?= htmlspecialchars($recipe['rating_count']) ?> reviews)</span>
</div>
</div>
<div class="grid grid-cols-2 gap-md mb-lg">
<div class="flex items-center gap-sm p-sm bg-[#FFF0E0] rounded-xl">
<span class="material-symbols-outlined text-primary">schedule</span>
<div>
<p class="text-[10px] uppercase tracking-wider text-on-surface-variant">Persiapan</p>
<p class="font-bold text-on-surface"><?= htmlspecialchars($recipe['prep_time']) ?>m</p>
</div>
</div>
<div class="flex items-center gap-sm p-sm bg-[#FFF0E0] rounded-xl">
<span class="material-symbols-outlined text-primary">cooking</span>
<div>
<p class="text-[10px] uppercase tracking-wider text-on-surface-variant">Masak</p>
<p class="font-bold text-on-surface"><?= htmlspecialchars($recipe['cook_time']) ?>m</p>
</div>
</div>
<div class="flex items-center gap-sm p-sm bg-[#FFF0E0] rounded-xl">
<span class="material-symbols-outlined text-primary">restaurant</span>
<div>
<p class="text-[10px] uppercase tracking-wider text-on-surface-variant">Porsi</p>
<p class="font-bold text-on-surface"><?= htmlspecialchars($recipe['servings']) ?> Porsi</p>
</div>
</div>
<div class="flex items-center gap-sm p-sm bg-[#FFF0E0] rounded-xl">
<span class="material-symbols-outlined text-primary">signal_cellular_alt</span>
<div>
<p class="text-[10px] uppercase tracking-wider text-on-surface-variant">Kesulitan</p>
<p class="font-bold text-on-surface"><?= htmlspecialchars($recipe['difficulty']) ?></p>
</div>
</div>
</div>
</div>
<div class="flex gap-md">
<button data-recipe-id="<?= $recipe['id'] ?>" class="btn-favorite flex-1 bg-primary text-on-primary py-md rounded-full font-bold flex items-center justify-center gap-sm active:scale-95 transition-transform">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 0;">favorite</span>
<span class="favorite-text">Simpan</span>
</button>
<button class="p-md rounded-full border-2 border-primary text-primary hover:bg-[#FFF0E0] transition-colors active:scale-95">
<span class="material-symbols-outlined">print</span>
</button>
<button class="p-md rounded-full border-2 border-primary text-primary hover:bg-[#FFF0E0] transition-colors active:scale-95">
<span class="material-symbols-outlined">share</span>
</button>
</div>
</div>
</section>

<!-- Nutrition Card -->
<section class="bg-surface-container-low rounded-[24px] p-lg mb-xl">
<h2 class="font-headline-sm text-headline-sm mb-md flex items-center gap-sm">
<span class="material-symbols-outlined text-primary">nutrition</span>
                Informasi Nutrisi (per porsi)
            </h2>
<div class="grid grid-cols-2 md:grid-cols-4 gap-lg">
<div class="text-center border-r border-outline-variant last:border-0">
<p class="text-on-surface-variant text-sm">Kalori</p>
<p class="font-headline-md text-primary"><?= htmlspecialchars($recipe['calories'] ?? '-') ?></p>
</div>
<div class="text-center md:border-r border-outline-variant last:border-0">
<p class="text-on-surface-variant text-sm">Protein</p>
<p class="font-headline-md text-primary"><?= htmlspecialchars($recipe['protein'] ?? '-') ?>g</p>
</div>
<div class="text-center border-r border-outline-variant last:border-0">
<p class="text-on-surface-variant text-sm">Karbohidrat</p>
<p class="font-headline-md text-primary"><?= htmlspecialchars($recipe['carbs'] ?? '-') ?>g</p>
</div>
<div class="text-center last:border-0">
<p class="text-on-surface-variant text-sm">Lemak</p>
<p class="font-headline-md text-primary"><?= htmlspecialchars($recipe['fat'] ?? '-') ?>g</p>
</div>
</div>
</section>

<!-- Content Area -->
<div class="flex flex-col lg:flex-row gap-xl">
<!-- Ingredients -->
<aside class="w-full lg:w-1/3">
<div class="sticky top-24">
<h2 class="font-headline-lg text-headline-lg mb-lg">Bahan-bahan</h2>
<ul class="space-y-md">
<?php foreach($recipe['ingredients'] as $ingredient): ?>
<li class="flex items-start gap-md group cursor-pointer">
<input class="mt-1 w-6 h-6 rounded-md border-primary text-primary focus:ring-primary" type="checkbox"/>
<span class="text-body-lg text-on-surface group-hover:text-primary transition-colors"><?= htmlspecialchars($ingredient) ?></span>
</li>
<?php endforeach; ?>
</ul>
<?php if(!empty($recipe['description'])): ?>
<div class="mt-lg p-lg bg-[#F4A261] bg-opacity-10 rounded-2xl">
<p class="font-bold text-primary mb-xs">Deskripsi</p>
<p class="text-sm text-on-surface-variant"><?= htmlspecialchars($recipe['description']) ?></p>
</div>
<?php endif; ?>
</div>
</aside>
<!-- Steps -->
<div class="w-full lg:w-2/3">
<h2 class="font-headline-lg text-headline-lg mb-lg">Langkah Memasak</h2>
<div class="space-y-xl">
<?php foreach($recipe['steps'] as $index => $step): ?>
<div class="flex gap-lg">
<div class="shrink-0 w-12 h-12 rounded-full bg-primary text-on-primary flex items-center justify-center font-headline-md"><?= $index + 1 ?></div>
<div class="flex-1">
<p class="text-body-lg text-on-surface mb-md"><?= htmlspecialchars($step['text']) ?></p>
<?php if(!empty($step['image'])): ?>
<div class="w-full h-48 rounded-2xl overflow-hidden mb-lg">
<img class="w-full h-full object-cover" src="<?= htmlspecialchars($step['image']) ?>" alt="Step <?= $index + 1 ?>"/>
</div>
<?php endif; ?>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
</div>

<!-- Similar Recipes -->
<section class="mt-xl">
<h2 class="font-headline-lg text-headline-lg mb-lg">Resep Serupa</h2>
<div class="flex overflow-x-auto gap-lg pb-md snap-x">
<?php foreach($related as $sim_recipe): ?>
<div class="min-w-[280px] snap-start bg-white rounded-2xl overflow-hidden recipe-shadow relative group">
<div class="h-40 w-full overflow-hidden">
<a href="detail.php?id=<?= $sim_recipe['id'] ?>">
<img class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="<?= htmlspecialchars($sim_recipe['image']) ?>" alt="<?= htmlspecialchars($sim_recipe['title']) ?>"/>
</a>
</div>
<button data-recipe-id="<?= $sim_recipe['id'] ?>" class="btn-favorite absolute top-md right-md bg-white p-xs rounded-full shadow-sm text-primary">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 0;">favorite</span>
</button>
<div class="p-md">
<h3 class="font-headline-sm text-on-surface mb-xs">
    <a href="detail.php?id=<?= $sim_recipe['id'] ?>"><?= htmlspecialchars($sim_recipe['title']) ?></a>
</h3>
<div class="flex items-center justify-between text-on-surface-variant text-sm">
<span><?= htmlspecialchars($sim_recipe['total_time']) ?>m • <?= htmlspecialchars($sim_recipe['difficulty']) ?></span>
<div class="flex items-center gap-xs">
<span class="material-symbols-outlined text-[#F4A261] text-xs fill-1">star</span>
<span class="font-bold"><?= formatRating($sim_recipe['rating_avg']) ?></span>
</div>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
</section>

<!-- Comments & Rating -->
<section class="mt-xl border-t border-outline-variant pt-xl">
<h2 class="font-headline-lg text-headline-lg mb-lg">Komentar &amp; Rating</h2>
<div class="bg-white p-lg rounded-[24px] recipe-shadow mb-xl">
<p class="font-bold mb-md">Berikan ulasan Anda</p>
<form id="rating-form">
<input type="hidden" name="recipe_id" value="<?= $recipe['id'] ?>">
<input type="hidden" name="score" id="rating-score" value="0">
<div class="flex gap-sm mb-md" id="star-rating-input">
<?php for($i=1; $i<=5; $i++): ?>
<span class="material-symbols-outlined text-outline cursor-pointer hover:text-[#F4A261] transition-colors star-select" data-val="<?= $i ?>">star</span>
<?php endfor; ?>
</div>
<textarea name="comment" class="w-full rounded-2xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary p-md mb-md" placeholder="Bagikan pengalaman Anda memasak resep ini..." rows="4" required></textarea>
<div class="flex justify-end">
<button type="submit" class="bg-primary text-on-primary px-lg py-md rounded-full font-bold active:scale-95 transition-transform">Kirim Ulasan</button>
</div>
</form>
</div>
<div class="space-y-lg" id="comments-list">
<?php foreach($comments as $c): ?>
<div class="flex gap-md border-b border-outline-variant pb-lg">
<div class="w-12 h-12 rounded-full overflow-hidden bg-surface-container shrink-0">
<div class="w-full h-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold">
    <?= strtoupper(substr($c['name'], 0, 1)) ?>
</div>
</div>
<div>
<div class="flex items-center gap-md mb-xs">
<p class="font-bold"><?= htmlspecialchars($c['name']) ?></p>
<div class="flex gap-xs">
<?php for($i=1; $i<=5; $i++): ?>
<span class="material-symbols-outlined text-<?= $i <= $c['score'] ? '[#F4A261] fill-1' : 'outline' ?> text-xs">star</span>
<?php endfor; ?>
</div>
</div>
<p class="text-on-surface-variant"><?= htmlspecialchars($c['comment']) ?></p>
<p class="text-xs text-on-surface-variant mt-sm"><?= timeAgo($c['created_at']) ?></p>
</div>
</div>
<?php endforeach; ?>
<?php if(empty($comments)): ?>
<p class="text-on-surface-variant italic">Belum ada ulasan.</p>
<?php endif; ?>
</div>
</section>
</main>

<?php include 'partials/footer.php'; ?>

<script>
  // Favorite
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
          if(text) text.innerText = 'Tersimpan';
      } else {
          icon.style.fontVariationSettings = "'FILL' 0";
          if(text) text.innerText = 'Simpan';
      }
    });
  });

  // Rating Stars
  const stars = document.querySelectorAll('.star-select');
  const scoreInput = document.getElementById('rating-score');
  stars.forEach(star => {
    star.addEventListener('click', () => {
      const val = parseInt(star.dataset.val);
      scoreInput.value = val;
      stars.forEach(s => {
        if(parseInt(s.dataset.val) <= val) {
          s.classList.remove('text-outline');
          s.classList.add('text-[#F4A261]');
          s.style.fontVariationSettings = "'FILL' 1";
        } else {
          s.classList.add('text-outline');
          s.classList.remove('text-[#F4A261]');
          s.style.fontVariationSettings = "'FILL' 0";
        }
      });
    });
  });

  // Rating Submit
  document.getElementById('rating-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if(scoreInput.value === "0") return alert("Pilih rating bintang terlebih dahulu");
    const fd = new FormData(e.target);
    const res = await fetch('api/submit-rating.php', { method:'POST', body: fd });
    const data = await res.json();
    if(data.success) {
      window.location.reload(); 
    } else {
      alert(data.message || 'Gagal mengirim ulasan');
    }
  });
</script>

</body>
</html>
