<?php
session_start();
require(__DIR__ . "/../includes/db.php");

if (isset($_SESSION['super_admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$loginSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } else {
        try {
            // Update this table name if your DB uses a different one.
            $stmt = $pdo->prepare('SELECT id, username, email, password FROM super_admin WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin) {
                // Supports both hashed passwords and plain text stored passwords.
                $isValidPassword = password_verify($password, $admin['password']) || $password === $admin['password'];

                if ($isValidPassword) {
                    $_SESSION['super_admin_id'] = (int) $admin['id'];
                    $_SESSION['super_admin_username'] = $admin['username'];
                    $_SESSION['super_admin_email'] = $admin['email'];
                    $loginSuccess = true;
                }
            }

            $error = 'Invalid email or password.';
        } catch (Throwable $e) {
                $error = 'Login issue: check table name and database connection.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Login - FarmLink</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            dark: '#064e3b',
                            gold: '#d4af37',
                            accent: '#10b981',
                            light: '#f0fdf4',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .admin-gradient { background: linear-gradient(135deg, #064e3b 0%, #065f46 100%); }
    </style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen p-4">

    <div class="max-w-md w-full bg-white rounded-[48px] shadow-2xl border border-gray-100 overflow-hidden">
        <div class="p-12">
            <div class="flex flex-col items-center mb-10 text-center">
                <div class="w-16 h-16 bg-brand-dark rounded-3xl flex items-center justify-center mb-6 shadow-xl shadow-brand-dark/20">
                    <i data-lucide="shield-check" class="text-white w-8 h-8"></i>
                </div>
                <h1 class="text-3xl font-black text-brand-dark tracking-tight">Super Admin</h1>
                <p class="text-gray-500 font-medium mt-2">Control everything from here</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6">
                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Admin Email</label>
                    <div class="relative">
                        <i data-lucide="mail" class="absolute left-6 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400"></i>
                        <input
                            type="email"
                            name="email"
                            placeholder="superadmin@farmlink.com"
                            required
                            value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                            class="w-full pl-14 pr-6 py-5 bg-gray-50 border border-gray-100 rounded-[24px] outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all"
                        >
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Password</label>
                    <div class="relative">
                        <i data-lucide="lock" class="absolute left-6 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400"></i>
                        <input type="password" name="password" placeholder="••••••••" required class="w-full pl-14 pr-6 py-5 bg-gray-50 border border-gray-100 rounded-[24px] outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                    </div>
                </div>

                <button type="submit" class="w-full bg-brand-dark text-white py-5 rounded-[24px] font-black text-lg hover:bg-brand-accent transition-all shadow-xl shadow-brand-dark/20 flex items-center justify-center">
                    Verify Identity <i data-lucide="shield-check" class="ml-3 w-5 h-5"></i>
                </button>
            </form>

            <div class="mt-8 text-center pt-8 border-t border-gray-100">
                <a href="../login.php" class="inline-flex items-center text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] hover:text-brand-dark transition-colors group">
                    <i data-lucide="arrow-left" class="w-3 h-3 mr-2 text-gray-300 group-hover:text-brand-dark transition-colors"></i>
                    Back to Owner Login
                </a>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
<?php if ($loginSuccess): ?>
<script>
    alert('Login successful');
    window.location.href = 'index.php';
</script>
<?php endif; ?>
</html>
