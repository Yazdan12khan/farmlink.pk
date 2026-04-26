<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/site.php';
require_once __DIR__ . '/../includes/voucher_template.php';

if (!isset($_SESSION['super_admin_id'])) {
    header('Location: login.php');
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
        // already ok
    } elseif (strlen($digits) === 10) {
        $digits = '92' . $digits;
    }
    return $digits;
}

$voucherId = (int)($_GET['id'] ?? $_POST['voucher_id'] ?? 0);
if ($voucherId <= 0) {
    http_response_code(400);
    echo 'Invalid voucher.';
    exit;
}

$selected_month = trim($_POST['month'] ?? $_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $selected_month)) {
    $selected_month = date('Y-m');
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['mark_paid_voucher'])) {
            $stmt = $pdo->prepare("UPDATE property_vouchers SET status = 'paid', paid_at = NOW() WHERE id = ?");
            $stmt->execute([$voucherId]);
            header('Location: voucher.php?id=' . $voucherId . '&month=' . urlencode($selected_month) . '&msg=' . urlencode('Marked as paid.'));
            exit;
        }
        if (isset($_POST['mark_unpaid_voucher'])) {
            $stmt = $pdo->prepare("UPDATE property_vouchers SET status = 'unpaid', paid_at = NULL WHERE id = ?");
            $stmt->execute([$voucherId]);
            header('Location: voucher.php?id=' . $voucherId . '&month=' . urlencode($selected_month) . '&msg=' . urlencode('Marked as unpaid.'));
            exit;
        }
    }

    $stmt = $pdo->prepare("
        SELECT pv.*, p.title AS property_title, o.name AS owner_name, o.email, o.phone_number
        FROM property_vouchers pv
        JOIN properties p ON p.id = pv.property_id
        JOIN owner_user o ON o.id = pv.owner_id
        WHERE pv.id = ?
        LIMIT 1
    ");
    $stmt->execute([$voucherId]);
    $voucher = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$voucher) {
        http_response_code(404);
        echo 'Voucher not found.';
        exit;
    }

    $msg = $_GET['msg'] ?? '';
    $waDigits = fl_sanitize_whatsapp_number((string)($voucher['phone_number'] ?? ''));
    $ownerVoucherUrl = fl_site_url('owner/voucher.php?id=' . (int)$voucher['id']);
    $whatsappUrl = $waDigits !== '' ? 'https://wa.me/' . $waDigits : null;
    if ($whatsappUrl) {
        $line1 = 'Assalam o Alaikum ' . (string)$voucher['owner_name'] . ',';
        $line2 = 'Please find your FarmLink monthly listing voucher: ' . (string)$voucher['voucher_no'];
        $line3 = 'Property: ' . (string)$voucher['property_title'];
        $line4 = 'Amount: Rs. ' . number_format((float)$voucher['amount'], 0) . ' | Status: ' . strtoupper((string)$voucher['status']);
        $line5 = 'Open voucher: ' . $ownerVoucherUrl;
        $waText = $line1 . "\n" . $line2 . "\n" . $line3 . "\n" . $line4 . "\n" . $line5;
        $whatsappUrl .= '?text=' . rawurlencode($waText);
    }
    $copyText = "FarmLink Voucher: {$voucher['voucher_no']}\n"
        . "Property: {$voucher['property_title']}\n"
        . "Amount: Rs. " . number_format((float)$voucher['amount'], 0) . "\n"
        . "Status: " . strtoupper((string)$voucher['status']) . "\n"
        . "Owner view link: $ownerVoucherUrl\n";

    $toolbar = '';
    if (!empty($msg)) {
        $toolbar .= '<div class="w-full text-xs font-bold text-emerald-700">' . htmlspecialchars($msg) . '</div>';
    }
    if ((string)$voucher['status'] === 'unpaid') {
        $toolbar .= '<form method="POST" class="inline">'
            . '<input type="hidden" name="voucher_id" value="' . (int)$voucher['id'] . '">'
            . '<input type="hidden" name="mark_paid_voucher" value="1">'
            . '<input type="hidden" name="month" value="' . htmlspecialchars($selected_month) . '">'
            . '<button type="submit" class="bg-amber-500 text-white px-4 py-2 rounded-xl text-xs font-bold">Mark paid</button>'
            . '</form>';
    } else {
        $toolbar .= '<form method="POST" class="inline">'
            . '<input type="hidden" name="voucher_id" value="' . (int)$voucher['id'] . '">'
            . '<input type="hidden" name="mark_unpaid_voucher" value="1">'
            . '<input type="hidden" name="month" value="' . htmlspecialchars($selected_month) . '">'
            . '<button type="submit" class="bg-slate-200 text-slate-800 px-4 py-2 rounded-xl text-xs font-bold">Mark unpaid</button>'
            . '</form>';
    }

    fl_render_voucher_template($voucher, [
        'back_url' => 'billing.php?month=' . urlencode($selected_month),
        'back_label' => 'Billing',
        'whatsapp_url' => $whatsappUrl,
        'copy_text' => $copyText,
        'toolbar_append_html' => $toolbar,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Error: ' . htmlspecialchars($e->getMessage());
    exit;
}
