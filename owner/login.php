<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

$error = '';

if (isset($_SESSION['owner_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Email and password are required.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM owner_user WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['owner_id'] = $user['id'];
                $_SESSION['owner_name'] = $user['name'];
                header('Location: index.php');
                exit;
            } else {
                $error = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Login - FarmLink</title>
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
                    }
                }
            }
        }
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen p-4">
    <div class="max-w-md w-full bg-white rounded-[40px] shadow-2xl border border-gray-100 p-10">
        <div class="text-center mb-10">
            <div class="w-16 h-16 bg-brand-dark rounded-2xl flex items-center justify-center mx-auto mb-6">
                <i data-lucide="log-in" class="text-white w-8 h-8"></i>
            </div>
            <h1 class="text-3xl font-extrabold text-brand-dark">Owner Login</h1>
            <p class="text-gray-500 font-medium mt-2">Manage your listings</p>
        </div>

        <?php if ($error): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl text-sm font-bold">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div>
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Email Address</label>
                <input type="email" name="email" required class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
            </div>
            <div>
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Password</label>
                <input type="password" name="password" required class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
            </div>
            <button type="submit" class="w-full bg-brand-dark text-white py-5 rounded-2xl font-black text-lg hover:shadow-lg hover:shadow-brand-dark/20 transition-all">
                Login
            </button>
        </form>

        <p class="text-center mt-8 text-sm font-bold text-gray-400">
            Don't have an account? <a href="signup.php" class="text-brand-dark hover:underline">Signup</a>
        </p>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>