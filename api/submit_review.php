<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $propertyId = (int)($_POST['property_id'] ?? 0);
    $reviewerName = trim($_POST['reviewer_name'] ?? '');
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';

    if ($propertyId <= 0) {
        throw new RuntimeException('Invalid property for review.');
    }
    if ($rating < 1 || $rating > 5) {
        throw new RuntimeException('Please select rating between 1 and 5.');
    }
    if ($comment === '') {
        throw new RuntimeException('Please write your review comment.');
    }

    $propertyCheck = $pdo->prepare("SELECT id FROM properties WHERE id = ? AND status = 1 AND is_active = 1 AND is_deleted = 0");
    $propertyCheck->execute([$propertyId]);
    if (!$propertyCheck->fetch()) {
        throw new RuntimeException('Property not available for reviews.');
    }

    $insertReview = $pdo->prepare("INSERT INTO property_reviews (property_id, user_id, reviewer_name, ip_address, rating, comment, is_approved) VALUES (?, NULL, ?, ?, ?, ?, 1)");
    $insertReview->execute([$propertyId, $reviewerName !== '' ? $reviewerName : null, $ipAddress, $rating, $comment]);

    $updateRating = $pdo->prepare("
        UPDATE properties p
        SET p.rating = (
            SELECT COALESCE(ROUND(AVG(pr.rating), 1), 0)
            FROM property_reviews pr
            WHERE pr.property_id = p.id AND pr.is_approved = 1
        )
        WHERE p.id = ?
    ");
    $updateRating->execute([$propertyId]);

    $avgStmt = $pdo->prepare("SELECT COALESCE(ROUND(AVG(rating), 1), 0) AS avg_rating, COUNT(*) AS total_reviews FROM property_reviews WHERE property_id = ? AND is_approved = 1");
    $avgStmt->execute([$propertyId]);
    $stats = $avgStmt->fetch();

    echo json_encode([
        'success' => true,
        'message' => 'Thanks! Your review has been submitted successfully.',
        'review' => [
            'reviewer_name' => $reviewerName !== '' ? $reviewerName : 'Guest User',
            'rating' => $rating,
            'comment' => $comment,
            'created_at' => date('Y-m-d H:i:s')
        ],
        'stats' => [
            'avg_rating' => (float)($stats['avg_rating'] ?? 0),
            'total_reviews' => (int)($stats['total_reviews'] ?? 0)
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
