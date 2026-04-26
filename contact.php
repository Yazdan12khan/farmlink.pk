<?php require_once __DIR__ . '/includes/header.php'; ?>

<main class="pt-32 pb-20 bg-gray-50">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14">
            <h1 class="text-4xl md:text-5xl font-black text-brand-dark mb-4">Contact FarmLink</h1>
            <p class="text-gray-500 text-lg font-medium">Questions, bookings, ya listing support - hum yahan hain.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
            <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                <div class="w-12 h-12 bg-brand-light rounded-2xl flex items-center justify-center mb-4">
                    <i data-lucide="phone" class="w-6 h-6 text-brand-dark"></i>
                </div>
                <h3 class="text-xl font-extrabold text-brand-dark mb-2">Call Us</h3>
                <p class="text-gray-600 font-medium">+92 300 1234567</p>
            </div>
            <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                <div class="w-12 h-12 bg-brand-light rounded-2xl flex items-center justify-center mb-4">
                    <i data-lucide="mail" class="w-6 h-6 text-brand-dark"></i>
                </div>
                <h3 class="text-xl font-extrabold text-brand-dark mb-2">Email</h3>
                <p class="text-gray-600 font-medium">support@farmlink.pk</p>
            </div>
            <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-sm">
                <div class="w-12 h-12 bg-brand-light rounded-2xl flex items-center justify-center mb-4">
                    <i data-lucide="map-pin" class="w-6 h-6 text-brand-dark"></i>
                </div>
                <h3 class="text-xl font-extrabold text-brand-dark mb-2">Office</h3>
                <p class="text-gray-600 font-medium">Shahrah-e-Faisal, Karachi</p>
            </div>
        </div>

        <div class="bg-white rounded-[36px] border border-gray-100 shadow-sm p-8 md:p-10">
            <h2 class="text-2xl font-black text-brand-dark mb-6">Send us a message</h2>
            <form class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <input type="text" placeholder="Your Name" class="w-full px-5 py-4 rounded-2xl border border-gray-200 focus:border-brand-dark outline-none font-medium">
                <input type="email" placeholder="Your Email" class="w-full px-5 py-4 rounded-2xl border border-gray-200 focus:border-brand-dark outline-none font-medium">
                <input type="text" placeholder="Phone Number" class="w-full px-5 py-4 rounded-2xl border border-gray-200 focus:border-brand-dark outline-none font-medium md:col-span-2">
                <textarea rows="5" placeholder="Write your message..." class="w-full px-5 py-4 rounded-2xl border border-gray-200 focus:border-brand-dark outline-none font-medium md:col-span-2"></textarea>
                <button type="submit" class="md:col-span-2 bg-brand-dark text-white py-4 rounded-2xl font-extrabold hover:bg-brand-accent transition-all">
                    Send Message
                </button>
            </form>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
