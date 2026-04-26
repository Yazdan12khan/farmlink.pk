<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION['owner_id'])) {
    header('Location: login.php');
    exit;
}

$owner_id = (int)$_SESSION['owner_id'];
$property_id = (int)($_GET['id'] ?? $_POST['property_id'] ?? 0);

if ($property_id <= 0) {
    header('Location: index.php?msg=Invalid property');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $area_name = trim($_POST['area_name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $map_link = trim($_POST['map_link'] ?? '');
        $capacity = (int)($_POST['capacity'] ?? 0);
        $total_area = trim($_POST['total_area'] ?? '');
        $rooms = (int)($_POST['rooms'] ?? 0);
        $washrooms = (int)($_POST['washrooms'] ?? 0);
        $parking_capacity = (int)($_POST['parking_capacity'] ?? 0);
        $lawn_size = trim($_POST['lawn_size'] ?? '');
        $has_pool = isset($_POST['has_pool']) ? 1 : 0;
        $pool_size = $has_pool ? trim($_POST['pool_size'] ?? '') : null;
        $weekday_10h = (float)($_POST['weekday_10h_price'] ?? 0);
        $weekday_20h = (float)($_POST['weekday_20h_price'] ?? 0);
        $weekend_10h = (float)($_POST['weekend_10h_price'] ?? 0);
        $weekend_20h = (float)($_POST['weekend_20h_price'] ?? 0);
        $features = isset($_POST['features']) ? json_encode($_POST['features']) : json_encode([]);
        $indoor_games = isset($_POST['indoor_games']) ? json_encode($_POST['indoor_games']) : json_encode([]);
        $owner_name = trim($_POST['owner_name'] ?? '');
        $whatsapp_number = trim($_POST['whatsapp_number'] ?? '');

        if ($title === '' || $city === '' || $area_name === '' || $owner_name === '' || $whatsapp_number === '') {
            $error = 'Please fill all required fields.';
        } else {
            $stmt = $pdo->prepare("UPDATE properties SET
                title = ?, description = ?, location = ?, city = ?, area_name = ?, map_link = ?,
                capacity = ?, total_area = ?, rooms = ?, washrooms = ?, parking_capacity = ?,
                lawn_size = ?, has_pool = ?, pool_size = ?, weekday_10h_price = ?, weekday_20h_price = ?,
                weekend_10h_price = ?, weekend_20h_price = ?, features = ?, indoor_games = ?,
                whatsapp_number = ?, owner_name = ?, status = 0
                WHERE id = ? AND owner_id = ? AND is_deleted = 0");
            $stmt->execute([
                $title, $description, $location, $city, $area_name, $map_link,
                $capacity, $total_area, $rooms, $washrooms, $parking_capacity,
                $lawn_size, $has_pool, $pool_size, $weekday_10h, $weekday_20h,
                $weekend_10h, $weekend_20h, $features, $indoor_games,
                $whatsapp_number, $owner_name, $property_id, $owner_id
            ]);

            if ($stmt->rowCount() > 0) {
                header('Location: index.php?msg=Property updated. Sent for admin review.');
                exit;
            }

            $error = 'No changes saved or property not found.';
        }
    } catch (PDOException $e) {
        $error = 'Update failed: ' . $e->getMessage();
    }
}

$stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? AND owner_id = ? AND is_deleted = 0");
$stmt->execute([$property_id, $owner_id]);
$property = $stmt->fetch();

if (!$property) {
    header('Location: index.php?msg=Property not found');
    exit;
}

$selected_features = json_decode($property['features'] ?: '[]', true) ?: [];
$selected_games = json_decode($property['indoor_games'] ?: '[]', true) ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Property - FarmLink</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50">
    <div class="max-w-5xl mx-auto px-4 py-10">
        <div class="flex items-center justify-between mb-8">
            <h1 class="text-3xl font-extrabold text-gray-900">Edit Farmhouse</h1>
            <a href="index.php" class="text-sm font-bold text-gray-500 hover:text-gray-900">Back</a>
        </div>

        <?php if ($error): ?>
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="bg-white border border-gray-100 rounded-3xl p-6 md:p-8 space-y-8">
            <input type="hidden" name="property_id" value="<?= $property_id ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label class="text-xs font-bold text-gray-500">Title *</label>
                    <input name="title" required value="<?= htmlspecialchars($property['title']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3">
                </div>
                <div class="md:col-span-2">
                    <label class="text-xs font-bold text-gray-500">Description</label>
                    <textarea name="description" rows="4" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"><?= htmlspecialchars($property['description']) ?></textarea>
                </div>
                <div><label class="text-xs font-bold text-gray-500">City *</label><input name="city" required value="<?= htmlspecialchars($property['city']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Area *</label><input name="area_name" required value="<?= htmlspecialchars($property['area_name']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div class="md:col-span-2"><label class="text-xs font-bold text-gray-500">Location</label><input name="location" value="<?= htmlspecialchars($property['location']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div class="md:col-span-2"><label class="text-xs font-bold text-gray-500">Map Link</label><input name="map_link" value="<?= htmlspecialchars($property['map_link']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Capacity</label><input type="number" name="capacity" value="<?= (int)$property['capacity'] ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Total Area</label><input name="total_area" value="<?= htmlspecialchars($property['total_area']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Rooms</label><input type="number" name="rooms" value="<?= (int)$property['rooms'] ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Washrooms</label><input type="number" name="washrooms" value="<?= (int)$property['washrooms'] ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Parking Capacity</label><input type="number" name="parking_capacity" value="<?= (int)$property['parking_capacity'] ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Lawn Size</label><input name="lawn_size" value="<?= htmlspecialchars($property['lawn_size']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div class="flex items-center gap-3 mt-6">
                    <input id="has_pool" type="checkbox" name="has_pool" value="1" <?= (int)$property['has_pool'] === 1 ? 'checked' : '' ?>>
                    <label for="has_pool" class="text-sm font-semibold text-gray-700">Has Pool</label>
                </div>
                <div><label class="text-xs font-bold text-gray-500">Pool Size</label><input name="pool_size" value="<?= htmlspecialchars((string)$property['pool_size']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Weekday 10h</label><input type="number" step="0.01" name="weekday_10h_price" value="<?= htmlspecialchars((string)$property['weekday_10h_price']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Weekday 20h</label><input type="number" step="0.01" name="weekday_20h_price" value="<?= htmlspecialchars((string)$property['weekday_20h_price']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Weekend 10h</label><input type="number" step="0.01" name="weekend_10h_price" value="<?= htmlspecialchars((string)$property['weekend_10h_price']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Weekend 20h</label><input type="number" step="0.01" name="weekend_20h_price" value="<?= htmlspecialchars((string)$property['weekend_20h_price']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">Owner Name *</label><input name="owner_name" required value="<?= htmlspecialchars($property['owner_name']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
                <div><label class="text-xs font-bold text-gray-500">WhatsApp *</label><input name="whatsapp_number" required value="<?= htmlspecialchars($property['whatsapp_number']) ?>" class="w-full mt-1 rounded-xl border border-gray-200 px-4 py-3"></div>
            </div>

            <?php $features_list = ['AC Rooms', 'BBQ Area', 'Kitchen', 'Generator', 'WiFi', 'Security Guard', 'Indoor Games', 'Outdoor Games']; ?>
            <div>
                <p class="text-sm font-bold text-gray-700 mb-3">Features</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                    <?php foreach ($features_list as $feature): ?>
                        <label class="text-sm"><input type="checkbox" name="features[]" value="<?= $feature ?>" <?= in_array($feature, $selected_features, true) ? 'checked' : '' ?>> <?= $feature ?></label>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php $indoor_games = ['Table Tennis', 'Snooker', 'Ludo', 'Carrom', 'PlayStation', 'Chess', 'Board Games']; ?>
            <div>
                <p class="text-sm font-bold text-gray-700 mb-3">Indoor Games</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                    <?php foreach ($indoor_games as $game): ?>
                        <label class="text-sm"><input type="checkbox" name="indoor_games[]" value="<?= $game ?>" <?= in_array($game, $selected_games, true) ? 'checked' : '' ?>> <?= $game ?></label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="w-full rounded-2xl bg-green-700 py-4 text-white font-extrabold">Save Changes</button>
        </form>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>
