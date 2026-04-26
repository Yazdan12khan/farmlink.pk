<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

try {
    $whereClauses = ["status = 1", "is_active = 1", "is_deleted = 0"];
    $params = [];

    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        $whereClauses[] = "(title LIKE :search OR location LIKE :search OR city LIKE :search OR area_name LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    $city = trim($_GET['city'] ?? '');
    if ($city !== '') {
        $whereClauses[] = "city = :city";
        $params[':city'] = $city;
    }

    $areas = trim($_GET['areas'] ?? '');
    if ($areas !== '') {
        $areaList = array_values(array_filter(array_map('trim', explode(',', $areas))));
        if (!empty($areaList)) {
            $areaParts = [];
            foreach ($areaList as $idx => $areaValue) {
                $key = ":area_$idx";
                $areaParts[] = "area_name = $key";
                $params[$key] = $areaValue;
            }
            $whereClauses[] = '(' . implode(' OR ', $areaParts) . ')';
        }
    }

    $minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : null;
    if ($minPrice !== null && $minPrice > 0) {
        $whereClauses[] = "weekday_10h_price >= :min_price";
        $params[':min_price'] = $minPrice;
    }

    $maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : null;
    if ($maxPrice !== null && $maxPrice > 0) {
        $whereClauses[] = "weekday_10h_price <= :max_price";
        $params[':max_price'] = $maxPrice;
    }

    $minCapacity = isset($_GET['min_capacity']) ? (int)$_GET['min_capacity'] : null;
    if ($minCapacity !== null && $minCapacity > 0) {
        $whereClauses[] = "capacity >= :min_capacity";
        $params[':min_capacity'] = $minCapacity;
    }

    if (isset($_GET['has_pool']) && $_GET['has_pool'] === '1') {
        $whereClauses[] = "has_pool = 1";
    }

    if (isset($_GET['verified']) && $_GET['verified'] === '1') {
        $whereClauses[] = "is_verified = 1";
    }

    if (isset($_GET['bbq']) && $_GET['bbq'] === '1') {
        $whereClauses[] = "features LIKE :bbq";
        $params[':bbq'] = '%BBQ%';
    }

    if (isset($_GET['ac_rooms']) && $_GET['ac_rooms'] === '1') {
        $whereClauses[] = "features LIKE :ac_rooms";
        $params[':ac_rooms'] = '%AC Rooms%';
    }

    if (isset($_GET['security_guard']) && $_GET['security_guard'] === '1') {
        $whereClauses[] = "features LIKE :security_guard";
        $params[':security_guard'] = '%Security Guard%';
    }

    if (isset($_GET['indoor_games']) && $_GET['indoor_games'] === '1') {
        $whereClauses[] = "indoor_games IS NOT NULL AND indoor_games <> '[]' AND indoor_games <> ''";
    }

    if (isset($_GET['outdoor_games']) && $_GET['outdoor_games'] === '1') {
        $whereClauses[] = "features LIKE :outdoor_games";
        $params[':outdoor_games'] = '%Outdoor Games%';
    }

    $checkIn = trim($_GET['check_in'] ?? '');
    $checkOut = trim($_GET['check_out'] ?? '');
    $dateAvailabilitySql = '';

    if ($checkIn !== '' && $checkOut !== '') {
        $from = DateTime::createFromFormat('Y-m-d', $checkIn);
        $to = DateTime::createFromFormat('Y-m-d', $checkOut);

        if ($from && $to && $from <= $to) {
            $days = (int)$to->diff($from)->days + 1;
            $dateAvailabilitySql = " AND (
                SELECT COUNT(DISTINCT pa.date)
                FROM property_availability pa
                WHERE pa.property_id = properties.id
                AND pa.status = 'available'
                AND pa.date BETWEEN :check_in AND :check_out
            ) = :required_days";
            $params[':check_in'] = $checkIn;
            $params[':check_out'] = $checkOut;
            $params[':required_days'] = $days;
        }
    }

    $sql = "
        SELECT 
            id,
            title,
            location,
            city,
            area_name,
            capacity,
            weekday_10h_price,
            weekend_10h_price,
            whatsapp_number,
            owner_name,
            main_image,
            rating,
            is_verified
        FROM properties
        WHERE " . implode(' AND ', $whereClauses) . $dateAvailabilitySql . "
        ORDER BY is_verified DESC, created_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();

    $properties = $stmt->fetchAll();

    foreach ($properties as &$property) {
        if (empty($property['main_image'])) {
            $property['main_image'] = 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&q=80&w=800';
        }
    }

    echo json_encode($properties);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to load properties',
        'error' => $e->getMessage()
    ]);
}
?>
