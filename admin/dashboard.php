<?php
$basePath = '../';
session_start();
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$db = getDB();

// Fetch stats
$totalRecipes = $db->query("SELECT COUNT(*) FROM recipes")->fetchColumn();
$totalCategories = $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$totalUsers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalReviews = $db->query("SELECT COUNT(*) FROM ratings")->fetchColumn();

$pageTitle = "Dashboard Admin - DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include '../partials/head.php'; ?>
<body class="bg-surface text-on-surface">
<?php $activePage = 'admin-dashboard'; include '../partials/navbar.php'; ?>

<main class="max-w-container-max mx-auto px-lg py-xl min-h-screen">
    <div class="mb-xl">
        <div class="inline-flex items-center gap-xs bg-primary/10 text-primary px-md py-xs rounded-full text-sm font-bold mb-sm">
            <span class="material-symbols-outlined text-[16px]">admin_panel_settings</span> Mode Admin
        </div>
        <h1 class="font-headline-xl text-headline-xl text-primary mb-xs">Panel Admin</h1>
        <p class="text-on-surface-variant">Kelola data utama aplikasi DapurCari secara terpusat.</p>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-lg mb-24">
        
        <!-- Recipes Widget -->
        <div class="bg-white p-lg rounded-3xl border border-outline-variant shadow-sm flex flex-col justify-between hover:shadow-md transition-all">
            <div class="flex items-start justify-between mb-md">
                <div>
                    <p class="text-on-surface-variant text-sm font-bold">Resep Masakan</p>
                    <h3 class="text-[36px] font-bold text-primary mt-xs"><?= $totalRecipes ?></h3>
                </div>
                <div class="p-sm bg-primary/10 rounded-2xl text-primary">
                    <span class="material-symbols-outlined text-[32px]">restaurant_menu</span>
                </div>
            </div>
            <a href="recipes.php" class="text-primary font-bold text-sm flex items-center gap-xs hover:underline mt-sm">
                Kelola Resep <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
        </div>

        <!-- Categories Widget -->
        <div class="bg-white p-lg rounded-3xl border border-outline-variant shadow-sm flex flex-col justify-between hover:shadow-md transition-all">
            <div class="flex items-start justify-between mb-md">
                <div>
                    <p class="text-on-surface-variant text-sm font-bold">Kategori Resep</p>
                    <h3 class="text-[36px] font-bold text-secondary mt-xs"><?= $totalCategories ?></h3>
                </div>
                <div class="p-sm bg-secondary/10 rounded-2xl text-secondary">
                    <span class="material-symbols-outlined text-[32px]">category</span>
                </div>
            </div>
            <a href="categories.php" class="text-secondary font-bold text-sm flex items-center gap-xs hover:underline mt-sm">
                Kelola Kategori <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
        </div>

        <!-- Users Widget -->
        <div class="bg-white p-lg rounded-3xl border border-outline-variant shadow-sm flex flex-col justify-between hover:shadow-md transition-all">
            <div class="flex items-start justify-between mb-md">
                <div>
                    <p class="text-on-surface-variant text-sm font-bold">Pengguna Terdaftar</p>
                    <h3 class="text-[36px] font-bold text-tertiary mt-xs"><?= $totalUsers ?></h3>
                </div>
                <div class="p-sm bg-tertiary/10 rounded-2xl text-tertiary">
                    <span class="material-symbols-outlined text-[32px]">group</span>
                </div>
            </div>
            <a href="users.php" class="text-tertiary font-bold text-sm flex items-center gap-xs hover:underline mt-sm">
                Kelola Pengguna <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
        </div>

        <!-- Reviews Widget -->
        <div class="bg-white p-lg rounded-3xl border border-outline-variant shadow-sm flex flex-col justify-between hover:shadow-md transition-all">
            <div class="flex items-start justify-between mb-md">
                <div>
                    <p class="text-on-surface-variant text-sm font-bold">Ulasan Masuk</p>
                    <h3 class="text-[36px] font-bold text-[#F4A261] mt-xs"><?= $totalReviews ?></h3>
                </div>
                <div class="p-sm bg-[#F4A261]/10 rounded-2xl text-[#F4A261]">
                    <span class="material-symbols-outlined text-[32px]">rate_review</span>
                </div>
            </div>
            <a href="../ulasan.php" class="text-[#E76F51] font-bold text-sm flex items-center gap-xs hover:underline mt-sm">
                Pantau Ulasan <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
        </div>

    </div>
</main>

<?php include '../partials/footer.php'; ?>
</body>
</html>
