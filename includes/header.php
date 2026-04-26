<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmLink - Booking Made Simple | Karachi's #1 Farmhouse Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            dark: '#064e3b', // Deep Nature Green
                            gold: '#d4af37', // Premium Gold
                            accent: '#10b981', // Emerald for buttons
                            light: '#f0fdf4', // Soft Green Tint
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .hero-gradient {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1518780664697-55e3ad937233?auto=format&fit=crop&q=80&w=2000');
            background-size: cover;
            background-position: center;
        }

        .card-shadow {
            transition: all 0.3s ease;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05);
        }

        .card-shadow:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.12);
        }

        .glass-nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
        }

        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #064e3b;
            border-radius: 10px;
        }

        .animate-float {
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-10px);
            }

            100% {
                transform: translateY(0px);
            }
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-900 selection:bg-brand-dark selection:text-white">

    <!-- Navbar -->
    <nav class="fixed w-full z-[100] glass-nav border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20 items-center">
                <!-- Logo -->
                <a href="index.php" class="flex items-center space-x-2 group">
                    <div class="w-11 h-11 bg-brand-dark rounded-2xl flex items-center justify-center transform group-hover:rotate-12 transition-transform">
                        <i data-lucide="tree-pine" class="text-white w-6 h-6"></i>
                    </div>
                    <div class="flex flex-col leading-tight">
                        <span class="text-2xl font-extrabold text-brand-dark tracking-tight">FarmLink</span>
                        <span class="text-[10px] font-bold text-brand-gold tracking-widest uppercase">Premium Booking</span>
                    </div>
                </a>

                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-10">
                    <a href="index.php" class="text-sm font-bold text-brand-dark">Home</a>
                    <a href="property.php" class="text-sm font-semibold text-gray-600 hover:text-brand-dark transition-colors">Farmhouses</a>
                    <a href="about.php" class="text-sm font-semibold text-gray-600 hover:text-brand-dark transition-colors">About</a>
                    <div class="h-6 w-[1px] bg-gray-200"></div>
                    <div id="auth-links" class="flex items-center space-x-4">
                        <a href="./owner/signup.php" class="text-sm font-bold text-brand-dark border-2 border-brand-dark px-6 py-2.5 rounded-2xl hover:bg-brand-dark hover:text-white transition-all">List Property</a>
                        <a href="contact.php" class="bg-brand-dark text-white px-8 py-3 rounded-2xl text-sm font-bold hover:shadow-lg hover:shadow-brand-dark/20 transition-all">Contact Us</a>
                    </div>
                </div>

                <!-- Mobile Menu Button -->
                <div class="md:hidden">
                    <button id="menu-btn" class="p-2 text-gray-600">
                        <i data-lucide="menu" class="w-7 h-7"></i>
                    </button>
                </div>
            </div>
        </div>
        <!-- Mobile Menu -->
        <div id="mobile-menu" class="md:hidden bg-white px-6 py-8 space-y-6 border-b border-gray-100 shadow-2xl absolute top-20 left-0 w-full z-[90] transition-all duration-300 ease-in-out origin-top transform scale-y-0 opacity-0 pointer-events-none">
            <div class="space-y-4">
                <a href="./index.php" class="block text-xl font-bold text-brand-dark hover:text-brand-gold transition-colors">Home</a>
                <a href="./property.php" class="block text-lg font-semibold text-gray-600 hover:text-brand-dark transition-colors">Farmhouses</a>
                <a href="./about.php" class="block text-lg font-semibold text-gray-600 hover:text-brand-dark transition-colors">About</a>
            </div>
            
            <div class="pt-6 border-t border-gray-100 space-y-4">
                <div id="auth-links-mobile" class="space-y-4">
                    <a href="./owner/signup.php" class="block text-lg font-bold text-brand-gold hover:text-brand-dark transition-colors">List Property</a>
                    <a href="./contact.php" class="block">
                        <button class="w-full bg-brand-dark text-white py-4 rounded-2xl font-bold text-lg hover:shadow-lg hover:shadow-brand-dark/20 transition-all active:scale-[0.98]">
                            Contact Us
                        </button>
                    </a>
                </div>
            </div>
        </div>
    </nav>