<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/site.php';

function fl_resolved_image_url(string $path): string
{
    $path = trim($path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    if ($path[0] === '/') {
        return fl_request_scheme() . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $path;
    }
    return fl_site_url(ltrim($path, '/'));
}

$property_id = (int)($_GET['id'] ?? 0);
$property = null;
$images = [];
$availability_dates = [];
$reviews = [];
$reviews_avg = 0;
$reviews_count = 0;
$review_error = '';
$review_success = '';

if ($property_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? AND status = 1 AND is_active = 1 AND is_deleted = 0");
    $stmt->execute([$property_id]);
    $property = $stmt->fetch();

    if ($property) {
        $imgStmt = $pdo->prepare("SELECT id, image_path FROM property_images WHERE property_id = ? ORDER BY is_main DESC, id ASC");
        $imgStmt->execute([$property_id]);
        $imageRows = $imgStmt->fetchAll(PDO::FETCH_ASSOC);
        $images = array_column($imageRows, 'image_path');

        $availStmt = $pdo->prepare("SELECT date FROM property_availability WHERE property_id = ? AND status = 'available' AND date >= CURDATE() ORDER BY date ASC");
        $availStmt->execute([$property_id]);
        $availability_dates = $availStmt->fetchAll(PDO::FETCH_COLUMN);

        $reviewsStmt = $pdo->prepare("SELECT reviewer_name, rating, comment, created_at FROM property_reviews WHERE property_id = ? AND is_approved = 1 ORDER BY created_at DESC");
        $reviewsStmt->execute([$property_id]);
        $reviews = $reviewsStmt->fetchAll();

        $reviews_count = count($reviews);
        if ($reviews_count > 0) {
            $totalRating = 0;
            foreach ($reviews as $review) {
                $totalRating += (int)$review['rating'];
            }
            $reviews_avg = round($totalRating / $reviews_count, 1);
        }
    }
}

?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<main class="pt-28 pb-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <?php if (!$property): ?>
            <div class="bg-white border border-gray-100 rounded-3xl p-10 text-center">
                <h1 class="text-2xl font-black text-brand-dark mb-2">Property not available</h1>
                <p class="text-gray-500 mb-6">Yeh listing abhi active ya approved nahi hai.</p>
                <a href="property.php" class="inline-flex items-center bg-brand-dark text-white px-6 py-3 rounded-xl font-bold">Back to Listings</a>
            </div>
        <?php else: ?>
            <?php
                $mainImage = !empty($property['main_image']) ? $property['main_image'] : 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&q=80&w=1200';
                if (empty($images)) {
                    $images[] = $mainImage;
                }
                $galleryPaths = array_values(array_unique(array_merge(
                    [(string)$mainImage],
                    array_map('strval', $images)
                )));
                $galleryItems = [];
                foreach ($galleryPaths as $i => $path) {
                    $n = $i + 1;
                    $galleryItems[] = [
                        'url' => fl_resolved_image_url($path),
                        'file' => 'farmlink-property-' . (int)$property['id'] . '-photo-' . str_pad((string)$n, 2, '0', STR_PAD_LEFT) . '.jpg',
                    ];
                }
                if (count($galleryItems) === 0) {
                    $u = 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&q=80&w=1200';
                    $galleryItems[] = [
                        'url' => $u,
                        'file' => 'farmlink-property-' . (int)$property['id'] . '-photo-01.jpg',
                    ];
                }
                $features = json_decode($property['features'] ?? '[]', true) ?: [];
                $indoorGames = json_decode($property['indoor_games'] ?? '[]', true) ?: [];
                $waNumber = preg_replace('/\D+/', '', (string)$property['whatsapp_number']);
                $waMessage = rawurlencode("I am interested in {$property['title']} farmhouse, I want to book. Tell me available dates.");
            ?>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
                <div class="lg:col-span-2 space-y-8">
                    <div class="space-y-4">
                        <div class="relative group rounded-[32px] overflow-hidden shadow-xl">
                            <button type="button" class="gallery-open relative block w-full text-left" data-gallery-index="0" aria-label="View large photo">
                                <img src="<?= htmlspecialchars($mainImage) ?>" class="w-full h-[min(60vh,420px)] sm:h-[420px] object-cover" alt="<?= htmlspecialchars($property['title']) ?>">
                                <span class="absolute top-4 right-4 inline-flex items-center bg-white/90 backdrop-blur text-brand-dark px-3 py-2 rounded-xl text-xs font-extrabold border border-white/50 shadow pointer-events-none">
                                    <i data-lucide="maximize-2" class="w-4 h-4 mr-1.5"></i> View
                                </span>
                            </button>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-lg font-black text-brand-dark">Photo gallery</h2>
                            <p class="text-xs text-gray-500 font-semibold"><?= count($galleryItems) ?> photo<?= count($galleryItems) === 1 ? '' : 's' ?> &mdash; click to open, download one by one (no zip)</p>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                            <?php foreach ($galleryItems as $gIdx => $g): ?>
                                <div class="relative group rounded-2xl overflow-hidden border border-gray-100 bg-gray-50">
                                    <button type="button" class="gallery-open block w-full" data-gallery-index="<?= (int)$gIdx ?>" aria-label="Open image <?= (int)($gIdx + 1) ?>">
                                        <img src="<?= htmlspecialchars($g['url']) ?>" class="w-full h-28 object-cover" alt="Photo <?= (int)($gIdx + 1) ?>" loading="lazy" decoding="async">
                                    </button>
                                    <a href="<?= htmlspecialchars($g['url']) ?>" download="<?= htmlspecialchars($g['file']) ?>" data-download-url="<?= htmlspecialchars($g['url'], ENT_QUOTES) ?>" data-download-name="<?= htmlspecialchars($g['file'], ENT_QUOTES) ?>" class="property-photo-download mt-0 flex items-center justify-center gap-1.5 w-full py-2 text-[10px] font-extrabold uppercase tracking-wider text-brand-dark bg-white border-t border-gray-100 hover:bg-brand-light transition">
                                        <i data-lucide="download" class="w-3.5 h-3.5"></i> Download
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-100 rounded-3xl p-8">
                        <div class="flex flex-wrap items-center gap-3 mb-3">
                            <span class="text-xs font-black text-brand-gold uppercase tracking-[0.2em]"><?= htmlspecialchars($property['city'] ?: 'Karachi') ?> • <?= htmlspecialchars($property['area_name'] ?: $property['location']) ?></span>
                            <?php if ((int)$property['is_verified'] === 1): ?>
                                <span class="bg-brand-light text-brand-dark px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider">Verified</span>
                            <?php endif; ?>
                        </div>
                        <h1 class="text-3xl md:text-4xl font-black text-brand-dark mb-4"><?= htmlspecialchars($property['title']) ?></h1>
                        <p class="text-gray-600 leading-relaxed"><?= nl2br(htmlspecialchars($property['description'] ?: 'No description added yet.')) ?></p>
                    </div>

                    <div class="bg-white border border-gray-100 rounded-3xl p-8">
                        <h2 class="text-2xl font-black text-brand-dark mb-6">Property Details</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100"><p class="text-gray-400 font-bold uppercase text-[10px] mb-1 flex items-center"><i data-lucide="users" class="w-3.5 h-3.5 mr-1.5"></i>Capacity</p><p class="font-bold text-brand-dark"><?= (int)$property['capacity'] ?> Guests</p></div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100"><p class="text-gray-400 font-bold uppercase text-[10px] mb-1 flex items-center"><i data-lucide="bed-double" class="w-3.5 h-3.5 mr-1.5"></i>Rooms</p><p class="font-bold text-brand-dark"><?= (int)$property['rooms'] ?></p></div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100"><p class="text-gray-400 font-bold uppercase text-[10px] mb-1 flex items-center"><i data-lucide="bath" class="w-3.5 h-3.5 mr-1.5"></i>Washrooms</p><p class="font-bold text-brand-dark"><?= (int)$property['washrooms'] ?></p></div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100"><p class="text-gray-400 font-bold uppercase text-[10px] mb-1 flex items-center"><i data-lucide="car" class="w-3.5 h-3.5 mr-1.5"></i>Parking</p><p class="font-bold text-brand-dark"><?= (int)$property['parking_capacity'] ?> Cars</p></div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100"><p class="text-gray-400 font-bold uppercase text-[10px] mb-1 flex items-center"><i data-lucide="ruler" class="w-3.5 h-3.5 mr-1.5"></i>Total Area</p><p class="font-bold text-brand-dark"><?= htmlspecialchars($property['total_area'] ?: 'N/A') ?></p></div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100"><p class="text-gray-400 font-bold uppercase text-[10px] mb-1 flex items-center"><i data-lucide="trees" class="w-3.5 h-3.5 mr-1.5"></i>Lawn Size</p><p class="font-bold text-brand-dark"><?= htmlspecialchars($property['lawn_size'] ?: 'N/A') ?></p></div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100"><p class="text-gray-400 font-bold uppercase text-[10px] mb-1 flex items-center"><i data-lucide="waves" class="w-3.5 h-3.5 mr-1.5"></i>Pool</p><p class="font-bold text-brand-dark"><?= (int)$property['has_pool'] === 1 ? 'Yes' : 'No' ?></p></div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100"><p class="text-gray-400 font-bold uppercase text-[10px] mb-1 flex items-center"><i data-lucide="maximize" class="w-3.5 h-3.5 mr-1.5"></i>Pool Size</p><p class="font-bold text-brand-dark"><?= htmlspecialchars($property['pool_size'] ?: 'N/A') ?></p></div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-100"><p class="text-gray-400 font-bold uppercase text-[10px] mb-1 flex items-center"><i data-lucide="map-pin" class="w-3.5 h-3.5 mr-1.5"></i>Location</p><p class="font-bold text-brand-dark"><?= htmlspecialchars($property['location'] ?: 'N/A') ?></p></div>
                        </div>
                        <?php if (!empty($features)): ?>
                            <div class="mt-6">
                                <p class="text-gray-400 font-bold uppercase text-[10px] mb-2 flex items-center"><i data-lucide="sparkles" class="w-3.5 h-3.5 mr-1.5"></i>Features</p>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($features as $feature): ?>
                                        <span class="px-3 py-1 bg-gray-50 rounded-full text-xs font-bold text-brand-dark border border-gray-100"><?= htmlspecialchars($feature) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($indoorGames)): ?>
                            <div class="mt-5">
                                <p class="text-gray-400 font-bold uppercase text-[10px] mb-2 flex items-center"><i data-lucide="gamepad-2" class="w-3.5 h-3.5 mr-1.5"></i>Indoor Games</p>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($indoorGames as $game): ?>
                                        <span class="px-3 py-1 bg-brand-light rounded-full text-xs font-bold text-brand-dark border border-brand-accent/10"><?= htmlspecialchars($game) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="bg-white border border-gray-100 rounded-3xl p-8">
                        <h2 class="text-2xl font-black text-brand-dark mb-5 flex items-center"><i data-lucide="calendar-days" class="w-6 h-6 mr-2 text-brand-gold"></i>Available Dates</h2>
                        <?php if (empty($availability_dates)): ?>
                            <p class="text-gray-500 font-medium">No dates marked yet. Please contact owner on WhatsApp.</p>
                        <?php else: ?>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($availability_dates as $availableDate): ?>
                                    <span class="px-3 py-2 bg-green-50 border border-green-100 rounded-xl text-xs font-bold text-green-700">
                                        <?= date('d M Y', strtotime($availableDate)) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="bg-white border border-gray-100 rounded-3xl p-8">
                        <h2 class="text-2xl font-black text-brand-dark mb-5 flex items-center"><i data-lucide="map-pin" class="w-6 h-6 mr-2 text-brand-gold"></i>Location</h2>
                        <p class="text-sm font-semibold text-gray-600 mb-4">
                            <?= htmlspecialchars(($property['area_name'] ?: 'Area') . ', ' . ($property['city'] ?: 'Karachi')) ?>
                        </p>
                        <?php if (!empty($property['map_link'])): ?>
                            <a href="<?= htmlspecialchars($property['map_link']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center bg-brand-dark text-white px-5 py-3 rounded-xl font-bold text-sm hover:bg-black transition-all">
                                <i data-lucide="external-link" class="w-4 h-4 mr-2"></i> Open in Google Maps
                            </a>
                        <?php else: ?>
                            <p class="text-gray-500 font-medium">Google Map link not added by owner yet.</p>
                        <?php endif; ?>
                    </div>

                    <div class="bg-white border border-gray-100 rounded-3xl p-8">
                        <div class="flex items-center justify-between mb-5">
                            <h2 class="text-2xl font-black text-brand-dark flex items-center"><i data-lucide="star" class="w-6 h-6 mr-2 text-brand-gold"></i>Reviews</h2>
                            <p id="reviews-summary" class="text-sm font-bold text-gray-500"><?= $reviews_count ?> review(s) • <?= number_format((float)$reviews_avg, 1) ?>/5</p>
                        </div>

                        <div id="review-feedback"></div>

                        <form id="review-form" class="grid grid-cols-1 md:grid-cols-6 gap-3 mb-6">
                            <input type="hidden" name="submit_review" value="1">
                            <input type="hidden" name="property_id" value="<?= (int)$property['id'] ?>">
                            <input type="text" name="reviewer_name" maxlength="120" placeholder="Your name (optional)" class="md:col-span-2 rounded-xl border border-gray-200 px-4 py-3 text-sm font-medium">
                            <select name="rating" required class="md:col-span-1 rounded-xl border border-gray-200 px-4 py-3 text-sm font-bold">
                                <option value="">Rating</option>
                                <option value="5">5 ★</option>
                                <option value="4">4 ★</option>
                                <option value="3">3 ★</option>
                                <option value="2">2 ★</option>
                                <option value="1">1 ★</option>
                            </select>
                            <input type="text" name="comment" maxlength="500" required placeholder="Write your review..." class="md:col-span-2 rounded-xl border border-gray-200 px-4 py-3 text-sm font-medium">
                            <button type="submit" class="md:col-span-1 bg-brand-dark text-white rounded-xl px-4 py-3 text-sm font-extrabold">Submit</button>
                        </form>

                        <?php if (empty($reviews)): ?>
                            <p id="empty-reviews" class="text-gray-500 font-medium">No reviews yet. Be the first to review this farmhouse.</p>
                        <?php else: ?>
                            <div id="reviews-list" class="space-y-3 max-h-80 overflow-y-auto pr-1">
                                <?php foreach ($reviews as $review): ?>
                                    <div class="rounded-2xl border border-gray-100 bg-gray-50 p-4">
                                        <div class="flex items-center justify-between mb-1">
                                            <p class="font-bold text-brand-dark"><?= htmlspecialchars($review['reviewer_name'] ?: 'Guest User') ?></p>
                                            <p class="text-xs font-bold text-gray-500"><?= date('d M Y', strtotime($review['created_at'])) ?></p>
                                        </div>
                                        <p class="text-sm font-bold text-brand-gold mb-1"><?= str_repeat('★', max(1, (int)$review['rating'])) ?></p>
                                        <p class="text-sm text-gray-700"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (empty($reviews)): ?><div id="reviews-list" class="space-y-3 max-h-80 overflow-y-auto pr-1"></div><?php endif; ?>
                    </div>
                </div>

                <div class="lg:col-span-1">
                    <div class="bg-white border border-gray-100 rounded-3xl p-7 sticky top-32">
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Starting from</p>
                        <p class="text-4xl font-black text-brand-dark mt-1">Rs. <?= number_format((float)$property['weekday_10h_price']) ?></p>
                        <p class="text-xs text-gray-400 font-bold mb-6">/ 10 hours</p>

                        <div class="space-y-3 mb-6 text-sm">
                            <div class="flex justify-between"><span class="text-gray-500">Weekday (20h)</span><span class="font-bold text-brand-dark">Rs. <?= number_format((float)$property['weekday_20h_price']) ?></span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Weekend (10h)</span><span class="font-bold text-brand-dark">Rs. <?= number_format((float)$property['weekend_10h_price']) ?></span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Weekend (20h)</span><span class="font-bold text-brand-dark">Rs. <?= number_format((float)$property['weekend_20h_price']) ?></span></div>
                        </div>

                        <div class="space-y-4 mb-5">
                            <div>
                                <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Select Available Date</label>
                                <select id="booking-date" class="w-full rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm font-bold text-brand-dark outline-none">
                                    <option value="">Choose date</option>
                                    <?php foreach ($availability_dates as $availableDate): ?>
                                        <option value="<?= htmlspecialchars($availableDate) ?>"><?= date('d M Y', strtotime($availableDate)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Booking Duration</label>
                                <select id="booking-duration" class="w-full rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm font-bold text-brand-dark outline-none">
                                    <option value="10">10 Hours</option>
                                    <option value="20">20 Hours</option>
                                </select>
                            </div>
                        </div>

                        <button
                            id="whatsapp-book-btn"
                            type="button"
                            data-property-id="<?= (int)$property['id'] ?>"
                            data-wa-number="<?= htmlspecialchars($waNumber) ?>"
                            data-title="<?= htmlspecialchars($property['title']) ?>"
                            data-owner-name="<?= htmlspecialchars($property['owner_name']) ?>"
                            data-weekday10="<?= number_format((float)$property['weekday_10h_price']) ?>"
                            data-weekday20="<?= number_format((float)$property['weekday_20h_price']) ?>"
                            class="w-full bg-[#25D366] text-white py-4 rounded-2xl font-extrabold text-lg flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed"
                            <?= empty($availability_dates) ? 'disabled' : '' ?>
                        >
                            <i data-lucide="message-circle" class="w-5 h-5 mr-2"></i> WhatsApp Booking Request
                        </button>
                        <?php if (empty($availability_dates)): ?>
                            <p class="text-xs text-red-500 font-semibold mt-2">No available dates to select right now.</p>
                        <?php endif; ?>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-4 text-center"><?= htmlspecialchars($property['owner_name']) ?></p>
                    </div>
                </div>
            </div>

            <div id="property-image-lightbox" class="hidden fixed inset-0 z-[200] items-center justify-center p-3 md:p-6 bg-black/95" role="dialog" aria-modal="true" aria-hidden="true" hidden>
                <p id="lightbox-announcer" class="sr-only" aria-live="polite"></p>
                <div class="absolute top-0 left-0 right-0 flex items-center justify-between gap-2 p-3 md:p-4 text-white z-10">
                    <p id="lightbox-counter" class="text-sm font-extrabold">1 / 1</p>
                    <div class="flex items-center gap-2">
                        <button type="button" id="lightbox-download" class="inline-flex items-center gap-1.5 bg-white/15 hover:bg-white/25 px-3 py-2 rounded-xl text-xs font-extrabold">
                            <i data-lucide="download" class="w-4 h-4"></i> Download
                        </button>
                        <button type="button" id="lightbox-close" class="p-2 rounded-full bg-white/10 hover:bg-white/20" aria-label="Close">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>
                <button type="button" id="lightbox-prev" class="absolute left-1 md:left-3 top-1/2 -translate-y-1/2 p-2 md:p-3 rounded-full bg-white/10 hover:bg-white/20 text-white z-10" aria-label="Previous image">
                    <i data-lucide="chevron-left" class="w-6 h-6"></i>
                </button>
                <button type="button" id="lightbox-next" class="absolute right-1 md:right-3 top-1/2 -translate-y-1/2 p-2 md:p-3 rounded-full bg-white/10 hover:bg-white/20 text-white z-10" aria-label="Next image">
                    <i data-lucide="chevron-right" class="w-6 h-6"></i>
                </button>
                <img id="lightbox-image" src="" alt="" class="max-w-full max-h-[min(88dvh,900px)] w-auto h-auto object-contain rounded-2xl shadow-2xl select-none" draggable="false">
            </div>
            <script>
                window.__FARMLINK_GALLERY__ = <?= json_encode($galleryItems, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            </script>
        <?php endif; ?>
    </div>
</main>

<script>
    (function () {
        const items = window.__FARMLINK_GALLERY__;
        if (!Array.isArray(items) || items.length === 0) {
            return;
        }
        let current = 0;
        const el = {
            box: document.getElementById('property-image-lightbox'),
            img: document.getElementById('lightbox-image'),
            counter: document.getElementById('lightbox-counter'),
            announcer: document.getElementById('lightbox-announcer'),
            close: document.getElementById('lightbox-close'),
            prev: document.getElementById('lightbox-prev'),
            next: document.getElementById('lightbox-next'),
            dl: document.getElementById('lightbox-download')
        };
        if (!el.box || !el.img) {
            return;
        }

        function showSlide(i) {
            current = (i + items.length) % items.length;
            const it = items[current];
            el.img.src = it.url;
            el.img.alt = 'Photo ' + (current + 1);
            el.counter.textContent = (current + 1) + ' / ' + items.length;
            if (el.announcer) {
                el.announcer.textContent = 'Image ' + (current + 1) + ' of ' + items.length;
            }
            if (el.prev) {
                el.prev.style.display = items.length < 2 ? 'none' : '';
            }
            if (el.next) {
                el.next.style.display = items.length < 2 ? 'none' : '';
            }
        }

        function openAt(i) {
            showSlide(i);
            el.box.classList.remove('hidden');
            el.box.classList.add('flex');
            el.box.removeAttribute('hidden');
            el.box.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
            if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
                lucide.createIcons();
            }
        }

        function close() {
            el.box.classList.add('hidden');
            el.box.classList.remove('flex');
            el.box.setAttribute('hidden', 'hidden');
            el.box.setAttribute('aria-hidden', 'true');
            el.img.removeAttribute('src');
            document.body.classList.remove('overflow-hidden');
        }

        async function directDownload(url, filename) {
            const tryUrl = (u, name) => {
                const a = document.createElement('a');
                a.href = u;
                a.setAttribute('download', name);
                a.rel = 'noreferrer';
                a.style.display = 'none';
                document.body.appendChild(a);
                a.click();
                a.remove();
            };
            const origin = window.location.origin;
            const abs = new URL(url, origin);
            if (abs.origin === origin) {
                try {
                    const res = await fetch(url, { mode: 'cors', cache: 'no-store' });
                    if (!res.ok) {
                        throw new Error();
                    }
                    const blob = await res.blob();
                    const u = URL.createObjectURL(blob);
                    tryUrl(u, filename);
                    setTimeout(function () { URL.revokeObjectURL(u); }, 2000);
                    return;
                } catch (e) {
                    try {
                        const res2 = await fetch(url);
                        if (res2.ok) {
                            const blob2 = await res2.blob();
                            const u2 = URL.createObjectURL(blob2);
                            tryUrl(u2, filename);
                            setTimeout(function () { URL.revokeObjectURL(u2); }, 2000);
                            return;
                        }
                    } catch (e2) { /* fall through */ }
                }
            }
            tryUrl(url, filename);
        }

        document.querySelectorAll('.gallery-open').forEach(function (node) {
            node.addEventListener('click', function () {
                const idx = parseInt(node.getAttribute('data-gallery-index') || '0', 10) || 0;
                openAt(idx);
            });
        });

        if (el.close) {
            el.close.addEventListener('click', close);
        }
        el.box.addEventListener('click', function (e) {
            if (e.target === el.box) {
                close();
            }
        });
        if (el.prev) {
            el.prev.addEventListener('click', function (e) { e.stopPropagation(); showSlide(current - 1); });
        }
        if (el.next) {
            el.next.addEventListener('click', function (e) { e.stopPropagation(); showSlide(current + 1); });
        }
        if (el.dl) {
            el.dl.addEventListener('click', function (e) {
                e.stopPropagation();
                const it = items[current];
                if (it) {
                    directDownload(it.url, it.file);
                }
            });
        }

        document.addEventListener('keydown', function (e) {
            if (el.box.classList.contains('hidden')) {
                return;
            }
            if (e.key === 'Escape') {
                close();
            } else if (e.key === 'ArrowLeft') {
                showSlide(current - 1);
            } else if (e.key === 'ArrowRight') {
                showSlide(current + 1);
            }
        });

        document.querySelectorAll('a.property-photo-download').forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                const u = a.getAttribute('data-download-url') || a.getAttribute('href');
                const name = a.getAttribute('data-download-name') || 'photo.jpg';
                if (u) {
                    directDownload(u, name);
                }
            });
        });
    })();

    (function () {
        const btn = document.getElementById('whatsapp-book-btn');
        if (!btn) return;

        btn.addEventListener('click', async function () {
            const dateEl = document.getElementById('booking-date');
            const durationEl = document.getElementById('booking-duration');
            const selectedDate = dateEl ? dateEl.value : '';
            const selectedDuration = durationEl ? durationEl.value : '10';

            if (!selectedDate) {
                alert('Please select an available date first.');
                return;
            }

            const waNumber = btn.dataset.waNumber || '';
            const title = btn.dataset.title || 'this';
            const ownerName = btn.dataset.ownerName || 'Owner';
            const weekday10 = btn.dataset.weekday10 || '0';
            const weekday20 = btn.dataset.weekday20 || '0';
            const selectedPrice = selectedDuration === '20' ? weekday20 : weekday10;

            const message =
`Assalam o Alaikum ${ownerName},
I am interested in "${title}" farmhouse. I saw on Farmlink.pk website.

Booking details:
- Date: ${selectedDate}
- Duration: ${selectedDuration} hours
- Package Price: Rs. ${selectedPrice}

Please confirm availability and booking process.`;

            const propertyId = btn.dataset.propertyId || '';
            if (propertyId) {
                try {
                    const fd = new FormData();
                    fd.append('property_id', propertyId);
                    fd.append('source', 'detail_booking');
                    await fetch('api/log_whatsapp_click.php', { method: 'POST', body: fd, credentials: 'same-origin' });
                } catch (e) {
                    /* still open WhatsApp if log fails */
                }
            }

            const url = `https://wa.me/${waNumber}?text=${encodeURIComponent(message)}`;
            window.open(url, '_blank');
        });
    })();

    (function () {
        const form = document.getElementById('review-form');
        if (!form) return;

        const feedback = document.getElementById('review-feedback');
        const summary = document.getElementById('reviews-summary');
        const reviewsList = document.getElementById('reviews-list');
        const emptyReviews = document.getElementById('empty-reviews');

        function renderMessage(message, isSuccess) {
            feedback.innerHTML = `<div class="mb-4 rounded-xl border px-4 py-3 text-sm font-semibold ${isSuccess ? 'border-green-200 bg-green-50 text-green-700' : 'border-red-200 bg-red-50 text-red-700'}">${message}</div>`;
        }

        function renderReviewCard(review) {
            const createdAt = new Date(review.created_at);
            const dateString = createdAt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
            const stars = '★'.repeat(Math.max(1, parseInt(review.rating, 10) || 1));

            return `
                <div class="rounded-2xl border border-gray-100 bg-gray-50 p-4">
                    <div class="flex items-center justify-between mb-1">
                        <p class="font-bold text-brand-dark">${review.reviewer_name || 'Guest User'}</p>
                        <p class="text-xs font-bold text-gray-500">${dateString}</p>
                    </div>
                    <p class="text-sm font-bold text-brand-gold mb-1">${stars}</p>
                    <p class="text-sm text-gray-700">${review.comment}</p>
                </div>
            `;
        }

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            feedback.innerHTML = '';

            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting...';

            try {
                const formData = new FormData(form);
                const response = await fetch('api/submit_review.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    renderMessage(data.message || 'Unable to submit review.', false);
                } else {
                    renderMessage(data.message, true);
                    if (emptyReviews) emptyReviews.remove();
                    reviewsList.insertAdjacentHTML('afterbegin', renderReviewCard(data.review));
                    summary.textContent = `${data.stats.total_reviews} review(s) • ${Number(data.stats.avg_rating).toFixed(1)}/5`;
                    form.reset();
                }
            } catch (err) {
                renderMessage('Network error. Please try again.', false);
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit';
            }
        });
    })();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
