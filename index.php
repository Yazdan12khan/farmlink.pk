<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';

$statsStmt = $pdo->query("SELECT 
    COUNT(*) AS total_listings,
    ROUND(AVG(NULLIF(rating, 0)), 1) AS avg_rating
    FROM properties
    WHERE status = 1 AND is_active = 1 AND is_deleted = 0");
$stats = $statsStmt->fetch();

$featuredStmt = $pdo->query("SELECT 
    id, title, city, area_name, location, capacity,
    weekday_10h_price, weekday_20h_price, weekend_10h_price, weekend_20h_price,
    rating, main_image, is_verified
    FROM properties
    WHERE status = 1 AND is_active = 1 AND is_deleted = 0
    ORDER BY is_verified DESC, rating DESC, created_at DESC
    LIMIT 3");
$featuredProperties = $featuredStmt->fetchAll();

$totalListings = (int)($stats['total_listings'] ?? 0);
$avgRating = $stats['avg_rating'] !== null ? number_format((float)$stats['avg_rating'], 1) : '0.0';
?>

<!-- Hero Section -->
<section class="relative overflow-hidden pt-10 md:pt-16 bg-gradient-to-b from-brand-light/40 via-white to-white">
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24 flex flex-col lg:flex-row items-center gap-14">
        <div class="flex-1 text-center lg:text-left">
            <div class="inline-flex items-center gap-2 bg-white px-4 py-2 rounded-full border border-brand-dark/10 shadow-sm mb-6">
                <span class="flex h-2.5 w-2.5 rounded-full bg-brand-accent animate-pulse"></span>
                <span class="text-xs font-bold text-brand-dark uppercase tracking-wider">Trusted by 5,000+ Karachi Families</span>
            </div>

            <h1 class="text-4xl sm:text-5xl md:text-6xl font-black text-brand-dark leading-[1.08] tracking-tight">
                Find & Book Your
                <span class="block text-brand-gold">Perfect Farmhouse</span>
                in Minutes
            </h1>

            <p class="mt-6 text-lg md:text-xl text-gray-600 max-w-2xl mx-auto lg:mx-0 leading-relaxed font-medium">
                Na Facebook scrolling, na endless WhatsApp chats. Use smart filters, compare options, and book verified places with confidence.
            </p>

            <div class="mt-8 flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                <a href="property.php" class="inline-flex items-center justify-center bg-brand-dark text-white px-7 py-4 rounded-2xl text-sm font-extrabold hover:shadow-lg hover:shadow-brand-dark/25 transition-all">
                    <i data-lucide="search" class="w-5 h-5 mr-2"></i>
                    Explore Listings
                </a>
                <a href="contact.php" class="inline-flex items-center justify-center border-2 border-brand-dark text-brand-dark px-7 py-4 rounded-2xl text-sm font-extrabold hover:bg-brand-dark hover:text-white transition-all">
                    <i data-lucide="phone-call" class="w-5 h-5 mr-2"></i>
                    Talk to Team
                </a>
            </div>

            <div class="mt-8 grid grid-cols-3 gap-3 sm:gap-4 max-w-xl mx-auto lg:mx-0">
                <div class="bg-white border border-gray-100 rounded-2xl p-4 text-center shadow-sm">
                    <p class="text-2xl font-black text-brand-dark"><?= $totalListings ?>+</p>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wide">Listings</p>
                </div>
                <div class="bg-white border border-gray-100 rounded-2xl p-4 text-center shadow-sm">
                    <p class="text-2xl font-black text-brand-dark"><?= $avgRating ?></p>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wide">Avg Rating</p>
                </div>
                <div class="bg-white border border-gray-100 rounded-2xl p-4 text-center shadow-sm">
                    <p class="text-2xl font-black text-brand-dark">24/7</p>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wide">Support</p>
                </div>
            </div>
        </div>

        <div class="flex-1 relative w-full">
            <div class="relative z-10 rounded-[36px] overflow-hidden shadow-2xl border border-white/40">
                <img src="https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&q=80&w=1400" class="w-full h-[380px] md:h-[520px] object-cover" alt="Premium Farmhouse in Karachi">
                <div class="absolute inset-0 bg-gradient-to-t from-black/45 via-black/10 to-transparent"></div>

                <div class="absolute left-6 right-6 bottom-6 bg-white/90 backdrop-blur-md rounded-2xl p-4 md:p-5 flex items-center justify-between gap-3 shadow-xl">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-brand-accent rounded-xl flex items-center justify-center text-white">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wide">Verified & Secure</p>
                            <p class="text-sm md:text-base font-extrabold text-brand-dark">Premium Quality Properties</p>
                        </div>
                    </div>
                    <span class="hidden sm:inline-flex items-center text-xs font-bold bg-brand-light text-brand-dark px-3 py-1.5 rounded-full">
                        <i data-lucide="clock-3" class="w-3.5 h-3.5 mr-1.5"></i>
                        Fast Booking
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Farmhouse Category Section
<section class="bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-3xl md:text-5xl font-extrabold text-brand-dark mb-4">Only Verified Farmhouses</h2>
        <p class="text-gray-500 max-w-2xl mx-auto mb-16 font-medium">Hamari website par ab sirf approved aur active farmhouses hi show honge.</p>

        <div class="max-w-sm mx-auto">
            <a href="property.php" class="group block">
                <div class="aspect-square bg-gray-50 rounded-[40px] flex flex-col items-center justify-center border-2 border-transparent group-hover:border-brand-gold group-hover:bg-white transition-all card-shadow">
                    <div class="w-20 h-20 bg-brand-light rounded-3xl flex items-center justify-center mb-6 group-hover:rotate-6 transition-transform">
                        <i data-lucide="tree-pine" class="w-10 h-10 text-brand-dark"></i>
                    </div>
                    <h4 class="text-xl font-extrabold text-brand-dark">Farmhouses</h4>
                    <p class="text-xs text-gray-400 mt-1 font-bold"><?= $totalListings ?>+ Active Listings</p>
                </div>
            </a>
        </div>
    </div>
</section> -->

<!-- Trending Now (Featured) -->
<section class="py-24 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row justify-between items-end mb-16 gap-6">
            <div class="text-left">
                <h2 class="text-3xl md:text-5xl font-extrabold text-brand-dark tracking-tight">Trending in Karachi</h2>
                <p class="text-gray-500 mt-4 font-medium">These farmhouses are getting all the attention — booked fast, loved more.</p>
            </div>
            <a href="property.php" class="group flex items-center font-extrabold text-brand-dark hover:text-brand-gold transition-colors text-lg">
                See All Properties
                <div class="ml-3 w-10 h-10 bg-white rounded-full flex items-center justify-center shadow-sm group-hover:translate-x-2 transition-transform">
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </div>
            </a>
        </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10">
                <?php if (empty($featuredProperties)): ?>
                    <div class="col-span-full bg-white rounded-3xl border border-gray-100 p-10 text-center">
                        <p class="text-gray-500 font-semibold">No approved farmhouses available right now.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($featuredProperties as $property): ?>
                        <?php
                            $img = !empty($property['main_image']) ? $property['main_image'] : 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&q=80&w=800';
                            $areaLabel = !empty($property['area_name']) ? $property['area_name'] : $property['location'];
                            $rateCandidates = array_filter([
                                (float)($property['weekday_10h_price'] ?? 0),
                                (float)($property['weekday_20h_price'] ?? 0),
                                (float)($property['weekend_10h_price'] ?? 0),
                                (float)($property['weekend_20h_price'] ?? 0),
                            ], static function ($p) {
                                return $p > 0;
                            });
                            $minRate = $rateCandidates !== [] ? min($rateCandidates) : 0.0;
                            $maxRate = $rateCandidates !== [] ? max($rateCandidates) : 0.0;
                        ?>
                        <div class="bg-white rounded-[40px] overflow-hidden border border-gray-100 card-shadow group">
                            <a href="properties_details.php?id=<?= (int)$property['id'] ?>">
                                <div class="relative h-72">
                                    <img src="<?= htmlspecialchars($img) ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700" alt="<?= htmlspecialchars($property['title']) ?>">
                                    <?php if ((int)$property['is_verified'] === 1): ?>
                                        <div class="absolute top-6 left-6">
                                            <span class="bg-white/90 backdrop-blur-sm px-4 py-1.5 rounded-full text-[10px] font-extrabold text-brand-dark uppercase tracking-widest flex items-center shadow-lg">
                                                <i data-lucide="shield-check" class="w-3.5 h-3.5 mr-1.5 text-brand-accent"></i> Verified
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="p-8">
                                    <div class="flex justify-between items-center mb-4">
                                        <span class="text-[10px] font-extrabold text-brand-gold uppercase tracking-[0.2em]">Farmhouse • <?= htmlspecialchars($areaLabel) ?></span>
                                        <div class="flex items-center text-sm font-bold bg-brand-light px-2 py-1 rounded-lg">
                                            <i data-lucide="star" class="w-4 h-4 text-brand-gold fill-brand-gold mr-1"></i> <?= number_format((float)$property['rating'], 1) ?>
                                        </div>
                                    </div>
                                    <h3 class="text-2xl font-extrabold text-brand-dark mb-3 group-hover:text-brand-gold transition-colors leading-tight"><?= htmlspecialchars($property['title']) ?></h3>
                                    <div class="flex flex-wrap gap-4 mb-6">
                                        <div class="flex items-center text-xs font-bold text-gray-400">
                                            <i data-lucide="users" class="w-4 h-4 mr-2"></i> <?= (int)$property['capacity'] ?> Guests
                                        </div>
                                        <div class="flex items-center text-xs font-bold text-gray-400">
                                            <i data-lucide="map-pin" class="w-4 h-4 mr-2"></i> <?= htmlspecialchars($property['city'] ?: 'Karachi') ?>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between pt-6 border-t border-gray-50">
                                        <div>
                                            <?php if ($minRate > 0 && $maxRate > 0): ?>
                                                <span class="text-2xl font-black text-brand-dark tracking-tight">
                                                    <?php if ($minRate === $maxRate): ?>
                                                        Rs. <?= number_format($minRate, 0) ?>
                                                    <?php else: ?>
                                                        Rs. <?= number_format($minRate, 0) ?> <span class="text-gray-300 font-extrabold">–</span> <?= number_format($maxRate, 0) ?>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="block text-xs font-bold text-gray-400 tracking-wider mt-0.5">min to max (10h & 20h)</span>
                                            <?php else: ?>
                                                <span class="text-2xl font-black text-brand-dark tracking-tight">—</span>
                                                <span class="block text-xs font-bold text-gray-400 tracking-wider mt-0.5">Price on request</span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="bg-[#25D366] text-white px-5 py-3 rounded-2xl font-bold shadow-lg shadow-green-500/20">Details</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
    </div>
</section>

<!-- Why Piknify-Style Info -->
<section class="py-24 bg-brand-dark text-white overflow-hidden relative">
    <div class="absolute -bottom-20 -right-20 w-96 h-96 bg-brand-gold/10 rounded-full blur-3xl"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center">
            <div class="space-y-10">
                <h2 class="text-4xl md:text-6xl font-black leading-tight">Your Perfect Escape is Just 45 Minutes Away!</h2>
                <p class="text-xl text-gray-300 font-medium leading-relaxed">
                    Don’t waste hours while traveling when we can find peace and happiness in our city. Leave your home and reach a perfect green place in just 40 to 45 minutes.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="bg-white/5 p-8 rounded-3xl border border-white/10">
                        <div class="w-12 h-12 bg-brand-gold rounded-2xl flex items-center justify-center mb-6">
                            <i data-lucide="shield" class="w-6 h-6 text-brand-dark"></i>
                        </div>
                        <h4 class="text-xl font-bold mb-2">Safety First</h4>
                        <p class="text-gray-400 text-sm">Strong boundary walls, secure gates, and guards for your peace of mind.</p>
                    </div>
                    <div class="bg-white/5 p-8 rounded-3xl border border-white/10">
                        <div class="w-12 h-12 bg-brand-accent rounded-2xl flex items-center justify-center mb-6">
                            <i data-lucide="lock" class="w-6 h-6 text-brand-dark"></i>
                        </div>
                        <h4 class="text-xl font-bold mb-2">100% Privacy</h4>
                        <p class="text-gray-400 text-sm">Enjoy with your family without any strangers staring. Total freedom.</p>
                    </div>
                </div>
            </div>
            <div class="relative">
                <div class="relative z-10 rounded-[60px] overflow-hidden shadow-2xl border-8 border-white/5">
                    <img src="https://images.unsplash.com/photo-1510798831971-661eb04b3739?auto=format&fit=crop&q=80&w=1000" class="w-full h-[600px] object-cover" alt="Safety">
                </div>
                <!-- Floating Stat -->
                <div class="absolute -top-10 -left-10 bg-brand-gold p-8 rounded-[40px] shadow-2xl transform -rotate-12 hidden md:block">
                    <p class="text-5xl font-black text-brand-dark">500+</p>
                    <p class="text-xs font-bold text-brand-dark uppercase tracking-widest">Happy Families</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Reviews Section -->
<section class="py-24 bg-white overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-5xl font-extrabold text-brand-dark mb-4">What Our Guests Say</h2>
            <p class="text-gray-500 max-w-2xl mx-auto font-medium">Real experiences from families who found their perfect getaway with FarmLink.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Review 1 -->
            <div class="bg-gray-50 p-8 rounded-[40px] border border-gray-100 card-shadow relative">
                <div class="absolute -top-4 -right-4 w-12 h-12 bg-brand-gold rounded-2xl flex items-center justify-center text-brand-dark">
                    <i data-lucide="quote" class="w-6 h-6"></i>
                </div>
                <div class="flex items-center gap-4 mb-6">
                    <img src="https://i.pravatar.cc/150?u=1" class="w-14 h-14 rounded-2xl object-cover border-2 border-white shadow-sm" alt="User">
                    <div>
                        <h4 class="font-extrabold text-brand-dark">Ahmed Khan</h4>
                        <div class="flex text-brand-gold">
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                        </div>
                    </div>
                </div>
                <p class="text-gray-600 font-medium leading-relaxed italic">"FarmLink made booking so easy! Humne family picnic ke liye Green Valley book kiya tha, experience amazing tha. Direct owner se baat hui aur price bhi best mila."</p>
            </div>

            <!-- Review 2 -->
            <div class="bg-gray-50 p-8 rounded-[40px] border border-gray-100 card-shadow relative md:mt-8">
                <div class="absolute -top-4 -right-4 w-12 h-12 bg-brand-gold rounded-2xl flex items-center justify-center text-brand-dark">
                    <i data-lucide="quote" class="w-6 h-6"></i>
                </div>
                <div class="flex items-center gap-4 mb-6">
                    <img src="https://i.pravatar.cc/150?u=2" class="w-14 h-14 rounded-2xl object-cover border-2 border-white shadow-sm" alt="User">
                    <div>
                        <h4 class="font-extrabold text-brand-dark">Sana Javed</h4>
                        <div class="flex text-brand-gold">
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                        </div>
                    </div>
                </div>
                <p class="text-gray-600 font-medium leading-relaxed italic">"The best part was the verified property badge. Humein dar tha ke photos real hain ya nahi, but everything was exactly as shown. Highly recommended!"</p>
            </div>

            <!-- Review 3 -->
            <div class="bg-gray-50 p-8 rounded-[40px] border border-gray-100 card-shadow relative">
                <div class="absolute -top-4 -right-4 w-12 h-12 bg-brand-gold rounded-2xl flex items-center justify-center text-brand-dark">
                    <i data-lucide="quote" class="w-6 h-6"></i>
                </div>
                <div class="flex items-center gap-4 mb-6">
                    <img src="https://i.pravatar.cc/150?u=3" class="w-14 h-14 rounded-2xl object-cover border-2 border-white shadow-sm" alt="User">
                    <div>
                        <h4 class="font-extrabold text-brand-dark">Zeeshan Ali</h4>
                        <div class="flex text-brand-gold">
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                        </div>
                    </div>
                </div>
                <p class="text-gray-600 font-medium leading-relaxed italic">"Smart filters ne mera kaam bohot asaan kar diya. Capacity aur location ke hisab se 2 minute mein farmhouse mil gaya. No more WhatsApp groups!"</p>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="py-24 bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-5xl font-extrabold text-brand-dark mb-4">Got Questions?</h2>
            <p class="text-gray-500 font-medium">Everything you need to know about FarmLink.</p>
        </div>

        <div class="space-y-6">
            <!-- FAQ 1 -->
            <div class="bg-white rounded-[32px] border border-gray-100 p-8 card-shadow group cursor-pointer">
                <div class="flex items-center justify-between">
                    <h4 class="text-lg font-extrabold text-brand-dark group-hover:text-brand-gold transition-colors">How do I book a farmhouse?</h4>
                    <div class="w-8 h-8 rounded-full bg-brand-light flex items-center justify-center group-hover:bg-brand-dark group-hover:text-white transition-all">
                        <i data-lucide="plus" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="mt-4 text-gray-500 font-medium leading-relaxed">
                    Simply search for your preferred location, select a property, and click on 'View Details'. You can then contact the owner directly or follow the booking instructions provided.
                </div>
            </div>

            <!-- FAQ 2 -->
            <div class="bg-white rounded-[32px] border border-gray-100 p-8 card-shadow group cursor-pointer">
                <div class="flex items-center justify-between">
                    <h4 class="text-lg font-extrabold text-brand-dark group-hover:text-brand-gold transition-colors">Are the properties verified?</h4>
                    <div class="w-8 h-8 rounded-full bg-brand-light flex items-center justify-center group-hover:bg-brand-dark group-hover:text-white transition-all">
                        <i data-lucide="plus" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="mt-4 text-gray-500 font-medium leading-relaxed">
                    Yes! Look for the 'Verified' badge on listings. Our team personally visits these properties to ensure the photos and amenities match reality.
                </div>
            </div>

            <!-- FAQ 3 -->
            <div class="bg-white rounded-[32px] border border-gray-100 p-8 card-shadow group cursor-pointer">
                <div class="flex items-center justify-between">
                    <h4 class="text-lg font-extrabold text-brand-dark group-hover:text-brand-gold transition-colors">What about security and privacy?</h4>
                    <div class="w-8 h-8 rounded-full bg-brand-light flex items-center justify-center group-hover:bg-brand-dark group-hover:text-white transition-all">
                        <i data-lucide="plus" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="mt-4 text-gray-500 font-medium leading-relaxed">
                    Security is our top priority. Most of our farmhouses have 24/7 security guards and high boundary walls to ensure complete privacy for families.
                </div>
            </div>

            <!-- FAQ 4 -->
            <div class="bg-white rounded-[32px] border border-gray-100 p-8 card-shadow group cursor-pointer">
                <div class="flex items-center justify-between">
                    <h4 class="text-lg font-extrabold text-brand-dark group-hover:text-brand-gold transition-colors">Can I cancel my booking?</h4>
                    <div class="w-8 h-8 rounded-full bg-brand-light flex items-center justify-center group-hover:bg-brand-dark group-hover:text-white transition-all">
                        <i data-lucide="plus" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="mt-4 text-gray-500 font-medium leading-relaxed">
                    Cancellation policies vary by owner. Please check the specific terms mentioned on the property details page or discuss with the owner before booking.
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>