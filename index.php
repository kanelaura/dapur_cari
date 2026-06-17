<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}
require_once 'config/db.php';
require_once 'config/functions.php';
$db = getDB();

// Category filter from URL
$kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : 'semua';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

// If user searched, forward to search.php with query
if ($q !== '') {
    header('Location: search.php?q=' . urlencode($q));
    exit;
}

// Map pill slug → DB category name
$cat_map = [
    'semua' => '',
    'sarapan' => 'Sarapan',
    'makan-siang' => 'Makan Siang',
    'makan-malam' => 'Makan Malam',
    'snack' => 'Snack',
    'minuman' => 'Minuman',
    'dessert' => 'Dessert',
    'vegetarian' => 'Vegetarian',
];

$cat_filter = $cat_map[$kategori] ?? '';
$where = $cat_filter !== '' ? "WHERE category = " . $db->quote($cat_filter) : '';

$resep_populer = $db->query("
  SELECT id, title, category, prep_time + cook_time AS total_time,
         difficulty, rating_avg AS rating, image
  FROM recipes $where
  ORDER BY rating_avg DESC, rating_count DESC
  LIMIT 3
")->fetchAll();

$resep_terbaru = $db->query("
  SELECT id, title, category, prep_time + cook_time AS total_time,
         difficulty, rating_avg AS rating, image
  FROM recipes $where
  ORDER BY created_at DESC
  LIMIT 3
")->fetchAll();

// Build search-page URL for "Lihat Semua" links
$search_all = $cat_filter !== '' ? 'search.php?kategori=' . urlencode($cat_filter) : 'search.php';

$pageTitle = "DapurCari - Temukan Resep Favoritmu";
?>
<!DOCTYPE html>
<html lang="id">
<?php include 'partials/head.php'; ?>
<style>
    .recipe-card-shadow {
        box-shadow: 0 4px 20px rgba(232, 98, 26, 0.08);
    }

    .scrollbar-hide::-webkit-scrollbar {
        display: none;
    }

    .scrollbar-hide {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
</style>

<body class="font-body-md text-body-md selection:bg-primary-fixed selection:text-on-primary-fixed">

    <?php $activePage = 'beranda';
    include 'partials/navbar.php'; ?>

    <main>
        <!-- Hero Section -->
        <section class="relative overflow-hidden pt-xl pb-24 px-md">
            <div class="max-w-container-max mx-auto text-center">
                <div
                    class="mb-lg inline-flex items-center gap-xs px-md py-xs bg-secondary-container/10 text-secondary rounded-full border border-secondary/20">
                    <span class="material-symbols-outlined text-[18px]">restaurant</span>
                    <span class="text-label-md">Cita Rasa Nusantara</span>
                </div>
                <h1 class="font-headline-xl text-headline-xl md:text-6xl text-on-surface mb-md">Temukan ribuan resep
                    masakan Indonesia &amp; dunia</h1>
                <p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl mx-auto mb-xl">Masak lebih
                    menyenangkan dengan panduan resep terpercaya dan bahan-bahan yang mudah ditemukan di pasar lokal.
                </p>
                <!-- Large Search Bar -->
                <div class="max-w-3xl mx-auto mb-lg relative">
                    <form action="index.php" method="GET"
                        class="flex items-center bg-white p-sm rounded-[32px] shadow-[0_8px_30px_rgb(232,98,26,0.12)] border border-primary-fixed">
                        <?php if ($kategori !== 'semua'): ?>
                            <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                        <?php endif; ?>
                        <div class="flex items-center flex-1 px-md">
                            <span class="material-symbols-outlined text-primary mr-sm" data-icon="search">search</span>
                            <input name="q"
                                class="w-full bg-transparent border-none focus:ring-0 text-body-lg text-on-surface py-md"
                                placeholder="Cari resep atau bahan makanan..." type="text" />
                        </div>
                        <button type="submit"
                            class="bg-primary text-white font-bold px-xl py-md rounded-[28px] hover:bg-primary-container active:scale-95 transition-all">Cari
                            Sekarang</button>
                    </form>
                </div>
                <div class="flex flex-wrap justify-center gap-md">
                    <a href="search.php"
                        class="flex items-center gap-sm px-lg py-md border-2 border-primary text-primary font-bold rounded-full hover:bg-primary/5 transition-all">
                        <span class="material-symbols-outlined">grid_view</span>
                        Lihat Kategori
                    </a>
                </div>
            </div>
            <!-- Background Decorative Elements -->
            <div class="absolute top-0 right-0 -z-10 translate-x-1/4 -translate-y-1/4 opacity-10">
                <img class="w-[600px] h-[600px] object-cover rounded-full"
                    data-alt="A macro photography shot of colorful Indonesian spices like turmeric, chili, and cloves arranged artistically on a textured surface. The image uses a warm and vibrant color palette with high contrast, highlighting the textures and rich colors of the ingredients. The lighting is soft and diffused, creating a welcoming and appetizing atmosphere for a culinary-focused UI."
                    src="https://lh3.googleusercontent.com/aida-public/AB6AXuCKXNle1StSnICSGaIwrxoeo-txOnETNrpiYt3OiBQtAZgZzegyScSBNNLGh0BhSJ4zRSmfddu2GesJybIws6vlznKpg1n_FcDEZmzLI_Nn2nr7op-oPzVKUNemVC3dH8ztn-tc07cN7Rm3EyuPxBRAxIruWTscUJhDKmFfIaEqeUGzMcgUBd0TXZjxqfr0h9hMMio-5KRK4wUc7vCS_1d4dTS5gxkiNlp-nF3rBpVBgXAL-3myl-8waeHxDXgXJTJUpx8Ww9YGVb0" />
            </div>
        </section>

        <!-- Category Pills -->
        <section class="max-w-container-max mx-auto px-md mb-24">
            <div class="flex items-center gap-md overflow-x-auto scrollbar-hide py-xs">
                <?php
                $pills = [
                    'semua' => 'Semua',
                    'sarapan' => 'Sarapan',
                    'makan-siang' => 'Makan Siang',
                    'makan-malam' => 'Makan Malam',
                    'snack' => 'Snack',
                    'minuman' => 'Minuman',
                    'dessert' => 'Dessert',
                    'vegetarian' => 'Vegetarian',
                ];
                foreach ($pills as $slug => $label):
                    $active = ($kategori === $slug);
                    $cls = $active
                        ? 'bg-primary text-white shadow-md'
                        : 'bg-secondary-container/15 text-on-surface-variant hover:bg-secondary-container/30';
                    ?>
                    <a href="?kategori=<?= $slug ?>"
                        class="flex-shrink-0 px-lg py-sm rounded-full font-bold transition-colors <?= $cls ?>">
                        <?= $label ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Resep Populer Section -->
        <section class="max-w-container-max mx-auto px-md mb-24">
            <div class="flex justify-between items-end mb-lg">
                <div>
                    <h2 class="font-headline-lg text-headline-lg text-on-surface mb-xs">Resep Populer</h2>
                    <p class="text-on-surface-variant">Yang paling banyak dicari dan dimasak minggu ini.</p>
                </div>
                <a class="text-primary font-bold flex items-center gap-xs hover:gap-sm transition-all"
                    href="<?= $search_all ?>">
                    Lihat Semua <span class="material-symbols-outlined">arrow_forward</span>
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-lg">
                <?php foreach ($resep_populer as $recipe): ?>
                    <!-- Card -->
                    <div
                        class="group bg-white rounded-2xl overflow-hidden recipe-card-shadow hover:-translate-y-2 transition-transform duration-300">
                        <div class="relative h-64">
                            <img class="w-full h-full object-cover"
                                src="<?php echo htmlspecialchars($recipe['image']); ?>" />
                            <button data-recipe-id="<?php echo $recipe['id']; ?>"
                                class="btn-favorite absolute top-md right-md bg-white/90 backdrop-blur-sm px-md py-sm rounded-full text-on-surface-variant hover:text-primary shadow-sm hover:scale-105 transition-all flex items-center gap-xs">
                                <span class="material-symbols-outlined text-[18px]"
                                    style="font-variation-settings: 'FILL' 0;">favorite</span>
                                <span class="font-label-md font-bold favorite-text hidden md:inline">Simpan</span>
                            </button>
                        </div>
                        <div class="p-lg">
                            <div class="flex gap-sm mb-sm">
                                <span
                                    class="px-sm py-xs bg-secondary-container/15 text-primary text-xs font-bold rounded"><?php echo htmlspecialchars($recipe['category']); ?></span>
                            </div>
                            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-md">
                                <a
                                    href="detail.php?id=<?php echo htmlspecialchars($recipe['id']); ?>"><?php echo htmlspecialchars($recipe['title']); ?></a>
                            </h3>
                            <div class="flex items-center justify-between text-on-surface-variant text-sm">
                                <div class="flex items-center gap-xs">
                                    <span class="material-symbols-outlined text-[18px]">schedule</span>
                                    <?php echo htmlspecialchars($recipe['total_time']); ?> Menit
                                </div>
                                <div class="flex items-center gap-xs">
                                    <span class="material-symbols-outlined text-[18px]">signal_cellular_alt</span>
                                    <?php echo htmlspecialchars($recipe['difficulty']); ?>
                                </div>
                                <div class="flex items-center gap-xs text-secondary font-bold">
                                    <span class="material-symbols-outlined text-[18px] fill-1">star</span>
                                    <?php echo formatRating($recipe['rating']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Resep Terbaru Section -->
        <section class="max-w-container-max mx-auto px-md mb-24">
            <div class="flex justify-between items-end mb-lg">
                <div>
                    <h2 class="font-headline-lg text-headline-lg text-on-surface mb-xs">Resep Terbaru</h2>
                    <p class="text-on-surface-variant">Update harian resep segar langsung dari dapur komunitas kami.</p>
                </div>
                <a class="text-primary font-bold flex items-center gap-xs hover:gap-sm transition-all"
                    href="<?= $search_all ?>">
                    Semua Resep <span class="material-symbols-outlined">arrow_forward</span>
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-lg">
                <?php foreach ($resep_terbaru as $recipe): ?>
                    <!-- Card -->
                    <div
                        class="group bg-white rounded-2xl overflow-hidden recipe-card-shadow hover:-translate-y-2 transition-transform duration-300">
                        <div class="relative h-64">
                            <img class="w-full h-full object-cover"
                                src="<?php echo htmlspecialchars($recipe['image']); ?>" />
                            <button data-recipe-id="<?php echo $recipe['id']; ?>"
                                class="btn-favorite absolute top-md right-md bg-white/90 backdrop-blur-sm px-md py-sm rounded-full text-on-surface-variant hover:text-primary shadow-sm hover:scale-105 transition-all flex items-center gap-xs">
                                <span class="material-symbols-outlined text-[18px]"
                                    style="font-variation-settings: 'FILL' 0;">favorite</span>
                                <span class="font-label-md font-bold favorite-text hidden md:inline">Simpan</span>
                            </button>
                        </div>
                        <div class="p-lg">
                            <div class="flex gap-sm mb-sm">
                                <span
                                    class="px-sm py-xs bg-secondary-container/15 text-primary text-xs font-bold rounded"><?php echo htmlspecialchars($recipe['category']); ?></span>
                            </div>
                            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-md">
                                <a
                                    href="detail.php?id=<?php echo htmlspecialchars($recipe['id']); ?>"><?php echo htmlspecialchars($recipe['title']); ?></a>
                            </h3>
                            <div class="flex items-center justify-between text-on-surface-variant text-sm">
                                <div class="flex items-center gap-xs">
                                    <span class="material-symbols-outlined text-[18px]">schedule</span>
                                    <?php echo htmlspecialchars($recipe['total_time']); ?> Menit
                                </div>
                                <div class="flex items-center gap-xs">
                                    <span class="material-symbols-outlined text-[18px]">signal_cellular_alt</span>
                                    <?php echo htmlspecialchars($recipe['difficulty']); ?>
                                </div>
                                <div class="flex items-center gap-xs text-secondary font-bold">
                                    <span class="material-symbols-outlined text-[18px] fill-1">star</span>
                                    <?php echo formatRating($recipe['rating']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Newsletter / CTA Section -->
        <section class="max-w-container-max mx-auto px-md mb-24">
            <div
                class="bg-primary-container rounded-[40px] p-xl flex flex-col md:flex-row items-center justify-between gap-xl relative overflow-hidden">
                <div class="relative z-10 md:w-1/2 text-white">
                    <h2 class="font-headline-lg text-headline-lg mb-md">Dapatkan Inspirasi Masak Setiap Hari!</h2>
                    <p class="font-body-lg text-white/80 mb-xl">Bergabunglah dengan komunitas DapurCari dan dapatkan
                        resep eksklusif serta tips dapur langsung ke email Anda.</p>
                    <div class="flex flex-col sm:flex-row gap-md">
                        <input
                            class="flex-1 bg-white/10 border border-white/20 rounded-full px-lg py-md text-white placeholder:text-white/60 focus:outline-none focus:ring-2 focus:ring-white/50 backdrop-blur-sm"
                            placeholder="Alamat email Anda" type="email" />
                        <button
                            class="bg-white text-primary font-bold px-xl py-md rounded-full hover:bg-surface transition-all active:scale-95">Berlangganan</button>
                    </div>
                </div>
                <div class="hidden md:block relative z-10 w-1/3">
                    <img class="rounded-2xl shadow-2xl rotate-3"
                        data-alt="A lifestyle photo of a smiling person in a modern kitchen, happily preparing fresh ingredients. The kitchen is bright and well-lit with natural sunlight, featuring high-end cookware and fresh herbs. The atmosphere is warm, welcoming, and inspiring, capturing the joy of home cooking and the spirit of the 'Modern Kitchen Hearth'."
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuArNtS7GtRw1rjYYkbqL_CjSWfYtYNxRVxJ-J5YbaZHD2SDJgF2ARvWxwSpMsbvmAMDdx2Q7NF8MQvZQroH8op-WlWrPcg-zhI_ZRSunK6ruCbS8SSCM6C9ywDhb1F9YqW81HPg0VX-MgIwnYDXtx9Rkzfti8exbeb_XUbxQA02s0rQKKQ51hHEyhjtYmi_ZoU1aiVFwrigWkspdBbv895yfQvei4Qbws3H5Pz90Kt0P9oz1L_qDb3aZeSIzhzLlWQlxXus8_hW9x4" />
                </div>
                <!-- Abstract blobs -->
                <div class="absolute -bottom-24 -left-24 w-64 h-64 bg-white/5 rounded-full blur-3xl"></div>
                <div class="absolute -top-24 -right-24 w-64 h-64 bg-white/5 rounded-full blur-3xl"></div>
            </div>
        </section>
    </main>

    <?php include 'partials/footer.php'; ?>

    <script>
        document.querySelectorAll('.btn-favorite').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                const res = await fetch('api/toggle-favorite.php', {
                    method: 'POST', body: (() => { const f = new FormData(); f.append('recipe_id', btn.dataset.recipeId); return f; })()
                });
                const data = await res.json();
                if (!data.success && data.message === 'Login diperlukan') window.location = 'auth.php';

                const icon = btn.querySelector('.material-symbols-outlined');
                const text = btn.querySelector('.favorite-text');

                if (data.action === 'added') {
                    icon.style.fontVariationSettings = "'FILL' 1";
                    btn.classList.add('text-primary');
                    btn.classList.remove('text-on-surface-variant');
                    if (text) text.innerText = 'Tersimpan';
                } else {
                    icon.style.fontVariationSettings = "'FILL' 0";
                    btn.classList.remove('text-primary');
                    btn.classList.add('text-on-surface-variant');
                    if (text) text.innerText = 'Simpan';
                }
            });
        });
    </script>

</body>

</html>