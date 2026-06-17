<?php
$basePath = '../';
session_start();
if(!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit; }
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$db = getDB();
$user_id = $_SESSION['user']['id'];
$error = '';
$success = '';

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
    $ingredients = $_POST['ingredients'] ?? [];
    $steps = $_POST['steps'] ?? [];
    $tags = $_POST['tags'] ?? '';

    $final_image = '';

    // Check if local file upload
    if (!empty($_FILES['image_file']['name'])) {
        $file = $_FILES['image_file'];
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowed)) {
            $error = 'Format gambar tidak didukung (JPG, PNG, WebP, GIF only).';
        } elseif ($file['size'] > $max_size) {
            $error = 'Ukuran gambar terlalu besar. Maksimal 5MB.';
        } else {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'recipe_' . time() . '_' . uniqid() . '.' . $ext;
            $dest = dirname(__DIR__) . '/uploads/recipes/' . $filename;
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $final_image = 'uploads/recipes/' . $filename;
            } else {
                $error = 'Gagal mengunggah gambar.';
            }
        }
    } elseif (!empty($image_url)) {
        $final_image = $image_url;
    }

    if (empty($title) || empty($category) || empty($final_image)) {
        if (empty($error)) $error = 'Judul, Kategori, dan Gambar (URL atau Unggah) wajib diisi.';
    }

    if (empty($error)) {
        try {
            $db->beginTransaction();
            
            $slug = slugify($title) . '-' . time();
            
            $stmt = $db->prepare("INSERT INTO recipes (title, slug, description, category, difficulty, prep_time, cook_time, servings, calories, protein, carbs, fat, image, author_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $slug, $description, $category, $difficulty, $prep_time, $cook_time, $servings, $calories, $protein, $carbs, $fat, $final_image, $user_id]);
            $recipe_id = $db->lastInsertId();

            // Insert Ingredients
            if (!empty($ingredients)) {
                $stmt_ing = $db->prepare("INSERT INTO ingredients (recipe_id, text, sort_order) VALUES (?, ?, ?)");
                foreach ($ingredients as $index => $ing) {
                    if (trim($ing) !== '') {
                        $stmt_ing->execute([$recipe_id, trim($ing), $index]);
                    }
                }
            }

            // Insert Steps
            if (!empty($steps)) {
                $stmt_step = $db->prepare("INSERT INTO steps (recipe_id, text, sort_order) VALUES (?, ?, ?)");
                foreach ($steps as $index => $step) {
                    if (trim($step) !== '') {
                        $stmt_step->execute([$recipe_id, trim($step), $index]);
                    }
                }
            }

            // Insert Tags
            if (!empty($tags)) {
                $tagArray = array_map('trim', explode(',', $tags));
                $stmt_tag = $db->prepare("INSERT INTO recipe_tags (recipe_id, tag) VALUES (?, ?)");
                foreach ($tagArray as $t) {
                    if ($t !== '') $stmt_tag->execute([$recipe_id, $t]);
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

$pageTitle = "Buat Resep Baru - DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include '../partials/head.php'; ?>
<body class="bg-surface text-on-surface">
<?php $activePage = 'my-recipes'; include '../partials/navbar.php'; ?>

<main class="max-w-3xl mx-auto px-lg py-xl min-h-screen">
    <div class="mb-lg">
        <a href="recipes.php" class="text-primary flex items-center gap-xs hover:underline mb-md font-bold"><span class="material-symbols-outlined">arrow_back</span> Kembali</a>
        <h1 class="font-headline-xl text-headline-xl text-primary mb-xs">Buat Resep Baru</h1>
        <p class="text-on-surface-variant">Bagikan kreasi masakan terbaikmu.</p>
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
                <input type="text" name="title" required class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
            </div>
            
            <div>
                <label class="block font-bold text-sm mb-xs">Deskripsi Singkat</label>
                <textarea name="description" rows="3" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-md">
                <div>
                    <label class="block font-bold text-sm mb-xs">Kategori <span class="text-error">*</span></label>
                    <select name="category" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                        <?php
                        // Fetch categories from DB dynamically
                        $cats = $db->query("SELECT name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
                        if(empty($cats)) $cats = ['Sarapan', 'Makan Siang', 'Makan Malam', 'Snack', 'Minuman', 'Dessert', 'Vegetarian'];
                        foreach($cats as $c) echo "<option value=\"$c\">$c</option>";
                        ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-sm mb-xs">Tingkat Kesulitan</label>
                    <select name="difficulty" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                        <option value="Sangat Mudah">Sangat Mudah</option>
                        <option value="Mudah">Mudah</option>
                        <option value="Sedang">Sedang</option>
                        <option value="Sulit">Sulit</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-md">
                <div>
                    <label class="block font-bold text-sm mb-xs">Waktu Persiapan (menit)</label>
                    <input type="number" name="prep_time" value="15" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-sm mb-xs">Waktu Masak (menit)</label>
                    <input type="number" name="cook_time" value="30" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-sm mb-xs">Porsi (orang)</label>
                    <input type="number" name="servings" value="2" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                </div>
            </div>

            <!-- Enhanced Image Section -->
            <div class="bg-surface-container-lowest p-md rounded-2xl border border-outline-variant">
                <label class="block font-bold text-sm mb-md text-on-surface">Gambar Cover Resep <span class="text-error">*</span></label>
                
                <div class="flex flex-col md:flex-row gap-lg">
                    <!-- Preview Area -->
                    <div class="flex-shrink-0">
                        <img id="image-preview" src="https://ui-avatars.com/api/?name=Upload&background=f3f4f6&color=6b7280&size=200" 
                             class="w-40 h-40 rounded-xl object-cover border-2 border-dashed border-outline bg-white shadow-sm" alt="Pratinjau Gambar">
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
                            <input type="url" id="image_url" name="image_url" placeholder="https://example.com/food.jpg" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary" oninput="previewFromUrl(this.value)">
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
                    <input type="number" name="calories" value="0" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-xs">Protein (g)</label>
                    <input type="number" name="protein" value="0" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-xs">Karbo (g)</label>
                    <input type="number" name="carbs" value="0" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-xs">Lemak (g)</label>
                    <input type="number" name="fat" value="0" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary text-sm">
                </div>
            </div>
        </div>

        <!-- Dynamic Lists -->
        <div class="space-y-md">
            <h2 class="font-headline-sm text-primary border-b border-outline-variant pb-xs">Bahan-bahan</h2>
            <div id="ingredients-list" class="space-y-sm">
                <div class="flex gap-sm">
                    <input type="text" name="ingredients[]" required placeholder="1 ekor ayam potong" class="flex-1 rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary">
                </div>
            </div>
            <button type="button" onclick="addInput('ingredients-list', 'ingredients[]', 'Bahan baru')" class="text-primary font-bold text-sm flex items-center gap-xs mt-sm hover:underline"><span class="material-symbols-outlined text-[18px]">add</span> Tambah Bahan</button>
        </div>

        <div class="space-y-md">
            <h2 class="font-headline-sm text-primary border-b border-outline-variant pb-xs">Langkah-langkah</h2>
            <div id="steps-list" class="space-y-sm">
                <div class="flex gap-sm">
                    <textarea name="steps[]" required rows="2" placeholder="Cuci bersih ayam..." class="flex-1 rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary"></textarea>
                </div>
            </div>
            <button type="button" onclick="addTextarea('steps-list', 'steps[]', 'Langkah baru')" class="text-primary font-bold text-sm flex items-center gap-xs mt-sm hover:underline"><span class="material-symbols-outlined text-[18px]">add</span> Tambah Langkah</button>
        </div>

        <div class="space-y-md">
            <h2 class="font-headline-sm text-primary border-b border-outline-variant pb-xs">Tags</h2>
            <div>
                <label class="block font-bold text-sm mb-xs">Pisahkan dengan koma (Contoh: Pedas, Tradisional, Halal)</label>
                <input type="text" name="tags" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
            </div>
        </div>

        <div class="pt-lg flex justify-end">
            <button type="submit" class="bg-primary text-on-primary px-xl py-md rounded-full font-bold shadow-lg active:scale-95 transition-transform">Simpan Resep</button>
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
            const preview = document.getElementById('image-preview');
            preview.src = e.target.result;
            preview.classList.remove('border-dashed');
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function previewFromUrl(url) {
    if (url.trim() !== '') {
        const preview = document.getElementById('image-preview');
        preview.src = url;
        preview.classList.remove('border-dashed');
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
