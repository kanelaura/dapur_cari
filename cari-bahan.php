<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}
require_once 'config/db.php';
require_once 'config/functions.php';
$db = getDB();

$bahan = isset($_GET['bahan']) ? array_map('trim', explode(',', $_GET['bahan'])) : [];
$bahan = array_filter($bahan);

$results = [];
if (!empty($bahan)) {
    $regex = implode('|', $bahan);
    $sql = "SELECT r.*, COUNT(i.id) as match_count, r.prep_time + r.cook_time AS total_time 
            FROM recipes r 
            JOIN ingredients i ON r.id = i.recipe_id 
            WHERE i.text REGEXP ? 
            GROUP BY r.id 
            ORDER BY match_count DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$regex]);
    $results = $stmt->fetchAll();
    
    foreach($results as &$res) {
        $res['match'] = min(100, round(($res['match_count'] / count($bahan)) * 100));
        $stmt_tags = $db->prepare("SELECT tag FROM recipe_tags WHERE recipe_id = ?");
        $stmt_tags->execute([$res['id']]);
        $res['tags'] = $stmt_tags->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }
}

$pageTitle = "DapurCari - Masak dari Apa yang Ada?";
?>
<!DOCTYPE html>
<html lang="id">
<?php include 'partials/head.php'; ?>
<style>
    body {
        background-color: #fcf9f8; /* Warm Cream White */
    }
    .ingredient-float {
        animation: floating 6s ease-in-out infinite;
    }
    @keyframes floating {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-15px); }
        100% { transform: translateY(0px); }
    }
</style>
<body class="font-body-md text-on-background selection:bg-secondary-container">

<?php $activePage = 'kategori'; include 'partials/navbar.php'; ?>

<main class="min-h-screen">
<!-- Hero Search Section -->
<section class="relative overflow-hidden pt-xl pb-24 px-margin-mobile">
<!-- Decorative Ingredients Icons -->
<div class="absolute top-10 left-[10%] opacity-20 ingredient-float" style="animation-delay: 0s;">
<span class="material-symbols-outlined text-[80px] text-primary" data-icon="egg_alt">egg_alt</span>
</div>
<div class="absolute bottom-10 right-[15%] opacity-20 ingredient-float" style="animation-delay: 2s;">
<span class="material-symbols-outlined text-[100px] text-secondary" data-icon="nutrition">nutrition</span>
</div>
<div class="absolute top-40 right-[10%] opacity-20 ingredient-float" style="animation-delay: 1s;">
<span class="material-symbols-outlined text-[70px] text-tertiary" data-icon="eco">eco</span>
</div>

<div class="max-w-3xl mx-auto text-center relative z-10">
<h1 class="font-headline-xl text-headline-xl text-on-surface mb-md">Masak dari Apa yang Ada?</h1>
<p class="font-body-lg text-body-lg text-on-surface-variant mb-xl">Masukkan bahan yang kamu punya, kami carikan resepnya!</p>

<form id="cari_bahan_form" action="cari-bahan.php" method="GET">
    <!-- Central Search Area -->
    <div class="bg-surface-container-lowest p-md rounded-[32px] shadow-lg border border-outline-variant focus-within:ring-2 focus-within:ring-primary transition-all">
    <div class="flex flex-wrap items-center gap-sm">
    <span class="material-symbols-outlined text-primary ml-md" data-icon="search">search</span>
    <input id="bahan_input" name="bahan_input" class="flex-1 bg-transparent border-none focus:ring-0 font-body-md text-on-surface py-md" placeholder="Contoh: ayam, tomat, bawang (Tekan Enter)" type="text"/>
    <input type="hidden" id="bahan_hidden" name="bahan" value="<?= htmlspecialchars(implode(',', $bahan)) ?>" />
    </div>
    </div>

    <!-- Ingredient Chips -->
    <div id="chips_container" class="flex flex-wrap justify-center gap-sm mt-lg">
    <?php foreach($bahan as $item): ?>
    <div class="chip flex items-center gap-xs bg-secondary-container/20 text-on-secondary-container px-md py-sm rounded-full font-label-md">
    <span><?= htmlspecialchars($item) ?></span>
    <button type="button" class="material-symbols-outlined text-sm hover:text-error transition-colors" onclick="removeChip('<?= htmlspecialchars($item) ?>')" data-icon="close">close</button>
    </div>
    <?php endforeach; ?>
    </div>

    <button type="submit" class="mt-xl bg-primary text-on-primary font-headline-sm text-headline-sm px-xl py-md rounded-full shadow-[0_8px_30px_rgb(160,60,0,0.3)] hover:scale-105 active:scale-95 transition-all">
        Cari Resep
    </button>
</form>
</div>
</section>

<!-- Results Section -->
<?php if(!empty($bahan)): ?>
<section class="bg-surface-container-low py-xl px-margin-mobile">
<div class="max-w-container-max mx-auto">
<div class="flex items-center justify-between mb-xl">
<h2 class="font-headline-lg text-headline-lg text-on-surface">Hasil Pencarian Kamu</h2>
<div class="flex items-center gap-sm font-label-md text-on-surface-variant hidden md:flex">
<span>Urutkan:</span>
<select class="bg-surface rounded-full border-outline-variant text-label-md px-md">
<option>Kecocokan Tertinggi</option>
<option>Terbaru</option>
<option>Waktu Masak</option>
</select>
</div>
</div>

<!-- Recipe Bento Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-lg">
<?php foreach($results as $res): ?>
<!-- Recipe Card -->
<div class="group bg-surface rounded-[24px] overflow-hidden shadow-sm hover:shadow-md transition-all border border-transparent hover:border-primary-fixed-dim">
<div class="relative h-64">
<a href="detail.php?id=<?= $res['id'] ?>">
<img class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" src="<?= htmlspecialchars($res['image']) ?>" alt="<?= htmlspecialchars($res['title']) ?>"/>
</a>
<div class="absolute top-md right-md">
<button data-recipe-id="<?= $res['id'] ?>" class="btn-favorite bg-white/90 backdrop-blur-sm px-md py-sm rounded-full flex items-center justify-center text-on-surface-variant hover:text-primary shadow-sm active:scale-90 transition-all gap-xs">
<span class="material-symbols-outlined text-[18px]" data-icon="favorite" style="font-variation-settings: 'FILL' 0;">favorite</span>
<span class="font-label-md font-bold favorite-text hidden md:inline">Simpan</span>
</button>
</div>

<?php if($res['match'] == 100): ?>
<div class="absolute top-md left-md bg-primary-container text-on-primary px-md py-xs rounded-full font-label-md flex items-center gap-xs">
<span class="material-symbols-outlined text-sm" data-icon="bolt">bolt</span>
    100% Cocok
</div>
<?php else: ?>
<div class="absolute top-md left-md bg-secondary-container text-on-secondary-container px-md py-xs rounded-full font-label-md flex items-center gap-xs">
<span class="material-symbols-outlined text-sm" data-icon="check_circle">check_circle</span>
    <?= $res['match'] ?>% Cocok
</div>
<?php endif; ?>
</div>
<div class="p-lg">
<div class="flex gap-sm mb-sm">
<?php foreach($res['tags'] as $tag): ?>
<span class="bg-secondary-container/15 text-on-secondary-container text-[12px] px-sm py-0.5 rounded-full font-bold"><?= htmlspecialchars($tag) ?></span>
<?php endforeach; ?>
</div>
<h3 class="font-headline-md text-headline-md text-on-surface mb-xs">
    <a href="detail.php?id=<?= $res['id'] ?>"><?= htmlspecialchars($res['title']) ?></a>
</h3>
<div class="flex items-center gap-md text-on-surface-variant font-label-md">
<div class="flex items-center gap-xs">
<span class="material-symbols-outlined text-sm" data-icon="schedule">schedule</span>
    <?= htmlspecialchars($res['total_time']) ?> Menit
</div>
<div class="flex items-center gap-xs">
<span class="material-symbols-outlined text-sm" data-icon="restaurant">restaurant</span>
    <?= htmlspecialchars($res['difficulty']) ?>
</div>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
<div class="flex justify-center mt-xl">
<button class="bg-surface-container-highest text-on-surface-variant font-label-md px-xl py-md rounded-full hover:bg-outline-variant transition-colors active:scale-95">
    Lihat Lebih Banyak Resep
</button>
</div>
</div>
</section>
<?php endif; ?>

<!-- CTA Section -->
<section class="py-24 px-margin-mobile">
<div class="max-w-container-max mx-auto bg-primary-container rounded-[40px] p-xl flex flex-col md:flex-row items-center justify-between gap-xl relative overflow-hidden">
<div class="absolute -right-20 -bottom-20 opacity-10">
<span class="material-symbols-outlined text-[300px] text-on-primary" data-icon="cooking">cooking</span>
</div>
<div class="relative z-10 text-center md:text-left">
<h2 class="font-headline-lg text-headline-lg text-on-primary mb-md">Punya Resep Rahasia?</h2>
<p class="font-body-lg text-body-lg text-on-primary-fixed-variant mb-xl max-w-lg">Bagikan kehangatan dapurmu dengan komunitas DapurCari dan jadilah inspirasi masak hari ini.</p>
<button class="bg-white text-primary font-headline-sm text-headline-sm px-xl py-md rounded-full shadow-lg hover:bg-secondary-fixed transition-all active:scale-95">
                        Mulai Berbagi
                    </button>
</div>
<div class="relative z-10 hidden lg:block">
<div class="w-64 h-64 bg-primary rounded-full overflow-hidden border-8 border-white/20">
<img class="w-full h-full object-cover" data-alt="A warm and inviting portrait of a smiling home chef in a modern Indonesian kitchen, wearing an apron and holding a wooden spoon. The kitchen environment is blurred with soft sunlight streaming in, featuring warm wood textures and fresh ingredients on the counter. The atmosphere is hospitable and vibrant, perfectly capturing the soul of local Indonesian culinary passion." src="https://lh3.googleusercontent.com/aida-public/AB6AXuBBAvoWonu-H1H4u7DbKY9xRsUr381xLE_qnZUl3SheYRWrveVwCqP3mz1sAqUqrfw3fXxWQJjY47x2iTogcWPSyeatxuPuhb4sCuP9n8i8CO9G6TEQm8dhGCnYSf-PDlrNMU5n9OGp_GuFwUpCu21C2S2aDXidt7egwIiU0VpVGjkXf-YplYBjF6yEnl7BqT3CMoIQUYypQIwCIFxzCV4wzBzLZjL0OEaseb-RzlNsBomWDG7cchaDf4oy5vVtsDycAv3CFmgWmPo"/>
</div>
</div>
</div>
</section>
</main>

<?php include 'partials/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const bahanInput = document.getElementById('bahan_input');
    const bahanHidden = document.getElementById('bahan_hidden');
    const chipsContainer = document.getElementById('chips_container');
    
    function getBahanList() {
        return bahanHidden.value ? bahanHidden.value.split(',').map(b => b.trim()).filter(b => b !== '') : [];
    }

    function renderChips() {
        const list = getBahanList();
        chipsContainer.innerHTML = '';
        list.forEach(item => {
            const chip = document.createElement('div');
            chip.className = 'chip flex items-center gap-xs bg-secondary-container/20 text-on-secondary-container px-md py-sm rounded-full font-label-md';
            chip.innerHTML = `
                <span>${item}</span>
                <button type="button" class="material-symbols-outlined text-sm hover:text-error transition-colors" onclick="removeChip('${item.replace(/'/g, "\\'")}')" data-icon="close">close</button>
            `;
            chipsContainer.appendChild(chip);
        });
    }

    window.removeChip = function(itemToRemove) {
        let list = getBahanList();
        list = list.filter(item => item !== itemToRemove);
        bahanHidden.value = list.join(',');
        renderChips();
    };

    bahanInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const val = bahanInput.value.trim();
            if (val) {
                let list = getBahanList();
                if (!list.includes(val)) {
                    list.push(val);
                    bahanHidden.value = list.join(',');
                    renderChips();
                }
                bahanInput.value = '';
            }
        }
    });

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
});
</script>

</body>
</html>
