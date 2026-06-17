<?php
// Ensure $recipe variable exists to prevent warnings if included directly
if (!isset($recipe) || !is_array($recipe)) {
    $recipe = [
        'id' => 0,
        'title' => 'Unknown Recipe',
        'image' => 'https://via.placeholder.com/400x300?text=No+Image',
        'category' => 'Uncategorized',
        'time' => '-',
        'difficulty' => '-',
        'rating' => '0.0'
    ];
}
?>
<a href="detail.php?id=<?php echo htmlspecialchars($recipe['id']); ?>" class="block group h-full">
    <div class="bg-white rounded-2xl overflow-hidden hover:-translate-y-2 transition-transform duration-300 shadow-sm hover:shadow-md relative h-full flex flex-col">
        <!-- Image Container -->
        <div class="relative h-64 w-full shrink-0">
            <img src="<?php echo htmlspecialchars($recipe['image']); ?>" alt="<?php echo htmlspecialchars($recipe['title']); ?>" class="w-full h-full object-cover">
            
            <!-- Favorite Button -->
            <button class="absolute top-md right-md w-10 h-10 rounded-full bg-surface/80 backdrop-blur-sm flex items-center justify-center text-on-surface hover:text-error transition-colors z-10 hover:bg-surface focus:outline-none" onclick="event.preventDefault(); /* Add favorite logic here */">
                <span class="material-symbols-outlined">favorite</span>
            </button>
        </div>

        <!-- Card Body -->
        <div class="p-md flex flex-col flex-grow">
            <!-- Category Badge -->
            <div class="mb-sm">
                <span class="inline-block bg-secondary-container/15 text-primary font-label-md text-label-md px-sm py-xs rounded-full">
                    <?php echo htmlspecialchars($recipe['category']); ?>
                </span>
            </div>
            
            <!-- Title -->
            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-md line-clamp-2 group-hover:text-primary transition-colors flex-grow">
                <?php echo htmlspecialchars($recipe['title']); ?>
            </h3>
            
            <!-- Info Row -->
            <div class="flex items-center gap-sm text-on-surface-variant font-body-md text-body-md mt-auto pt-sm border-t border-surface-variant">
                <div class="flex items-center gap-xs">
                    <span class="material-symbols-outlined text-[18px]">schedule</span>
                    <span><?php echo htmlspecialchars($recipe['time']); ?></span>
                </div>
                <div class="w-1 h-1 rounded-full bg-outline-variant"></div>
                <div class="flex items-center gap-xs">
                    <span class="material-symbols-outlined text-[18px]">signal_cellular_alt</span>
                    <span><?php echo htmlspecialchars($recipe['difficulty']); ?></span>
                </div>
                <div class="w-1 h-1 rounded-full bg-outline-variant"></div>
                <div class="flex items-center gap-xs text-secondary">
                    <span class="material-symbols-outlined text-[18px] text-secondary-container fill-1">star</span>
                    <span class="font-bold"><?php echo htmlspecialchars($recipe['rating']); ?></span>
                </div>
            </div>
        </div>
    </div>
</a>
