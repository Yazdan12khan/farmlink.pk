<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION['super_admin_id'])) {
    header('Location: login.php');
    exit;
}

$owner_id = $_GET['id'] ?? null;
if (!$owner_id) {
    header('Location: index.php');
    exit;
}

// Handle Property Actions (Approve, Reject, Verify Toggle, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $property_id = $_POST['property_id'];
    $action = $_POST['action'];

    try {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE properties SET status = 1 WHERE id = ?");
            $stmt->execute([$property_id]);
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE properties SET status = 2 WHERE id = ?");
            $stmt->execute([$property_id]);
        } elseif ($action === 'toggle_verify') {
            $current = $_POST['current_verify'];
            $new_val = $current == 1 ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE properties SET is_verified = ? WHERE id = ?");
            $stmt->execute([$new_val, $property_id]);
        } elseif ($action === 'delete') {
            // Get image path first to delete file
            $stmt = $pdo->prepare("SELECT main_image FROM properties WHERE id = ?");
            $stmt->execute([$property_id]);
            $img = $stmt->fetchColumn();
            if ($img && file_exists(__DIR__ . "/../" . $img)) {
                unlink(__DIR__ . "/../" . $img);
            }
            $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ?");
            $stmt->execute([$property_id]);
        }
        header("Location: owner_details.php?id=$owner_id&success=1");
        exit;
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}

try {
    // Get owner details
    $stmt = $pdo->prepare("SELECT * FROM owner_user WHERE id = ?");
    $stmt->execute([$owner_id]);
    $owner = $stmt->fetch();

    if (!$owner) {
        header('Location: index.php');
        exit;
    }

    // Get owner's properties
    $stmt = $pdo->prepare("SELECT * FROM properties WHERE owner_id = ? ORDER BY created_at DESC");
    $stmt->execute([$owner_id]);
    $properties = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Details - FarmLink Admin</title>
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
<body class="bg-gray-50 pb-20">
    <!-- Header -->
    <header class="bg-white border-b border-gray-100 py-6 mb-10 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <a href="index.php" class="flex items-center space-x-2">
                <div class="w-10 h-10 bg-brand-dark rounded-xl flex items-center justify-center">
                    <i data-lucide="shield-check" class="text-white w-6 h-6"></i>
                </div>
                <span class="text-xl font-bold text-brand-dark tracking-tight">FarmLink Admin</span>
            </a>
            <div class="flex items-center space-x-6">
                <a href="index.php" class="text-sm font-bold text-gray-400 hover:text-brand-dark transition-colors">Back to Dashboard</a>
                <a href="logout.php" class="bg-red-50 text-red-500 px-4 py-2 rounded-xl text-xs font-bold hover:bg-red-500 hover:text-white transition-all">Logout</a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Owner Profile Header -->
        <div class="bg-white rounded-[40px] border border-gray-100 shadow-xl shadow-gray-200/50 p-10 mb-12 flex flex-col md:flex-row justify-between items-center gap-8">
            <div class="flex items-center space-x-6">
                <div class="w-24 h-24 bg-brand-light rounded-[32px] flex items-center justify-center text-4xl font-black text-brand-dark shadow-inner">
                    <?= strtoupper(substr($owner['name'], 0, 1)) ?>
                </div>
                <div>
                    <h1 class="text-4xl font-black text-brand-dark tracking-tight"><?= htmlspecialchars($owner['name']) ?></h1>
                    <div class="flex items-center space-x-4 mt-2">
                        <span class="flex items-center text-gray-500 text-sm font-medium">
                            <i data-lucide="mail" class="w-4 h-4 mr-2"></i> <?= htmlspecialchars($owner['email']) ?>
                        </span>
                        <span class="flex items-center text-gray-500 text-sm font-medium">
                            <i data-lucide="phone" class="w-4 h-4 mr-2"></i> <?= htmlspecialchars($owner['phone_number'] ?: 'N/A') ?>
                        </span>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-8 py-6 rounded-3xl border border-gray-100 text-center">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Total Properties</p>
                <p class="text-3xl font-black text-brand-dark"><?= count($properties) ?></p>
            </div>
        </div>

        <!-- Properties Grid -->
        <h2 class="text-2xl font-black text-brand-dark mb-8 flex items-center">
            <i data-lucide="home" class="w-6 h-6 mr-3 text-brand-gold"></i> Uploaded Properties
        </h2>

        <?php if (empty($properties)): ?>
            <div class="bg-white rounded-[40px] border border-gray-100 p-20 text-center shadow-xl shadow-gray-200/50">
                <p class="text-gray-400 font-bold">No properties uploaded by this owner yet.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <?php foreach ($properties as $property): ?>
                    <div class="bg-white rounded-[40px] overflow-hidden border border-gray-100 shadow-xl shadow-gray-200/50 flex flex-col md:flex-row h-full group hover:border-brand-gold/30 transition-all duration-500">
                        <div class="md:w-1/2 relative overflow-hidden">
                            <img src="../<?= htmlspecialchars($property['main_image'] ?: 'assets/img/placeholder.jpg') ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700" alt="<?= htmlspecialchars($property['title']) ?>">
                            <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                <a href="property_details.php?id=<?= $property['id'] ?>" class="bg-white text-brand-dark px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest shadow-2xl transform translate-y-4 group-hover:translate-y-0 transition-transform">View Details</a>
                            </div>
                            <div class="absolute top-4 left-4 flex flex-col gap-2">
                                <?php if ($property['status'] == 1): ?>
                                    <span class="bg-green-500 text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest shadow-lg text-center">Approved</span>
                                <?php elseif ($property['status'] == 0): ?>
                                    <span class="bg-amber-500 text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest shadow-lg text-center">Pending</span>
                                <?php else: ?>
                                    <span class="bg-red-500 text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest shadow-lg text-center">Rejected</span>
                                <?php endif; ?>

                                <?php if ($property['is_verified']): ?>
                                    <span class="bg-brand-dark text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest shadow-lg flex items-center justify-center">
                                        <i data-lucide="shield-check" class="w-3 h-3 mr-1"></i> Verified
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="md:w-1/2 p-8 flex flex-col justify-between">
                            <div>
                                <div class="flex justify-between items-start mb-2">
                                    <p class="text-[10px] font-black text-brand-gold uppercase tracking-[0.2em]"><?= htmlspecialchars($property['location']) ?></p>
                                    <div class="flex items-center bg-brand-light px-2 py-1 rounded-lg">
                                        <i data-lucide="star" class="w-3 h-3 text-brand-gold fill-current mr-1"></i>
                                        <span class="text-xs font-bold text-brand-dark"><?= number_format($property['rating'], 1) ?></span>
                                    </div>
                                </div>
                                <a href="property_details.php?id=<?= $property['id'] ?>" class="hover:text-brand-gold transition-colors">
                                    <h3 class="text-2xl font-black text-brand-dark mb-3 leading-tight"><?= htmlspecialchars($property['title']) ?></h3>
                                </a>
                                <p class="text-sm text-gray-500 line-clamp-2 mb-6"><?= htmlspecialchars($property['description']) ?></p>
                                
                                <!-- Detailed Stats -->
                                <div class="grid grid-cols-2 gap-x-8 gap-y-6 mb-8 bg-gray-50/50 p-6 rounded-3xl border border-gray-100">
                                    <div class="col-span-2 flex justify-between items-center pb-4 border-b border-gray-100">
                                        <div>
                                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Capacity</p>
                                            <p class="text-sm font-bold text-brand-dark"><?= $property['capacity'] ?> Persons</p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Added On</p>
                                            <p class="text-sm font-bold text-brand-dark"><?= date('M d, Y', strtotime($property['created_at'])) ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-3 pt-6 border-t border-gray-50">
                                <!-- Approve/Reject -->
                                <?php if ($property['status'] != 1): ?>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="property_id" value="<?= $property['id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="bg-green-50 text-green-600 p-2.5 rounded-xl hover:bg-green-600 hover:text-white transition-all shadow-sm" title="Approve">
                                            <i data-lucide="check" class="w-5 h-5"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <?php if ($property['status'] != 2): ?>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="property_id" value="<?= $property['id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="bg-amber-50 text-amber-600 p-2.5 rounded-xl hover:bg-amber-600 hover:text-white transition-all shadow-sm" title="Reject">
                                            <i data-lucide="x" class="w-5 h-5"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <!-- Toggle Verify -->
                                <form method="POST" class="inline">
                                    <input type="hidden" name="property_id" value="<?= $property['id'] ?>">
                                    <input type="hidden" name="action" value="toggle_verify">
                                    <input type="hidden" name="current_verify" value="<?= $property['is_verified'] ?>">
                                    <button type="submit" class="<?= $property['is_verified'] ? 'bg-brand-dark text-white' : 'bg-gray-100 text-gray-400' ?> p-2.5 rounded-xl hover:opacity-80 transition-all shadow-sm" title="<?= $property['is_verified'] ? 'Unverify' : 'Verify' ?>">
                                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                                    </button>
                                </form>

                                <!-- Delete -->
                                <form method="POST" class="inline ml-auto" onsubmit="return confirm('Are you sure you want to delete this property?')">
                                    <input type="hidden" name="property_id" value="<?= $property['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="bg-red-50 text-red-500 p-2.5 rounded-xl hover:bg-red-500 hover:text-white transition-all shadow-sm" title="Delete">
                                        <i data-lucide="trash-2" class="w-5 h-5"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>