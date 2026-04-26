<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['super_admin_id'])) {
    http_response_code(403);
    exit('Unauthorized');
}

$month = trim($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$billingMonth = $month . '-01';

$stmt = $pdo->prepare("
    SELECT v.voucher_no, v.billing_month, v.amount, v.status, v.generated_at, v.paid_at,
           p.title AS property_title, o.name AS owner_name, o.email AS owner_email, o.phone_number AS owner_phone
    FROM property_vouchers v
    JOIN properties p ON p.id = v.property_id
    JOIN owner_user o ON o.id = v.owner_id
    WHERE v.billing_month = ?
    ORDER BY v.status ASC, v.voucher_no ASC
");
$stmt->execute([$billingMonth]);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="vouchers-' . $month . '.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Voucher No', 'Billing Month', 'Property', 'Owner', 'Email', 'Phone', 'Amount', 'Status', 'Generated At', 'Paid At']);
foreach ($rows as $row) {
    fputcsv($output, [
        $row['voucher_no'],
        $row['billing_month'],
        $row['property_title'],
        $row['owner_name'],
        $row['owner_email'],
        $row['owner_phone'],
        $row['amount'],
        $row['status'],
        $row['generated_at'],
        $row['paid_at']
    ]);
}
fclose($output);
exit;
?>
