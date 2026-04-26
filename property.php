<?php require_once __DIR__ . '/includes/header.php'; ?>

<main class="pt-28 pb-20">
        <!-- Search & Advanced Filters Bar -->
        <div class="bg-white border-b border-gray-100 sticky top-20 z-50 py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col lg:flex-row gap-6 items-center">
                    <!-- Search Input -->
                    <div class="flex-1 w-full relative">
                        <i data-lucide="search" class="absolute left-6 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                        <input id="search-input" type="text" placeholder="Search by name or location (e.g. Malir Pool Farmhouse)" class="w-full pl-14 pr-6 py-4 bg-gray-50 border border-gray-100 rounded-[20px] outline-none focus:ring-2 focus:ring-brand-dark font-medium">
                    </div>
                    
                    <!-- Quick Filters -->
                    <div class="flex items-center gap-3 overflow-x-auto w-full lg:w-auto pb-2 lg:pb-0 no-scrollbar">
                        <button class="filter-chip active px-6 py-3 rounded-full text-sm font-bold whitespace-nowrap" data-quick="all" type="button">All Properties</button>
                        <button class="filter-chip px-6 py-3 bg-white border border-gray-200 rounded-full text-sm font-bold whitespace-nowrap flex items-center" data-quick="pool" type="button">
                            <i data-lucide="waves" class="w-4 h-4 mr-2"></i> With Pool
                        </button>
                        <button class="filter-chip px-6 py-3 bg-white border border-gray-200 rounded-full text-sm font-bold whitespace-nowrap flex items-center" data-quick="bbq" type="button">
                            <i data-lucide="flame" class="w-4 h-4 mr-2"></i> BBQ Area
                        </button>
                        <button class="filter-chip px-6 py-3 bg-white border border-gray-200 rounded-full text-sm font-bold whitespace-nowrap flex items-center" data-quick="verified" type="button">
                            <i data-lucide="shield" class="w-4 h-4 mr-2"></i> Secure
                        </button>
                        <button id="advanced-filter-btn" class="px-6 py-3 bg-brand-dark text-white rounded-full text-sm font-bold whitespace-nowrap flex items-center shadow-lg shadow-brand-dark/20">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4 mr-2"></i> Filters
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-12">
            <div class="flex flex-col lg:flex-row gap-12">
                
                <!-- Sidebar (Desktop Filters) -->
                <aside class="hidden lg:block w-80 shrink-0 space-y-10">
                    <div>
                        <h3 class="text-xl font-extrabold text-brand-dark mb-6">Smart Filters</h3>
                        <div class="space-y-8">
                            <!-- Price Range -->
                            <div class="space-y-4">
                                <label class="text-sm font-bold text-gray-400 uppercase tracking-widest">Price per night</label>
                                <div class="flex items-center gap-4">
                                    <input id="min-price" type="number" placeholder="Min" class="w-full p-3 bg-white border border-gray-200 rounded-xl text-sm font-bold outline-none focus:border-brand-dark">
                                    <span class="text-gray-300">-</span>
                                    <input id="max-price" type="number" placeholder="Max" class="w-full p-3 bg-white border border-gray-200 rounded-xl text-sm font-bold outline-none focus:border-brand-dark">
                                </div>
                            </div>

                            <div class="space-y-4">
                                <label class="text-sm font-bold text-gray-400 uppercase tracking-widest">Minimum Capacity</label>
                                <input id="min-capacity" type="number" min="1" placeholder="e.g. 20" class="w-full p-3 bg-white border border-gray-200 rounded-xl text-sm font-bold outline-none focus:border-brand-dark">
                            </div>

                            <!-- Location Select -->
                            <div class="space-y-4">
                                <label class="text-sm font-bold text-gray-400 uppercase tracking-widest">Location</label>
                                <input id="location-input" type="text" placeholder="Type area/city/location" class="w-full p-3 bg-white border border-gray-200 rounded-xl text-sm font-bold outline-none focus:border-brand-dark">
                                <div class="grid grid-cols-1 gap-3">
                                    <label class="flex items-center p-4 bg-white border border-gray-100 rounded-2xl cursor-pointer hover:border-brand-dark transition-all group">
                                        <input type="checkbox" value="Gadap Town" class="area-filter w-5 h-5 rounded text-brand-dark focus:ring-brand-dark border-gray-300">
                                        <span class="ml-4 text-sm font-bold text-gray-600 group-hover:text-brand-dark">Gadap Town</span>
                                    </label>
                                    <label class="flex items-center p-4 bg-white border border-gray-100 rounded-2xl cursor-pointer hover:border-brand-dark transition-all group">
                                        <input type="checkbox" value="Malir" class="area-filter w-5 h-5 rounded text-brand-dark focus:ring-brand-dark border-gray-300">
                                        <span class="ml-4 text-sm font-bold text-gray-600 group-hover:text-brand-dark">Malir</span>
                                    </label>
                                    <label class="flex items-center p-4 bg-white border border-gray-100 rounded-2xl cursor-pointer hover:border-brand-dark transition-all group">
                                        <input type="checkbox" value="Hawksbay" class="area-filter w-5 h-5 rounded text-brand-dark focus:ring-brand-dark border-gray-300">
                                        <span class="ml-4 text-sm font-bold text-gray-600 group-hover:text-brand-dark">Hawksbay</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Amenities -->
                            <div class="space-y-4">
                                <label class="text-sm font-bold text-gray-400 uppercase tracking-widest">Amenities</label>
                                <div class="grid grid-cols-1 gap-3">
                                    <label class="flex items-center p-4 bg-white border border-gray-100 rounded-2xl cursor-pointer hover:border-brand-dark transition-all group">
                                        <input id="amenity-pool" type="checkbox" class="w-5 h-5 rounded text-brand-dark focus:ring-brand-dark border-gray-300">
                                        <span class="ml-4 text-sm font-bold text-gray-600 group-hover:text-brand-dark">Private Pool</span>
                                    </label>
                                    <label class="flex items-center p-4 bg-white border border-gray-100 rounded-2xl cursor-pointer hover:border-brand-dark transition-all group">
                                        <input id="amenity-ac-rooms" type="checkbox" class="w-5 h-5 rounded text-brand-dark focus:ring-brand-dark border-gray-300">
                                        <span class="ml-4 text-sm font-bold text-gray-600 group-hover:text-brand-dark">AC Rooms</span>
                                    </label>
                                    <label class="flex items-center p-4 bg-white border border-gray-100 rounded-2xl cursor-pointer hover:border-brand-dark transition-all group">
                                        <input id="amenity-bbq" type="checkbox" class="w-5 h-5 rounded text-brand-dark focus:ring-brand-dark border-gray-300">
                                        <span class="ml-4 text-sm font-bold text-gray-600 group-hover:text-brand-dark">BBQ Setup</span>
                                    </label>
                                    <label class="flex items-center p-4 bg-white border border-gray-100 rounded-2xl cursor-pointer hover:border-brand-dark transition-all group">
                                        <input id="amenity-indoor" type="checkbox" class="w-5 h-5 rounded text-brand-dark focus:ring-brand-dark border-gray-300">
                                        <span class="ml-4 text-sm font-bold text-gray-600 group-hover:text-brand-dark">Indoor Games</span>
                                    </label>
                                    <label class="flex items-center p-4 bg-white border border-gray-100 rounded-2xl cursor-pointer hover:border-brand-dark transition-all group">
                                        <input id="amenity-outdoor" type="checkbox" class="w-5 h-5 rounded text-brand-dark focus:ring-brand-dark border-gray-300">
                                        <span class="ml-4 text-sm font-bold text-gray-600 group-hover:text-brand-dark">Outdoor Games</span>
                                    </label>
                                    <label class="flex items-center p-4 bg-white border border-gray-100 rounded-2xl cursor-pointer hover:border-brand-dark transition-all group">
                                        <input id="amenity-security" type="checkbox" class="w-5 h-5 rounded text-brand-dark focus:ring-brand-dark border-gray-300">
                                        <span class="ml-4 text-sm font-bold text-gray-600 group-hover:text-brand-dark">Security Guard</span>
                                    </label>
                                    <label class="flex items-center p-4 bg-white border border-gray-100 rounded-2xl cursor-pointer hover:border-brand-dark transition-all group">
                                        <input id="amenity-verified" type="checkbox" class="w-5 h-5 rounded text-brand-dark focus:ring-brand-dark border-gray-300">
                                        <span class="ml-4 text-sm font-bold text-gray-600 group-hover:text-brand-dark">Verified Only</span>
                                    </label>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <label class="text-sm font-bold text-gray-400 uppercase tracking-widest">Available Date Range</label>
                                <div class="grid grid-cols-2 gap-3">
                                    <input id="check-in" type="date" class="w-full p-3 bg-white border border-gray-200 rounded-xl text-sm font-bold outline-none focus:border-brand-dark">
                                    <input id="check-out" type="date" class="w-full p-3 bg-white border border-gray-200 rounded-xl text-sm font-bold outline-none focus:border-brand-dark">
                                </div>
                            </div>

                            <div class="space-y-3 pt-2">
                                <button id="apply-filters" type="button" class="w-full bg-brand-dark text-white py-3 rounded-xl text-sm font-extrabold">Apply Filters</button>
                                <button id="reset-filters" type="button" class="w-full border border-gray-200 text-gray-600 py-3 rounded-xl text-sm font-bold">Reset Filters</button>
                            </div>
                        </div>
                    </div>
                </aside>

                <!-- Listing Grid -->
                <div class="flex-1">
                    <div class="flex items-center justify-between mb-10">
                        <h2 class="text-2xl font-black text-brand-dark">Available in Karachi <span id="property-count-header" class="text-brand-gold text-lg font-bold ml-2">(0)</span></h2>
                        <div class="flex items-center bg-white p-1 rounded-xl border border-gray-100">
                            <button class="p-2 rounded-lg bg-brand-light text-brand-dark"><i data-lucide="layout-grid" class="w-5 h-5"></i></button>
                            <button class="p-2 rounded-lg text-gray-400"><i data-lucide="list" class="w-5 h-5"></i></button>
                        </div>
                    </div>

                    <div id="property-grid" class="grid grid-cols-1 md:grid-cols-2 gap-10">
                        <!-- Properties will be loaded here -->
                    </div>

                    <!-- Pagination -->
                    <div class="mt-20 flex justify-center items-center gap-3">
                        <button class="w-14 h-14 rounded-2xl bg-white border border-gray-100 flex items-center justify-center font-bold text-gray-400 hover:border-brand-dark hover:text-brand-dark transition-all"><i data-lucide="chevron-left"></i></button>
                        <button class="w-14 h-14 rounded-2xl bg-brand-dark text-white font-bold shadow-xl shadow-brand-dark/20">1</button>
                        <button class="w-14 h-14 rounded-2xl bg-white border border-gray-100 flex items-center justify-center font-bold text-gray-400 hover:border-brand-dark hover:text-brand-dark transition-all"><i data-lucide="chevron-right"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </main>

<style>
    /* Active quick-filter chip: verified listings still sort first via API, but we do not filter them out by default */
    button.filter-chip.active {
        background-color: #064e3b !important;
        color: #fff !important;
        border-color: transparent !important;
    }
    button.filter-chip.active i { color: #fff !important; }
</style>

<script>
        const elements = {
            search: document.getElementById('search-input'),
            minPrice: document.getElementById('min-price'),
            maxPrice: document.getElementById('max-price'),
            minCapacity: document.getElementById('min-capacity'),
            location: document.getElementById('location-input'),
            pool: document.getElementById('amenity-pool'),
            acRooms: document.getElementById('amenity-ac-rooms'),
            bbq: document.getElementById('amenity-bbq'),
            securityGuard: document.getElementById('amenity-security'),
            indoor: document.getElementById('amenity-indoor'),
            outdoor: document.getElementById('amenity-outdoor'),
            verified: document.getElementById('amenity-verified'),
            checkIn: document.getElementById('check-in'),
            checkOut: document.getElementById('check-out'),
            applyBtn: document.getElementById('apply-filters'),
            resetBtn: document.getElementById('reset-filters')
        };
        const quickChips = document.querySelectorAll('[data-quick]');
        const areaFilters = document.querySelectorAll('.area-filter');

        async function fetchProperties() {
            try {
                const params = new URLSearchParams();
                const search = elements.search.value.trim();
                const minPrice = elements.minPrice.value.trim();
                const maxPrice = elements.maxPrice.value.trim();
                const minCapacity = elements.minCapacity.value.trim();
                const location = elements.location.value.trim();
                const checkIn = elements.checkIn.value;
                const checkOut = elements.checkOut.value;
                const selectedAreas = Array.from(areaFilters).filter(cb => cb.checked).map(cb => cb.value);

                if (search) params.set('search', search);
                if (minPrice) params.set('min_price', minPrice);
                if (maxPrice) params.set('max_price', maxPrice);
                if (minCapacity) params.set('min_capacity', minCapacity);
                if (location) params.set('search', location + ' ' + search);
                if (selectedAreas.length) params.set('areas', selectedAreas.join(','));
                if (elements.pool.checked) params.set('has_pool', '1');
                if (elements.acRooms.checked) params.set('ac_rooms', '1');
                if (elements.bbq.checked) params.set('bbq', '1');
                if (elements.indoor.checked) params.set('indoor_games', '1');
                if (elements.outdoor.checked) params.set('outdoor_games', '1');
                if (elements.securityGuard.checked) params.set('security_guard', '1');
                if (elements.verified.checked) params.set('verified', '1');
                if (checkIn && checkOut) {
                    params.set('check_in', checkIn);
                    params.set('check_out', checkOut);
                }

                const response = await fetch(`api/get_properties.php?${params.toString()}`);
                const properties = await response.json();
                
                document.getElementById('property-count-header').innerText = `(${properties.length})`;
                const grid = document.getElementById('property-grid');
                grid.innerHTML = '';

                if (!Array.isArray(properties) || properties.length === 0) {
                    grid.innerHTML = `
                        <div class="md:col-span-2 bg-white border border-gray-100 rounded-3xl p-10 text-center">
                            <p class="text-lg font-bold text-brand-dark mb-2">No farmhouses found</p>
                            <p class="text-gray-500">Try changing filters or search keywords.</p>
                        </div>
                    `;
                    return;
                }

                properties.forEach(prop => {
                    const card = `
                        <div class="bg-white rounded-[40px] overflow-hidden border border-gray-100 shadow-sm hover:shadow-2xl transition-all duration-500 group">
                            <a href="properties_details.php?id=${prop.id}">
                                <div class="relative h-72">
                                    <img src="${prop.main_image}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700" alt="${prop.title}" onerror="this.src='https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&q=80&w=800'">
                                    <div class="absolute top-6 left-6 flex flex-col gap-2">
                                        ${prop.is_verified ? `
                                        <span class="bg-white/95 backdrop-blur-sm px-4 py-1.5 rounded-full text-[10px] font-extrabold text-brand-dark uppercase tracking-widest flex items-center shadow-xl">
                                            <i data-lucide="shield-check" class="w-3.5 h-3.5 mr-1.5 text-brand-accent"></i> Verified
                                        </span>` : ''}
                                    </div>
                                    <div class="absolute bottom-6 right-6">
                                        <button class="w-12 h-12 bg-white/90 backdrop-blur-md rounded-2xl flex items-center justify-center text-gray-400 hover:text-red-500 transition-colors shadow-xl">
                                            <i data-lucide="heart" class="w-6 h-6"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="p-8">
                                    <div class="flex justify-between items-center mb-4">
                                        <span class="text-[10px] font-extrabold text-brand-gold uppercase tracking-[0.2em]">Farmhouse • ${prop.location}</span>
                                        <div class="flex items-center text-sm font-bold bg-brand-light px-2 py-1 rounded-lg">
                                            <i data-lucide="star" class="w-4 h-4 text-brand-gold fill-brand-gold mr-1"></i> ${(parseFloat(prop.rating) || 0).toFixed(1)}
                                        </div>
                                    </div>
                                    <h3 class="text-2xl font-extrabold text-brand-dark mb-3 group-hover:text-brand-gold transition-colors leading-tight">${prop.title}</h3>
                                    <div class="flex flex-wrap gap-4 mb-6">
                                        <div class="flex items-center text-xs font-bold text-gray-400 bg-gray-50 px-3 py-1.5 rounded-full">
                                            <i data-lucide="users" class="w-4 h-4 mr-2 text-brand-dark"></i> ${prop.capacity}+ Guests
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between pt-6 border-t border-gray-50">
                                        <div>
                                            <p class="text-[10px] font-extrabold text-gray-400 uppercase tracking-widest">Starting from</p>
                                            <span class="text-2xl font-black text-brand-dark tracking-tight">Rs. ${Number(prop.weekday_10h_price).toLocaleString()}</span>
                                        </div>
                                        <span class="bg-[#25D366] text-white px-6 py-3 rounded-2xl flex items-center font-bold shadow-lg shadow-green-500/20">
                                            View Details
                                        </span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    `;
                    grid.innerHTML += card;
                });
                lucide.createIcons();
            } catch (error) {
                console.error('Error fetching properties:', error);
            }
        }

        let searchDebounce;
        elements.search.addEventListener('input', () => {
            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(fetchProperties, 300);
        });

        elements.applyBtn.addEventListener('click', fetchProperties);
        elements.resetBtn.addEventListener('click', () => {
            elements.search.value = '';
            elements.minPrice.value = '';
            elements.maxPrice.value = '';
            elements.minCapacity.value = '';
            elements.location.value = '';
            elements.pool.checked = false;
            elements.acRooms.checked = false;
            elements.bbq.checked = false;
            elements.indoor.checked = false;
            elements.outdoor.checked = false;
            elements.securityGuard.checked = false;
            elements.verified.checked = false;
            elements.checkIn.value = '';
            elements.checkOut.value = '';
            areaFilters.forEach(cb => { cb.checked = false; });
            quickChips.forEach(chip => chip.classList.remove('active'));
            document.querySelector('[data-quick="all"]').classList.add('active');
            fetchProperties();
        });

        quickChips.forEach(chip => {
            chip.addEventListener('click', () => {
                quickChips.forEach(c => c.classList.remove('active'));
                chip.classList.add('active');
                const mode = chip.dataset.quick;
                if (mode === 'all') {
                    elements.search.value = '';
                    elements.minPrice.value = '';
                    elements.maxPrice.value = '';
                    elements.minCapacity.value = '';
                    elements.location.value = '';
                    elements.checkIn.value = '';
                    elements.checkOut.value = '';
                    areaFilters.forEach(cb => { cb.checked = false; });
                    elements.pool.checked = false;
                    elements.acRooms.checked = false;
                    elements.bbq.checked = false;
                    elements.indoor.checked = false;
                    elements.outdoor.checked = false;
                    elements.securityGuard.checked = false;
                    elements.verified.checked = false;
                } else if (mode === 'pool') {
                    elements.verified.checked = false;
                    elements.pool.checked = true;
                } else if (mode === 'bbq') {
                    elements.verified.checked = false;
                    elements.bbq.checked = true;
                } else if (mode === 'verified') {
                    elements.verified.checked = true;
                }
                fetchProperties();
            });
        });

        [elements.pool, elements.acRooms, elements.bbq, elements.indoor, elements.outdoor, elements.securityGuard, elements.verified, elements.minPrice, elements.maxPrice, elements.minCapacity, elements.location, elements.checkIn, elements.checkOut].forEach(el => {
            el.addEventListener('change', fetchProperties);
        });
        areaFilters.forEach(cb => cb.addEventListener('change', fetchProperties));

        fetchProperties();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
