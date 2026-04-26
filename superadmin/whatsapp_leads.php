<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['super_admin_id'])) {
    header('Location: login.php');
    exit;
}

function fl_mask_visitor(string $key): string
{
    if (strlen($key) < 12) {
        return $key;
    }
    return substr($key, 0, 8) . '…' . substr($key, -4);
}

try {
    $totalClicks = (int)$pdo->query("SELECT COUNT(*) FROM property_whatsapp_clicks")->fetchColumn();
    $uniqueVisitors = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_key) FROM property_whatsapp_clicks")->fetchColumn();
    $thisMonthClicks = (int)$pdo->query("
        SELECT COUNT(*) FROM property_whatsapp_clicks
        WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01 00:00:00')
    ")->fetchColumn();

    $byVisitor = $pdo->query("
        SELECT visitor_key,
            COUNT(*) AS total_clicks,
            COUNT(DISTINCT property_id) AS unique_listings,
            MIN(created_at) AS first_at,
            MAX(created_at) AS last_at,
            MAX(ip_address) AS last_ip
        FROM property_whatsapp_clicks
        GROUP BY visitor_key
        ORDER BY total_clicks DESC, last_at DESC
        LIMIT 100
    ")->fetchAll();

    $byProperty = $pdo->query("
        SELECT c.property_id, p.title, o.name AS owner_name, COUNT(c.id) AS click_count
        FROM property_whatsapp_clicks c
        JOIN properties p ON p.id = c.property_id
        JOIN owner_user o ON o.id = c.owner_id
        GROUP BY c.property_id, p.title, o.name
        ORDER BY click_count DESC, p.title ASC
        LIMIT 100
    ")->fetchAll();

    $recent = $pdo->query("
        SELECT c.id, c.created_at, c.source, c.visitor_key, c.ip_address, c.property_id,
            p.title AS property_title, o.name AS owner_name
        FROM property_whatsapp_clicks c
        JOIN properties p ON p.id = c.property_id
        JOIN owner_user o ON o.id = c.owner_id
        ORDER BY c.id DESC
        LIMIT 200
    ")->fetchAll();
} catch (PDOException $e) {
    die('Error: ' . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp leads - FarmLink Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { colors: { brand: { dark: '#064e3b' } } } } };</script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 pb-20">
    <header class="bg-white border-b border-gray-100 py-6 mb-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <a href="index.php" class="p-2 rounded-xl hover:bg-gray-100 text-gray-500 font-bold">←</a>
                <span class="text-xl font-bold text-brand-dark">WhatsApp → owner tracking</span>
            </div>
            <a href="logout.php" class="text-xs font-bold text-red-500">Logout</a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="bg-white border border-emerald-200 rounded-3xl p-6 text-sm text-gray-700 leading-relaxed">
            <p class="font-black text-brand-dark mb-2">Yeh system kaise kaam karta hai</p>
            <ul class="list-disc pl-5 space-y-1">
                <li>Jab bhi koi <strong>properties detail</strong> page se <strong>WhatsApp booking</strong> button dabata hai, hum ek <strong>log</strong> banaate hain (property, owner, time).</li>
                <li>Har browser ko ek chhupi hui <strong>fl_vuid</strong> milti hai — is se pata chal jata hai ke <strong>same visitor ne kitni daba WhatsApp khola</strong> (alag alag gharo ke liye bhi alag se count hoga).</li>
                <li><strong>Login zaroori nahi</strong>; cookie clear karein to naya “visitor” count hona shuru. Mobile / naya device = alag visitor — yeh expected hai.</li>
            </ul>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="text-[10px] font-black text-gray-400 uppercase">Total WhatsApp opens</p>
                <p class="text-3xl font-black text-brand-dark mt-1"><?= (int)$totalClicks ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="text-[10px] font-black text-gray-400 uppercase">Unique visitors (browsers)</p>
                <p class="text-3xl font-black text-emerald-700 mt-1"><?= (int)$uniqueVisitors ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="text-[10px] font-black text-gray-400 uppercase">This month</p>
                <p class="text-3xl font-black text-amber-600 mt-1"><?= (int)$thisMonthClicks ?></p>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 class="text-lg font-black text-brand-dark">Per visitor (same user = kitni baar message)</h2>
                <p class="text-xs text-gray-500 mt-1">Jis ne sab se zyada dafa WhatsApp khola, top pe.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="bg-gray-50 text-gray-500 text-xs uppercase">
                        <th class="px-4 py-3">Visitor ID (masked)</th>
                        <th class="px-4 py-3">Clicks</th>
                        <th class="px-4 py-3">Listings</th>
                        <th class="px-4 py-3">First</th>
                        <th class="px-4 py-3">Last</th>
                        <th class="px-4 py-3">IP (last)</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($byVisitor)): ?>
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Abhi koi data nahi.</td></tr>
                        <?php else: ?>
                            <?php foreach ($byVisitor as $r): ?>
                                <tr>
                                    <td class="px-4 py-2 font-mono text-xs text-gray-800"><?= htmlspecialchars(fl_mask_visitor((string)$r['visitor_key'])) ?></td>
                                    <td class="px-4 py-2 font-bold text-brand-dark"><?= (int)$r['total_clicks'] ?></td>
                                    <td class="px-4 py-2"><?= (int)$r['unique_listings'] ?></td>
                                    <td class="px-4 py-2 text-xs text-gray-600"><?= date('d M Y H:i', strtotime($r['first_at'])) ?></td>
                                    <td class="px-4 py-2 text-xs text-gray-600"><?= date('d M Y H:i', strtotime($r['last_at'])) ?></td>
                                    <td class="px-4 py-2 text-xs text-gray-500 font-mono"><?= htmlspecialchars($r['last_ip'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 class="text-lg font-black text-brand-dark">Per property (listing)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="bg-gray-50 text-gray-500 text-xs uppercase">
                        <th class="px-4 py-3">Property</th>
                        <th class="px-4 py-3">Owner</th>
                        <th class="px-4 py-3">Clicks</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($byProperty)): ?>
                            <tr><td colspan="3" class="px-4 py-8 text-center text-gray-500">—</td></tr>
                        <?php else: ?>
                            <?php foreach ($byProperty as $p): ?>
                                <tr>
                                    <td class="px-4 py-2">
                                        <a class="font-bold text-emerald-700 hover:underline" href="../properties_details.php?id=<?= (int)$p['property_id'] ?>"><?= htmlspecialchars($p['title']) ?></a>
                                    </td>
                                    <td class="px-4 py-2 text-gray-700"><?= htmlspecialchars($p['owner_name']) ?></td>
                                    <td class="px-4 py-2 font-black text-brand-dark"><?= (int)$p['click_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 class="text-lg font-black text-brand-dark">Recent (last 200)</h2>
            </div>
            <div class="overflow-x-auto max-h-96">
                <table class="w-full text-left text-xs">
                    <thead class="sticky top-0 bg-gray-50 text-gray-500">
                        <tr>
                            <th class="px-3 py-2">Time</th>
                            <th class="px-3 py-2">Property</th>
                            <th class="px-3 py-2">Owner</th>
                            <th class="px-3 py-2">Visitor</th>
                            <th class="px-3 py-2">IP</th>
                            <th class="px-3 py-2">Source</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($recent as $r): ?>
                            <tr>
                                <td class="px-3 py-1.5 text-gray-600"><?= date('d M H:i', strtotime($r['created_at'])) ?></td>
                                <td class="px-3 py-1.5 font-semibold text-gray-800"><?= htmlspecialchars($r['property_title']) ?></td>
                                <td class="px-3 py-1.5"><?= htmlspecialchars($r['owner_name']) ?></td>
                                <td class="px-3 py-1.5 font-mono"><?= htmlspecialchars(fl_mask_visitor((string)$r['visitor_key'])) ?></td>
                                <td class="px-3 py-1.5 font-mono text-gray-500"><?= htmlspecialchars($r['ip_address'] ?? '—') ?></td>
                                <td class="px-3 py-1.5"><?= htmlspecialchars($r['source'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
