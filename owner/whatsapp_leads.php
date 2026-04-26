<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['owner_id'])) {
    header('Location: login.php');
    exit;
}

$ownerId = (int)$_SESSION['owner_id'];

try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, COUNT(c.id) AS wa_clicks
        FROM properties p
        LEFT JOIN property_whatsapp_clicks c ON c.property_id = p.id
        WHERE p.owner_id = ? AND p.is_deleted = 0
        GROUP BY p.id, p.title
        ORDER BY wa_clicks DESC, p.title ASC
    ");
    $stmt->execute([$ownerId]);
    $rows = $stmt->fetchAll();

    $totStmt = $pdo->prepare("SELECT COUNT(*) FROM property_whatsapp_clicks c JOIN properties p ON p.id = c.property_id WHERE p.owner_id = ?");
    $totStmt->execute([$ownerId]);
    $totalW = (int)$totStmt->fetchColumn();
} catch (PDOException $e) {
    die('Error: ' . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp leads - FarmLink Owner</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { colors: { brand: { dark: '#064e3b' } } } } };</script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 pb-20">
    <header class="bg-white border-b border-gray-100 py-6 mb-8">
        <div class="max-w-4xl mx-auto px-4 flex justify-between items-center">
            <a href="index.php" class="text-sm font-bold text-brand-dark">← Back</a>
            <span class="text-lg font-black text-brand-dark">Website se WhatsApp</span>
        </div>
    </header>
    <main class="max-w-4xl mx-auto px-4">
        <p class="text-sm text-gray-600 mb-4">Jab bhi koi aapke farmhouse ki detail page se <strong>WhatsApp booking</strong> kholta hai, yahan count barta hai. Same visitor multiple baar aaye to number zyada hoga — matlab aapke listing se lead aa rahi hai.</p>
        <div class="bg-white border border-gray-100 rounded-2xl p-5 mb-6">
            <p class="text-xs font-black text-gray-400 uppercase">Total (aapke saari properties)</p>
            <p class="text-3xl font-black text-emerald-700"><?= (int)$totalW ?></p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3">Property</th>
                        <th class="px-4 py-3 text-right">WhatsApp opens</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="px-4 py-3 font-bold text-gray-800"><?= htmlspecialchars($r['title']) ?></td>
                            <td class="px-4 py-3 text-right font-black text-brand-dark"><?= (int)$r['wa_clicks'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>
