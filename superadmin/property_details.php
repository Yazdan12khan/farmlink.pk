<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION['super_admin_id'])) {
    header('Location: login.php');
    exit;
}

$property_id = $_GET['id'] ?? null;
if (!$property_id) {
    header('Location: index.php');
    exit;
}

// Handle Actions (Approve, Reject, Verify Toggle, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $action = $_POST['action'];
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
            // Delete images from folder
            $stmt = $pdo->prepare("SELECT image_path FROM property_images WHERE property_id = ?");
            $stmt->execute([$property_id]);
            $images = $stmt->fetchAll();
            foreach ($images as $img) {
                if (file_exists(__DIR__ . "/../" . $img['image_path'])) {
                    unlink(__DIR__ . "/../" . $img['image_path']);
                }
            }

            $stmt = $pdo->prepare("SELECT owner_id FROM properties WHERE id = ?");
            $stmt->execute([$property_id]);
            $prop = $stmt->fetch();
            $owner_id = $prop['owner_id'];

            // Delete from DB (Cascade will handle images and availability if set, but doing manually to be safe)
            $pdo->prepare("DELETE FROM property_images WHERE property_id = ?")->execute([$property_id]);
            $pdo->prepare("DELETE FROM property_availability WHERE property_id = ?")->execute([$property_id]);
            $pdo->prepare("DELETE FROM properties WHERE id = ?")->execute([$property_id]);

            header("Location: owner_details.php?id=$owner_id&msg=deleted");
            exit;
        }
        header("Location: property_details.php?id=$property_id&success=1");
        exit;
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}

try {
    // Get property details with owner info
    $stmt = $pdo->prepare("SELECT p.*, o.name as account_owner_name, o.email as owner_email, o.phone_number as owner_phone 
                         FROM properties p 
                         JOIN owner_user o ON p.owner_id = o.id 
                         WHERE p.id = ?");
    $stmt->execute([$property_id]);
    $property = $stmt->fetch();

    if (!$property) {
        header('Location: index.php');
        exit;
    }

    // Get Property Images
    $stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY is_main DESC");
    $stmt->execute([$property_id]);
    $property_images = $stmt->fetchAll();

    // Get Availability
    $stmt = $pdo->prepare("SELECT date FROM property_availability WHERE property_id = ? AND status = 'available' AND date >= CURDATE() ORDER BY date ASC");
    $stmt->execute([$property_id]);
    $availability = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($property['title']) ?> - Admin View</title>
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
            <div class="flex items-center space-x-4">
                <a href="owner_details.php?id=<?= $property['owner_id'] ?>" class="p-2 hover:bg-gray-50 rounded-xl transition-colors">
                    <i data-lucide="arrow-left" class="w-6 h-6 text-gray-400"></i>
                </a>
                <span class="text-xl font-bold text-brand-dark tracking-tight">Property Details</span>
            </div>
            <div class="flex items-center space-x-4">
                <div class="hidden sm:block text-right mr-4">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Administrator</p>
                    <p class="text-sm font-bold text-brand-dark"><?= htmlspecialchars($_SESSION['super_admin_username']) ?></p>
                </div>
                <a href="logout.php" class="bg-red-50 text-red-500 px-4 py-2 rounded-xl text-xs font-bold hover:bg-red-500 hover:text-white transition-all">Logout</a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            <!-- Left Column: Images, Description, Features -->
            <div class="lg:col-span-2 space-y-10">
                <!-- Image Gallery -->
                <div class="space-y-4">
                    <div class="relative rounded-[48px] overflow-hidden shadow-2xl shadow-gray-200/50 group">
                        <img id="mainDisplayImage" src="../<?= htmlspecialchars($property['main_image'] ?: 'assets/img/placeholder.jpg') ?>" class="w-full aspect-video object-cover" alt="<?= htmlspecialchars($property['title']) ?>">
                        <div class="absolute top-8 left-8 flex gap-3">
                            <?php if ($property['status'] == 1): ?>
                                <span class="bg-green-500 text-white px-6 py-2 rounded-full text-xs font-black uppercase tracking-widest shadow-xl">Approved</span>
                            <?php elseif ($property['status'] == 0): ?>
                                <span class="bg-amber-500 text-white px-6 py-2 rounded-full text-xs font-black uppercase tracking-widest shadow-xl">Pending</span>
                            <?php else: ?>
                                <span class="bg-red-500 text-white px-6 py-2 rounded-full text-xs font-black uppercase tracking-widest shadow-xl">Rejected</span>
                            <?php endif; ?>

                            <?php if ($property['is_verified']): ?>
                                <span class="bg-white/90 backdrop-blur-md text-brand-dark px-6 py-2 rounded-full text-xs font-black uppercase tracking-widest shadow-xl flex items-center">
                                    <i data-lucide="shield-check" class="w-4 h-4 mr-2 text-brand-accent"></i> Verified
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (count($property_images) > 1): ?>
                    <div class="grid grid-cols-5 md:grid-cols-8 gap-4 px-2">
                        <?php foreach($property_images as $img): ?>
                        <div class="aspect-square rounded-2xl overflow-hidden cursor-pointer border-2 <?= $img['image_path'] == $property['main_image'] ? 'border-brand-gold' : 'border-transparent' ?> hover:border-brand-gold transition-all" onclick="document.getElementById('mainDisplayImage').src='../<?= $img['image_path'] ?>'">
                            <img src="../<?= htmlspecialchars($img['image_path']) ?>" class="w-full h-full object-cover">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Basic Info -->
                <div class="bg-white rounded-[40px] border border-gray-100 p-10 shadow-xl shadow-gray-200/50">
                    <div class="flex justify-between items-start mb-6">
                        <div>
                            <p class="text-xs font-black text-brand-gold uppercase tracking-[0.3em] mb-2"><?= htmlspecialchars($property['city']) ?> • <?= htmlspecialchars($property['area_name']) ?></p>
                            <h1 class="text-4xl font-black text-brand-dark tracking-tight"><?= htmlspecialchars($property['title']) ?></h1>
                        </div>
                        <div class="flex items-center bg-brand-light px-4 py-2 rounded-2xl">
                            <i data-lucide="star" class="w-5 h-5 text-brand-gold fill-current mr-2"></i>
                            <span class="text-xl font-black text-brand-dark"><?= number_format($property['rating'], 1) ?></span>
                        </div>
                    </div>
                    <p class="text-gray-500 leading-relaxed text-lg mb-10"><?= nl2br(htmlspecialchars($property['description'])) ?></p>
                    
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-8 py-10 border-t border-gray-50">
                        <div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Total Area</p>
                            <p class="text-lg font-bold text-brand-dark"><?= htmlspecialchars($property['total_area']) ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Capacity</p>
                            <p class="text-lg font-bold text-brand-dark"><?= $property['capacity'] ?> Persons</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Rooms</p>
                            <p class="text-lg font-bold text-brand-dark"><?= $property['rooms'] ?> Rooms</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Washrooms</p>
                            <p class="text-lg font-bold text-brand-dark"><?= $property['washrooms'] ?> Washrooms</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Parking</p>
                            <p class="text-lg font-bold text-brand-dark"><?= $property['parking_capacity'] ?> Cars</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Lawn Size</p>
                            <p class="text-lg font-bold text-brand-dark"><?= htmlspecialchars($property['lawn_size']) ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Pool</p>
                            <p class="text-lg font-bold text-brand-dark"><?= $property['has_pool'] ? 'Yes (' . htmlspecialchars($property['pool_size']) . ')' : 'No' ?></p>
                        </div>
                    </div>
                </div>

                <!-- Features & Games -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="bg-white rounded-[40px] border border-gray-100 p-10 shadow-xl shadow-gray-200/50">
                        <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                            <i data-lucide="zap" class="w-5 h-5 mr-2 text-brand-gold"></i> Features
                        </h3>
                        <div class="flex flex-wrap gap-3">
                            <?php 
                            $features = json_decode($property['features'], true) ?: [];
                            foreach($features as $f): ?>
                                <span class="bg-gray-50 text-brand-dark px-4 py-2 rounded-xl text-xs font-bold border border-gray-100"><?= htmlspecialchars($f) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php 
                    $games = json_decode($property['indoor_games'], true) ?: [];
                    if (!empty($games)): ?>
                    <div class="bg-white rounded-[40px] border border-gray-100 p-10 shadow-xl shadow-gray-200/50">
                        <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                            <i data-lucide="gamepad-2" class="w-5 h-5 mr-2 text-brand-gold"></i> Indoor Games
                        </h3>
                        <div class="flex flex-wrap gap-3">
                            <?php foreach($games as $g): ?>
                                <span class="bg-brand-light text-brand-dark px-4 py-2 rounded-xl text-xs font-bold border border-brand-accent/10"><?= htmlspecialchars($g) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Location Map -->
                <div class="bg-white rounded-[40px] border border-gray-100 p-10 shadow-xl shadow-gray-200/50">
                    <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                        <i data-lucide="map" class="w-5 h-5 mr-2 text-brand-gold"></i> Map Location
                    </h3>
                    <div class="aspect-video rounded-3xl bg-gray-100 flex flex-col items-center justify-center border-2 border-dashed border-gray-200 overflow-hidden relative">
                        <div class="text-center p-8">
                            <i data-lucide="map-pin" class="w-12 h-12 text-brand-gold mx-auto mb-4"></i>
                            <p class="font-bold text-brand-dark mb-4">Google Maps Location</p>
                            <a href="<?= htmlspecialchars($property['map_link']) ?>" target="_blank" class="px-8 py-3 bg-brand-dark text-white rounded-xl text-xs font-black uppercase tracking-widest hover:bg-black transition-all flex items-center justify-center">
                                View on Google Maps <i data-lucide="external-link" class="w-4 h-4 ml-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Pricing, Owner, Actions -->
            <div class="space-y-10">
                <!-- Owner Info -->
                <div class="bg-white rounded-[40px] border border-gray-100 p-8 shadow-xl shadow-gray-200/50">
                    <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-6">Listed by</h3>
                    <div class="flex items-center space-x-4 mb-6">
                        <div class="w-12 h-12 bg-brand-light rounded-2xl flex items-center justify-center font-bold text-brand-dark text-xl">
                            <?= strtoupper(substr($property['owner_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <p class="font-black text-brand-dark"><?= htmlspecialchars($property['owner_name']) ?></p>
                            <p class="text-xs text-gray-500 font-medium">WhatsApp: <?= htmlspecialchars($property['whatsapp_number']) ?></p>
                        </div>
                    </div>
                    <div class="pt-6 border-t border-gray-50 space-y-2">
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Account Holder</p>
                        <p class="text-sm font-bold text-brand-dark"><?= htmlspecialchars($property['account_owner_name']) ?></p>
                        <p class="text-xs text-gray-500"><?= htmlspecialchars($property['owner_email']) ?></p>
                    </div>
                </div>

                <!-- Availability -->
                <div class="bg-white rounded-[40px] border border-gray-100 p-8 shadow-xl shadow-gray-200/50">
                    <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-6">Available Dates</h3>
                    <?php if (empty($availability)): ?>
                        <p class="text-sm font-bold text-gray-400 italic">No available dates marked.</p>
                    <?php else: ?>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach($availability as $date): ?>
                                <span class="px-3 py-1 bg-green-50 text-green-700 rounded-lg text-xs font-bold border border-green-100"><?= date('d M', strtotime($date)) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pricing -->
                <div class="bg-white rounded-[40px] border border-gray-100 p-8 shadow-xl shadow-gray-200/50">
                    <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-6">Pricing Structure</h3>
                    <div class="space-y-6">
                        <div class="bg-gray-50 p-6 rounded-3xl">
                            <p class="text-[10px] font-black text-brand-dark uppercase tracking-widest mb-4 flex items-center">
                                <i data-lucide="calendar" class="w-3.5 h-3.5 mr-2"></i> Weekday Prices
                            </p>
                            <div class="space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-sm font-medium text-gray-500">10 Hours</span>
                                    <span class="text-lg font-black text-brand-dark">Rs. <?= number_format($property['weekday_10h_price']) ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-sm font-medium text-gray-500">20 Hours</span>
                                    <span class="text-lg font-black text-brand-dark">Rs. <?= number_format($property['weekday_20h_price']) ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="bg-brand-light p-6 rounded-3xl border border-brand-accent/10">
                            <p class="text-[10px] font-black text-brand-dark uppercase tracking-widest mb-4 flex items-center">
                                <i data-lucide="calendar-days" class="w-3.5 h-3.5 mr-2"></i> Weekend Prices
                            </p>
                            <div class="space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-sm font-medium text-gray-700">10 Hours</span>
                                    <span class="text-lg font-black text-brand-dark">Rs. <?= number_format($property['weekend_10h_price']) ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-sm font-medium text-gray-700">20 Hours</span>
                                    <span class="text-lg font-black text-brand-dark">Rs. <?= number_format($property['weekend_20h_price']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Admin Controls -->
                <div class="bg-white rounded-[40px] border border-gray-100 p-8 shadow-xl shadow-gray-200/50">
                    <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-6">Management Actions</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <?php if ($property['status'] != 1): ?>
                            <form method="POST" class="col-span-2">
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" class="w-full bg-green-500 text-white py-4 rounded-2xl font-black text-xs uppercase tracking-widest hover:shadow-lg hover:shadow-green-500/30 transition-all flex items-center justify-center">
                                    <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i> Approve Property
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <?php if ($property['status'] != 2): ?>
                            <form method="POST" class="<?= $property['status'] == 1 ? 'col-span-2' : '' ?>">
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="w-full bg-amber-500 text-white py-4 rounded-2xl font-black text-xs uppercase tracking-widest hover:shadow-lg hover:shadow-amber-500/30 transition-all flex items-center justify-center">
                                    <i data-lucide="slash" class="w-4 h-4 mr-2"></i> Reject
                                </button>
                            </form>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="action" value="toggle_verify">
                            <input type="hidden" name="current_verify" value="<?= $property['is_verified'] ?>">
                            <button type="submit" class="w-full <?= $property['is_verified'] ? 'bg-brand-dark text-white' : 'bg-gray-100 text-gray-400' ?> py-4 rounded-2xl font-black text-xs uppercase tracking-widest hover:opacity-90 transition-all flex items-center justify-center">
                                <i data-lucide="shield-check" class="w-4 h-4 mr-2"></i> <?= $property['is_verified'] ? 'Verified' : 'Verify' ?>
                            </button>
                        </form>

                        <form method="POST" class="col-span-2 pt-4 border-t border-gray-50 mt-2" onsubmit="return confirm('Delete this property permanently?')">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="w-full bg-red-50 text-red-500 py-4 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-red-500 hover:text-white transition-all flex items-center justify-center">
                                <i data-lucide="trash-2" class="w-4 h-4 mr-2"></i> Delete Permanently
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>
