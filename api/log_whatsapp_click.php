<?php
/**
 * Records when a visitor opens WhatsApp to contact an owner from our site.
 * Same browser = same visitor_key cookie (so repeat clicks by one user are countable).
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../includes/db.php';

$propertyId = (int)($_POST['property_id'] ?? 0);
$source = trim((string)($_POST['source'] ?? 'detail_booking'));
if (strlen($source) > 40) {
    $source = substr($source, 0, 40);
}

if ($propertyId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid property.']);
    exit;
}

$cookieName = 'fl_vuid';
$visitorKey = isset($_COOKIE[$cookieName]) ? (string)$_COOKIE[$cookieName] : '';
if (!preg_match('/^[a-f0-9]{32}$/', $visitorKey)) {
    $visitorKey = bin2hex(random_bytes(16));
    $needSetCookie = true;
} else {
    $needSetCookie = false;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $first = trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    if (filter_var($first, FILTER_VALIDATE_IP)) {
        $ip = $first;
    }
}
$ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr((string)$_SERVER['HTTP_USER_AGENT'], 0, 500) : '';

try {
    $stmt = $pdo->prepare("
        SELECT id, owner_id
        FROM properties
        WHERE id = ? AND status = 1 AND is_active = 1 AND is_deleted = 0
        LIMIT 1
    ");
    $stmt->execute([$propertyId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Property not found.']);
        exit;
    }

    $ownerId = (int)$row['owner_id'];
    $ins = $pdo->prepare("
        INSERT INTO property_whatsapp_clicks (property_id, owner_id, visitor_key, source, user_agent, ip_address)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $ins->execute([$propertyId, $ownerId, $visitorKey, $source !== '' ? $source : null, $ua !== '' ? $ua : null, $ip !== '' ? $ip : null]);

    if (!empty($needSetCookie)) {
        $exp = time() + 3600 * 24 * 400;
        if (PHP_VERSION_ID >= 70300) {
            setcookie($cookieName, $visitorKey, [
                'expires' => $exp,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            setcookie($cookieName, $visitorKey, $exp, '/', '', false, true);
        }
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM property_whatsapp_clicks WHERE visitor_key = ?");
    $countStmt->execute([$visitorKey]);
    $totalByVisitor = (int)$countStmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'visitor_total_clicks' => $totalByVisitor,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Log failed.']);
    exit;
}
