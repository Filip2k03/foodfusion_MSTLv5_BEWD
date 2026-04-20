<?php 
session_start(); 

// Redirect to login if user is NOT authenticated
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php?login=required");
    exit();
}

require_once 'config.php';
include 'includes/header.php'; 

$user_id = $_SESSION['user_id'];

// 1. Fetch Trending Community Feed
$recent_recipes = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, u.first_name, u.last_name, COUNT(rl.id) as like_count,
               c.name as cat_name, c.theme_color as cat_color
        FROM recipes r 
        JOIN users u ON r.user_id = u.id 
        LEFT JOIN categories c ON r.category_id = c.id
        LEFT JOIN recipe_likes rl ON r.id = rl.recipe_id 
        GROUP BY r.id 
        ORDER BY r.created_at DESC 
        LIMIT 6
    ");
    $recent_recipes = $stmt->fetchAll();
} catch (PDOException $e) {}

// 2. Fetch User's Saved Recipes (Wishlist)
$saved_recipes = [];
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.first_name, u.last_name, COUNT(rl.id) as like_count,
               c.name as cat_name, c.theme_color as cat_color
        FROM wishlists w
        JOIN recipes r ON w.recipe_id = r.id
        JOIN users u ON r.user_id = u.id
        LEFT JOIN categories c ON r.category_id = c.id
        LEFT JOIN recipe_likes rl ON r.id = rl.recipe_id 
        WHERE w.user_id = ?
        GROUP BY r.id
        ORDER BY w.added_at DESC
        LIMIT 6
    ");
    $stmt->execute([$user_id]);
    $saved_recipes = $stmt->fetchAll();
} catch (PDOException $e) {}

// 3. Calculate User Stats
$my_recipe_count = 0;
$my_saved_count = 0;
$my_total_likes = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM recipes WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $my_recipe_count = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlists WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $my_saved_count = $stmt->fetchColumn();
    
    // Optional: Calculate total likes received on their recipes
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM recipe_likes rl JOIN recipes r ON rl.recipe_id = r.id WHERE r.user_id = ?");
    $stmt->execute([$user_id]);
    $my_total_likes = $stmt->fetchColumn();
} catch (PDOException $e) {}

// 4. NEW: Fetch Latest Resources (Culinary & Educational)
$latest_resources = [];
try {
    $stmt = $pdo->query("
        (SELECT id, title, description, type, image_url, file_url, created_at, 'culinary' as source FROM culinary_resources)
        UNION ALL
        (SELECT id, title, description, type, image_url, file_url, created_at, 'educational' as source FROM educational_resources)
        ORDER BY created_at DESC LIMIT 3
    ");
    $latest_resources = $stmt->fetchAll();
} catch (PDOException $e) {}

// 5. NEW: Fetch Upcoming Events dynamically
$upcoming_events = [];
try {
    $stmt = $pdo->query("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC LIMIT 6");
    $upcoming_events = $stmt->fetchAll();
} catch (PDOException $e) {}
?>

<div class="bg-gray-50 min-h-screen pb-24 md:pb-12 flex flex-col">
    
    <!-- Hero Section -->
    <div class="relative bg-orange-600 overflow-hidden pt-12 pb-24 md:pt-20 md:pb-32">
        <div class="absolute inset-0 opacity-20">
            <img src="https://images.unsplash.com/photo-1556910103-1c02745aae4d?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80" alt="Kitchen Background" class="w-full h-full object-cover">
        </div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 flex flex-col md:flex-row items-center justify-between">
            <div class="text-center md:text-left text-white md:w-2/3">
                <span class="bg-orange-800 text-orange-100 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide shadow-sm border border-orange-700/50">My Dashboard</span>
                <h1 class="mt-4 text-4xl tracking-tight font-extrabold sm:text-5xl md:text-6xl leading-tight">
                    Welcome back, <br class="hidden sm:block">
                    <span class="text-orange-200"><?= htmlspecialchars($_SESSION['first_name']) ?>! <span class="wave inline-block">👋</span></span>
                </h1>
                <p class="mt-4 text-lg text-orange-50 max-w-2xl mx-auto md:mx-0 leading-relaxed">
                    Your kitchen awaits. You have published <strong class="text-white"><?= $my_recipe_count ?></strong> recipes and saved <strong class="text-white"><?= $my_saved_count ?></strong> to your personal wishlist!
                </p>
                <div class="mt-8 flex flex-col sm:flex-row justify-center md:justify-start gap-4">
                    <button onclick="openUploadModal()" class="w-full sm:w-auto flex items-center justify-center px-8 py-3 border border-transparent text-base font-bold rounded-xl text-orange-700 bg-white hover:bg-gray-50 transition shadow-lg transform hover:-translate-y-0.5">
                        <i class="fa-solid fa-cloud-arrow-up mr-2"></i> Upload Recipe
                    </button>
                    <a href="recipes.php" class="w-full sm:w-auto flex items-center justify-center px-8 py-3 border-2 border-orange-300 text-base font-bold rounded-xl text-white hover:bg-orange-700 transition">
                        <i class="fa-solid fa-magnifying-glass mr-2"></i> Find Inspiration
                    </a>
                </div>
            </div>
            
            <div class="hidden md:flex flex-col items-center relative z-10 mt-10 md:mt-0">
                <div class="w-40 h-40 bg-white/20 backdrop-blur-xl rounded-full flex items-center justify-center border-4 border-white/40 shadow-2xl">
                    <span class="text-6xl font-extrabold text-white"><?= strtoupper(substr($_SESSION['first_name'], 0, 1)) ?></span>
                </div>
                <a href="profile.php" class="mt-4 text-sm font-bold text-orange-100 hover:text-white transition bg-orange-800/50 px-4 py-2 rounded-full backdrop-blur-md border border-orange-700/50">Edit Profile &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Main Dashboard Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 md:-mt-16 relative z-20 w-full">
        
        <!-- Stat Cards (Responsive Grid for 425px) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-12">
            <div class="bg-white p-5 sm:p-6 rounded-2xl shadow-lg shadow-gray-200/50 border border-gray-100 text-center transform transition hover:-translate-y-1">
                <i class="fa-solid fa-book-open text-2xl sm:text-3xl text-orange-500 mb-2 sm:mb-3"></i>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-gray-900"><?= $my_recipe_count ?></h3>
                <p class="text-[10px] sm:text-xs font-bold text-gray-500 uppercase tracking-widest mt-1">Published</p>
            </div>
            <div class="bg-white p-5 sm:p-6 rounded-2xl shadow-lg shadow-gray-200/50 border border-gray-100 text-center transform transition hover:-translate-y-1">
                <i class="fa-solid fa-bookmark text-blue-500 text-2xl sm:text-3xl mb-2 sm:mb-3"></i>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-gray-900"><?= $my_saved_count ?></h3>
                <p class="text-[10px] sm:text-xs font-bold text-gray-500 uppercase tracking-widest mt-1">Saved</p>
            </div>
            <div class="bg-white p-5 sm:p-6 rounded-2xl shadow-lg shadow-gray-200/50 border border-gray-100 text-center transform transition hover:-translate-y-1">
                <i class="fa-solid fa-fire text-red-500 text-2xl sm:text-3xl mb-2 sm:mb-3"></i>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-gray-900"><?= $my_total_likes ?></h3>
                <p class="text-[10px] sm:text-xs font-bold text-gray-500 uppercase tracking-widest mt-1">Total Likes</p>
            </div>
            <div class="bg-white p-5 sm:p-6 rounded-2xl shadow-lg shadow-gray-200/50 border border-gray-100 text-center transform transition hover:-translate-y-1">
                <i class="fa-solid fa-star text-yellow-500 text-2xl sm:text-3xl mb-2 sm:mb-3"></i>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-gray-900">Pro</h3>
                <p class="text-[10px] sm:text-xs font-bold text-gray-500 uppercase tracking-widest mt-1">Chef Level</p>
            </div>
        </div>

        <!-- Swipeable Wishlist Section -->
        <div class="mb-16 border-b border-gray-200 pb-10">
            <div class="flex justify-between items-end mb-6">
                <div>
                    <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900 border-l-4 border-blue-500 pl-4">My Wishlist</h2>
                    <p class="mt-2 text-gray-500 ml-4 hidden sm:block">Recipes you've saved for later.</p>
                </div>
                <?php if(count($saved_recipes) > 0): ?>
                    <div class="flex space-x-3">
                        <button id="scrollLeftWishlist" class="bg-white hover:bg-blue-500 hover:text-white text-gray-600 w-10 h-10 rounded-full flex items-center justify-center transition shadow-sm border border-gray-100"><i class="fa-solid fa-chevron-left"></i></button>
                        <button id="scrollRightWishlist" class="bg-white hover:bg-blue-500 hover:text-white text-gray-600 w-10 h-10 rounded-full flex items-center justify-center transition shadow-sm border border-gray-100"><i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                <?php endif; ?>
            </div>

            <?php if(count($saved_recipes) > 0): ?>
                <div id="wishlistCarousel" class="flex overflow-x-auto space-x-4 sm:space-x-6 pb-6 pt-2 snap-x scroll-smooth" style="scrollbar-width: none; -ms-overflow-style: none;">
                    <?php foreach($saved_recipes as $recipe): ?>
                        <?php 
                            $cat_theme = htmlspecialchars($recipe['cat_color'] ?? 'blue'); 
                            $cat_name = htmlspecialchars($recipe['cat_name'] ?? $recipe['category'] ?? 'Uncategorized');
                        ?>
                        <div class="snap-center shrink-0 w-[85vw] sm:w-80 md:w-96 bg-white rounded-2xl shadow-sm hover:shadow-xl transition duration-300 flex flex-col relative group overflow-hidden border border-gray-100">
                            <div class="absolute top-0 left-0 bg-blue-500 text-white font-bold py-1.5 px-4 rounded-br-2xl z-10 shadow-md text-xs uppercase tracking-wider">
                                <i class="fa-solid fa-bookmark mr-1"></i> Saved
                            </div>
                            <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="relative h-48 block overflow-hidden bg-gray-200">
                                <?php if(!empty($recipe['image_url'])): ?>
                                    <img src="<?= htmlspecialchars($recipe['image_url']) ?>" alt="<?= htmlspecialchars($recipe['title']) ?>" class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-gray-400 group-hover:scale-105 transition duration-500"><i class="fa-solid fa-utensils text-5xl"></i></div>
                                <?php endif; ?>
                                <div class="absolute top-3 right-3 bg-white/95 backdrop-blur px-3 py-1.5 rounded-full text-xs font-bold text-gray-800 shadow flex items-center">
                                    <i class="fa-solid fa-heart text-red-500 mr-1.5 text-sm"></i> <?= $recipe['like_count'] ?> Likes
                                </div>
                            </a>
                            <div class="p-5 flex-grow flex flex-col">
                                <span class="text-xs font-bold text-<?= $cat_theme ?>-600 uppercase tracking-wider mb-1"><?= $cat_name ?></span>
                                <h3 class="text-xl font-bold text-gray-900 leading-tight group-hover:text-blue-600 transition line-clamp-1 mb-2"><?= htmlspecialchars($recipe['title']) ?></h3>
                                <div class="mt-auto border-t border-gray-100 pt-4 flex items-center justify-between text-sm text-gray-500">
                                    <div class="flex items-center">
                                        <div class="w-6 h-6 bg-gray-200 text-gray-700 rounded-full flex items-center justify-center font-bold text-[10px] mr-2 shadow-sm border border-gray-300">
                                            <?= strtoupper(substr($recipe['first_name'], 0, 1)) ?>
                                        </div>
                                        <span class="font-medium text-xs"><?= htmlspecialchars($recipe['first_name']) ?></span>
                                    </div>
                                    <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="text-blue-600 font-bold hover:underline">Cook Now &rarr;</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-16 bg-white rounded-3xl border border-dashed border-gray-300 shadow-sm mx-2">
                    <div class="w-20 h-20 bg-blue-50 text-blue-400 rounded-full flex items-center justify-center mx-auto mb-4 text-4xl">
                        <i class="fa-regular fa-bookmark"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">No recipes saved yet</h3>
                    <p class="text-gray-500 mb-6 px-4">Explore the recipe collection and save your favorites here.</p>
                    <a href="recipes.php" class="bg-gray-900 text-white font-bold py-3 px-8 rounded-xl hover:bg-black transition shadow-lg">Browse Recipes</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- NEW: Upcoming Cooking Events (Carousel) -->
        <?php if(!empty($upcoming_events)): ?>
        <div class="mb-16 border-b border-gray-200 pb-10">
            <div class="flex justify-between items-end mb-6">
                <div>
                    <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900 border-l-4 border-yellow-500 pl-4">Upcoming Events</h2>
                    <p class="mt-2 text-gray-500 ml-4 hidden sm:block">Workshops, streams, and community contests.</p>
                </div>
                <div class="flex space-x-3">
                    <button id="scrollLeftEvents" class="bg-white hover:bg-yellow-500 hover:text-white text-gray-600 w-10 h-10 rounded-full flex items-center justify-center transition shadow-sm border border-gray-100"><i class="fa-solid fa-chevron-left"></i></button>
                    <button id="scrollRightEvents" class="bg-white hover:bg-yellow-500 hover:text-white text-gray-600 w-10 h-10 rounded-full flex items-center justify-center transition shadow-sm border border-gray-100"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </div>
            
            <div id="eventCarousel" class="flex overflow-x-auto space-x-4 sm:space-x-6 pb-6 pt-2 snap-x scroll-smooth" style="scrollbar-width: none; -ms-overflow-style: none;">
                <?php foreach($upcoming_events as $event): ?>
                    <div class="snap-center shrink-0 w-[85vw] sm:w-[400px] bg-white rounded-3xl border border-gray-100 shadow-sm hover:shadow-xl transition duration-300 flex flex-col overflow-hidden group relative">
                        <div class="flex h-full">
                            <!-- Date Ticket Stub (Left Side) -->
                            <div class="bg-orange-50 px-4 sm:px-6 py-6 sm:py-8 flex flex-col justify-center items-center border-r border-dashed border-gray-300 w-1/4 sm:w-1/3 shrink-0 group-hover:bg-orange-100 transition duration-300 relative">
                                <!-- Ticket notches -->
                                <div class="w-4 h-4 bg-gray-50 rounded-full absolute -top-2 -right-2 border-b border-l border-gray-100"></div>
                                <div class="w-4 h-4 bg-gray-50 rounded-full absolute -bottom-2 -right-2 border-t border-l border-gray-100"></div>
                                
                                <span class="text-orange-600 font-bold uppercase tracking-widest text-xs sm:text-sm mb-1"><?= date("M", strtotime($event['event_date'])) ?></span>
                                <span class="text-3xl sm:text-4xl font-extrabold text-gray-900 mb-1"><?= date("d", strtotime($event['event_date'])) ?></span>
                                <span class="text-gray-500 text-[10px] sm:text-xs font-bold uppercase"><?= date("Y", strtotime($event['event_date'])) ?></span>
                            </div>

                            <!-- Event Details (Right Side) -->
                            <div class="p-4 sm:p-6 flex flex-col flex-grow relative overflow-hidden">
                                <div class="absolute top-2 right-2 opacity-10 group-hover:opacity-20 transition duration-300 transform group-hover:scale-110">
                                    <i class="fa-solid <?= htmlspecialchars($event['icon'] ?? 'fa-calendar') ?> text-5xl <?= htmlspecialchars($event['icon_color'] ?? 'text-orange-500') ?>"></i>
                                </div>
                                
                                <span class="text-[9px] sm:text-[10px] font-bold px-2 py-1 rounded bg-gray-100 text-gray-600 self-start mb-2 uppercase tracking-widest relative z-10"><?= htmlspecialchars($event['type']) ?></span>
                                
                                <h3 class="text-base sm:text-lg font-extrabold text-gray-900 mb-1 leading-tight relative z-10 group-hover:text-orange-600 transition"><?= htmlspecialchars($event['title']) ?></h3>
                                <p class="text-gray-500 text-xs sm:text-sm mb-4 line-clamp-2 relative z-10"><?= htmlspecialchars($event['description']) ?></p>
                                
                                <div class="mt-auto pt-3 border-t border-gray-100 flex justify-between items-center relative z-10">
                                    <span class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-widest flex items-center"><i class="fa-regular fa-clock mr-1 text-gray-400"></i> <?= htmlspecialchars($event['event_time']) ?></span>
                                    <a href="<?= htmlspecialchars($event['link_url'] ?? 'contact.php') ?>" class="text-orange-600 font-bold text-xs sm:text-sm hover:text-orange-800 transition flex items-center">RSVP <i class="fa-solid fa-arrow-right ml-1 text-[10px]"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- NEW: Latest Resources Grid -->
        <?php if(!empty($latest_resources)): ?>
        <div class="mb-16 border-b border-gray-200 pb-10">
            <div class="flex justify-between items-end mb-6">
                <div>
                    <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900 border-l-4 border-green-500 pl-4">Latest Resources</h2>
                    <p class="mt-2 text-gray-500 ml-4 hidden sm:block">Fresh guides and materials for your kitchen.</p>
                </div>
                <a href="culinary_resources.php" class="hidden sm:block text-green-600 hover:text-green-800 font-bold text-sm bg-green-50 hover:bg-green-100 px-4 py-2 rounded-full transition">View All</a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
                <?php foreach($latest_resources as $resource): ?>
                    <?php 
                        $is_green = $resource['source'] == 'educational';
                        $theme_color = $is_green ? 'green' : 'orange';
                        $link_page = $is_green ? 'educational_resources.php' : 'culinary_resources.php';
                        $badge_text = $is_green ? 'Sustainability' : 'Culinary Guide';
                    ?>
                    <div class="bg-white rounded-2xl shadow-sm hover:shadow-xl transition duration-300 border border-gray-100 overflow-hidden group flex flex-col">
                        <div class="relative h-48 sm:h-56 overflow-hidden bg-gray-900">
                            <img class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500 opacity-90" src="<?= htmlspecialchars($resource['image_url'] ?? 'https://images.unsplash.com/photo-1556910103-1c02745aae4d?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80') ?>" alt="<?= htmlspecialchars($resource['title']) ?>">
                            <div class="absolute top-3 left-3 bg-<?= $theme_color ?>-500 text-white text-[10px] sm:text-xs font-bold px-2.5 py-1 rounded-full uppercase tracking-wide shadow-md">
                                <i class="fa-solid <?= $is_green ? 'fa-leaf' : 'fa-book-open' ?> mr-1"></i> <?= $badge_text ?>
                            </div>
                            <div class="absolute top-3 right-3 bg-white text-gray-800 text-[10px] sm:text-xs font-bold px-2.5 py-1 rounded-full uppercase tracking-wide shadow-md">
                                <?= htmlspecialchars($resource['type']) ?>
                            </div>
                        </div>
                        <div class="p-5 sm:p-6 flex flex-col flex-grow">
                            <p class="text-xs text-gray-400 mb-2"><i class="fa-regular fa-calendar mr-1"></i> Published: <?= date("M j, Y", strtotime($resource['created_at'])) ?></p>
                            <h3 class="text-lg sm:text-xl font-bold text-gray-900 mb-2 group-hover:text-<?= $theme_color ?>-600 transition line-clamp-2"><?= htmlspecialchars($resource['title']) ?></h3>
                            <p class="text-gray-500 text-xs sm:text-sm mb-4 flex-grow line-clamp-2"><?= htmlspecialchars($resource['description']) ?></p>
                            <a href="<?= $link_page ?>" class="mt-auto inline-block text-<?= $theme_color ?>-600 font-bold hover:text-<?= $theme_color ?>-800 transition text-sm">Explore Resource &rarr;</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-6 text-center sm:hidden">
                <a href="culinary_resources.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-3 rounded-xl font-bold text-sm transition inline-block w-full">View All Resources</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Trending in Community -->
        <div>
            <div class="flex justify-between items-end mb-6">
                <div>
                    <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900 border-l-4 border-orange-500 pl-4">Trending Feed</h2>
                    <p class="mt-2 text-gray-500 ml-4 hidden sm:block">What your fellow chefs are cooking right now.</p>
                </div>
                <a href="community.php" class="hidden sm:block bg-orange-50 hover:bg-orange-100 text-orange-700 px-4 py-2 rounded-full font-bold text-sm transition">Explore Feed</a>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
                <?php foreach($recent_recipes as $recipe): ?>
                    <?php 
                        $cat_theme = htmlspecialchars($recipe['cat_color'] ?? 'orange'); 
                        $cat_name = htmlspecialchars($recipe['cat_name'] ?? $recipe['category'] ?? 'Uncategorized');
                    ?>
                    <div class="bg-white rounded-2xl shadow-sm hover:shadow-xl transition duration-300 border border-gray-100 overflow-hidden flex flex-col group">
                        <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="relative overflow-hidden h-48 sm:h-56 block bg-gray-100">
                            <?php if(!empty($recipe['image_url'])): ?>
                                <img class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500" src="<?= htmlspecialchars($recipe['image_url']) ?>" alt="<?= htmlspecialchars($recipe['title']) ?>">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-gray-400 group-hover:scale-105 transition duration-500"><i class="fa-solid fa-utensils text-5xl"></i></div>
                            <?php endif; ?>
                            
                            <div class="absolute top-3 right-3 bg-white/95 backdrop-blur px-3 py-1.5 rounded-full text-xs font-bold text-gray-800 shadow flex items-center">
                                <i class="fa-solid fa-heart text-red-500 mr-1.5 text-sm"></i> <?= $recipe['like_count'] ?> Likes
                            </div>
                        </a>
                        <div class="p-5 sm:p-6 flex-grow flex flex-col">
                            <span class="text-[10px] sm:text-xs font-bold text-<?= $cat_theme ?>-600 uppercase tracking-wider mb-1"><?= $cat_name ?></span>
                            <h3 class="text-lg sm:text-xl font-bold text-gray-900 mb-2 leading-tight group-hover:text-<?= $cat_theme ?>-600 transition line-clamp-2"><?= htmlspecialchars($recipe['title']) ?></h3>
                            <p class="text-gray-500 text-xs sm:text-sm mb-4 line-clamp-2"><?= htmlspecialchars($recipe['description']) ?></p>
                            
                            <div class="mt-auto border-t border-gray-100 pt-4 flex items-center justify-between text-xs sm:text-sm text-gray-500">
                                <div class="flex items-center">
                                    <div class="w-6 h-6 sm:w-8 sm:h-8 bg-gray-200 text-gray-700 rounded-full flex items-center justify-center font-bold text-[10px] sm:text-xs mr-2 shadow-sm border border-gray-300">
                                        <?= strtoupper(substr($recipe['first_name'], 0, 1)) ?>
                                    </div>
                                    <span class="font-medium text-[10px] sm:text-xs line-clamp-1"><?= htmlspecialchars($recipe['first_name']) ?></span>
                                </div>
                                <span class="bg-gray-100 text-gray-600 px-2 py-1 rounded text-[10px] sm:text-xs font-bold"><i class="fa-solid fa-fire text-orange-500 mr-1"></i> <?= htmlspecialchars($recipe['difficulty']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if(empty($recent_recipes)): ?>
                    <p class="col-span-1 sm:col-span-2 lg:col-span-3 text-center text-gray-500 py-10 bg-white rounded-2xl border border-dashed border-gray-200">No recipes shared yet. Be the first!</p>
                <?php endif; ?>
            </div>
            
            <div class="mt-6 text-center sm:hidden">
                <a href="community.php" class="bg-orange-50 hover:bg-orange-100 text-orange-700 px-6 py-3 rounded-xl font-bold text-sm transition inline-block w-full">Explore Community Feed</a>
            </div>
        </div>

    </div>
</div>

<style>
    .wave {
        animation: wave-animation 2.5s infinite;
        transform-origin: 70% 70%;
    }
    @keyframes wave-animation {
        0% { transform: rotate( 0.0deg) }
        10% { transform: rotate(14.0deg) }
        20% { transform: rotate(-8.0deg) }
        30% { transform: rotate(14.0deg) }
        40% { transform: rotate(-4.0deg) }
        50% { transform: rotate(10.0deg) }
        60% { transform: rotate( 0.0deg) }
        100% { transform: rotate( 0.0deg) }
    }
</style>

<script>
    // Custom Carousel Scroll Logic for Wishlist
    const wishlistCarousel = document.getElementById('wishlistCarousel');
    const scrollAmount = window.innerWidth < 640 ? 300 : 350; 

    if (wishlistCarousel && document.getElementById('scrollLeftWishlist')) {
        document.getElementById('scrollLeftWishlist').addEventListener('click', () => {
            wishlistCarousel.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
        });
        document.getElementById('scrollRightWishlist').addEventListener('click', () => {
            wishlistCarousel.scrollBy({ left: scrollAmount, behavior: 'smooth' });
        });
    }

    // Custom Carousel Scroll Logic for Events
    const eventCarousel = document.getElementById('eventCarousel');
    if (eventCarousel && document.getElementById('scrollLeftEvents')) {
        document.getElementById('scrollLeftEvents').addEventListener('click', () => {
            eventCarousel.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
        });
        document.getElementById('scrollRightEvents').addEventListener('click', () => {
            eventCarousel.scrollBy({ left: scrollAmount, behavior: 'smooth' });
        });
    }

    // Hide scrollbar but keep functionality (CSS trick for Webkit)
    const style = document.createElement('style');
    style.innerHTML = `
        #wishlistCarousel::-webkit-scrollbar, 
        #eventCarousel::-webkit-scrollbar {
            display: none;
        }
    `;
    document.head.appendChild(style);
</script>

<?php 
// Include Modal & Footer
include 'includes/upload_modal.php';
include 'includes/footer.php'; 
?>