<?php require_once __DIR__ . '/includes/header.php'; ?>

<main class="pt-32 pb-20">
        <!-- Story Section -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-24">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center">
                <div class="space-y-8">
                    <div class="inline-flex items-center space-x-2 bg-brand-light px-4 py-2 rounded-full">
                        <span class="text-xs font-bold text-brand-dark uppercase tracking-wider">Our Journey</span>
                    </div>
                    <h1 class="text-5xl font-black text-brand-dark leading-tight">Making Farmhouse Booking Simple for Karachi.</h1>
                    <p class="text-xl text-gray-600 font-medium leading-relaxed">
                        FarmLink was born out of a simple frustration: the chaos of finding a safe and verified farmhouse in Karachi. No more fake photos, no more WhatsApp back-and-forth.
                    </p>
                    <p class="text-lg text-gray-500 leading-relaxed">
                        We started with a mission to connect families directly with property owners, ensuring every listing is personally verified for safety, cleanliness, and premium amenities.
                    </p>
                    <div class="grid grid-cols-2 gap-8 pt-6">
                        <div>
                            <p class="text-4xl font-black text-brand-dark">500+</p>
                            <p class="text-sm font-bold text-gray-400 uppercase tracking-widest">Verified Farms</p>
                        </div>
                        <div>
                            <p class="text-4xl font-black text-brand-dark">10k+</p>
                            <p class="text-sm font-bold text-gray-400 uppercase tracking-widest">Happy Guests</p>
                        </div>
                    </div>
                </div>
                <div class="relative">
                    <img src="https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&q=80&w=1000" class="rounded-[60px] shadow-2xl" alt="Our Story">
                    <div class="absolute -bottom-10 -left-10 bg-brand-gold p-10 rounded-[40px] shadow-2xl hidden md:block">
                        <i data-lucide="award" class="w-12 h-12 text-brand-dark mb-4"></i>
                        <p class="text-2xl font-black text-brand-dark leading-tight">Karachi's #1 <br>Platform</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Values -->
        <section class="bg-brand-dark py-24 text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h2 class="text-3xl md:text-5xl font-black mb-16">Our Core Values</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
                    <div class="bg-white/5 p-10 rounded-[40px] border border-white/10 hover:bg-white/10 transition-all group">
                        <div class="w-16 h-16 bg-brand-gold rounded-3xl flex items-center justify-center mx-auto mb-8 group-hover:rotate-12 transition-transform">
                            <i data-lucide="shield-check" class="w-8 h-8 text-brand-dark"></i>
                        </div>
                        <h4 class="text-2xl font-bold mb-4">Verification</h4>
                        <p class="text-gray-400 font-medium">We personally visit every property to ensure the photos match reality. No surprises.</p>
                    </div>
                    <div class="bg-white/5 p-10 rounded-[40px] border border-white/10 hover:bg-white/10 transition-all group">
                        <div class="w-16 h-16 bg-brand-accent rounded-3xl flex items-center justify-center mx-auto mb-8 group-hover:rotate-12 transition-transform">
                            <i data-lucide="lock" class="w-8 h-8 text-brand-dark"></i>
                        </div>
                        <h4 class="text-2xl font-bold mb-4">Security</h4>
                        <p class="text-gray-400 font-medium">Safe environments for families with verified guards and boundary walls at every location.</p>
                    </div>
                    <div class="bg-white/5 p-10 rounded-[40px] border border-white/10 hover:bg-white/10 transition-all group">
                        <div class="w-16 h-16 bg-blue-500 rounded-3xl flex items-center justify-center mx-auto mb-8 group-hover:rotate-12 transition-transform">
                            <i data-lucide="heart" class="w-8 h-8 text-white"></i>
                        </div>
                        <h4 class="text-2xl font-bold mb-4">Direct Pricing</h4>
                        <p class="text-gray-400 font-medium">No hidden commissions. Connect directly with owners for the best possible rates.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
