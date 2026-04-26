<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['owner_id'])) {
    header('Location: login.php');
    exit;
}

$owner_id = (int)$_SESSION['owner_id'];

try {
    $stmt = $pdo->prepare("
        SELECT pv.id, pv.voucher_no, pv.billing_month, pv.amount, pv.status, pv.generated_at, pv.paid_at, p.title AS property_title
        FROM property_vouchers pv
        JOIN properties p ON p.id = pv.property_id
        WHERE pv.owner_id = ?
        ORDER BY pv.billing_month DESC, pv.id DESC
    ");
    $stmt->execute([$owner_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Error: ' . htmlspecialchars($e->getMessage()));
}

$unpaidCount = 0;
$paidCount = 0;
$unpaidTotal = 0.0;
foreach ($rows as $r) {
    if (($r['status'] ?? '') === 'paid') {
        $paidCount++;
    } else {
        $unpaidCount++;
        $unpaidTotal += (float)($r['amount'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly vouchers - FarmLink</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { dark: '#064e3b', gold: '#d4af37', accent: '#10b981', light: '#f0fdf4' }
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
    <header class="bg-white border-b border-gray-100 py-6 mb-10 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <a href="index.php" class="flex items-center space-x-2">
                <div class="w-10 h-10 bg-brand-dark rounded-xl flex items-center justify-center">
                    <i data-lucide="tree-pine" class="text-white w-6 h-6"></i>
                </div>
                <span class="text-xl font-bold text-brand-dark tracking-tight">FarmLink Owner</span>
            </a>
            <a href="index.php" class="text-xs font-bold text-gray-500 hover:text-brand-dark">Back to properties</a>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-3xl font-extrabold text-brand-dark">Monthly listing vouchers</h1>
            <p class="text-gray-500 font-medium mt-1">Har mahine ka voucher aur payment status yahan dikhe ga. <strong>Open</strong> se printable invoice dekho.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Unpaid</p>
                <p class="text-2xl font-black text-amber-700 mt-1"><?= (int)$unpaidCount ?></p>
                <p class="text-xs text-gray-500 mt-1">Jab admin confirm kare, status <span class="font-bold text-green-700">PAID</span> ho jaye ga.</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Paid</p>
                <p class="text-2xl font-black text-emerald-700 mt-1"><?= (int)$paidCount ?></p>
                <p class="text-xs text-gray-500 mt-1">Yeh mahine jin ka payment record ho chuka hai.</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Unpaid amount (total)</p>
                <p class="text-2xl font-black text-brand-dark mt-1">Rs. <?= number_format($unpaidTotal, 0) ?></p>
                <p class="text-xs text-gray-500 mt-1">Sirf <span class="font-bold">UNPAID</span> vouchers ka jama.</p>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-lg font-black text-brand-dark">All vouchers</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-6 py-3 text-xs text-gray-400 uppercase">Month</th>
                            <th class="px-6 py-3 text-xs text-gray-400 uppercase">Voucher</th>
                            <th class="px-6 py-3 text-xs text-gray-400 uppercase">Property</th>
                            <th class="px-6 py-3 text-xs text-gray-400 uppercase">Amount</th>
                            <th class="px-6 py-3 text-xs text-gray-400 uppercase">Status</th>
                            <th class="px-6 py-3 text-xs text-gray-400 uppercase">Paid on</th>
                            <th class="px-6 py-3 text-xs text-gray-400 uppercase text-right">View</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="7" class="px-6 py-6 text-sm text-gray-500">Abhi koi voucher nahi. Admin jab monthly voucher generate kare ga tab yahan list me aa jaye ga.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td class="px-6 py-4 text-sm font-bold text-brand-dark"><?= date('M Y', strtotime($r['billing_month'])) ?></td>
                                    <td class="px-6 py-4 text-xs font-bold text-gray-700"><?= htmlspecialchars($r['voucher_no']) ?></td>
                                    <td class="px-6 py-4 text-sm font-semibold text-gray-700"><?= htmlspecialchars($r['property_title']) ?></td>
                                    <td class="px-6 py-4 text-sm font-bold text-brand-dark">Rs. <?= number_format((float)$r['amount'], 0) ?></td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex px-2 py-1 rounded-full text-xs font-bold <?= $r['status'] === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' ?>"><?= strtoupper($r['status']) ?></span>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-gray-500"><?= !empty($r['paid_at']) ? date('d M Y', strtotime($r['paid_at'])) : '—' ?></td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="voucher.php?id=<?= (int)$r['id'] ?>" class="inline-flex items-center justify-center bg-brand-dark text-white px-3 py-2 rounded-xl text-xs font-bold">Open</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>
