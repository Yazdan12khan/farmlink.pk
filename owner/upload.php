<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION['owner_id'])) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Basic Info
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        // Location
        $city = trim($_POST['city'] ?? '');
        $area_name = trim($_POST['area_name'] ?? '');
        $location = trim($_POST['location'] ?? ''); // Full address
        $map_link = trim($_POST['map_link'] ?? '');
        
        // Property Details
        $total_area = trim($_POST['total_area'] ?? '');
        $capacity = (int)($_POST['capacity'] ?? 0);
        $rooms = (int)($_POST['rooms'] ?? 0);
        $washrooms = (int)($_POST['washrooms'] ?? 0);
        $parking_capacity = (int)($_POST['parking_capacity'] ?? 0);
        
        // Lawn & Pool
        $lawn_size = trim($_POST['lawn_size'] ?? '');
        $has_pool = isset($_POST['has_pool']) ? 1 : 0;
        $pool_size = $has_pool ? trim($_POST['pool_size'] ?? '') : null;
        
        // Pricing
        $weekday_10h = (float)($_POST['weekday_10h_price'] ?? 0);
        $weekday_20h = (float)($_POST['weekday_20h_price'] ?? 0);
        $weekend_10h = (float)($_POST['weekend_10h_price'] ?? 0);
        $weekend_20h = (float)($_POST['weekend_20h_price'] ?? 0);
        
        // Features & Indoor Games
        $features = isset($_POST['features']) ? json_encode($_POST['features']) : json_encode([]);
        $indoor_games_selected = isset($_POST['features']) && in_array('Indoor Games', $_POST['features']);
        $indoor_games_list = isset($_POST['indoor_games']) ? json_encode($_POST['indoor_games']) : json_encode([]);
        
        // Contact
        $owner_name = trim($_POST['owner_name'] ?? '');
        $whatsapp_number = trim($_POST['whatsapp_number'] ?? '');
        $owner_id = $_SESSION['owner_id'];

        // Validation
        if (empty($title) || empty($city) || empty($area_name) || empty($whatsapp_number) || empty($owner_name)) {
            $error = "Required fields are missing.";
        } elseif (empty($map_link)) {
            $error = "Google Maps link is required.";
        } elseif ($has_pool && empty($pool_size)) {
            $error = "Pool size is required if you have a swimming pool.";
        } elseif ($indoor_games_selected && (!isset($_POST['indoor_games']) || empty($_POST['indoor_games']))) {
            $error = "At least one indoor game must be selected.";
        } elseif (!isset($_FILES['property_images']) || count(array_filter($_FILES['property_images']['name'])) < 5) {
            $error = "Minimum 5 images are required.";
        } elseif (count(array_filter($_FILES['property_images']['name'])) > 20) {
            $error = "Maximum 20 images are allowed.";
        }

        if (!$error) {
            $pdo->beginTransaction();

            // Insert into properties
            $stmt = $pdo->prepare("INSERT INTO properties 
                (owner_id, title, description, location, city, area_name, map_link, 
                capacity, total_area, rooms, washrooms, parking_capacity, lawn_size, 
                has_pool, pool_size, weekday_10h_price, weekday_20h_price, 
                weekend_10h_price, weekend_20h_price, features, indoor_games, 
                whatsapp_number, owner_name, status, is_verified) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)");
            
            $stmt->execute([
                $owner_id, $title, $description, $location, $city, $area_name, $map_link,
                $capacity, $total_area, $rooms, $washrooms, $parking_capacity, $lawn_size,
                $has_pool, $pool_size, $weekday_10h, $weekday_20h,
                $weekend_10h, $weekend_20h, $features, $indoor_games_list, $whatsapp_number, $owner_name
            ]);
            
            $property_id = $pdo->lastInsertId();

            // Create Admin Notification
            $notif_stmt = $pdo->prepare("INSERT INTO admin_notifications (type, message, related_id) VALUES ('new_property', ?, ?)");
            $notif_stmt->execute(["New farmhouse '$title' uploaded by $owner_name", $property_id]);

            // Handle Multiple Images
            $upload_dir = __DIR__ . '/../uploads/properties/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $main_image_set = false;

            foreach ($_FILES['property_images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['property_images']['error'][$key] === 0) {
                    $filename = $_FILES['property_images']['name'][$key];
                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($ext, $allowed)) {
                        $new_name = uniqid('prop_', true) . '.' . $ext;
                        if (move_uploaded_file($tmp_name, $upload_dir . $new_name)) {
                            $image_path = 'uploads/properties/' . $new_name;
                            
                            // Set first image as main_image in properties table for backward compatibility/thumbnail
                            if (!$main_image_set) {
                                $stmt = $pdo->prepare("UPDATE properties SET main_image = ? WHERE id = ?");
                                $stmt->execute([$image_path, $property_id]);
                                $main_image_set = true;
                            }

                            // Insert into property_images table
                            $stmt = $pdo->prepare("INSERT INTO property_images (property_id, image_path, is_main) VALUES (?, ?, ?)");
                            $stmt->execute([$property_id, $image_path, ($key === 0 ? 1 : 0)]);
                        }
                    }
                }
            }

            // Handle Availability Dates
            if (!empty($_POST['availability_dates'])) {
                $dates = explode(',', $_POST['availability_dates']);
                $stmt = $pdo->prepare("INSERT INTO property_availability (property_id, date, status) VALUES (?, ?, 'available')");
                foreach ($dates as $date) {
                    $date = trim($date);
                    if (!empty($date)) {
                        $stmt->execute([$property_id, $date]);
                    }
                }
            }

            $pdo->commit();
            $success = "Farmhouse listing submitted successfully! Waiting for admin approval.";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Farmhouse - FarmLink</title>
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
    <style>
        body { font-family: 'Inter', sans-serif; }
        .form-section { display: none; }
        .form-section.active { display: block; }
        .step-dot.active { background-color: #064e3b; color: white; border-color: #064e3b; }
        .step-dot.completed { background-color: #10b981; color: white; border-color: #10b981; }
    </style>
</head>
<body class="bg-gray-50 pb-20">
    <header class="bg-white border-b border-gray-100 py-6 mb-10 sticky top-0 z-50">
        <div class="max-w-5xl mx-auto px-4 flex justify-between items-center">
            <a href="index.php" class="flex items-center space-x-2">
                <div class="w-10 h-10 bg-brand-dark rounded-xl flex items-center justify-center">
                    <i data-lucide="tree-pine" class="text-white w-6 h-6"></i>
                </div>
                <span class="text-xl font-bold text-brand-dark tracking-tight">FarmLink Owner</span>
            </a>
            <div class="flex items-center space-x-6">
                <span class="text-sm font-bold text-gray-400"><?= htmlspecialchars($_SESSION['owner_name'] ?? 'Owner') ?></span>
                <a href="logout.php" class="text-sm font-bold text-red-500 hover:underline">Logout</a>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-[40px] shadow-2xl border border-gray-100 overflow-hidden">
            <!-- Progress Bar -->
            <div class="bg-gray-50 border-b border-gray-100 px-6 md:px-10 py-6 flex justify-between items-center overflow-x-auto">
                <div class="flex space-x-2 md:space-x-4 items-center min-w-max">
                    <?php for($i=1; $i<=5; $i++): ?>
                        <div class="step-dot <?= $i===1?'active':'' ?> w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold bg-white border-2 border-gray-200 transition-all" id="step-<?= $i ?>-dot"><?= $i ?></div>
                        <?php if($i < 5): ?><div class="h-px w-4 md:w-8 bg-gray-200"></div><?php endif; ?>
                    <?php endfor; ?>
                </div>
                <span class="text-[10px] md:text-xs font-black text-brand-dark uppercase tracking-widest ml-4 min-w-max" id="step-label">Basic & Location</span>
            </div>

            <div class="p-6 md:p-10">
                <?php if ($error): ?>
                    <div class="mb-8 bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-2xl text-sm font-bold flex items-center">
                        <i data-lucide="alert-circle" class="w-5 h-5 mr-3"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-8 bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-2xl text-sm font-bold flex items-center">
                        <i data-lucide="check-circle" class="w-5 h-5 mr-3"></i> <?= htmlspecialchars($success) ?>
                    </div>
                    <div class="text-center pb-10">
                        <a href="index.php" class="inline-flex items-center text-brand-dark font-bold hover:underline">
                            <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i> Back to Dashboard
                        </a>
                    </div>
                <?php else: ?>

                <form id="farmhouseForm" method="POST" enctype="multipart/form-data" novalidate>
                    <!-- Step 1: Basic & Location -->
                    <div class="form-section active" id="step-1">
                        <div class="space-y-8">
                            <div class="grid grid-cols-1 gap-8">
                                <!-- Basic Info -->
                                <div>
                                    <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                                        <i data-lucide="info" class="w-5 h-5 mr-2 text-brand-gold"></i> 🏡 Basic Information
                                    </h3>
                                    <div class="space-y-6">
                                        <div class="space-y-2">
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Farmhouse Title</label>
                                            <input type="text" name="title" required placeholder="e.g. Royal Palm Farmhouse" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                        </div>
                                        <div class="space-y-2">
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Description</label>
                                            <textarea name="description" rows="4" required placeholder="Describe your property, special features, rules, etc." class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all"></textarea>
                                        </div>
                                    </div>
                                </div>

                                <!-- Location Details -->
                                <div class="pt-8 border-t border-gray-50">
                                    <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                                        <i data-lucide="map-pin" class="w-5 h-5 mr-2 text-brand-gold"></i> 📍 Location Details
                                    </h3>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div class="space-y-2">
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">City</label>
                                            <select name="city" required class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                                <option value="">Select City</option>
                                                <option value="Karachi">Karachi</option>
                                                <option value="Lahore">Lahore</option>
                                                <option value="Islamabad">Islamabad</option>
                                                <option value="Multan">Multan</option>
                                                <option value="Faisalabad">Faisalabad</option>
                                            </select>
                                        </div>
                                        <div class="space-y-2">
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Area</label>
                                            <input type="text" name="area_name" required placeholder="e.g. Gadap Town / Super Highway" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                        </div>
                                        <div class="col-span-full space-y-2">
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Google Maps Link</label>
                                            <div class="bg-blue-50 p-6 rounded-3xl border border-blue-100">
                                                <p class="text-xs font-bold text-blue-700 mb-4 flex items-center">
                                                    <i data-lucide="map" class="w-4 h-4 mr-2"></i> Open Google Maps, find your farmhouse, and copy the link.
                                                </p>
                                                <input type="url" name="map_link" required placeholder="https://www.google.com/maps/..." class="w-full px-6 py-4 bg-white border border-blue-200 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Property & Lawn/Pool -->
                    <div class="form-section" id="step-2">
                        <div class="space-y-8">
                            <!-- Property Details -->
                            <div>
                                <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                                    <i data-lucide="layout" class="w-5 h-5 mr-2 text-brand-gold"></i> 📐 Property Details
                                </h3>
                                <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Total Area</label>
                                        <input type="text" name="total_area" placeholder="e.g. 4 Kanal / 2000 Sqft" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Capacity</label>
                                        <input type="number" name="capacity" required class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Rooms</label>
                                        <input type="number" name="rooms" required class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Washrooms</label>
                                        <input type="number" name="washrooms" required class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Parking Capacity</label>
                                        <input type="number" name="parking_capacity" required class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                </div>
                            </div>

                            <!-- Lawn & Pool -->
                            <div class="pt-8 border-t border-gray-50">
                                <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                                    <i data-lucide="waves" class="w-5 h-5 mr-2 text-brand-gold"></i> 🌿 Lawn & Pool
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Lawn Size</label>
                                        <select name="lawn_size" required class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                            <option value="Small">Small</option>
                                            <option value="Medium">Medium</option>
                                            <option value="Large">Large</option>
                                        </select>
                                    </div>
                                    <div class="space-y-4">
                                        <label class="flex items-center space-x-3 cursor-pointer group">
                                            <div class="relative">
                                                <input type="checkbox" name="has_pool" id="has_pool" class="sr-only peer">
                                                <div class="w-12 h-6 bg-gray-200 rounded-full peer-checked:bg-brand-dark transition-all"></div>
                                                <div class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full peer-checked:translate-x-6 transition-all"></div>
                                            </div>
                                            <span class="text-sm font-bold text-brand-dark">Swimming Pool?</span>
                                        </label>
                                        <div id="pool_size_container" class="hidden space-y-2">
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Pool Size</label>
                                            <input type="text" name="pool_size" placeholder="e.g. 20x40 ft" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Pricing & Features -->
                    <div class="form-section" id="step-3">
                        <div class="space-y-8">
                            <!-- Pricing -->
                            <div>
                                <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                                    <i data-lucide="banknote" class="w-5 h-5 mr-2 text-brand-gold"></i> 💰 Pricing
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Weekday (10 Hours Price)</label>
                                        <input type="number" name="weekday_10h_price" required placeholder="PKR" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Weekday (20 Hours Price)</label>
                                        <input type="number" name="weekday_20h_price" required placeholder="PKR" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Weekend (10 Hours Price)</label>
                                        <input type="number" name="weekend_10h_price" required placeholder="PKR" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Weekend (20 Hours Price)</label>
                                        <input type="number" name="weekend_20h_price" required placeholder="PKR" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                </div>
                            </div>

                            <!-- Features -->
                            <div class="pt-8 border-t border-gray-50">
                                <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                                    <i data-lucide="zap" class="w-5 h-5 mr-2 text-brand-gold"></i> ⚡ Features
                                </h3>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                    <?php 
                                    $features_list = ['AC Rooms', 'BBQ Area', 'Kitchen', 'Generator', 'WiFi', 'Security Guard', 'Indoor Games', 'Outdoor Games'];
                                    foreach($features_list as $feature): 
                                    ?>
                                    <label class="flex items-center space-x-3 p-4 bg-gray-50 rounded-2xl border border-gray-100 cursor-pointer hover:bg-white hover:border-brand-dark transition-all group">
                                        <input type="checkbox" name="features[]" value="<?= $feature ?>" class="w-5 h-5 rounded border-gray-300 text-brand-dark focus:ring-brand-dark feature-checkbox" data-feature="<?= $feature ?>">
                                        <span class="text-sm font-bold text-gray-600 group-hover:text-brand-dark"><?= $feature ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Indoor Games (Conditional) -->
                            <div id="indoor_games_section" class="hidden pt-8 border-t border-gray-50">
                                <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                                    <i data-lucide="gamepad-2" class="w-5 h-5 mr-2 text-brand-gold"></i> 🎮 Indoor Games
                                </h3>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                    <?php 
                                    $indoor_games = ['Table Tennis', 'Snooker', 'Ludo', 'Carrom', 'PlayStation', 'Chess', 'Board Games'];
                                    foreach($indoor_games as $game): 
                                    ?>
                                    <label class="flex items-center space-x-3 p-4 bg-gray-50 rounded-2xl border border-gray-100 cursor-pointer hover:bg-white hover:border-brand-dark transition-all group">
                                        <input type="checkbox" name="indoor_games[]" value="<?= $game ?>" class="w-5 h-5 rounded border-gray-300 text-brand-dark focus:ring-brand-dark">
                                        <span class="text-sm font-bold text-gray-600 group-hover:text-brand-dark"><?= $game ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Images & Calendar -->
                    <div class="form-section" id="step-4">
                        <div class="space-y-8">
                            <!-- Images -->
                            <div>
                                <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                                    <i data-lucide="image" class="w-5 h-5 mr-2 text-brand-gold"></i> 🖼️ Images Upload
                                </h3>
                                <div class="space-y-4">
                                    <div class="relative border-4 border-dashed border-gray-200 rounded-[40px] p-12 text-center hover:border-brand-dark transition-all bg-gray-50 group">
                                        <input type="file" name="property_images[]" multiple required accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" id="imageInput">
                                        <div class="space-y-4">
                                            <div class="w-16 h-16 bg-white rounded-2xl shadow-sm mx-auto flex items-center justify-center group-hover:scale-110 transition-all">
                                                <i data-lucide="upload-cloud" class="w-8 h-8 text-brand-dark"></i>
                                            </div>
                                            <div>
                                                <p class="text-lg font-black text-brand-dark">Upload Multiple Images</p>
                                                <p class="text-sm font-bold text-gray-400">Min: 5 images, Max: 20 images</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="imagePreview" class="grid grid-cols-5 gap-4"></div>
                                </div>
                            </div>

                            <!-- Availability Calendar -->
                            <div class="pt-8 border-t border-gray-50">
                                <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                                    <i data-lucide="calendar" class="w-5 h-5 mr-2 text-brand-gold"></i> 📅 Availability Calendar
                                </h3>
                                <div class="bg-gray-50 p-6 rounded-3xl border border-gray-100">
                                    <p class="text-sm font-bold text-gray-500 mb-4">Select dates that are currently available for booking.</p>
                                    <input type="text" name="availability_dates" id="availabilityPicker" placeholder="Select available dates" class="w-full px-6 py-4 bg-white border border-gray-200 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 5: Contact & Submit -->
                    <div class="form-section" id="step-5">
                        <div class="space-y-8">
                            <div>
                                <h3 class="text-lg font-black text-brand-dark mb-6 flex items-center">
                                    <i data-lucide="phone" class="w-5 h-5 mr-2 text-brand-gold"></i> 📲 Contact Information
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">Owner Name</label>
                                        <input type="text" name="owner_name" required value="<?= htmlspecialchars($_SESSION['owner_name'] ?? '') ?>" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest px-4">WhatsApp Number</label>
                                        <input type="text" name="whatsapp_number" required placeholder="e.g. +92 300 1234567" class="w-full px-6 py-4 bg-gray-50 border border-gray-100 rounded-2xl outline-none focus:ring-2 focus:ring-brand-dark font-bold text-brand-dark transition-all">
                                    </div>
                                </div>
                            </div>

                            <div class="pt-8 border-t border-gray-50">
                                <div class="bg-brand-light p-8 rounded-[30px] border border-brand-accent/20">
                                    <h4 class="font-black text-brand-dark mb-4 flex items-center">
                                        <i data-lucide="shield-check" class="w-5 h-5 mr-2 text-brand-accent"></i> Final Submission
                                    </h4>
                                    <p class="text-sm font-medium text-brand-dark/70 mb-6 leading-relaxed">
                                        By clicking submit, you agree to our terms and conditions. Your property will be reviewed by our admin team before it goes live. This usually takes 24-48 hours.
                                    </p>
                                    <button type="submit" class="w-full py-5 bg-brand-dark text-white rounded-2xl font-black text-lg hover:bg-black transition-all flex items-center justify-center space-x-3 shadow-xl shadow-brand-dark/20">
                                        <span>Submit Property Listing</span>
                                        <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation Buttons -->
                    <div class="mt-12 flex justify-between items-center pt-8 border-t border-gray-100">
                        <button type="button" id="prevBtn" class="px-8 py-4 text-brand-dark font-black text-sm uppercase tracking-widest hover:underline flex items-center invisible">
                            <i data-lucide="chevron-left" class="w-4 h-4 mr-2"></i> Previous
                        </button>
                        <button type="button" id="nextBtn" class="px-10 py-4 bg-brand-dark text-white rounded-2xl font-black text-sm uppercase tracking-widest hover:bg-black transition-all flex items-center">
                            Next Step <i data-lucide="chevron-right" class="w-4 h-4 ml-2"></i>
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();

        // Multi-step form logic
        const sections = document.querySelectorAll('.form-section');
        const dots = document.querySelectorAll('.step-dot');
        const nextBtn = document.getElementById('nextBtn');
        const prevBtn = document.getElementById('prevBtn');
        const stepLabel = document.getElementById('step-label');
        const labels = ['Basic & Location', 'Property & Amenities', 'Pricing & Features', 'Images & Calendar', 'Contact & Submit'];
        let currentStep = 0;

        function updateForm() {
            sections.forEach((s, i) => s.classList.toggle('active', i === currentStep));
            dots.forEach((d, i) => {
                d.classList.toggle('active', i === currentStep);
                d.classList.toggle('completed', i < currentStep);
            });
            
            stepLabel.textContent = labels[currentStep];
            prevBtn.style.visibility = currentStep === 0 ? 'hidden' : 'visible';
            
            if (currentStep === sections.length - 1) {
                nextBtn.style.display = 'none';
            } else {
                nextBtn.style.display = 'flex';
            }
            
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function validateSection(stepIndex) {
            const section = sections[stepIndex];
            const requiredFields = section.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value || (field.type === 'file' && field.files.length === 0)) {
                    isValid = false;
                    field.classList.add('border-red-500', 'bg-red-50');
                    field.addEventListener('input', function() {
                        this.classList.remove('border-red-500', 'bg-red-50');
                    }, { once: true });
                }
            });

            // Special validation for indoor games on Step 3
            if (stepIndex === 2) {
                const indoorGamesSection = document.getElementById('indoor_games_section');
                if (!indoorGamesSection.classList.contains('hidden')) {
                    const checkedGames = indoorGamesSection.querySelectorAll('input[type="checkbox"]:checked');
                    if (checkedGames.length === 0) {
                        alert('Please select at least one indoor game.');
                        isValid = false;
                    }
                }
            }

            // Special validation for images on Step 4
            if (stepIndex === 3) {
                const imageInput = document.getElementById('imageInput');
                if (imageInput.files.length < 5) {
                    alert('Please upload at least 5 images.');
                    isValid = false;
                }
            }

            if (!isValid) {
                const firstError = section.querySelector('.border-red-500');
                if (firstError) firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            return isValid;
        }

        nextBtn.addEventListener('click', () => {
            if (validateSection(currentStep)) {
                if (currentStep < sections.length - 1) {
                    currentStep++;
                    updateForm();
                }
            }
        });

        const farmhouseForm = document.getElementById('farmhouseForm');
        farmhouseForm.addEventListener('submit', (e) => {
            let firstInvalidStep = -1;
            
            for (let i = 0; i < sections.length; i++) {
                if (!validateSection(i)) {
                    if (firstInvalidStep === -1) firstInvalidStep = i;
                }
            }

            if (firstInvalidStep !== -1) {
                e.preventDefault();
                currentStep = firstInvalidStep;
                updateForm();
                return false;
            }
            
            // Show loading state
            const submitBtn = farmhouseForm.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin mr-2"></i> Submitting...';
            lucide.createIcons();
        });

        prevBtn.addEventListener('click', () => {
            if (currentStep > 0) {
                currentStep--;
                updateForm();
            }
        });

        // Conditional Logic: Swimming Pool
        const hasPoolCheckbox = document.getElementById('has_pool');
        const poolSizeContainer = document.getElementById('pool_size_container');
        hasPoolCheckbox.addEventListener('change', () => {
            poolSizeContainer.classList.toggle('hidden', !hasPoolCheckbox.checked);
        });

        // Conditional Logic: Indoor Games
        const featureCheckboxes = document.querySelectorAll('.feature-checkbox');
        const indoorGamesSection = document.getElementById('indoor_games_section');
        featureCheckboxes.forEach(cb => {
            cb.addEventListener('change', () => {
                if (cb.getAttribute('data-feature') === 'Indoor Games') {
                    indoorGamesSection.classList.toggle('hidden', !cb.checked);
                }
            });
        });

        // Image Preview
        const imageInput = document.getElementById('imageInput');
        const imagePreview = document.getElementById('imagePreview');
        imageInput.addEventListener('change', () => {
            imagePreview.innerHTML = '';
            const files = Array.from(imageInput.files);
            if (files.length > 20) {
                alert('Maximum 20 images allowed.');
                imageInput.value = '';
                return;
            }
            files.forEach(file => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const div = document.createElement('div');
                    div.className = 'relative aspect-square rounded-xl overflow-hidden border border-gray-100';
                    div.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
                    imagePreview.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        });

        // Flatpickr
        flatpickr("#availabilityPicker", {
            mode: "multiple",
            dateFormat: "Y-m-d",
            minDate: "today",
            inline: false
        });
    </script>
</body>
</html>
