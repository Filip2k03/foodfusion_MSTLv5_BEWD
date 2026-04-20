<?php 
session_start(); 

// Prevent logged-in users from seeing the public index, redirect to their dashboard
if(isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}

require_once 'config.php';
require_once 'includes/functions.php';
include 'includes/header.php'; 

// 1. Fetch Top 10 Most Liked Recipes (UPGRADED: Now joins the new categories table for dynamic colors!)
$top_recipes = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, u.first_name, u.last_name, COUNT(rl.id) as like_count, 
               c.name as cat_name, c.theme_color as cat_color
        FROM recipes r 
        JOIN users u ON r.user_id = u.id 
        LEFT JOIN categories c ON r.category_id = c.id
        LEFT JOIN recipe_likes rl ON r.id = rl.recipe_id 
        GROUP BY r.id 
        ORDER BY like_count DESC, r.created_at DESC 
        LIMIT 10
    ");
    $top_recipes = $stmt->fetchAll();
} catch (PDOException $e) {
    // Failsafe if tables aren't set up yet
}

// 2. Fetch Latest 3 Resources (Union of Culinary and Educational for the News Feed)
$latest_resources = [];
try {
    $stmt = $pdo->query("
        (SELECT id, title, description, type, image_url, file_url, created_at, 'culinary' as source FROM culinary_resources)
        UNION ALL
        (SELECT id, title, description, type, image_url, file_url, created_at, 'educational' as source FROM educational_resources)
        ORDER BY created_at DESC LIMIT 3
    ");
    $latest_resources = $stmt->fetchAll();
} catch (PDOException $e) {
    // Failsafe if tables aren't set up yet
}

// 3. Fetch Upcoming Events dynamically
$upcoming_events = [];
try {
    $stmt = $pdo->query("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC LIMIT 6");
    $upcoming_events = $stmt->fetchAll();
} catch (PDOException $e) {
    // Failsafe if tables aren't set up yet
}

// 4. Fetch Categories dynamically from the database
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY id ASC");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    // Failsafe if tables aren't set up yet
}
?>

    <!-- Hero Section with Intro to FoodFusion's Mission -->
    <div class="relative bg-orange-600 overflow-hidden">
        <div class="max-w-7xl mx-auto">
            <div class="relative z-10 pb-8 bg-orange-600 sm:pb-16 md:pb-20 lg:max-w-2xl lg:w-full lg:pb-28 xl:pb-32 pt-20 px-4 sm:px-6 lg:px-8">
                <main class="mx-auto max-w-7xl">
                    <div class="sm:text-center lg:text-left text-white">
                        <span class="bg-orange-800 text-orange-100 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide shadow-sm border border-orange-700/50">Our Mission</span>
                        <h1 class="mt-4 text-4xl tracking-tight font-extrabold sm:text-5xl md:text-6xl leading-tight">
                            <span class="block">Promoting Home Cooking</span>
                            <span class="block text-orange-200">& Culinary Creativity</span>
                        </h1>
                        <p class="mt-3 text-base text-orange-50 sm:mt-5 sm:text-lg sm:max-w-xl sm:mx-auto md:mt-5 md:text-xl lg:mx-0 leading-relaxed">
                            FoodFusion is your central hub for sharing recipes, learning culinary tips, and fostering a vibrant community of food enthusiasts. Whether you are a beginner or a seasoned chef, there is a place for you at our table.
                        </p>
                        
                        <!-- Hero Search Bar -->
                        <form action="recipes.php" method="GET" class="mt-8 flex w-full max-w-md mx-auto lg:mx-0">
                            <div class="relative flex-grow">
                                <input type="text" name="search" placeholder="What are you craving today?" required class="w-full pl-5 pr-12 py-4 rounded-l-xl text-gray-900 border-none outline-none focus:ring-4 focus:ring-orange-300 transition shadow-xl font-medium text-base">
                            </div>
                            <button type="submit" class="bg-gray-900 hover:bg-black text-white px-6 py-4 rounded-r-xl transition shadow-xl font-bold flex items-center justify-center transform active:scale-95">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </button>
                        </form>

                        <div class="mt-6 flex flex-wrap justify-center lg:justify-start gap-4">
                            <button onclick="openModal('signupModal')" class="text-sm font-bold text-white hover:text-orange-200 underline transition">
                                Or create an account to share your own &rarr;
                            </button>
                        </div>
                    </div>
                </main>
            </div>
        </div>
        <!-- Right side image for large screens -->
        <div class="lg:absolute lg:inset-y-0 lg:right-0 lg:w-1/2">
            <img class="h-56 w-full object-cover sm:h-72 md:h-96 lg:w-full lg:h-full opacity-90" src="assets/images/foodfusion.png" alt="Cooking with fresh ingredients">
        </div>
    </div>

    <!-- Quick Browse Categories (Dynamically Generated from Database) -->
    <div class="bg-white py-10 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-8">
                <h2 class="text-2xl font-extrabold text-gray-900 tracking-tight">Explore Categories</h2>
            </div>
            <div class="flex overflow-x-auto pb-4 justify-start sm:justify-center gap-4 sm:gap-8 scrollbar-hide snap-x" style="scrollbar-width: none; -ms-overflow-style: none;">
                
                <?php if(!empty($categories)): ?>
                    <?php foreach($categories as $cat): ?>
                        <?php $theme = htmlspecialchars($cat['theme_color']); ?>
                        <a href="recipes.php?category=<?= urlencode($cat['name']) ?>" class="snap-center flex flex-col items-center group min-w-[80px]">
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-<?= $theme ?>-50 text-<?= $theme ?>-500 flex items-center justify-center text-3xl group-hover:bg-<?= $theme ?>-500 group-hover:text-white transition-all shadow-sm group-hover:shadow-lg transform group-hover:-translate-y-1">
                                <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?>"></i>
                            </div>
                            <span class="mt-3 text-sm font-bold text-gray-700 group-hover:text-<?= $theme ?>-600 transition"><?= htmlspecialchars($cat['name']) ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-500 italic">No categories available at the moment.</p>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <!-- Platform Stats Section -->
    <div class="bg-gray-900 border-b border-gray-800">
        <div class="max-w-7xl mx-auto py-12 px-4 sm:py-16 sm:px-6 lg:px-8 lg:py-16">
            <div class="max-w-4xl mx-auto text-center">
                <h2 class="text-3xl font-extrabold text-white sm:text-4xl">Trusted by home chefs worldwide</h2>
                <p class="mt-3 text-xl text-gray-400 sm:mt-4">Join a rapidly growing community of passionate food lovers.</p>
            </div>
            <dl class="mt-10 text-center sm:max-w-3xl sm:mx-auto sm:grid sm:grid-cols-3 sm:gap-8 text-white">
                <div class="flex flex-col mb-10 sm:mb-0">
                    <dt class="order-2 mt-2 text-lg leading-6 font-medium text-gray-400">Recipes Shared</dt>
                    <dd class="order-1 text-5xl font-extrabold text-orange-500">10k+</dd>
                </div>
                <div class="flex flex-col mb-10 sm:mb-0">
                    <dt class="order-2 mt-2 text-lg leading-6 font-medium text-gray-400">Active Members</dt>
                    <dd class="order-1 text-5xl font-extrabold text-orange-500">50k+</dd>
                </div>
                <div class="flex flex-col">
                    <dt class="order-2 mt-2 text-lg leading-6 font-medium text-gray-400">Video Tutorials</dt>
                    <dd class="order-1 text-5xl font-extrabold text-orange-500">250+</dd>
                </div>
            </dl>
        </div>
    </div>

    <!-- Integrated News Feed: Latest Resources & Trends -->
    <div class="py-16 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-end mb-10">
                <div class="text-center md:text-left">
                    <h2 class="text-3xl font-extrabold text-gray-900 border-l-4 border-orange-500 pl-4">Latest Resources & Trends</h2>
                    <p class="mt-2 text-gray-500 ml-4 hidden md:block">Stay up to date with the latest from the FoodFusion kitchen and green initiatives.</p>
                </div>
                <a href="culinary_resources.php" class="hidden md:block text-orange-600 font-bold hover:underline">View All Resources &rarr;</a>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php if(!empty($latest_resources)): ?>
                    <?php foreach($latest_resources as $resource): ?>
                        <?php 
                            $is_green = $resource['source'] == 'educational';
                            $theme_color = $is_green ? 'green' : 'orange';
                            $link_page = $is_green ? 'educational_resources.php' : 'culinary_resources.php';
                            $badge_text = $is_green ? 'Sustainability' : 'Culinary Guide';
                        ?>
                        <!-- Dynamic Resource Card -->
                        <div class="bg-white rounded-2xl shadow-sm hover:shadow-xl transition duration-300 border border-gray-100 overflow-hidden group flex flex-col">
                            <div class="relative h-56 overflow-hidden bg-gray-900">
                                <img class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500 opacity-90" src="<?= htmlspecialchars($resource['image_url'] ?? 'https://images.unsplash.com/photo-1556910103-1c02745aae4d?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80') ?>" alt="<?= htmlspecialchars($resource['title']) ?>">
                                <div class="absolute top-4 left-4 bg-<?= $theme_color ?>-500 text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide shadow-md">
                                    <i class="fa-solid <?= $is_green ? 'fa-leaf' : 'fa-book-open' ?> mr-1"></i> <?= $badge_text ?>
                                </div>
                                <div class="absolute top-4 right-4 bg-white text-gray-800 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide shadow-md">
                                    <?= htmlspecialchars($resource['type']) ?>
                                </div>
                            </div>
                            <div class="p-6 flex flex-col flex-grow">
                                <p class="text-sm text-gray-500 mb-2"><i class="fa-regular fa-calendar mr-1"></i> Published: <?= date("M j, Y", strtotime($resource['created_at'])) ?></p>
                                <h3 class="text-xl font-bold text-gray-900 mb-3 group-hover:text-<?= $theme_color ?>-600 transition line-clamp-2"><?= htmlspecialchars($resource['title']) ?></h3>
                                <p class="text-gray-600 line-clamp-3 mb-4 flex-grow"><?= htmlspecialchars($resource['description']) ?></p>
                                <a href="<?= $link_page ?>" class="mt-auto inline-block text-<?= $theme_color ?>-600 font-bold hover:text-<?= $theme_color ?>-800 transition">Explore &rarr;</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-span-3 text-center py-10 bg-white rounded-2xl border border-dashed border-gray-300">
                        <i class="fa-solid fa-newspaper text-4xl text-gray-300 mb-3"></i>
                        <p class="text-gray-500">No recent articles found. Check out our resources pages directly!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="mt-6 text-center md:hidden">
                <a href="culinary_resources.php" class="text-orange-600 font-bold hover:underline">View All Resources &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Top 10 Most Loved Recipes -->
    <?php if(!empty($top_recipes)): ?>
    <div class="py-16 bg-white border-t border-gray-100 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-end mb-8">
                <div>
                    <h2 class="text-3xl font-extrabold text-gray-900 border-l-4 border-red-500 pl-4">Top 10 Most Loved Recipes</h2>
                    <p class="mt-2 text-gray-500 ml-4 hidden md:block">The highest-rated dishes crafted by our community.</p>
                </div>
                <!-- Carousel Navigation -->
                <div class="flex space-x-3">
                    <button id="scrollLeftTop" class="bg-gray-100 hover:bg-red-500 hover:text-white text-gray-600 w-10 h-10 rounded-full flex items-center justify-center transition shadow-sm"><i class="fa-solid fa-chevron-left"></i></button>
                    <button id="scrollRightTop" class="bg-gray-100 hover:bg-red-500 hover:text-white text-gray-600 w-10 h-10 rounded-full flex items-center justify-center transition shadow-sm"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </div>

            <div id="topRecipesCarousel" class="flex overflow-x-auto space-x-6 pb-8 pt-2 snap-x scroll-smooth" style="scrollbar-width: none; -ms-overflow-style: none;">
                <?php $rank = 1; foreach($top_recipes as $recipe): ?>
                    <?php 
                        // Use the new dynamic category color from the database, fallback to orange if missing
                        $cat_theme = htmlspecialchars($recipe['cat_color'] ?? 'orange'); 
                        $cat_name = htmlspecialchars($recipe['cat_name'] ?? $recipe['category'] ?? 'Uncategorized');
                    ?>
                    <div class="snap-center shrink-0 w-80 sm:w-96 bg-gray-50 rounded-2xl border border-gray-200 shadow-sm hover:shadow-xl transition duration-300 flex flex-col relative group overflow-hidden cursor-pointer" onclick="openModal('loginModal')">
                        <!-- Ranking Badge -->
                        <div class="absolute top-0 left-0 bg-red-500 text-white font-extrabold py-2 px-4 rounded-br-2xl z-10 shadow-md">
                            #<?= $rank++ ?>
                        </div>
                        <div class="relative h-48 block overflow-hidden bg-gray-200">
                            <?php if(!empty($recipe['image_url'])): ?>
                                <img src="<?= htmlspecialchars($recipe['image_url']) ?>" alt="<?= htmlspecialchars($recipe['title']) ?>" class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-gray-400 group-hover:scale-105 transition duration-500">
                                    <i class="fa-solid fa-utensils text-5xl"></i>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Likes Badge -->
                            <div class="absolute top-3 right-3 bg-white/95 backdrop-blur px-3 py-1.5 rounded-full text-xs font-bold text-gray-800 shadow flex items-center">
                                <i class="fa-solid fa-heart text-red-500 mr-1.5 text-sm"></i> <?= $recipe['like_count'] ?> Likes
                            </div>
                            
                            <!-- Overlay CTA for non-logged in users -->
                            <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm opacity-0 group-hover:opacity-100 transition duration-300 flex flex-col items-center justify-center text-white">
                                <i class="fa-solid fa-lock text-3xl mb-2"></i>
                                <span class="font-bold text-sm mt-2">Log in to view recipe</span>
                            </div>
                        </div>
                        <div class="p-5 flex-grow flex flex-col">
                            <span class="text-xs font-bold text-<?= $cat_theme ?>-600 uppercase tracking-wider mb-1"><?= $cat_name ?></span>
                            <h3 class="text-xl font-bold text-gray-900 leading-tight group-hover:text-red-600 transition line-clamp-1 mb-2"><?= htmlspecialchars($recipe['title']) ?></h3>
                            <p class="text-gray-600 text-sm flex-grow line-clamp-2 mb-4"><?= htmlspecialchars($recipe['description']) ?></p>
                            <div class="mt-auto border-t border-gray-100 pt-4 flex items-center justify-between text-sm text-gray-500">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-gray-200 text-gray-700 rounded-full flex items-center justify-center font-bold text-xs mr-2 shadow-sm border border-gray-300">
                                        <?= strtoupper(substr($recipe['first_name'], 0, 1)) ?>
                                    </div>
                                    <span class="font-medium"><?= htmlspecialchars($recipe['first_name']) ?></span>
                                </div>
                                <span class="bg-gray-200 text-gray-700 px-2 py-1 rounded text-xs font-bold"><i class="fa-solid fa-fire text-orange-500 mr-1"></i> <?= htmlspecialchars($recipe['difficulty']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Community Testimonials -->
    <div class="py-16 bg-white border-y border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-extrabold text-center text-gray-900 mb-12">What Our Community Says</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-orange-50 p-8 rounded-3xl relative shadow-sm border border-orange-100">
                    <i class="fa-solid fa-quote-left text-4xl text-orange-200 absolute top-4 left-4"></i>
                    <p class="text-gray-700 italic relative z-10 pt-4">"FoodFusion completely transformed how I cook. The community cookbook gave me the confidence to step away from takeaways and start experimenting!"</p>
                    <div class="mt-6 flex items-center">
                        <div class="w-10 h-10 bg-orange-600 text-white rounded-full flex items-center justify-center font-bold mr-3 shadow-md">JD</div>
                        <span class="font-bold text-gray-900">Jane D.</span>
                    </div>
                </div>
                <div class="bg-gray-50 p-8 rounded-3xl relative shadow-sm border border-gray-200">
                    <i class="fa-solid fa-quote-left text-4xl text-gray-200 absolute top-4 left-4"></i>
                    <p class="text-gray-700 italic relative z-10 pt-4">"I love the green initiative educational resources. I've learned so much about sustainable cooking that I've applied to my own kitchen."</p>
                    <div class="mt-6 flex items-center">
                        <div class="w-10 h-10 bg-gray-900 text-white rounded-full flex items-center justify-center font-bold mr-3 shadow-md">MR</div>
                        <span class="font-bold text-gray-900">Mark R.</span>
                    </div>
                </div>
                <div class="bg-orange-50 p-8 rounded-3xl relative shadow-sm border border-orange-100">
                    <i class="fa-solid fa-quote-left text-4xl text-orange-200 absolute top-4 left-4"></i>
                    <p class="text-gray-700 italic relative z-10 pt-4">"The UI is so beautiful and easy to use. Being able to save recipes directly to my wishlist makes meal prepping incredibly easy!"</p>
                    <div class="mt-6 flex items-center">
                        <div class="w-10 h-10 bg-orange-600 text-white rounded-full flex items-center justify-center font-bold mr-3 shadow-md">SL</div>
                        <span class="font-bold text-gray-900">Sarah L.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Carousel: Upcoming Cooking Events (Dynamically Fetched from DB) -->
    <div class="py-16 bg-gray-50 border-t border-gray-100 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-end mb-8">
                <div>
                    <h2 class="text-3xl font-extrabold text-gray-900 border-l-4 border-orange-500 pl-4">Upcoming Cooking Events</h2>
                    <p class="mt-2 text-gray-500 ml-4 hidden md:block">Join our live workshops, webinars, and community contests.</p>
                </div>
                <!-- Carousel Navigation Controls -->
                <div class="flex space-x-3">
                    <button id="scrollLeft" class="bg-gray-200 hover:bg-orange-600 hover:text-white text-gray-700 w-10 h-10 rounded-full flex items-center justify-center transition shadow-sm"><i class="fa-solid fa-chevron-left"></i></button>
                    <button id="scrollRight" class="bg-gray-200 hover:bg-orange-600 hover:text-white text-gray-700 w-10 h-10 rounded-full flex items-center justify-center transition shadow-sm"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </div>
            
            <!-- Carousel Container (Ticket Layout) -->
            <div id="eventCarousel" class="flex overflow-x-auto space-x-6 pb-8 pt-2 snap-x scroll-smooth" style="scrollbar-width: none; -ms-overflow-style: none;">
                <?php if(!empty($upcoming_events)): ?>
                    <?php foreach($upcoming_events as $event): ?>
                        <div class="snap-center shrink-0 w-80 sm:w-[420px] bg-white rounded-3xl border border-gray-100 shadow-sm hover:shadow-xl transition duration-300 flex flex-col overflow-hidden group relative">
                            
                            <div class="flex h-full">
                                <!-- Date Ticket Stub (Left Side) -->
                                <div class="bg-orange-50 px-6 py-8 flex flex-col justify-center items-center border-r border-dashed border-gray-300 w-1/3 min-w-[100px] shrink-0 group-hover:bg-orange-100 transition duration-300 relative">
                                    <!-- Ticket notches -->
                                    <div class="w-4 h-4 bg-gray-50 rounded-full absolute -top-2 -right-2 border-b border-l border-gray-100"></div>
                                    <div class="w-4 h-4 bg-gray-50 rounded-full absolute -bottom-2 -right-2 border-t border-l border-gray-100"></div>
                                    
                                    <span class="text-orange-600 font-bold uppercase tracking-widest text-sm mb-1"><?= date("M", strtotime($event['event_date'])) ?></span>
                                    <span class="text-4xl font-extrabold text-gray-900 mb-1"><?= date("d", strtotime($event['event_date'])) ?></span>
                                    <span class="text-gray-500 text-xs font-bold uppercase"><?= date("Y", strtotime($event['event_date'])) ?></span>
                                </div>

                                <!-- Event Details (Right Side) -->
                                <div class="p-6 flex flex-col flex-grow relative overflow-hidden">
                                    <div class="absolute top-2 right-4 opacity-10 group-hover:opacity-20 transition duration-300 transform group-hover:scale-110">
                                        <i class="fa-solid <?= htmlspecialchars($event['icon'] ?? 'fa-calendar') ?> text-6xl <?= htmlspecialchars($event['icon_color'] ?? 'text-orange-500') ?>"></i>
                                    </div>
                                    
                                    <span class="text-[10px] font-bold px-2.5 py-1 rounded bg-gray-100 text-gray-600 self-start mb-3 uppercase tracking-widest relative z-10"><?= htmlspecialchars($event['type']) ?></span>
                                    
                                    <h3 class="text-lg sm:text-xl font-extrabold text-gray-900 mb-2 leading-tight relative z-10 group-hover:text-orange-600 transition"><?= htmlspecialchars($event['title']) ?></h3>
                                    <p class="text-gray-500 text-sm mb-5 line-clamp-2 relative z-10"><?= htmlspecialchars($event['description']) ?></p>
                                    
                                    <div class="mt-auto pt-4 border-t border-gray-100 flex justify-between items-center relative z-10">
                                        <span class="text-xs font-bold text-gray-400 uppercase tracking-widest flex items-center"><i class="fa-regular fa-clock mr-1.5 text-gray-400"></i> <?= htmlspecialchars($event['event_time']) ?></span>
                                        <a href="<?= htmlspecialchars($event['link_url'] ?? 'contact.php') ?>" class="text-orange-600 font-bold text-sm hover:text-orange-800 transition flex items-center">RSVP <i class="fa-solid fa-arrow-right ml-1 text-xs"></i></a>
                                    </div>
                                </div>
                            </div>

                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="w-full text-center py-16 border border-dashed border-gray-300 rounded-3xl bg-white shadow-sm">
                        <i class="fa-regular fa-calendar-xmark text-6xl text-gray-300 mb-4"></i>
                        <h3 class="text-xl font-extrabold text-gray-900 mb-2">No upcoming events</h3>
                        <p class="text-gray-500 font-medium">We are currently planning our next culinary events. Check back soon!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Newsletter CTA -->
    <div class="bg-gray-900 py-20 relative overflow-hidden">
        <!-- Decorator elements -->
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-orange-500 rounded-full blur-[80px] opacity-30"></div>
        <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-green-500 rounded-full blur-[80px] opacity-30"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10">
            <h2 class="text-3xl sm:text-4xl font-extrabold text-white mb-4">Never miss a recipe.</h2>
            <p class="text-gray-400 mb-10 max-w-2xl mx-auto text-lg">Get our best tips, trend reports, and top-rated recipes sent directly to your inbox every Friday.</p>
            <form class="max-w-xl mx-auto flex flex-col sm:flex-row gap-3 bg-white p-2 rounded-2xl shadow-lg">
                <input type="email" placeholder="Enter your email address..." required class="flex-grow px-5 py-4 rounded-xl border-none outline-none text-gray-800 font-medium bg-transparent">
                <button type="button" onclick="alert('Subscribed successfully!')" class="bg-orange-600 text-white font-bold px-8 py-4 rounded-xl hover:bg-orange-700 transition shadow-md w-full sm:w-auto mt-2 sm:mt-0 transform hover:-translate-y-0.5">Subscribe</button>
            </form>
        </div>
    </div>

    <script>
        // Custom Carousel Scroll Logic for Events
        const eventCarousel = document.getElementById('eventCarousel');
        const scrollAmount = 400; 

        if (eventCarousel) {
            document.getElementById('scrollLeft').addEventListener('click', () => {
                eventCarousel.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
            });

            document.getElementById('scrollRight').addEventListener('click', () => {
                eventCarousel.scrollBy({ left: scrollAmount, behavior: 'smooth' });
            });
        }

        // Custom Carousel Scroll Logic for Top Recipes
        const topCarousel = document.getElementById('topRecipesCarousel');
        if (topCarousel) {
            document.getElementById('scrollLeftTop').addEventListener('click', () => {
                topCarousel.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
            });

            document.getElementById('scrollRightTop').addEventListener('click', () => {
                topCarousel.scrollBy({ left: scrollAmount, behavior: 'smooth' });
            });
        }

        // Hide scrollbar but keep functionality (CSS trick for Webkit)
        const style = document.createElement('style');
        style.innerHTML = `
            #eventCarousel::-webkit-scrollbar, 
            #topRecipesCarousel::-webkit-scrollbar {
                display: none;
            }
        `;
        document.head.appendChild(style);

        // Auto-trigger Login Modal if redirected from a protected page
        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('login') && urlParams.get('login') === 'required') {
                // Add a small timeout so the UI settles before popping up
                setTimeout(() => {
                    if (typeof openModal === 'function') {
                        openModal('loginModal');
                    }
                }, 300);
                
                // Clean up the URL so it doesn't keep showing on refresh
                window.history.replaceState({}, document.title, "index.php");
            }
        });
    </script>

<?php include 'includes/footer.php'; ?>