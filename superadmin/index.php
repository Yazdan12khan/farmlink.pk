<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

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
    }

    // Auto-generate monthly vouchers on or after 25th
    if ((int)date('d') >= 25) {
        $currentMonthDate = date('Y-m-01');
        $voucherSeedStmt = $pdo->prepare("
            SELECT p.id AS property_id, p.owner_id
            FROM properties p
            WHERE p.status = 1 AND p.is_active = 1 AND p.is_deleted = 0
            AND NOT EXISTS (
                SELECT 1 FROM property_vouchers pv
                WHERE pv.property_id = p.id AND pv.billing_month = ?
            )
        ");
        $voucherSeedStmt->execute([$currentMonthDate]);
        $missingVouchers = $voucherSeedStmt->fetchAll();

        foreach ($missingVouchers as $row) {
            $voucherNo = 'FL-' . date('Ym', strtotime($currentMonthDate)) . '-P' . (int)$row['property_id'];
            $insertVoucherStmt = $pdo->prepare("INSERT INTO property_vouchers (property_id, owner_id, billing_month, amount, voucher_no, status) VALUES (?, ?, ?, 1000.00, ?, 'unpaid')");
            $insertVoucherStmt->execute([(int)$row['property_id'], (int)$row['owner_id'], $currentMonthDate, $voucherNo]);
        }
    }

    // Get all owners and their property counts
    $stmt = $pdo->query("SELECT o.*, COUNT(p.id) as property_count 
                         FROM owner_user o 
                         LEFT JOIN properties p ON o.id = p.owner_id 
                         GROUP BY o.id 
                         ORDER BY o.created_at DESC");
    $owners = $stmt->fetchAll();

    // Get stats
    $total_owners = count($owners);
    $total_properties = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
    $pending_approvals = $pdo->query("SELECT COUNT(*) FROM properties WHERE status = 0")->fetchColumn();
    $pending_properties_stmt = $pdo->query("SELECT p.id, p.title, p.location, p.created_at, o.name AS owner_name
                                            FROM properties p
                                            JOIN owner_user o ON o.id = p.owner_id
                                            WHERE p.status = 0
                                            ORDER BY p.created_at DESC
                                            LIMIT 8");
    $pending_properties = $pending_properties_stmt->fetchAll();

    // Financial summary
    $income_stmt = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM property_vouchers WHERE status = 'paid'");
    $total_income = (float)$income_stmt->fetchColumn();

    $expense_stmt = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM business_expenses");
    $total_expense = (float)$expense_stmt->fetchColumn();
    $profit = $total_income - $total_expense;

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

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - FarmLink</title>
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
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 pb-20">
    <!-- Header -->
    <header class="bg-white border-b border-gray-100 py-6 mb-10 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <a href="index.php" class="flex items-center space-x-2">
                <div class="w-10 h-10 bg-brand-dark rounded-xl flex items-center justify-center">
                    <i data-lucide="shield-check" class="text-white w-6 h-6"></i>
                </div>
                <span class="text-xl font-bold text-brand-dark tracking-tight">FarmLink Admin</span>
            </a>
            <div class="flex items-center space-x-6">
                <a href="whatsapp_leads.php" class="bg-emerald-100 text-emerald-900 border border-emerald-200 px-4 py-2 rounded-xl text-xs font-bold hover:bg-emerald-200 transition-all">WhatsApp leads</a>
                <a href="billing.php" class="bg-brand-dark text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-black transition-all">Billing Center</a>
                <div class="hidden sm:block text-right">
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Administrator</p>
                    <p class="text-sm font-bold text-brand-dark"><?= htmlspecialchars($_SESSION['super_admin_username']) ?></p>
                </div>
                <a href="logout.php" class="bg-red-50 text-red-500 px-4 py-2 rounded-xl text-xs font-bold hover:bg-red-500 hover:text-white transition-all">Logout</a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <?php if ($flash !== ''): ?>
            <div class="mb-6 rounded-2xl border border-green-200 bg-green-50 px-5 py-3 text-sm font-bold text-green-700"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
            <div class="bg-white p-8 rounded-[32px] border border-gray-100 shadow-xl shadow-gray-200/50">
                <div class="flex justify-between items-start mb-4">
                    <div class="w-12 h-12 bg-blue-50 rounded-2xl flex items-center justify-center">
                        <i data-lucide="users" class="text-blue-600 w-6 h-6"></i>
                    </div>
                    <span class="text-[10px] font-black text-blue-600 uppercase tracking-widest">Total Owners</span>
                </div>
                <p class="text-4xl font-black text-brand-dark"><?= $total_owners ?></p>
            </div>
            <div class="bg-white p-8 rounded-[32px] border border-gray-100 shadow-xl shadow-gray-200/50">
                <div class="flex justify-between items-start mb-4">
                    <div class="w-12 h-12 bg-green-50 rounded-2xl flex items-center justify-center">
                        <i data-lucide="home" class="text-green-600 w-6 h-6"></i>
                    </div>
                    <span class="text-[10px] font-black text-green-600 uppercase tracking-widest">Properties</span>
                </div>
                <p class="text-4xl font-black text-brand-dark"><?= $total_properties ?></p>
            </div>
            <div class="bg-white p-8 rounded-[32px] border border-gray-100 shadow-xl shadow-gray-200/50">
                <div class="flex justify-between items-start mb-4">
                    <div class="w-12 h-12 bg-amber-50 rounded-2xl flex items-center justify-center">
                        <i data-lucide="clock" class="text-amber-600 w-6 h-6"></i>
                    </div>
                    <span class="text-[10px] font-black text-amber-600 uppercase tracking-widest">Pending</span>
                </div>
                <p class="text-4xl font-black text-brand-dark"><?= $pending_approvals ?></p>
            </div>
        </div>

        <!-- Financial Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
            <div class="bg-white p-8 rounded-[32px] border border-gray-100 shadow-xl shadow-gray-200/50">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Total Income</p>
                <p class="text-3xl font-black text-green-700">Rs. <?= number_format($total_income, 0) ?></p>
            </div>
            <div class="bg-white p-8 rounded-[32px] border border-gray-100 shadow-xl shadow-gray-200/50">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Total Expense</p>
                <p class="text-3xl font-black text-red-600">Rs. <?= number_format($total_expense, 0) ?></p>
            </div>
            <div class="bg-white p-8 rounded-[32px] border border-gray-100 shadow-xl shadow-gray-200/50">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Profit</p>
                <p class="text-3xl font-black <?= $profit >= 0 ? 'text-brand-dark' : 'text-red-600' ?>">Rs. <?= number_format($profit, 0) ?></p>
            </div>
        </div>

        <!-- Unpaid Alerts -->
        <?php if (!empty($unpaid_alerts)): ?>
            <div class="bg-red-50 border border-red-200 rounded-3xl p-6 mb-12">
                <h3 class="text-lg font-black text-red-700 mb-4">Payment Alerts (3+ Unpaid Months)</h3>
                <div class="space-y-2">
                    <?php foreach ($unpaid_alerts as $alert): ?>
                        <p class="text-sm font-semibold text-red-700">
                            <?= htmlspecialchars($alert['owner_name']) ?> - <?= htmlspecialchars($alert['title']) ?> has <?= (int)$alert['unpaid_months'] ?> unpaid vouchers.
                        </p>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Billing + Expenses -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
            <div class="lg:col-span-2 bg-white rounded-[40px] border border-gray-100 shadow-xl shadow-gray-200/50 overflow-hidden">
                <div class="px-8 py-6 border-b border-gray-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <h2 class="text-2xl font-black text-brand-dark">Monthly Vouchers</h2>
                    <div class="flex gap-3 items-center">
                        <form method="GET" class="flex gap-2 items-center">
                            <input type="month" name="month" value="<?= htmlspecialchars($selected_month) ?>" class="border border-gray-200 rounded-xl px-3 py-2 text-sm font-bold">
                            <button type="submit" class="bg-brand-dark text-white px-4 py-2 rounded-xl text-xs font-bold">Load</button>
                        </form>
                        <a href="download_vouchers.php?month=<?= urlencode($selected_month) ?>" class="bg-emerald-600 text-white px-4 py-2 rounded-xl text-xs font-bold">Download CSV</a>
                    </div>
                </div>
                <div class="px-8 py-4 bg-gray-50 text-sm font-bold text-gray-600">
                    Income: Rs. <?= number_format($monthly_income, 0) ?> | Expense: Rs. <?= number_format($monthly_expense, 0) ?> | Profit: Rs. <?= number_format($monthly_profit, 0) ?>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-gray-50/50">
                                <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Voucher</th>
                                <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Property</th>
                                <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Owner</th>
                                <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Amount</th>
                                <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Status</th>
                                <th class="px-8 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if (empty($monthly_vouchers)): ?>
                                <tr><td colspan="6" class="px-8 py-6 text-sm text-gray-500">No vouchers found for this month.</td></tr>
                            <?php else: ?>
                                <?php foreach ($monthly_vouchers as $voucher): ?>
                                    <tr>
                                        <td class="px-8 py-5 text-xs font-bold text-brand-dark"><?= htmlspecialchars($voucher['voucher_no']) ?></td>
                                        <td class="px-8 py-5 text-sm font-semibold text-gray-700"><?= htmlspecialchars($voucher['property_title']) ?></td>
                                        <td class="px-8 py-5 text-sm font-semibold text-gray-700"><?= htmlspecialchars($voucher['owner_name']) ?></td>
                                        <td class="px-8 py-5 text-sm font-bold text-brand-dark">Rs. <?= number_format((float)$voucher['amount'], 0) ?></td>
                                        <td class="px-8 py-5">
                                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold <?= $voucher['status'] === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' ?>">
                                                <?= strtoupper($voucher['status']) ?>
                                            </span>
                                        </td>
                                        <td class="px-8 py-5 text-right">
                                            <?php if ($voucher['status'] === 'unpaid'): ?>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="mark_paid_voucher" value="1">
                                                    <input type="hidden" name="voucher_id" value="<?= (int)$voucher['id'] ?>">
                                                    <button type="submit" class="bg-brand-dark text-white px-3 py-2 rounded-lg text-xs font-bold">Mark Paid</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-400 font-bold">Paid <?= $voucher['paid_at'] ? date('d M', strtotime($voucher['paid_at'])) : '' ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-[40px] border border-gray-100 shadow-xl shadow-gray-200/50 p-8">
                <h3 class="text-xl font-black text-brand-dark mb-5">Add Expense</h3>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="add_expense" value="1">
                    <div>
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Date</label>
                        <input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2 text-sm font-bold">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Category</label>
                        <input type="text" name="category" required placeholder="e.g. Marketing" class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2 text-sm font-bold">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Amount</label>
                        <input type="number" step="0.01" name="amount" required placeholder="0" class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2 text-sm font-bold">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Description</label>
                        <textarea name="description" rows="3" class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2 text-sm font-medium"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-brand-dark text-white py-3 rounded-xl text-sm font-bold">Save Expense</button>
                </form>
                <p class="text-xs text-gray-400 font-bold mt-4">Monthly voucher auto generation runs from 25th onward (Rs. 1000 per active approved farmhouse).</p>
            </div>
        </div>

        <!-- Pending Property Queue -->
        <div class="bg-white rounded-[40px] border border-gray-100 shadow-xl shadow-gray-200/50 overflow-hidden mb-12">
            <div class="px-10 py-8 border-b border-gray-50 flex justify-between items-center">
                <h2 class="text-2xl font-black text-brand-dark tracking-tight">Pending Farmhouses</h2>
                <span class="inline-flex items-center px-3 py-1 bg-amber-50 text-amber-700 rounded-full text-xs font-bold">
                    <?= (int)$pending_approvals ?> Waiting
                </span>
            </div>
            <?php if (empty($pending_properties)): ?>
                <div class="px-10 py-10 text-sm font-medium text-gray-500">No pending farmhouse requests right now.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-gray-50/50">
                                <th class="px-10 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Farmhouse</th>
                                <th class="px-10 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Owner</th>
                                <th class="px-10 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Uploaded</th>
                                <th class="px-10 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach ($pending_properties as $pending_property): ?>
                                <tr class="hover:bg-gray-50/30 transition-colors">
                                    <td class="px-10 py-5">
                                        <p class="font-bold text-brand-dark"><?= htmlspecialchars($pending_property['title']) ?></p>
                                        <p class="text-xs text-gray-400"><?= htmlspecialchars($pending_property['location']) ?></p>
                                    </td>
                                    <td class="px-10 py-5 text-sm font-medium text-gray-600"><?= htmlspecialchars($pending_property['owner_name']) ?></td>
                                    <td class="px-10 py-5 text-sm font-medium text-gray-500"><?= date('M d, Y h:i A', strtotime($pending_property['created_at'])) ?></td>
                                    <td class="px-10 py-5 text-right">
                                        <a href="property_details.php?id=<?= (int)$pending_property['id'] ?>" class="inline-flex items-center text-brand-gold font-bold hover:underline">
                                            Review <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Owners List -->
        <div class="bg-white rounded-[40px] border border-gray-100 shadow-xl shadow-gray-200/50 overflow-hidden">
            <div class="px-10 py-8 border-b border-gray-50 flex justify-between items-center">
                <h2 class="text-2xl font-black text-brand-dark tracking-tight">Property Owners</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50/50">
                            <th class="px-10 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest">Owner Name</th>
                            <th class="px-10 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest">Contact Info</th>
                            <th class="px-10 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center">Properties</th>
                            <th class="px-10 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest">Joined On</th>
                            <th class="px-10 py-5 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($owners as $owner): ?>
                            <tr class="hover:bg-gray-50/30 transition-colors">
                                <td class="px-10 py-6">
                                    <div class="flex items-center space-x-4">
                                        <div class="w-10 h-10 bg-brand-light rounded-xl flex items-center justify-center font-bold text-brand-dark">
                                            <?= strtoupper(substr($owner['name'], 0, 1)) ?>
                                        </div>
                                        <span class="font-bold text-brand-dark"><?= htmlspecialchars($owner['name']) ?></span>
                                    </div>
                                </td>
                                <td class="px-10 py-6">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-medium text-gray-600"><?= htmlspecialchars($owner['email']) ?></span>
                                        <span class="text-xs text-gray-400"><?= htmlspecialchars($owner['phone_number'] ?: 'No phone') ?></span>
                                    </div>
                                </td>
                                <td class="px-10 py-6 text-center">
                                    <span class="inline-flex items-center px-3 py-1 bg-brand-light text-brand-dark rounded-full text-xs font-bold">
                                        <?= $owner['property_count'] ?> Listings
                                    </span>
                                </td>
                                <td class="px-10 py-6">
                                    <span class="text-sm font-medium text-gray-500"><?= date('M d, Y', strtotime($owner['created_at'])) ?></span>
                                </td>
                                <td class="px-10 py-6 text-right">
                                    <a href="owner_details.php?id=<?= $owner['id'] ?>" class="inline-flex items-center text-brand-gold font-bold hover:underline">
                                        View Details <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
                                    </a>
                                </td>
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