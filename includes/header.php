<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>FoodFusion</title>
    <!-- Using Tailwind CSS for Dynamic, Modern UI/UX -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .modal { display: none; }
        .modal.active { display: flex; }
        /* Prevent scroll snapping issues when mobile menu is open */
        body.menu-open { overflow: hidden; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans flex flex-col min-h-screen relative pb-24 md:pb-0">

    <!-- TOP NAVIGATION BAR (Desktop & Mobile Minimal) -->
    <nav class="bg-white shadow-sm border-b border-gray-100 sticky top-0 z-[60]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                
                <!-- Logo -->
                <div class="flex-shrink-0 flex items-center">
                    <a href="<?= isset($_SESSION['user_id']) ? 'landing.php' : 'index.php' ?>" class="text-2xl font-extrabold text-orange-600 tracking-tight">
                        <i class="fa-solid fa-utensils mr-2"></i>FoodFusion
                    </a>
                </div>
                
                <!-- Desktop Links (Hidden on Mobile < 768px) -->
                <div class="hidden md:flex space-x-6 items-center">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="landing.php" class="text-gray-600 hover:text-orange-600 px-3 py-2 rounded-md font-bold transition">Dashboard</a>
                    <?php else: ?>
                        <a href="index.php" class="text-gray-600 hover:text-orange-600 px-3 py-2 rounded-md font-bold transition">Home</a>
                    <?php endif; ?>
                    
                    <a href="about.php" class="text-gray-600 hover:text-orange-600 px-3 py-2 rounded-md font-bold transition">About Us</a>
                    <a href="recipes.php" class="text-gray-600 hover:text-orange-600 px-3 py-2 rounded-md font-bold transition">Recipes</a>
                    <a href="community.php" class="text-gray-600 hover:text-orange-600 px-3 py-2 rounded-md font-bold transition">Community</a>
                    
                    <!-- Dropdown for Resources -->
                    <div class="relative group">
                        <button class="text-gray-600 hover:text-orange-600 px-3 py-2 rounded-md font-bold inline-flex items-center transition">
                            Resources <i class="fa-solid fa-chevron-down ml-1 text-xs"></i>
                        </button>
                        <div class="absolute left-0 mt-2 w-56 bg-white border border-gray-100 rounded-2xl shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 overflow-hidden">
                            <a href="culinary_resources.php" class="block px-5 py-3 text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600"><i class="fa-solid fa-book-open text-orange-400 mr-2"></i> Culinary Guides</a>
                            <a href="educational_resources.php" class="block px-5 py-3 text-sm font-semibold text-gray-700 hover:bg-green-50 hover:text-green-600 border-t border-gray-50"><i class="fa-solid fa-leaf text-green-500 mr-2"></i> Green Initiative</a>
                        </div>
                    </div>
                </div>

                <!-- User Actions (Desktop & Mobile) -->
                <div class="flex items-center">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        
                        <!-- Desktop User Dropdown -->
                        <div class="hidden md:block relative group mr-4">
                            <button class="flex items-center text-gray-700 font-bold hover:text-orange-600 transition">
                                <div class="w-9 h-9 bg-orange-100 text-orange-600 rounded-full flex items-center justify-center mr-2 border-2 border-orange-200">
                                    <?= strtoupper(substr($_SESSION['first_name'], 0, 1)) ?>
                                </div>
                                <?= htmlspecialchars($_SESSION['first_name']) ?> <i class="fa-solid fa-chevron-down ml-1 text-xs"></i>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white border border-gray-100 rounded-2xl shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 overflow-hidden">
                                <a href="profile.php" class="block px-4 py-3 text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600"><i class="fa-regular fa-user mr-2"></i>My Profile</a>
                                <a href="community.php" class="block px-4 py-3 text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600 border-t border-gray-50"><i class="fa-solid fa-cloud-arrow-up mr-2"></i>Upload Recipe</a>
                                <a href="logout.php" class="block px-4 py-3 text-sm font-semibold text-red-600 hover:bg-red-50 border-t border-gray-50"><i class="fa-solid fa-right-from-bracket mr-2"></i>Logout</a>
                            </div>
                        </div>

                        <!-- Mobile User Avatar (Mini) -->
                        <div class="md:hidden">
                            <a href="profile.php" class="w-9 h-9 bg-orange-100 text-orange-600 rounded-full flex items-center justify-center border-2 border-orange-200 font-bold shadow-sm">
                                <?= strtoupper(substr($_SESSION['first_name'], 0, 1)) ?>
                            </a>
                        </div>

                    <?php else: ?>
                        
                        <!-- Desktop Login/Signup -->
                        <div class="hidden md:flex">
                            <button onclick="openModal('loginModal')" class="bg-gray-100 hover:bg-gray-200 text-gray-900 px-5 py-2.5 rounded-xl text-sm font-bold transition mr-3">Log In</button>
                            <button onclick="openModal('signupModal')" class="bg-orange-600 hover:bg-orange-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-orange-600/30 transition transform hover:-translate-y-0.5">Join Us</button>
                        </div>

                        <!-- Mobile Login Button (Mini) -->
                        <div class="md:hidden">
                            <button onclick="openModal('loginModal')" class="bg-orange-600 text-white w-9 h-9 rounded-full flex items-center justify-center text-sm shadow-md">
                                <i class="fa-solid fa-user"></i>
                            </button>
                        </div>

                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- ========================================== -->
    <!-- MOBILE APP-LIKE FLOATING BOTTOM NAVIGATION -->
    <!-- Perfect for 425px screens (Mobile L)       -->
    <!-- ========================================== -->
    
    <?php $current_page = basename($_SERVER['PHP_SELF']); ?>

    <nav class="md:hidden fixed bottom-4 left-4 right-4 bg-gray-900/95 backdrop-blur-xl text-white rounded-2xl shadow-[0_15px_40px_rgba(0,0,0,0.4)] z-[90] flex justify-around items-center px-2 py-3 border border-gray-800 transition-all">
        
        <a href="<?= isset($_SESSION['user_id']) ? 'landing.php' : 'index.php' ?>" class="flex flex-col items-center justify-center w-16 group transition">
            <div class="<?= ($current_page == 'index.php' || $current_page == 'landing.php') ? 'text-orange-500 scale-110' : 'text-gray-400 group-hover:text-white' ?> transition transform duration-200 ease-out">
                <i class="fa-solid fa-house text-xl mb-1"></i>
            </div>
            <span class="text-[9px] font-extrabold uppercase tracking-widest <?= ($current_page == 'index.php' || $current_page == 'landing.php') ? 'text-orange-500' : 'text-gray-500 group-hover:text-gray-300' ?>">Home</span>
        </a>

        <a href="recipes.php" class="flex flex-col items-center justify-center w-16 group transition">
            <div class="<?= ($current_page == 'recipes.php' || $current_page == 'recipe_detail.php') ? 'text-orange-500 scale-110' : 'text-gray-400 group-hover:text-white' ?> transition transform duration-200 ease-out">
                <i class="fa-solid fa-book-open text-xl mb-1"></i>
            </div>
            <span class="text-[9px] font-extrabold uppercase tracking-widest <?= ($current_page == 'recipes.php' || $current_page == 'recipe_detail.php') ? 'text-orange-500' : 'text-gray-500 group-hover:text-gray-300' ?>">Recipes</span>
        </a>

        <a href="community.php" class="flex flex-col items-center justify-center w-16 group transition">
            <div class="<?= ($current_page == 'community.php') ? 'text-orange-500 scale-110' : 'text-gray-400 group-hover:text-white' ?> transition transform duration-200 ease-out">
                <i class="fa-solid fa-users text-xl mb-1"></i>
            </div>
            <span class="text-[9px] font-extrabold uppercase tracking-widest <?= ($current_page == 'community.php') ? 'text-orange-500' : 'text-gray-500 group-hover:text-gray-300' ?>">Social</span>
        </a>

        <!-- Toggle Mobile Menu Button -->
        <button onclick="toggleMobileMenu()" id="mobileMenuBtn" class="flex flex-col items-center justify-center w-16 group transition">
            <div class="text-gray-400 group-hover:text-white transition transform duration-200 ease-out" id="mobileMenuIconWrapper">
                <i class="fa-solid fa-bars text-xl mb-1" id="mobileMenuIcon"></i>
            </div>
            <span class="text-[9px] font-extrabold uppercase tracking-widest text-gray-500 group-hover:text-gray-300" id="mobileMenuText">More</span>
        </button>

    </nav>

    <!-- MOBILE FULL-SCREEN MENU OVERLAY -->
    <!-- Activated by the "More" button  -->
    <div id="mobileMenuOverlay" class="fixed inset-0 bg-white/95 backdrop-blur-lg z-[80] transform translate-y-full transition-transform duration-300 md:hidden flex flex-col pt-24 px-8 pb-32 overflow-y-auto">
        
        <div class="mb-10">
            <h2 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-5">Discover</h2>
            <div class="flex flex-col space-y-4">
                <a href="about.php" class="text-3xl font-extrabold text-gray-900 hover:text-orange-600 transition">About Us</a>
                <a href="contact.php" class="text-3xl font-extrabold text-gray-900 hover:text-orange-600 transition">Contact Us</a>
            </div>
        </div>
        
        <div class="mb-10">
            <h2 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-5">Resources</h2>
            <div class="flex flex-col space-y-5">
                <a href="culinary_resources.php" class="flex items-center text-xl font-bold text-gray-800"><div class="w-12 h-12 bg-orange-50 text-orange-500 rounded-xl flex items-center justify-center mr-4"><i class="fa-solid fa-utensils"></i></div> Culinary Guides</a>
                <a href="educational_resources.php" class="flex items-center text-xl font-bold text-gray-800"><div class="w-12 h-12 bg-green-50 text-green-500 rounded-xl flex items-center justify-center mr-4"><i class="fa-solid fa-leaf"></i></div> Green Initiative</a>
            </div>
        </div>

        <?php if(!isset($_SESSION['user_id'])): ?>
            <div class="mt-auto grid grid-cols-2 gap-4">
                <button onclick="openModal('loginModal'); toggleMobileMenu();" class="bg-gray-100 text-gray-900 font-bold py-4 rounded-2xl transition">Log In</button>
                <button onclick="openModal('signupModal'); toggleMobileMenu();" class="bg-orange-600 text-white font-bold py-4 rounded-2xl shadow-lg shadow-orange-600/30 transition">Join Us</button>
            </div>
        <?php else: ?>
            <div class="mt-auto pt-6 border-t border-gray-200">
                <a href="profile.php" class="flex items-center justify-between bg-gray-50 p-4 rounded-2xl mb-4 border border-gray-100">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-orange-100 text-orange-600 rounded-full flex items-center justify-center font-bold mr-3">
                            <?= strtoupper(substr($_SESSION['first_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 font-medium">Logged in as</p>
                            <p class="font-bold text-gray-900"><?= htmlspecialchars($_SESSION['first_name']) ?></p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-gray-300"></i>
                </a>

                <a href="logout.php" class="flex items-center justify-center w-full bg-red-50 text-red-600 font-bold py-4 rounded-2xl transition">
                    <i class="fa-solid fa-right-from-bracket mr-2"></i> Log Out
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Logic for sliding up the Mobile Menu
        let isMobileMenuOpen = false;
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenuOverlay');
            const icon = document.getElementById('mobileMenuIcon');
            const iconWrapper = document.getElementById('mobileMenuIconWrapper');
            const text = document.getElementById('mobileMenuText');
            
            isMobileMenuOpen = !isMobileMenuOpen;
            
            if (isMobileMenuOpen) {
                // Slide up
                menu.classList.remove('translate-y-full');
                document.body.classList.add('menu-open');
                
                // Change Icon to Close
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-xmark');
                iconWrapper.classList.add('text-orange-500', 'scale-110');
                text.classList.add('text-orange-500');
                text.innerText = 'Close';
            } else {
                // Slide down
                menu.classList.add('translate-y-full');
                document.body.classList.remove('menu-open');
                
                // Change Icon to Bars
                icon.classList.remove('fa-xmark');
                icon.classList.add('fa-bars');
                iconWrapper.classList.remove('text-orange-500', 'scale-110');
                text.classList.remove('text-orange-500');
                text.innerText = 'More';
            }
        }
    </script>
    
    <!-- Main Content Wrapper -->
    <main class="flex-grow">