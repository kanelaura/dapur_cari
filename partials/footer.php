<footer class="bg-surface-container-low border-t border-surface-variant mt-xl py-xl">
    <div class="max-w-container-max mx-auto px-lg grid grid-cols-1 md:grid-cols-4 gap-lg">
        <!-- Branding -->
        <div>
            <h2 class="text-primary font-headline-md text-headline-md font-bold mb-sm">DapurCari</h2>
            <p class="text-on-surface-variant font-body-md text-body-md">Temukan dan bagikan resep masakan nusantara dan mancanegara dengan mudah.</p>
        </div>
        
        <!-- Navigasi -->
        <div>
            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-md">Navigasi</h3>
            <ul class="space-y-sm flex flex-col">
                <li><a href="<?= $basePath ?? '' ?>index.php" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">Beranda</a></li>
                <li><a href="<?= $basePath ?? '' ?>search.php" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">Kategori</a></li>
                <li><a href="<?= $basePath ?? '' ?>favorit.php" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">Favorit</a></li>
            </ul>
        </div>
        
        <!-- Dukungan -->
        <div>
            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-md">Dukungan</h3>
            <ul class="space-y-sm flex flex-col">
                <li><a href="<?= $basePath ?? '' ?>faq.php" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">FAQ</a></li>
                <li><a href="<?= $basePath ?? '' ?>contact.php" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">Kontak Kami</a></li>
                <li><a href="<?= $basePath ?? '' ?>privacy.php" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">Kebijakan Privasi</a></li>
                <li><a href="<?= $basePath ?? '' ?>terms.php" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">Syarat & Ketentuan</a></li>
            </ul>
        </div>

        <!-- Ikuti Kami -->
        <div>
            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-md">Ikuti Kami</h3>
            <div class="flex gap-md">
                <a href="#" class="w-10 h-10 rounded-full bg-surface-container flex items-center justify-center text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-colors">
                    <span class="material-symbols-outlined">share</span>
                </a>
                <a href="#" class="w-10 h-10 rounded-full bg-surface-container flex items-center justify-center text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-colors">
                    <span class="material-symbols-outlined">photo_camera</span>
                </a>
                <a href="#" class="w-10 h-10 rounded-full bg-surface-container flex items-center justify-center text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-colors">
                    <span class="material-symbols-outlined">play_arrow</span>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Copyright -->
    <div class="max-w-container-max mx-auto px-lg mt-xl pt-lg border-t border-surface-variant text-center">
        <p class="text-on-surface-variant font-body-md text-body-md">&copy; <?php echo date('Y'); ?> DapurCari. All rights reserved.</p>
    </div>
</footer>

<script>
// Mouse side-button navigation (button 3 = Back, button 4 = Forward)
document.addEventListener('mouseup', function(e) {
    if (e.button === 3) {        // side button "back"
        e.preventDefault();
        history.back();
    } else if (e.button === 4) { // side button "forward"
        e.preventDefault();
        history.forward();
    }
});
// Also block the default context-menu on those buttons (some browsers fire it)
document.addEventListener('mousedown', function(e) {
    if (e.button === 3 || e.button === 4) e.preventDefault();
});
</script>
