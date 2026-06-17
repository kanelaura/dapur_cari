<?php
$activePage = isset($activePage) ? $activePage : '';
?>
<nav class="sticky top-0 bg-surface z-50 shadow-sm">
    <div class="flex justify-between items-center px-lg py-md max-w-container-max mx-auto">
        <!-- Logo -->
        <a href="<?= $basePath ?? '' ?>index.php" class="text-primary font-headline-md text-headline-md font-bold">
            DapurCari
        </a>
 
        <!-- Nav Links -->
        <div class="hidden md:flex gap-lg">
            <a href="<?= $basePath ?? '' ?>index.php" class="<?php echo $activePage === 'beranda' ? 'border-b-2 border-primary text-primary font-bold' : 'text-on-surface hover:text-primary transition-colors'; ?>">Beranda</a>
            <a href="<?= $basePath ?? '' ?>search.php" class="<?php echo $activePage === 'kategori' ? 'border-b-2 border-primary text-primary font-bold' : 'text-on-surface hover:text-primary transition-colors'; ?>">Kategori</a>
            <a href="<?= $basePath ?? '' ?>favorit.php" class="<?php echo $activePage === 'favorit' ? 'border-b-2 border-primary text-primary font-bold' : 'text-on-surface hover:text-primary transition-colors'; ?>">Favorit</a>
            <a href="<?= $basePath ?? '' ?>ulasan.php" class="<?php echo $activePage === 'ulasan' ? 'border-b-2 border-primary text-primary font-bold' : 'text-on-surface hover:text-primary transition-colors'; ?>">Ulasan</a>
            <?php if(isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin'): ?>
            <a href="<?= $basePath ?? '' ?>admin/recipes.php" class="<?php echo $activePage === 'my-recipes' ? 'border-b-2 border-primary text-primary font-bold' : 'text-on-surface hover:text-primary transition-colors'; ?>">Kelola Resep</a>
            <a href="<?= $basePath ?? '' ?>admin/dashboard.php" class="<?php echo $activePage === 'admin-dashboard' ? 'border-b-2 border-primary text-primary font-bold' : 'text-on-surface hover:text-primary transition-colors'; ?>">Panel Admin</a>
            <?php endif; ?>
        </div>
 
        <!-- Right Side -->
        <div class="flex items-center gap-md">
            <?php if (isset($_SESSION['user'])): ?>
                <!-- Avatar Dropdown (click-toggled) -->
                <div class="relative" id="profile-dropdown-wrapper">
                    <button id="profile-btn" onclick="toggleProfileMenu(event)" class="flex items-center gap-sm focus:outline-none">
                        <div class="w-10 h-10 rounded-full bg-primary text-on-primary flex items-center justify-center font-bold text-lg select-none cursor-pointer hover:opacity-90 transition-opacity">
                            <?php echo strtoupper(substr($_SESSION['user']['name'] ?? 'U', 0, 1)); ?>
                        </div>
                    </button>
                    <!-- Dropdown Menu -->
                    <div id="profile-menu" class="absolute right-0 top-full mt-1 w-52 bg-white rounded-xl shadow-xl border border-outline-variant overflow-hidden hidden z-50">
                        <div class="px-md py-sm border-b border-outline-variant">
                            <p class="font-bold text-on-surface text-sm truncate"><?php echo htmlspecialchars($_SESSION['user']['name'] ?? ''); ?></p>
                            <p class="text-on-surface-variant text-xs truncate"><?php echo htmlspecialchars($_SESSION['user']['email'] ?? ''); ?></p>
                        </div>
                        <a href="<?= $basePath ?? '' ?>profile.php" class="flex items-center gap-sm px-md py-sm text-on-surface hover:bg-surface-container transition-colors">
                            <span class="material-symbols-outlined text-[18px]">person</span> Profil
                        </a>
                        <a href="<?= $basePath ?? '' ?>settings.php" class="flex items-center gap-sm px-md py-sm text-on-surface hover:bg-surface-container transition-colors">
                            <span class="material-symbols-outlined text-[18px]">settings</span> Pengaturan
                        </a>
                        <div class="h-px bg-outline-variant mx-md"></div>
                        <a href="<?= $basePath ?? '' ?>logout.php" class="flex items-center gap-sm px-md py-sm text-error hover:bg-error/10 transition-colors">
                            <span class="material-symbols-outlined text-[18px]">logout</span> Keluar
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Auth Buttons -->
                <a href="<?= $basePath ?? '' ?>auth.php?action=login" class="text-primary font-label-md text-label-md hover:bg-primary-container/10 px-md py-sm rounded-full transition-colors">Masuk</a>
                <a href="<?= $basePath ?? '' ?>auth.php?action=register" class="bg-primary text-on-primary font-label-md text-label-md px-md py-sm rounded-full hover:bg-primary-container transition-colors">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
function toggleProfileMenu(e) {
    e.stopPropagation();
    const menu = document.getElementById('profile-menu');
    menu.classList.toggle('hidden');
}

// Close when clicking anywhere outside the wrapper
document.addEventListener('click', function(e) {
    const wrapper = document.getElementById('profile-dropdown-wrapper');
    const menu = document.getElementById('profile-menu');
    if (wrapper && menu && !wrapper.contains(e.target)) {
        menu.classList.add('hidden');
    }
});
</script>
