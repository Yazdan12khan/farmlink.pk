<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION['owner_id'])) {
    header('Location: login.php');
    exit;
}

$property_id = $_GET['id'] ?? null;
if (!$property_id) {
    header('Location: index.php');
    exit;
}

// Handle Availability Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_availability'])) {
    try {
        $dates = !empty($_POST['availability_dates']) ? explode(',', $_POST['availability_dates']) : [];
        $pdo->beginTransaction();
        
        // Delete existing availability for this property
        $stmt = $pdo->prepare("DELETE FROM property_availability WHERE property_id = ?");
        $stmt->execute([$property_id]);
        
        // Insert new availability
        $stmt = $pdo->prepare("INSERT INTO property_availability (property_id, date, status) VALUES (?, ?, 'available')");
        foreach ($dates as $date) {
            $date = trim($date);
            if (!empty($date)) {
                $stmt->execute([$property_id, $date]);
            }
        }
        
        $pdo->commit();
        $success_msg = "Availability updated successfully!";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error_msg = "Error updating availability: " . $e->getMessage();
    }
}

try {
    // Get property details
    $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? AND owner_id = ?");
    $stmt->execute([$property_id, $_SESSION['owner_id']]);
    $property = $stmt->fetch();

    if (!$property) {
        header('Location: index.php');
        exit;
    }

    // Get Property Images
    $stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY is_main DESC");
    $stmt->execute([$property_id]);
    $property_images = $stmt->fetchAll();

    // Get Current Availability
    $stmt = $pdo->prepare("SELECT date FROM property_availability WHERE property_id = ? AND status = 'available' AND date >= CURDATE() ORDER BY date ASC");
    $stmt->execute([$property_id]);
    $availability_dates = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $availability_csv = implode(',', $availability_dates);

    // Get approved reviews for this property
    $stmt = $pdo->prepare("SELECT reviewer_name, rating, comment, created_at FROM property_reviews WHERE property_id = ? AND is_approved = 1 ORDER BY created_at DESC");
    $stmt->execute([$property_id]);
    $property_reviews = $stmt->fetchAll();

    $review_count = count($property_reviews);
    $avg_rating = 0;
    if ($review_count > 0) {
        $rating_sum = 0;
        foreach ($property_reviews as $review_item) {
            $rating_sum += (int)$review_item['rating'];
        }
        $avg_rating = round($rating_sum / $review_count, 1);
    }

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($property['title']) ?> - FarmLink Owner</title>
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
    <!-- Flatpickr for Calendar -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 pb-20">
    <!-- Header -->
    <header class="bg-white border-b border-gray-100 py-6 mb-10 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <a href="index.php" class="p-2 hover:bg-gray-50 rounded-xl transition-colors">
                    <i data-lucide="arrow-left" class="w-6 h-6 text-gray-400"></i>
                </a>
                <span class="text-xl font-bold text-brand-dark tracking-tight">Property Details</span>
            </div>
            <div class="flex items-center space-x-6">
                <div class="hidden sm:block text-right">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Logged in as</p>
                    <p class="text-sm font-bold text-brand-dark"><?= htmlspecialchars($_SESSION['owner_name']) ?></p>
                </div>
                <a href="logout.php" class="bg-red-50 text-red-500 px-4 py-2 rounded-xl text-xs font-bold hover:bg-red-500 hover:text-white transition-all">Logout</a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <?php if (isset($success_msg)): ?>
            <div class="mb-8 bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-2xl text-sm font-bold flex items-center">
                <i data-lucide="check-circle" class="w-5 h-5 mr-3"></i> <?= htmlspecialchars($success_msg) ?>
            </div>
        <?php endif; ?>
        <?php if (isset($error_msg)): ?>
            <div class="mb-8 bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-2xl text-sm font-bold flex items-center">
                <i data-lucide="alert-circle" class="w-5 h-5 mr-3"></i> <?= htmlspecialchars($error_msg) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            <!-- Left Column: Image and Description -->
            <div class="lg:col-span-2 space-y-10">
                <!-- Image Gallery -->
                <div class="space-y-4">
                    <div class="relative rounded-[48px] overflow-hidden shadow-2xl shadow-gray-200/50 group">
                        <img id="mainDisplayImage" src="../<?= htmlspecialchars($property['main_image'] ?: 'assets/img/placeholder.jpg') ?>" class="w-full aspect-video object-cover" alt="<?= htmlspecialchars($property['title']) ?>">
                        <div class="absolute top-8 left-8 flex gap-3">
                            <?php if ($property['status'] == 1): ?>
                                <span class="bg-green-500 text-white px-6 py-2 rounded-full text-xs font-black uppercase tracking-widest shadow-xl">Approved</span>
                            <?php elseif ($property['status'] == 0): ?>
                                <span class="bg-amber-500 text-white px-6 py-2 rounded-full text-xs font-black uppercase tracking-widest shadow-xl">Pending Approval</span>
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

                <!-- Reviews -->
                <div class="bg-white rounded-[40px] border border-gray-100 p-10 shadow-xl shadow-gray-200/50">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                        <h3 class="text-lg font-black text-brand-dark flex items-center">
                            <i data-lucide="star" class="w-5 h-5 mr-2 text-brand-gold"></i> Customer Reviews
                        </h3>
                        <p class="text-sm font-bold text-gray-500"><?= $review_count ?> review(s) • <?= number_format((float)$avg_rating, 1) ?>/5</p>
                    </div>

                    <?php if (empty($property_reviews)): ?>
                        <p class="text-sm font-bold text-gray-400 italic">No reviews yet for this farmhouse.</p>
                    <?php else: ?>
                        <div class="space-y-3 max-h-80 overflow-y-auto pr-1">
                            <?php foreach ($property_reviews as $review_item): ?>
                                <div class="rounded-2xl border border-gray-100 bg-gray-50 p-4">
                                    <div class="flex items-center justify-between mb-1">
                                        <p class="font-bold text-brand-dark"><?= htmlspecialchars($review_item['reviewer_name'] ?: 'Guest User') ?></p>
                                        <p class="text-xs font-bold text-gray-500"><?= date('d M Y', strtotime($review_item['created_at'])) ?></p>
                                    </div>
                                    <p class="text-sm font-bold text-brand-gold mb-1"><?= str_repeat('★', max(1, (int)$review_item['rating'])) ?></p>
                                    <p class="text-sm text-gray-700"><?= nl2br(htmlspecialchars($review_item['comment'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Column: Pricing and Availability -->
            <div class="space-y-10">
                <!-- Availability Management -->
                <div class="bg-white rounded-[40px] border border-gray-100 p-8 shadow-xl shadow-gray-200/50">
                    <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                        <i data-lucide="calendar" class="w-5 h-5 mr-2 text-brand-gold"></i> Availability
                    </h3>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="update_availability" value="1">
                        <div class="space-y-2">
                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Mark Available Dates</label>
                            <input type="text" name="availability_dates" id="availabilityPicker" value="<?= htmlspecialchars($availability_csv) ?>" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                        </div>
                        <button type="submit" class="w-full py-4 bg-brand-dark text-white rounded-2xl font-black text-sm uppercase tracking-widest hover:bg-black transition-all shadow-lg shadow-brand-dark/20">
                            Update Dates
                        </button>
                    </form>
                    <p class="text-[10px] text-gray-400 font-bold mt-4 italic text-center">Selected dates will be shown as available to customers.</p>
                </div>

                <!-- Pricing -->
                <div class="bg-white rounded-[40px] border border-gray-100 p-8 shadow-xl shadow-gray-200/50">
                    <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-6">Pricing (PKR)</h3>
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

                <!-- Approval Status Card -->
                <div class="bg-white rounded-[40px] border border-gray-100 p-8 shadow-xl shadow-gray-200/50">
                    <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-6">Verification Status</h3>
                    <?php if ($property['status'] == 0): ?>
                        <div class="flex items-start space-x-4 p-4 bg-amber-50 rounded-2xl border border-amber-100">
                            <i data-lucide="clock" class="w-6 h-6 text-amber-500 mt-1"></i>
                            <div>
                                <p class="text-sm font-bold text-amber-700">Awaiting Approval</p>
                                <p class="text-xs text-amber-600/80 mt-1 font-medium leading-relaxed">Admin will review your listing shortly.</p>
                            </div>
                        </div>
                    <?php elseif ($property['status'] == 1): ?>
                        <div class="flex items-start space-x-4 p-4 bg-green-50 rounded-2xl border border-green-100">
                            <i data-lucide="check-circle" class="w-6 h-6 text-green-500 mt-1"></i>
                            <div>
                                <p class="text-sm font-bold text-green-700">Listing is Live</p>
                                <p class="text-xs text-green-600/80 mt-1 font-medium leading-relaxed">Your property is currently visible to customers.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="flex items-start space-x-4 p-4 bg-red-50 rounded-2xl border border-red-100">
                            <i data-lucide="alert-circle" class="w-6 h-6 text-red-500 mt-1"></i>
                            <div>
                                <p class="text-sm font-bold text-red-700">Listing Rejected</p>
                                <p class="text-xs text-red-600/80 mt-1 font-medium leading-relaxed">Please contact support for details.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();
        
        // Initialize Flatpickr
        flatpickr("#availabilityPicker", {
            mode: "multiple",
            dateFormat: "Y-m-d",
            minDate: "today",
            inline: false
        });
    </script>
</body>
</html>