<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/site.php';
require_once __DIR__ . '/../includes/voucher_template.php';

if (!isset($_SESSION['owner_id'])) {
    header('Location: login.php');
    exit;
}

$owner_id = (int)$_SESSION['owner_id'];
$voucherId = (int)($_GET['id'] ?? 0);
if ($voucherId <= 0) {
    http_response_code(400);
    echo 'Invalid voucher.';
    exit;
}

function fl_sanitize_whatsapp_number(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        $digits = '92' . substr($digits, 1);
    } elseif (str_starts_with($digits, '92') && strlen($digits) === 12) {
    } elseif (strlen($digits) === 10) {
        $digits = '92' . $digits;
    }
    return $digits;
}

try {
    $stmt = $pdo->prepare("
        SELECT pv.*, p.title AS property_title, o.name AS owner_name, o.email, o.phone_number
        FROM property_vouchers pv
        JOIN properties p ON p.id = pv.property_id
        JOIN owner_user o ON o.id = pv.owner_id
        WHERE pv.id = ? AND pv.owner_id = ?
        LIMIT 1
    ");
    $stmt->execute([$voucherId, $owner_id]);
    $voucher = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$voucher) {
        http_response_code(404);
        echo 'Voucher not found.';
        exit;
    }

    $selfUrl = fl_site_url('owner/voucher.php?id=' . (int)$voucher['id']);
    $waDigits = fl_sanitize_whatsapp_number((string)($voucher['phone_number'] ?? ''));
    $whatsappUrl = $waDigits !== '' ? 'https://wa.me/' . $waDigits : null;
    if ($whatsappUrl) {
        $t = "FarmLink voucher {$voucher['voucher_no']}\n"
            . "Property: {$voucher['property_title']}\n"
            . "Amount: Rs. " . number_format((float)$voucher['amount'], 0) . "\n"
            . "Status: " . strtoupper((string)$voucher['status']) . "\n"
            . "Link: $selfUrl\n";
        $whatsappUrl .= '?text=' . rawurlencode($t);
    }
    $copyText = "FarmLink Voucher: {$voucher['voucher_no']}\n"
        . "Property: {$voucher['property_title']}\n"
        . "Amount: Rs. " . number_format((float)$voucher['amount'], 0) . "\n"
        . "Status: " . strtoupper((string)$voucher['status']) . "\n"
        . "View: $selfUrl\n";

    fl_render_voucher_template($voucher, [
        'back_url' => 'vouchers.php',
        'back_label' => 'All vouchers',
        'whatsapp_url' => $whatsappUrl,
        'copy_text' => $copyText,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Error: ' . htmlspecialchars($e->getMessage());
    exit;
}
