<?php
session_start();
require_once 'config/db.php';
$pdo = getDB();

$mode = isset($_GET['mode']) ? $_GET['mode'] : 'login';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = htmlspecialchars($_POST['email']);
    $password = $_POST['password'];

    try {
      $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
      $stmt->execute(['email' => $email]);
      $user = $stmt->fetch();

      if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
          'id' => $user['id'],
          'name' => $user['name'],
          'email' => $user['email'],
          'role' => $user['role'] ?? 'user',
        ];
        header('Location: index.php');
        exit;
      } else {
        $error = 'Email atau password salah.';
      }
    } catch (PDOException $e) {
      $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
    }
  }

  if (isset($_POST['action']) && $_POST['action'] === 'register') {
    $name = htmlspecialchars($_POST['name']);
    $email = htmlspecialchars($_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if ($password !== $password_confirm) {
      $error = 'Password dan konfirmasi password tidak cocok.';
      $mode = 'register';
    } else {
      try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
          $error = 'Email sudah terdaftar. Silakan gunakan email lain.';
          $mode = 'register';
        } else {
          $hashed_password = password_hash($password, PASSWORD_DEFAULT);
          $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (:name, :email, :password)");
          $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $hashed_password
          ]);

          $success = 'Akun berhasil dibuat! Silakan masuk.';
          $mode = 'login';
        }
      } catch (PDOException $e) {
        $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        $mode = 'register';
      }
    }
  }
}

$pageTitle = "Masuk & Daftar | DapurCari";
?>
<!DOCTYPE html>
<html lang="id">
<?php include 'partials/head.php'; ?>
<style>
  body {
    background-color: #fcf9f8;
  }

  .bg-custom-orange {
    background: linear-gradient(135deg, #E8621A 0%, #a43e00 100%)
  }

  .spice-pattern {
    background-image: url(https://lh3.googleusercontent.com/aida-public/AB6AXuDZZ8fXOTIMPfVELn_z75-LmxxRPrlaJj0QvuPD1Y4nfRkUpHXY-3SmjCfkjI_sf4_B-8hVmbawZ6iwt5w2vVp-oaDPv63rV_bk0saPqDoFHhoqLz52DMAOm7mhA66K9iCc8xQp3SDGmhEnJA72B4rJFgaQP9C5Kin2lLMGIG5AdRfIJrkWesPgHI58_5NExLRz2UFLd11-FJlb8zVh-b-W6fYHd8OFptiqRBYIJGjFuM5_PatiVGAWF36gywHycQm0YJlRQQeU-Ew);
    opacity: 0.1
  }
</style>

<body class="overflow-x-hidden">
  <main class="flex min-h-screen">
    <!-- Left Side: Visual Panel -->
    <section
      class="hidden lg:flex lg:w-1/2 bg-custom-orange relative overflow-hidden flex-col justify-center items-center p-xl">
      <div class="absolute inset-0 spice-pattern"></div>
      <div class="relative z-10 max-w-md text-center">
        <!-- Brand Identity from JSON Logic -->
        <div class="mb-lg">
          <span class="font-headline-xl text-headline-xl text-white font-bold tracking-tight">DapurCari</span>
        </div>
        <h1 class="font-headline-lg text-headline-lg text-white mb-md">Masak lebih mudah, hidup lebih lezat</h1>
        <p class="font-body-lg text-body-lg text-primary-fixed opacity-90">Temukan ribuan resep autentik Indonesia dan
          bagikan kehangatan dapur Anda dengan komunitas kami.</p>
      </div>
      <!-- Decorative Element: Abstract Food Illustration -->
      <div
        class="absolute bottom-0 right-0 opacity-20 w-full h-1/2 flex items-end justify-end translate-y-10 translate-x-10">
        <img alt="Indonesian Spices" class="w-full h-full object-cover rounded-tl-[120px]"
          data-alt="A macro photography shot of colorful Indonesian spices like turmeric, star anise, and cloves arranged artistically on a rustic stone surface. The lighting is warm and directional, creating deep shadows and highlighting the tactile textures of the spices. The overall aesthetic is rich, vibrant, and evocative of a modern home kitchen, perfectly aligned with a premium culinary brand identity."
          src="https://lh3.googleusercontent.com/aida-public/AB6AXuBrPU7K6sEbEsomp4DHisDP5gjvcSOrqTGG0uJX0CZCDFC4eyNteeLSrokmcWMs_tr4sqrvbrhn4lrJ2O0jjWB6KUtRqUQlHSl9CiPqaQ8vkmUBGkYaRZdwejEiz1ekLa3oInToGTJ3AEUc7akIScdTlFqq5fPA902y7NN36IRxJgnDF489aKiCioo8YeNVYh0qD0OcUamvmZiTnmAKFMTXVkbepYozNxdLDPwFAMNxt3a9CE0IwfJMQaC6f9IJoIYmuhXgXKla6o8" />
      </div>
    </section>
    <!-- Right Side: Auth Forms -->
    <section
      class="w-full lg:w-1/2 bg-[#FFF8F0] flex flex-col items-center justify-center p-md md:p-xl overflow-y-auto">
      <div class="w-full max-w-[480px] bg-white rounded-[32px] shadow-[0_4px_20px_rgba(232,98,26,0.08)] p-lg md:p-xl">
        <!-- Tab Switcher -->
        <div class="flex bg-surface-container rounded-full p-xs mb-xl">
          <a href="auth.php?mode=login"
            class="flex-1 text-center py-sm rounded-full transition-all <?= $mode === 'login' ? 'text-primary font-headline-sm text-headline-sm font-bold bg-white shadow-sm' : 'text-on-surface-variant font-headline-sm text-headline-sm font-medium hover:text-primary' ?>">
            Masuk
          </a>
          <a href="auth.php?mode=register"
            class="flex-1 text-center py-sm rounded-full transition-all <?= $mode === 'register' ? 'text-primary font-headline-sm text-headline-sm font-bold bg-white shadow-sm' : 'text-on-surface-variant font-headline-sm text-headline-sm font-medium hover:text-primary' ?>">
            Daftar
          </a>
        </div>

        <?php if ($mode === 'login'): ?>
          <!-- Login Form Content -->
          <div id="login-form">
            <header class="mb-lg">
              <h2 class="font-headline-md text-headline-md text-on-surface mb-xs">Selamat Datang Kembali</h2>
              <p class="font-body-md text-body-md text-on-surface-variant">Ayo mulai memasak hidangan favorit hari ini.
              </p>
            </header>
            <?php if ($success): ?>
              <p class="text-primary font-bold text-sm px-sm mb-md"><?= $success ?></p>
            <?php endif; ?>
            <?php if ($error): ?>
              <p class="text-error text-sm px-sm mb-md"><?= $error ?></p>
            <?php endif; ?>
            <form action="auth.php" method="POST" class="space-y-md">
              <input type="hidden" name="action" value="login" />
              <div class="space-y-xs">
                <label class="font-label-md text-label-md text-on-surface-variant px-sm">Email</label>
                <input name="email"
                  class="w-full px-lg py-md rounded-full bg-[#FFF0E0] border-transparent focus:border-primary focus:ring-0 transition-all font-body-md text-body-md"
                  placeholder="nama@email.com" type="email" required />
              </div>
              <div class="space-y-xs relative">
                <label class="font-label-md text-label-md text-on-surface-variant px-sm">Password</label>
                <div class="relative">
                  <input name="password"
                    class="w-full px-lg py-md rounded-full bg-[#FFF0E0] border-transparent focus:border-primary focus:ring-0 transition-all font-body-md text-body-md"
                    placeholder="••••••••" type="password" required />
                  <button class="absolute right-lg top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-primary"
                    type="button">
                    <span class="material-symbols-outlined" data-icon="visibility">visibility</span>
                  </button>
                </div>
              </div>
              <div class="flex items-center justify-between px-sm py-xs">
                <label class="flex items-center gap-sm cursor-pointer group">
                  <input class="w-5 h-5 rounded border-outline-variant text-primary focus:ring-primary" type="checkbox" />
                  <span
                    class="font-label-md text-label-md text-on-surface-variant group-hover:text-primary transition-colors">Ingat
                    Saya</span>
                </label>
                <a class="font-label-md text-label-md text-primary font-bold hover:underline" href="#">Lupa Password?</a>
              </div>
              <button type="submit"
                class="w-full bg-primary hover:bg-primary-container text-white font-headline-sm text-headline-sm py-md rounded-full shadow-lg shadow-primary/20 active:scale-[0.98] transition-all">
                Masuk
              </button>
            </form>
          </div>
        <?php else: ?>
          <!-- Register Form Content -->
          <div id="register-form">
            <header class="mb-lg">
              <h2 class="font-headline-md text-headline-md text-on-surface mb-xs">Buat Akun Baru</h2>
              <p class="font-body-md text-body-md text-on-surface-variant">Bergabunglah dan bagikan resep terbaikmu.</p>
            </header>
            <?php if ($error): ?>
              <p class="text-error text-sm px-sm mb-md"><?= $error ?></p>
            <?php endif; ?>
            <form action="auth.php?mode=register" method="POST" class="space-y-md">
              <input type="hidden" name="action" value="register" />
              <div class="space-y-xs">
                <label class="font-label-md text-label-md text-on-surface-variant px-sm">Nama Lengkap</label>
                <input name="name"
                  class="w-full px-lg py-md rounded-full bg-[#FFF0E0] border-transparent focus:border-primary focus:ring-0 transition-all font-body-md text-body-md"
                  placeholder="Budi Santoso" type="text" required />
              </div>
              <div class="space-y-xs">
                <label class="font-label-md text-label-md text-on-surface-variant px-sm">Email</label>
                <input name="email"
                  class="w-full px-lg py-md rounded-full bg-[#FFF0E0] border-transparent focus:border-primary focus:ring-0 transition-all font-body-md text-body-md"
                  placeholder="nama@email.com" type="email" required />
              </div>
              <div class="space-y-xs">
                <label class="font-label-md text-label-md text-on-surface-variant px-sm">Password</label>
                <input name="password"
                  class="w-full px-lg py-md rounded-full bg-[#FFF0E0] border-transparent focus:border-primary focus:ring-0 transition-all font-body-md text-body-md"
                  placeholder="••••••••" type="password" required />
              </div>
              <div class="space-y-xs">
                <label class="font-label-md text-label-md text-on-surface-variant px-sm">Konfirmasi Password</label>
                <input name="password_confirm"
                  class="w-full px-lg py-md rounded-full bg-[#FFF0E0] border-transparent focus:border-primary focus:ring-0 transition-all font-body-md text-body-md"
                  placeholder="••••••••" type="password" required />
              </div>
              <button type="submit"
                class="w-full bg-primary hover:bg-primary-container text-white font-headline-sm text-headline-sm py-md rounded-full shadow-lg shadow-primary/20 active:scale-[0.98] transition-all">
                Daftar
              </button>
            </form>
          </div>
        <?php endif; ?>

        <!-- Social Login -->
        <div class="mt-lg">
          <div class="relative flex items-center justify-center mb-lg">
            <div class="w-full border-t border-outline-variant"></div>
            <span class="absolute px-lg bg-white font-label-md text-label-md text-on-surface-variant">atau</span>
          </div>
          <div class="grid grid-cols-2 gap-md">
            <button
              class="flex items-center justify-center gap-sm py-md rounded-full border border-outline-variant hover:bg-surface-container-low transition-colors active:scale-95">
              <img alt="Google" class="w-5 h-5"
                src="data:image/png;base64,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" />
              <span class="font-label-md text-label-md font-bold">Google</span>
            </button>
            <button
              class="flex items-center justify-center gap-sm py-md rounded-full border border-outline-variant hover:bg-surface-container-low transition-colors active:scale-95">
              <img alt="Facebook" class="w-5 h-5"
                src="data:image/png;base64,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" />
              <span class="font-label-md text-label-md font-bold">Facebook</span>
            </button>
          </div>
        </div>

        <!-- Shared Footer Note -->
        <footer class="mt-xl text-center">
          <p class="font-body-md text-[13px] text-on-surface-variant leading-relaxed">
            Dengan melanjutkan, Anda menyetujui <br />
            <a class="text-primary font-bold hover:underline" href="#">Syarat &amp; Ketentuan</a> serta <a
              class="text-primary font-bold hover:underline" href="#">Kebijakan Privasi</a> kami.
          </p>
        </footer>
      </div>
    </section>
  </main>

  <?php include 'partials/footer.php'; ?>

</body>

</html>