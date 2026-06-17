<?php
require_once 'config/database.php';

try {
    echo "Mulai membuat tabel database DapurCari...\n\n";

    // 1. Users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "- Tabel 'users' berhasil dibuat.\n";

    // 2. Recipes table
    // Note: image using TEXT because some CDN URLs are very long
    $pdo->exec("CREATE TABLE IF NOT EXISTS recipes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        prep_time VARCHAR(50),
        cook_time VARCHAR(50),
        servings VARCHAR(50),
        difficulty VARCHAR(50),
        calories VARCHAR(50),
        protein VARCHAR(50),
        carbs VARCHAR(50),
        fat VARCHAR(50),
        image TEXT,
        tips TEXT,
        rating DECIMAL(3,1) DEFAULT 0.0,
        reviews_count INT DEFAULT 0,
        views_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    echo "- Tabel 'recipes' berhasil dibuat.\n";

    // 3. Recipe Ingredients
    $pdo->exec("CREATE TABLE IF NOT EXISTS recipe_ingredients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        recipe_id INT NOT NULL,
        ingredient VARCHAR(255) NOT NULL,
        FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    echo "- Tabel 'recipe_ingredients' berhasil dibuat.\n";

    // 4. Recipe Steps
    $pdo->exec("CREATE TABLE IF NOT EXISTS recipe_steps (
        id INT AUTO_INCREMENT PRIMARY KEY,
        recipe_id INT NOT NULL,
        step_number INT NOT NULL,
        instruction TEXT NOT NULL,
        image TEXT,
        FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    echo "- Tabel 'recipe_steps' berhasil dibuat.\n";

    // 5. Categories
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) UNIQUE NOT NULL
    ) ENGINE=InnoDB");
    echo "- Tabel 'categories' berhasil dibuat.\n";

    // 6. Recipe Categories Pivot
    $pdo->exec("CREATE TABLE IF NOT EXISTS recipe_categories (
        recipe_id INT NOT NULL,
        category_id INT NOT NULL,
        PRIMARY KEY (recipe_id, category_id),
        FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    echo "- Tabel 'recipe_categories' berhasil dibuat.\n";

    // 7. Favorites
    $pdo->exec("CREATE TABLE IF NOT EXISTS favorites (
        user_id INT NOT NULL,
        recipe_id INT NOT NULL,
        PRIMARY KEY (user_id, recipe_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    echo "- Tabel 'favorites' berhasil dibuat.\n";

    echo "\n=> Semua migrasi database selesai dengan sukses!\n";

} catch (PDOException $e) {
    die("\n[Error] Gagal saat melakukan migrasi: " . $e->getMessage() . "\n");
}
?>
