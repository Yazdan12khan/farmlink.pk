<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION['owner_id'])) {
    header('Location: login.php');
    exit;
}

$owner_id = $_SESSION['owner_id'];
$status_message = $_GET['msg'] ?? '';

try {
    // Handle status updates
    if (isset($_POST['toggle_status']) && isset($_POST['property_id'])) {
        $pid = $_POST['property_id'];
        $new_status = $_POST['new_status'];
        $stmt = $pdo->prepare("UPDATE properties SET is_active = ? WHERE id = ? AND owner_id = ?");
        $stmt->execute([$new_status, $pid, $owner_id]);
        header("Location: index.php?msg=Status updated");
        exit;
    }

    // Handle delete (Move to deleted_properties)
    if (isset($_POST['delete_property']) && isset($_POST['property_id'])) {
        $pid = (int)$_POST['property_id'];
        
        $pdo->beginTransaction();

        // Ensure archive table exists and has deleted_at
        $pdo->exec("CREATE TABLE IF NOT EXISTS deleted_properties AS SELECT * FROM properties WHERE 1=0");
        try {
            $pdo->exec("ALTER TABLE deleted_properties ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
        } catch (PDOException $e) {
            // Column already exists, ignore
        }

        // Move row to archive table (soft-delete archive)
        $stmt = $pdo->prepare("INSERT INTO deleted_properties SELECT p.*, CURRENT_TIMESTAMP FROM properties p WHERE p.id = ? AND p.owner_id = ?");
        $stmt->execute([$pid, $owner_id]);

        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('Property not found or not authorized.');
        }

        // Delete from properties
        $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ? AND owner_id = ?");
        $stmt->execute([$pid, $owner_id]);
        
        $pdo->commit();
        header("Location: index.php?msg=Property archived successfully");
        exit;
    }

    // Get properties (Only non-deleted)
    $stmt = $pdo->prepare("SELECT * FROM properties WHERE owner_id = ? AND is_deleted = 0 ORDER BY created_at DESC");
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
    <title>Owner Dashboard - FarmLink</title>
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
                    <i data-lucide="tree-pine" class="text-white w-6 h-6"></i>
                </div>
                <span class="text-xl font-bold text-brand-dark tracking-tight">FarmLink Owner</span>
            </a>
            <div class="flex items-center space-x-6">
                <a href="whatsapp_leads.php" class="inline-flex bg-sky-50 text-sky-900 px-3 py-2 sm:px-4 rounded-xl text-xs font-bold border border-sky-100 hover:bg-sky-100 transition-all">WA leads</a>
                <a href="vouchers.php" class="inline-flex bg-emerald-50 text-emerald-800 px-3 py-2 sm:px-4 rounded-xl text-xs font-bold border border-emerald-100 hover:bg-emerald-100 transition-all">Vouchers</a>
                <div class="hidden sm:block text-right">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Logged in as</p>
                    <p class="text-sm font-bold text-brand-dark"><?= htmlspecialchars($_SESSION['owner_name']) ?></p>
                </div>
                <a href="logout.php" class="bg-red-50 text-red-500 px-4 py-2 rounded-xl text-xs font-bold hover:bg-red-500 hover:text-white transition-all">Logout</a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <?php if (!empty($status_message)): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-5 py-3 rounded-2xl text-sm font-bold">
                <?= htmlspecialchars($status_message) ?>
            </div>
        <?php endif; ?>

        <div class="flex flex-col md:flex-row justify-between items-center mb-10 gap-6">
            <div>
                <h1 class="text-4xl font-extrabold text-brand-dark tracking-tight">My Properties</h1>
                <p class="text-gray-500 font-medium mt-1">Manage and track your farmhouse listings</p>
            </div>
            <a href="upload.php" class="bg-brand-dark text-white px-8 py-4 rounded-2xl font-bold text-sm hover:shadow-lg hover:shadow-brand-dark/20 transition-all flex items-center">
                <i data-lucide="plus" class="w-5 h-5 mr-2"></i> Add New Property
            </a>
        </div>

        <?php if (empty($properties)): ?>
            <div class="bg-white rounded-[40px] border border-gray-100 p-20 text-center shadow-xl shadow-gray-200/50">
                <div class="w-20 h-20 bg-gray-50 rounded-3xl flex items-center justify-center mx-auto mb-6">
                    <i data-lucide="home" class="text-gray-300 w-10 h-10"></i>
                </div>
                <h3 class="text-2xl font-bold text-brand-dark">No properties found</h3>
                <p class="text-gray-500 mt-2 mb-8">You haven't uploaded any farmhouse yet.</p>
                <a href="upload.php" class="inline-flex items-center text-brand-gold font-bold hover:underline">
                    Upload your first property <i data-lucide="arrow-right" class="w-4 h-4 ml-2"></i>
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($properties as $property): ?>
                    <div class="bg-white rounded-[40px] overflow-hidden border border-gray-100 shadow-xl shadow-gray-200/50 group block hover:border-brand-gold/30 transition-all duration-500">
                        <div class="relative h-64 overflow-hidden">
                            <img src="../<?= htmlspecialchars($property['main_image'] ?: 'assets/img/placeholder.jpg') ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700" alt="<?= htmlspecialchars($property['title']) ?>">
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center gap-4">
                                <a href="property_details.php?id=<?= $property['id'] ?>" class="bg-white text-brand-dark px-6 py-2.5 rounded-xl font-black text-[10px] uppercase tracking-widest shadow-2xl hover:bg-brand-gold hover:text-white transition-all">View Details</a>
                                <div class="flex gap-2">
                                    <a href="edit_property.php?id=<?= $property['id'] ?>" class="bg-brand-dark text-white p-2.5 rounded-xl hover:bg-black transition-all">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </a>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this property? It will be moved to archives.');">
                                        <input type="hidden" name="delete_property" value="1">
                                        <input type="hidden" name="property_id" value="<?= $property['id'] ?>">
                                        <button type="submit" class="bg-red-500 text-white p-2.5 rounded-xl hover:bg-red-600 transition-all">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                    <form method="POST">
                                        <input type="hidden" name="toggle_status" value="1">
                                        <input type="hidden" name="property_id" value="<?= $property['id'] ?>">
                                        <input type="hidden" name="new_status" value="<?= $property['is_active'] ? 0 : 1 ?>">
                                        <button type="submit" class="<?= $property['is_active'] ? 'bg-amber-500' : 'bg-green-500' ?> text-white p-2.5 rounded-xl transition-all">
                                            <i data-lucide="<?= $property['is_active'] ? 'eye-off' : 'eye' ?>" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <div class="absolute top-6 left-6 flex flex-col gap-2">
                                <div class="flex gap-2">
                                    <?php if ($property['status'] == 1): ?>
                                        <span class="bg-green-500 text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest shadow-lg">Approved</span>
                                    <?php elseif ($property['status'] == 0): ?>
                                        <span class="bg-amber-500 text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest shadow-lg">Pending</span>
                                    <?php else: ?>
                                        <span class="bg-red-500 text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest shadow-lg">Rejected</span>
                                    <?php endif; ?>

                                    <?php if (!$property['is_active']): ?>
                                        <span class="bg-gray-800 text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest shadow-lg">Inactive</span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($property['is_verified']): ?>
                                    <span class="bg-white/90 backdrop-blur-sm text-brand-dark px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest shadow-lg flex items-center w-fit">
                                        <i data-lucide="shield-check" class="w-3.5 h-3.5 mr-1.5 text-brand-accent"></i> Verified
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="p-8">
                            <div class="flex justify-between items-start mb-2">
                                <p class="text-[10px] font-black text-brand-gold uppercase tracking-[0.2em]"><?= htmlspecialchars($property['location']) ?></p>
                                <div class="flex items-center bg-brand-light px-2 py-1 rounded-lg">
                                    <i data-lucide="star" class="w-3 h-3 text-brand-gold fill-current mr-1"></i>
                                    <span class="text-xs font-bold text-brand-dark"><?= number_format($property['rating'], 1) ?></span>
                                </div>
                            </div>
                            <h3 class="text-2xl font-extrabold text-brand-dark mb-4 truncate"><?= htmlspecialchars($property['title']) ?></h3>
                            
                            <div class="grid grid-cols-2 gap-4 pt-6 border-t border-gray-50">
                                <div>
                                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Capacity</p>
                                    <p class="text-sm font-bold text-brand-dark"><?= $property['capacity'] ?> Persons</p>
                                </div>
                                <div>
                                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Added On</p>
                                    <p class="text-sm font-bold text-brand-dark"><?= date('M d, Y', strtotime($property['created_at'])) ?></p>
                                </div>
                                <div class="col-span-2 pt-4">
                                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-2">Pricing (Starts From)</p>
                                    <p class="text-xl font-black text-brand-dark">Rs. <?= number_format($property['weekday_10h_price']) ?></p>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>