<!-- Footer -->
<footer class="bg-white pt-24 pb-12 border-t border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-16 mb-20">
                <div class="col-span-1 md:col-span-1 space-y-8">
                    <a href="index.html" class="flex items-center space-x-2">
                        <div class="w-11 h-11 bg-brand-dark rounded-2xl flex items-center justify-center">
                            <i data-lucide="tree-pine" class="text-white w-6 h-6"></i>
                        </div>
                        <span class="text-2xl font-extrabold text-brand-dark">FarmLink</span>
                    </a>
                    <p class="text-gray-500 font-medium leading-relaxed">
                        Karachi's most trusted farmhouse booking platform. Experience luxury, safety, and direct owner pricing.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="w-10 h-10 rounded-full bg-gray-50 flex items-center justify-center hover:bg-brand-dark hover:text-white transition-all"><i data-lucide="facebook" class="w-5 h-5"></i></a>
                        <a href="#" class="w-10 h-10 rounded-full bg-gray-50 flex items-center justify-center hover:bg-brand-dark hover:text-white transition-all"><i data-lucide="instagram" class="w-5 h-5"></i></a>
                        <a href="#" class="w-10 h-10 rounded-full bg-gray-50 flex items-center justify-center hover:bg-brand-dark hover:text-white transition-all"><i data-lucide="twitter" class="w-5 h-5"></i></a>
                    </div>
                </div>
                <div>
                    <h4 class="text-lg font-bold text-brand-dark mb-8 uppercase tracking-widest">Top Locations</h4>
                    <ul class="space-y-4 font-bold text-gray-500">
                        <li><a href="#" class="hover:text-brand-dark transition-colors">Gadap Town</a></li>
                        <li><a href="#" class="hover:text-brand-dark transition-colors">Malir Farmhouses</a></li>
                        <li><a href="#" class="hover:text-brand-dark transition-colors">Hawksbay Beach</a></li>
                        <li><a href="#" class="hover:text-brand-dark transition-colors">Super Highway</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-lg font-bold text-brand-dark mb-8 uppercase tracking-widest">Quick Links</h4>
                    <ul class="space-y-4 font-bold text-gray-500">
                        <li><a href="property.php" class="hover:text-brand-dark transition-colors">Find a Property</a></li>
                        <li><a href="dashboard.php" class="hover:text-brand-dark transition-colors">List Your Farm</a></li>
                        <li><a href="#" class="hover:text-brand-dark transition-colors">Safety Rules</a></li>
                        <li><a href="#" class="hover:text-brand-dark transition-colors">Privacy Policy</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-lg font-bold text-brand-dark mb-8 uppercase tracking-widest">Newsletter</h4>
                    <p class="text-gray-500 mb-6 font-medium">Subscribe for exclusive weekend deals.</p>
                    <div class="flex bg-gray-50 p-2 rounded-2xl border border-gray-100 focus-within:ring-2 focus-within:ring-brand-dark transition-all">
                        <input type="email" placeholder="Your email" class="bg-transparent border-none outline-none text-sm px-4 py-2 w-full font-bold">
                        <button class="bg-brand-dark text-white px-6 py-2 rounded-xl font-bold">Join</button>
                    </div>
                </div>
            </div>
            <div class="pt-12 border-t border-gray-100 flex flex-col md:flex-row justify-between items-center gap-6">
                <p class="text-xs font-bold text-gray-400 tracking-widest uppercase">© 2024 FarmLink. All rights reserved.</p>
                <p class="text-xs font-bold text-gray-400 tracking-widest uppercase">Powered by <span class="text-brand-gold">Techmorph Studio</span></p>
            </div>
        </div>
    </footer>

    <script>
        lucide.createIcons();
        const menuBtn = document.getElementById('menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        const menuIcon = menuBtn.querySelector('i');

        menuBtn.addEventListener('click', () => {
            const isOpen = mobileMenu.classList.contains('scale-y-100');
            
            if (isOpen) {
                mobileMenu.classList.remove('scale-y-100', 'opacity-100');
                mobileMenu.classList.add('scale-y-0', 'opacity-0', 'pointer-events-none');
                menuIcon.setAttribute('data-lucide', 'menu');
            } else {
                mobileMenu.classList.add('scale-y-100', 'opacity-100');
                mobileMenu.classList.remove('scale-y-0', 'opacity-0', 'pointer-events-none');
                menuIcon.setAttribute('data-lucide', 'x');
            }
            lucide.createIcons();
        });

        // Auth Status
        const authLinks = document.getElementById('auth-links');
        const authLinksMobile = document.getElementById('auth-links-mobile');
        const user = JSON.parse(localStorage.getItem('user'));

        if (user) {
            // Desktop UI
            authLinks.innerHTML = `
                <div class="flex items-center space-x-4">
                    <div class="flex flex-col text-right">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Welcome back</span>
                        <span class="text-sm font-bold text-brand-dark">${user.name}</span>
                    </div>
                    <button onclick="logout()" class="w-10 h-10 rounded-xl bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition-all shadow-sm">
                        <i data-lucide="log-out" class="w-5 h-5"></i>
                    </button>
                </div>
            `;

            // Mobile UI
            authLinksMobile.innerHTML = `
                <div class="bg-gray-50 rounded-2xl p-6 mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex flex-col">
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Logged in as</span>
                            <span class="text-xl font-bold text-brand-dark">${user.name}</span>
                        </div>
                        <div class="w-12 h-12 bg-brand-dark rounded-xl flex items-center justify-center">
                            <i data-lucide="user" class="text-white w-6 h-6"></i>
                        </div>
                    </div>
                    <button onclick="logout()" class="w-full bg-red-50 text-red-600 py-4 rounded-xl font-bold flex items-center justify-center gap-2 hover:bg-red-100 transition-colors">
                        <i data-lucide="log-out" class="w-5 h-5"></i>
                        Logout from Account
                    </button>
                </div>
                <a href="./owner/signup.php" class="block text-lg font-bold text-brand-gold">List Property</a>
                <a href="./contact.php"><button class="w-full bg-brand-dark text-white py-4 rounded-2xl font-bold text-lg">Contact Us</button></a>
            `;
            
            lucide.createIcons();
        }

        async function logout() {
            await fetch('api/logout.php');
            localStorage.removeItem('user');
            window.location.reload();
        }

        // FAQ Toggle
        document.querySelectorAll('.cursor-pointer').forEach(faq => {
            const answer = faq.querySelector('.mt-4');
            if (answer && faq.closest('.py-24.bg-gray-50')) {
                answer.classList.add('hidden');
            }

            faq.addEventListener('click', () => {
                if (answer) {
                    answer.classList.toggle('hidden');
                }
            });
        });
    </script>
</body>
</html>
