<?php
$basePath = '../';
session_start();
if(!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit; }
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$db = getDB();
$user_id = $_SESSION['user']['id'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';
$success = '';

if ($id <= 0) { header('Location: recipes.php'); exit; }

// Fetch existing recipe
$stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND author_id = ?");
$stmt->execute([$id, $user_id]);
$recipe = $stmt->fetch();
if (!$recipe) { header('Location: recipes.php'); exit; }

// Fetch associated data
$stmt = $db->prepare("SELECT text FROM ingredients WHERE recipe_id = ? ORDER BY sort_order");
$stmt->execute([$id]);
$ingredients = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $db->prepare("SELECT text FROM steps WHERE recipe_id = ? ORDER BY sort_order");
$stmt->execute([$id]);
$steps = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $db->prepare("SELECT tag FROM recipe_tags WHERE recipe_id = ?");
$stmt->execute([$id]);
$tags = implode(', ', $stmt->fetchAll(PDO::FETCH_COLUMN));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    $difficulty = sanitize($_POST['difficulty']);
    $prep_time = (int)$_POST['prep_time'];
    $cook_time = (int)$_POST['cook_time'];
    $servings = (int)$_POST['servings'];
    $calories = (int)$_POST['calories'];
    $protein = (int)$_POST['protein'];
    $carbs = (int)$_POST['carbs'];
    $fat = (int)$_POST['fat'];
    $image_url = sanitize($_POST['image_url'] ?? '');
    $post_ingredients = $_POST['ingredients'] ?? [];
    $post_steps = $_POST['steps'] ?? [];
    $post_tags = $_POST['tags'] ?? '';

    $final_image = $recipe['image']; // keep existing image default

    // Check if a local file was uploaded
    if (!empty($_FILES['image_file']['name'])) {
        $file = $_FILES['image_file'];
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5 MB

        if (!in_array($file['type'], $allowed)) {
            $error = 'Format gambar tidak didukung (JPG, PNG, WebP, GIF only).';
        } elseif ($file['size'] > $max_size) {
            $error = 'Ukuran gambar terlalu besar. Maksimal 5MB.';
        } else {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'recipe_' . time() . '_' . uniqid() . '.' . $ext;
            $dest = dirname(__DIR__) . '/uploads/recipes/' . $filename;
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                // Delete existing local file if any
                if ($recipe['image'] && strpos($recipe['image'], 'uploads/recipes/') === 0) {
                    @unlink(dirname(__DIR__) . '/' . $recipe['image']);
                }
                $final_image = 'uploads/recipes/' . $filename;
            } else {
                $error = 'Gagal mengunggah gambar.';
            }
        }
    } elseif (!empty($image_url)) {
        if ($image_url !== $recipe['image']) {
             // delete old local image file if swapping to URL
             if ($recipe['image'] && strpos($recipe['image'], 'uploads/recipes/') === 0) {
                 @unlink(dirname(__DIR__) . '/' . $recipe['image']);
             }
        }
        $final_image = $image_url;
    }

    if (empty($title) || empty($category) || empty($final_image)) {
        if (empty($error)) $error = 'Judul, Kategori, dan Gambar wajib diisi.';
    }

    if (empty($error)) {
        try {
            $db->beginTransaction();
            
            $stmt = $db->prepare("UPDATE recipes SET title=?, description=?, category=?, difficulty=?, prep_time=?, cook_time=?, servings=?, calories=?, protein=?, carbs=?, fat=?, image=? WHERE id=? AND author_id=?");
            $stmt->execute([$title, $description, $category, $difficulty, $prep_time, $cook_time, $servings, $calories, $protein, $carbs, $fat, $final_image, $id, $user_id]);

            // Clear old data
            $db->prepare("DELETE FROM ingredients WHERE recipe_id=?")->execute([$id]);
            $db->prepare("DELETE FROM steps WHERE recipe_id=?")->execute([$id]);
            $db->prepare("DELETE FROM recipe_tags WHERE recipe_id=?")->execute([$id]);

            // Insert new Ingredients
            if (!empty($post_ingredients)) {
                $stmt_ing = $db->prepare("INSERT INTO ingredients (recipe_id, text, sort_order) VALUES (?, ?, ?)");
                foreach ($post_ingredients as $index => $ing) {
                    if (trim($ing) !== '') {
                        $stmt_ing->execute([$id, trim($ing), $index]);
                    }
                }
            }

            // Insert new Steps
            if (!empty($post_steps)) {
                $stmt_step = $db->prepare("INSERT INTO steps (recipe_id, text, sort_order) VALUES (?, ?, ?)");
                foreach ($post_steps as $index => $step) {
                    if (trim($step) !== '') {
                        $stmt_step->execute([$id, trim($step), $index]);
                    }
                }
            }

            // Insert new Tags
            if (!empty($post_tags)) {
                $tagArray = array_map('trim', explode(',', $post_tags));
                $stmt_tag = $db->prepare("INSERT INTO recipe_tags (recipe_id, tag) VALUES (?, ?)");
                foreach ($tagArray as $t) {
                    if ($t !== '') $stmt_tag->execute([$id, $t]);
                }
            }

            $db->commit();
            header("Location: recipes.php");
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}

$pageTitle = "Edit Resep - DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include '../partials/head.php'; ?>
<body class="bg-surface text-on-surface">
<?php $activePage = 'my-recipes'; include '../partials/navbar.php'; ?>

<main class="max-w-3xl mx-auto px-lg py-xl min-h-screen">
    <div class="mb-lg">
        <a href="recipes.php" class="text-primary flex items-center gap-xs hover:underline mb-md font-bold"><span class="material-symbols-outlined">arrow_back</span> Kembali</a>
        <h1 class="font-headline-xl text-headline-xl text-primary mb-xs">Edit Resep</h1>
        <p class="text-on-surface-variant">Perbarui informasi resep Anda.</p>
    </div>

    <?php if($error): ?>
        <div class="bg-error-container text-on-error-container p-md rounded-xl mb-lg font-bold"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data" class="space-y-lg bg-white p-xl rounded-3xl shadow-sm border border-outline-variant">
        
        <!-- Basic Info -->
        <div class="space-y-md">
            <h2 class="font-headline-sm text-primary border-b border-outline-variant pb-xs">Informasi Dasar</h2>
            
            <div>
                <label class="block font-bold text-sm mb-xs">Judul Resep <span class="text-error">*</span></label>
                <input type="text" name="title" value="<?= htmlspecialchars($recipe['title']) ?>" required class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
            </div>
            
            <div>
                <label class="block font-bold text-sm mb-xs">Deskripsi Singkat</label>
                <textarea name="description" rows="3" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary"><?= htmlspecialchars($recipe['description']) ?></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-md">
                <div>
                    <label class="block font-bold text-sm mb-xs">Kategori <span class="text-error">*</span></label>
                    <select name="category" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                        <?php
                        $cats = $db->query("SELECT name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
                        if(empty($cats)) $cats = ['Sarapan', 'Makan Siang', 'Makan Malam', 'Snack', 'Minuman', 'Dessert', 'Vegetarian'];
                        foreach($cats as $c) {
                            $sel = ($c == $recipe['category']) ? 'selected' : '';
                            echo "<option value=\"$c\" $sel>$c</option>";
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-sm mb-xs">Tingkat Kesulitan</label>
                    <select name="difficulty" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                        <?php
                        $diffs = ['Sangat Mudah', 'Mudah', 'Sedang', 'Sulit'];
                        foreach($diffs as $d) {
                            $sel = ($d == $recipe['difficulty']) ? 'selected' : '';
                            echo "<option value=\"$d\" $sel>$d</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-md">
                <div>
                    <label class="block font-bold text-sm mb-xs">Waktu Persiapan (menit)</label>
                    <input type="number" name="prep_time" value="<?= $recipe['prep_time'] ?>" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-sm mb-xs">Waktu Masak (menit)</label>
                    <input type="number" name="cook_time" value="<?= $recipe['cook_time'] ?>" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-sm mb-xs">Porsi (orang)</label>
                    <input type="number" name="servings" value="<?= $recipe['servings'] ?>" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                </div>
            </div>

            <!-- Enhanced Image Section -->
            <div class="bg-surface-container-lowest p-md rounded-2xl border border-outline-variant">
                <label class="block font-bold text-sm mb-md text-on-surface">Gambar Cover Resep <span class="text-error">*</span></label>
                
                <div class="flex flex-col md:flex-row gap-lg">
                    <!-- Preview Area -->
                    <div class="flex-shrink-0">
                        <?php 
                           $current_img = $recipe['image'];
                           $img_display = (strpos($current_img, 'http') === 0) ? $current_img : '../'.ltrim($current_img, '/');
                        ?>
                        <img id="image-preview" src="<?= htmlspecialchars($img_display) ?>" 
                             class="w-40 h-40 rounded-xl object-cover border-2 border-outline-variant bg-white shadow-sm" alt="Pratinjau Gambar">
                    </div>
                    
                    <!-- Upload Controls -->
                    <div class="flex-1 space-y-md">
                        <div>
                            <p class="text-xs font-bold text-on-surface-variant mb-sm uppercase tracking-wider">Metode 1: Unggah Berkas</p>
                            <label class="flex items-center gap-sm cursor-pointer w-fit bg-primary-container text-on-primary-container hover:bg-primary/20 px-lg py-sm rounded-full transition-colors font-bold">
                                <span class="material-symbols-outlined">cloud_upload</span>
                                Pilih File Gambar
                                <input type="file" name="image_file" accept="image/*" class="hidden" onchange="previewImage(event)">
                            </label>
                            <p class="text-xs text-outline mt-xs">JPG, PNG, WebP atau GIF. Maksimal 5MB.</p>
                        </div>
                        
                        <div class="flex items-center gap-md">
                           <div class="h-px bg-outline-variant flex-1"></div>
                           <span class="text-xs font-bold text-outline">ATAU</span>
                           <div class="h-px bg-outline-variant flex-1"></div>
                        </div>

                        <div>
                            <p class="text-xs font-bold text-on-surface-variant mb-sm uppercase tracking-wider">Metode 2: Gunakan URL</p>
                            <input type="url" id="image_url" name="image_url" value="<?= htmlspecialchars($recipe['image']) ?>" placeholder="https://example.com/food.jpg" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary" oninput="previewFromUrl(this.value)">
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Nutrition -->
        <div class="space-y-md">
            <h2 class="font-headline-sm text-primary border-b border-outline-variant pb-xs">Nutrisi (per porsi)</h2>
            <div class="grid grid-cols-4 gap-md">
                <div>
                    <label class="block text-xs font-bold mb-xs">Kalori (kcal)</label>
                    <input type="number" name="calories" value="<?= $recipe['calories'] ?>" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-xs">Protein (g)</label>
                    <input type="number" name="protein" value="<?= $recipe['protein'] ?>" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-xs">Karbo (g)</label>
                    <input type="number" name="carbs" value="<?= $recipe['carbs'] ?>" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-xs">Lemak (g)</label>
                    <input type="number" name="fat" value="<?= $recipe['fat'] ?>" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary text-sm">
                </div>
            </div>
        </div>

        <!-- Dynamic Lists -->
        <div class="space-y-md">
            <h2 class="font-headline-sm text-primary border-b border-outline-variant pb-xs">Bahan-bahan</h2>
            <div id="ingredients-list" class="space-y-sm">
                <?php if(empty($ingredients)): ?>
                <div class="flex gap-sm">
                    <input type="text" name="ingredients[]" required placeholder="1 ekor ayam potong" class="flex-1 rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary">
                </div>
                <?php else: ?>
                    <?php foreach($ingredients as $ing): ?>
                    <div class="flex gap-sm mt-sm">
                        <input type="text" name="ingredients[]" value="<?= htmlspecialchars($ing) ?>" required class="flex-1 rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary">
                        <button type="button" onclick="this.parentElement.remove()" class="text-error p-sm"><span class="material-symbols-outlined">delete</span></button>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" onclick="addInput('ingredients-list', 'ingredients[]', 'Bahan baru')" class="text-primary font-bold text-sm flex items-center gap-xs mt-sm hover:underline"><span class="material-symbols-outlined text-[18px]">add</span> Tambah Bahan</button>
        </div>

        <div class="space-y-md">
            <h2 class="font-headline-sm text-primary border-b border-outline-variant pb-xs">Langkah-langkah</h2>
            <div id="steps-list" class="space-y-sm">
                <?php if(empty($steps)): ?>
                <div class="flex gap-sm">
                    <textarea name="steps[]" required rows="2" placeholder="Cuci bersih ayam..." class="flex-1 rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary"></textarea>
                </div>
                <?php else: ?>
                    <?php foreach($steps as $step): ?>
                    <div class="flex gap-sm mt-sm">
                        <textarea name="steps[]" required rows="2" class="flex-1 rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary"><?= htmlspecialchars($step) ?></textarea>
                        <button type="button" onclick="this.parentElement.remove()" class="text-error p-sm"><span class="material-symbols-outlined">delete</span></button>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" onclick="addTextarea('steps-list', 'steps[]', 'Langkah baru')" class="text-primary font-bold text-sm flex items-center gap-xs mt-sm hover:underline"><span class="material-symbols-outlined text-[18px]">add</span> Tambah Langkah</button>
        </div>

        <div class="space-y-md">
            <h2 class="font-headline-sm text-primary border-b border-outline-variant pb-xs">Tags</h2>
            <div>
                <label class="block font-bold text-sm mb-xs">Pisahkan dengan koma (Contoh: Pedas, Tradisional, Halal)</label>
                <input type="text" name="tags" value="<?= htmlspecialchars($tags) ?>" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
            </div>
        </div>

        <div class="pt-lg flex justify-end">
            <button type="submit" class="bg-primary text-on-primary px-xl py-md rounded-full font-bold shadow-lg active:scale-95 transition-transform">Simpan Perubahan</button>
        </div>

    </form>
</main>

<?php include '../partials/footer.php'; ?>

<script>
function previewImage(event) {
    const input = event.target;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('image-preview').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function previewFromUrl(url) {
    if (url.trim() !== '') {
        document.getElementById('image-preview').src = url;
    }
}

function addInput(containerId, name, placeholder) {
    const container = document.getElementById(containerId);
    const div = document.createElement('div');
    div.className = 'flex gap-sm mt-sm';
    div.innerHTML = `
        <input type="text" name="${name}" placeholder="${placeholder}" class="flex-1 rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary">
        <button type="button" onclick="this.parentElement.remove()" class="text-error p-sm"><span class="material-symbols-outlined">delete</span></button>
    `;
    container.appendChild(div);
}

function addTextarea(containerId, name, placeholder) {
    const container = document.getElementById(containerId);
    const div = document.createElement('div');
    div.className = 'flex gap-sm mt-sm';
    div.innerHTML = `
        <textarea name="${name}" rows="2" placeholder="${placeholder}" class="flex-1 rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary"></textarea>
        <button type="button" onclick="this.parentElement.remove()" class="text-error p-sm"><span class="material-symbols-outlined">delete</span></button>
    `;
    container.appendChild(div);
}
</script>
</body>
</html>
