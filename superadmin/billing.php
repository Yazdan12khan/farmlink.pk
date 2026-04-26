<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['super_admin_id'])) {
    header('Location: login.php');
    exit;
}

$flash = '';
$selected_month = trim($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $selected_month)) {
    $selected_month = date('Y-m');
}
$billing_month_date = $selected_month . '-01';

function generateMonthlyVouchers(PDO $pdo, string $monthDate): int {
    $voucherSeedStmt = $pdo->prepare("
        SELECT p.id AS property_id, p.owner_id
        FROM properties p
        WHERE p.status = 1 AND p.is_active = 1 AND p.is_deleted = 0
        AND NOT EXISTS (
            SELECT 1 FROM property_vouchers pv
            WHERE pv.property_id = p.id AND pv.billing_month = ?
        )
    ");
    $voucherSeedStmt->execute([$monthDate]);
    $rows = $voucherSeedStmt->fetchAll();

    $count = 0;
    foreach ($rows as $row) {
        $voucherNo = 'FL-' . date('Ym', strtotime($monthDate)) . '-P' . (int)$row['property_id'];
        $insertVoucherStmt = $pdo->prepare("INSERT INTO property_vouchers (property_id, owner_id, billing_month, amount, voucher_no, status) VALUES (?, ?, ?, 1000.00, ?, 'unpaid')");
        $insertVoucherStmt->execute([(int)$row['property_id'], (int)$row['owner_id'], $monthDate, $voucherNo]);
        $count++;
    }
    return $count;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['mark_paid_voucher'])) {
            $voucher_id = (int)($_POST['voucher_id'] ?? 0);
            if ($voucher_id > 0) {
                $stmt = $pdo->prepare("UPDATE property_vouchers SET status = 'paid', paid_at = NOW() WHERE id = ?");
                $stmt->execute([$voucher_id]);
                $flash = 'Voucher marked as paid.';
            }
        }

        if (isset($_POST['mark_unpaid_voucher'])) {
            $voucher_id = (int)($_POST['voucher_id'] ?? 0);
            if ($voucher_id > 0) {
                $stmt = $pdo->prepare("UPDATE property_vouchers SET status = 'unpaid', paid_at = NULL WHERE id = ?");
                $stmt->execute([$voucher_id]);
                $flash = 'Voucher marked as unpaid.';
            }
        }

        if (isset($_POST['add_expense'])) {
            $expense_date = $_POST['expense_date'] ?? date('Y-m-d');
            $category = trim($_POST['category'] ?? '');
            $amount = (float)($_POST['amount'] ?? 0);
            $description = trim($_POST['description'] ?? '');

            if ($category !== '' && $amount > 0) {
                $stmt = $pdo->prepare("INSERT INTO business_expenses (expense_date, category, amount, description) VALUES (?, ?, ?, ?)");
                $stmt->execute([$expense_date, $category, $amount, $description]);
                $flash = 'Expense added successfully.';
            }
        }

        if (isset($_POST['generate_selected_month'])) {
            $generatedCount = generateMonthlyVouchers($pdo, $billing_month_date);
            $flash = $generatedCount > 0 ? "$generatedCount vouchers generated for $selected_month." : "No new vouchers needed for $selected_month.";
        }
    }

    // Auto-generate only for current month, from day 25 onward.
    if ((int)date('d') >= 25) {
        $currentMonthDate = date('Y-m-01');
        generateMonthlyVouchers($pdo, $currentMonthDate);
    }

    $monthly_vouchers_stmt = $pdo->prepare("
        SELECT pv.*, p.title AS property_title, o.name AS owner_name
        FROM property_vouchers pv
        JOIN properties p ON p.id = pv.property_id
        JOIN owner_user o ON o.id = pv.owner_id
        WHERE pv.billing_month = ?
        ORDER BY pv.status ASC, pv.generated_at DESC
    ");
    $monthly_vouchers_stmt->execute([$billing_month_date]);
    $monthly_vouchers = $monthly_vouchers_stmt->fetchAll();

    $monthly_income_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM property_vouchers WHERE status = 'paid' AND billing_month = ?");
    $monthly_income_stmt->execute([$billing_month_date]);
    $monthly_income = (float)$monthly_income_stmt->fetchColumn();

    $monthly_expense_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM business_expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = ?");
    $monthly_expense_stmt->execute([$selected_month]);
    $monthly_expense = (float)$monthly_expense_stmt->fetchColumn();
    $monthly_profit = $monthly_income - $monthly_expense;

    $total_income = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM property_vouchers WHERE status = 'paid'")->fetchColumn();
    $total_expense = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM business_expenses")->fetchColumn();
    $total_profit = $total_income - $total_expense;

    $monthly_expense_list_stmt = $pdo->prepare("SELECT * FROM business_expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = ? ORDER BY expense_date DESC, id DESC");
    $monthly_expense_list_stmt->execute([$selected_month]);
    $monthly_expenses = $monthly_expense_list_stmt->fetchAll();

    $unpaid_alert_stmt = $pdo->query("
        SELECT o.name AS owner_name, o.email, p.title, p.id AS property_id, COUNT(*) AS unpaid_months
        FROM property_vouchers pv
        JOIN properties p ON p.id = pv.property_id
        JOIN owner_user o ON o.id = pv.owner_id
        WHERE pv.status = 'unpaid'
        GROUP BY pv.property_id
        HAVING COUNT(*) >= 3
        ORDER BY unpaid_months DESC
    ");
    $unpaid_alerts = $unpaid_alert_stmt->fetchAll();

    $transaction_history_stmt = $pdo->query("
        SELECT pv.voucher_no, pv.billing_month, pv.amount, pv.status, pv.paid_at, p.title AS property_title, o.name AS owner_name
        FROM property_vouchers pv
        JOIN properties p ON p.id = pv.property_id
        JOIN owner_user o ON o.id = pv.owner_id
        ORDER BY pv.billing_month DESC, pv.generated_at DESC
        LIMIT 200
    ");
    $transaction_history = $transaction_history_stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing & Profit - FarmLink Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 pb-20">
    <header class="bg-white border-b border-gray-100 py-6 mb-10 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <a href="index.php" class="p-2 rounded-xl hover:bg-gray-100"><i data-lucide="arrow-left" class="w-5 h-5 text-gray-500"></i></a>
                <span class="text-xl font-bold text-brand-dark">Billing & Profit Center</span>
            </div>
            <a href="logout.php" class="bg-red-50 text-red-500 px-4 py-2 rounded-xl text-xs font-bold hover:bg-red-500 hover:text-white transition-all">Logout</a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <?php if ($flash !== ''): ?>
            <div class="mb-6 rounded-2xl border border-green-200 bg-green-50 px-5 py-3 text-sm font-bold text-green-700"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white rounded-3xl border border-gray-100 p-6"><p class="text-xs font-black text-gray-400 uppercase mb-2">Total Income</p><p class="text-3xl font-black text-green-700">Rs. <?= number_format($total_income, 0) ?></p></div>
            <div class="bg-white rounded-3xl border border-gray-100 p-6"><p class="text-xs font-black text-gray-400 uppercase mb-2">Total Expense</p><p class="text-3xl font-black text-red-600">Rs. <?= number_format($total_expense, 0) ?></p></div>
            <div class="bg-white rounded-3xl border border-gray-100 p-6"><p class="text-xs font-black text-gray-400 uppercase mb-2">Total Profit</p><p class="text-3xl font-black <?= $total_profit >= 0 ? 'text-brand-dark' : 'text-red-600' ?>">Rs. <?= number_format($total_profit, 0) ?></p></div>
        </div>

        <?php if (!empty($unpaid_alerts)): ?>
            <div class="bg-red-50 border border-red-200 rounded-3xl p-5 mb-10">
                <h3 class="text-lg font-black text-red-700 mb-3">Alert: 3+ Months Unpaid</h3>
                <div class="space-y-1">
                    <?php foreach ($unpaid_alerts as $alert): ?>
                        <p class="text-sm font-semibold text-red-700"><?= htmlspecialchars($alert['owner_name']) ?> - <?= htmlspecialchars($alert['title']) ?> (<?= (int)$alert['unpaid_months'] ?> unpaid months)</p>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-3xl border border-gray-100 p-5 mb-8 flex flex-col md:flex-row gap-3 md:items-center md:justify-between">
            <form method="GET" class="flex gap-2 items-center">
                <input type="month" name="month" value="<?= htmlspecialchars($selected_month) ?>" class="border border-gray-200 rounded-xl px-3 py-2 text-sm font-bold">
                <button type="submit" class="bg-brand-dark text-white px-4 py-2 rounded-xl text-xs font-bold">Load Month</button>
            </form>
            <div class="flex gap-2">
                <form method="POST">
                    <input type="hidden" name="generate_selected_month" value="1">
                    <button type="submit" class="bg-amber-500 text-white px-4 py-2 rounded-xl text-xs font-bold">Generate Vouchers</button>
                </form>
                <a href="download_vouchers.php?month=<?= urlencode($selected_month) ?>" class="bg-emerald-600 text-white px-4 py-2 rounded-xl text-xs font-bold">Download CSV</a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-10">
            <div class="lg:col-span-2 bg-white rounded-3xl border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h2 class="text-xl font-black text-brand-dark">Vouchers - <?= htmlspecialchars($selected_month) ?></h2>
                    <p class="text-sm font-bold text-gray-500 mt-1">Income Rs. <?= number_format($monthly_income, 0) ?> | Expense Rs. <?= number_format($monthly_expense, 0) ?> | Profit Rs. <?= number_format($monthly_profit, 0) ?></p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead><tr class="bg-gray-50"><th class="px-6 py-3 text-xs text-gray-400 uppercase">Voucher</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Property</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Owner</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Amount</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Status</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Invoice</th><th class="px-6 py-3 text-xs text-gray-400 uppercase text-right">Action</th></tr></thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if (empty($monthly_vouchers)): ?>
                                <tr><td colspan="7" class="px-6 py-5 text-sm text-gray-500">No vouchers found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($monthly_vouchers as $voucher): ?>
                                    <tr>
                                        <td class="px-6 py-4 text-xs font-bold text-brand-dark"><?= htmlspecialchars($voucher['voucher_no']) ?></td>
                                        <td class="px-6 py-4 text-sm font-semibold text-gray-700"><?= htmlspecialchars($voucher['property_title']) ?></td>
                                        <td class="px-6 py-4 text-sm font-semibold text-gray-700"><?= htmlspecialchars($voucher['owner_name']) ?></td>
                                        <td class="px-6 py-4 text-sm font-bold text-brand-dark">Rs. <?= number_format((float)$voucher['amount'], 0) ?></td>
                                        <td class="px-6 py-4"><span class="inline-flex px-2 py-1 rounded-full text-xs font-bold <?= $voucher['status'] === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' ?>"><?= strtoupper($voucher['status']) ?></span></td>
                                        <td class="px-6 py-4">
                                            <a href="voucher.php?id=<?= (int)$voucher['id'] ?>&month=<?= urlencode($selected_month) ?>" target="_blank" class="text-xs font-bold text-emerald-700 hover:underline">Open printable</a>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <?php if ($voucher['status'] === 'unpaid'): ?>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="voucher_id" value="<?= (int)$voucher['id'] ?>">
                                                    <input type="hidden" name="mark_paid_voucher" value="1">
                                                    <button type="submit" class="bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-xs font-bold">MarkPaid</button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="voucher_id" value="<?= (int)$voucher['id'] ?>">
                                                    <input type="hidden" name="mark_unpaid_voucher" value="1">
                                                    <button type="submit" class="bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-xs font-bold">Undo</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-gray-100 p-6">
                <h3 class="text-lg font-black text-brand-dark mb-4">Add Expense</h3>
                <form method="POST" class="space-y-3">
                    <input type="hidden" name="add_expense" value="1">
                    <input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm font-bold">
                    <input type="text" name="category" required placeholder="Category" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm font-bold">
                    <input type="number" step="0.01" name="amount" required placeholder="Amount" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm font-bold">
                    <textarea name="description" rows="3" placeholder="Description" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm"></textarea>
                    <button type="submit" class="w-full bg-brand-light text-dark py-2 rounded-xl text-sm font-bold">Save Expense</button>
                </form>
                <div class="mt-5 border-t border-gray-100 pt-4">
                    <h4 class="text-sm font-black text-brand-dark mb-2">This Month Expenses</h4>
                    <?php if (empty($monthly_expenses)): ?>
                        <p class="text-xs text-gray-500">No expenses added.</p>
                    <?php else: ?>
                        <div class="space-y-2 max-h-48 overflow-y-auto">
                            <?php foreach ($monthly_expenses as $exp): ?>
                                <div class="text-xs bg-gray-50 rounded-lg px-3 py-2">
                                    <p class="font-bold text-gray-700"><?= htmlspecialchars($exp['category']) ?> - Rs. <?= number_format((float)$exp['amount'], 0) ?></p>
                                    <p class="text-gray-400"><?= date('d M Y', strtotime($exp['expense_date'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 class="text-xl font-black text-brand-dark">Previous Months Transactions</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead><tr class="bg-gray-50"><th class="px-6 py-3 text-xs text-gray-400 uppercase">Month</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Voucher</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Property</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Owner</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Amount</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Status</th><th class="px-6 py-3 text-xs text-gray-400 uppercase">Paid At</th></tr></thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($transaction_history as $t): ?>
                            <tr>
                                <td class="px-6 py-4 text-sm font-bold text-brand-dark"><?= date('M Y', strtotime($t['billing_month'])) ?></td>
                                <td class="px-6 py-4 text-xs font-bold text-gray-600"><?= htmlspecialchars($t['voucher_no']) ?></td>
                                <td class="px-6 py-4 text-sm text-gray-700"><?= htmlspecialchars($t['property_title']) ?></td>
                                <td class="px-6 py-4 text-sm text-gray-700"><?= htmlspecialchars($t['owner_name']) ?></td>
                                <td class="px-6 py-4 text-sm font-bold text-brand-dark">Rs. <?= number_format((float)$t['amount'], 0) ?></td>
                                <td class="px-6 py-4"><span class="inline-flex px-2 py-1 rounded-full text-xs font-bold <?= $t['status'] === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' ?>"><?= strtoupper($t['status']) ?></span></td>
                                <td class="px-6 py-4 text-xs text-gray-500"><?= $t['paid_at'] ? date('d M Y', strtotime($t['paid_at'])) : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>
