<?php
$basePath = '../';
session_start();
require_once '../config/db.php';
require_once '../config/functions.php';
requireAdmin();

$db = getDB();
$error = '';
$success = '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: categories.php");
    exit;
}

$stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$id]);
$category = $stmt->fetch();

if (!$category) {
    header("Location: categories.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $icon = sanitize($_POST['icon'] ?? 'category');
    
    if (empty($name)) {
        $error = 'Nama kategori tidak boleh kosong.';
    } else {
        $slug = slugify($name);
        try {
            // Check if slug or name already exists in OTHER categories
            $stmt = $db->prepare("SELECT id FROM categories WHERE (name = ? OR slug = ?) AND id != ?");
            $stmt->execute([$name, $slug, $id]);
            if ($stmt->fetch()) {
                $error = 'Kategori dengan nama tersebut sudah ada.';
            } else {
                $stmt = $db->prepare("UPDATE categories SET name = ?, slug = ?, icon = ? WHERE id = ?");
                $stmt->execute([$name, $slug, $icon, $id]);
                header("Location: categories.php");
                exit;
            }
        } catch (Exception $e) {
            $error = 'Gagal memperbarui kategori: ' . $e->getMessage();
        }
    }
}

$pageTitle = "Edit Kategori - DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include '../partials/head.php'; ?>
<body class="bg-surface text-on-surface">
<?php $activePage = 'admin-dashboard'; include '../partials/navbar.php'; ?>

<main class="max-w-xl mx-auto px-lg py-xl min-h-screen">
    <div class="mb-lg">
        <a href="categories.php" class="text-primary flex items-center gap-xs hover:underline mb-md font-bold">
            <span class="material-symbols-outlined">arrow_back</span> Kembali
        </a>
        <h1 class="font-headline-xl text-headline-xl text-primary mb-xs">Edit Kategori</h1>
        <p class="text-on-surface-variant">Ubah detail kategori hidangan.</p>
    </div>

    <?php if($error): ?>
        <div class="bg-error-container text-on-error-container p-md rounded-xl mb-lg font-bold"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="" class="space-y-lg bg-white p-xl rounded-3xl shadow-sm border border-outline-variant">
        <div>
            <label class="block font-bold text-sm mb-xs">Nama Kategori <span class="text-error">*</span></label>
            <input type="text" name="name" required value="<?= htmlspecialchars($category['name']) ?>"
                   class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
        </div>

        <div>
            <label class="block font-bold text-sm mb-xs">Icon Kategori (Material Symbols)</label>
            <select name="icon" class="w-full rounded-xl border-outline-variant bg-[#FFF0E0] focus:ring-primary focus:border-primary">
                <?php
                $icons = [
                    'category' => 'Default (Kategori)',
                    'restaurant' => 'Makan (Restaurant)',
                    'dinner_dining' => 'Makan Malam (Dinner)',
                    'free_breakfast' => 'Sarapan (Coffee/Breakfast)',
                    'bakery_dining' => 'Roti / Kue (Bakery)',
                    'local_bar' => 'Minuman (Bar)',
                    'icecream' => 'Es Krim (Icecream)',
                    'eco' => 'Vegetarian (Eco)',
                    'cookie' => 'Cemilan (Cookie)',
                    'soup_kitchen' => 'Sup (Soup)'
                ];
                foreach ($icons as $val => $label) {
                    $selected = ($category['icon'] === $val) ? 'selected' : '';
                    echo "<option value=\"$val\" $selected>$label</option>";
                }
                ?>
            </select>
        </div>

        <div class="pt-lg flex justify-end">
            <button type="submit" class="bg-primary text-on-primary px-xl py-md rounded-full font-bold shadow-lg active:scale-[0.98] transition-all">
                Simpan Perubahan
            </button>
        </div>
    </form>
</main>

<?php include '../partials/footer.php'; ?>
</body>
</html>
