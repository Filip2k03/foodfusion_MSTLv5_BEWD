<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';

// Route Protection: Kick unauthenticated users back to the public index page
require_login();

include 'includes/header.php';

// 1. Fetch Categories dynamically for the filter dropdown
$all_categories = [];
try {
    $cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $all_categories = $cat_stmt->fetchAll();
} catch (PDOException $e) {
    // Failsafe
}

// 2. Handle dynamic filtering
$where = [];
$params = [];

if (!empty($_GET['category'])) {
    // Check both new category_id relation and old string fallback for safety
    $where[] = "(c.name = ? OR r.category = ?)";
    $params[] = $_GET['category'];
    $params[] = $_GET['category'];
}
if (!empty($_GET['difficulty'])) {
    $where[] = "r.difficulty = ?";
    $params[] = $_GET['difficulty'];
}
if (!empty($_GET['search'])) {
    $where[] = "(r.title LIKE ? OR r.ingredients LIKE ? OR r.description LIKE ?)";
    $params[] = '%' . $_GET['search'] . '%';
    $params[] = '%' . $_GET['search'] . '%';
    $params[] = '%' . $_GET['search'] . '%';
}

// 3. Upgraded Query: Joins users, categories, and counts likes
$sql = "SELECT r.*, u.first_name, u.last_name, 
               c.name as cat_name, c.theme_color as cat_color,
               (SELECT COUNT(*) FROM recipe_likes WHERE recipe_id = r.id) as like_count
        FROM recipes r 
        JOIN users u ON r.user_id = u.id
        LEFT JOIN categories c ON r.category_id = c.id";
        
if (count($where) > 0) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recipes = $stmt->fetchAll();
?>

<div class="bg-gray-50 min-h-screen pb-24 md:pb-12 flex flex-col">
    <!-- Hero Header -->
    <div class="bg-gradient-to-r from-orange-600 to-orange-500 py-16 md:py-20 relative overflow-hidden">
        <!-- Decorator Background -->
        <i class="fa-solid fa-book-open absolute -right-10 -bottom-10 text-[150px] text-white/10 transform -rotate-12 pointer-events-none"></i>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-white relative z-10">
            <span class="bg-orange-800/50 text-orange-100 text-xs font-bold px-4 py-1.5 rounded-full uppercase tracking-widest mb-4 inline-block backdrop-blur-sm border border-orange-400/30">Community Cookbook</span>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold drop-shadow-md tracking-tight">Recipe Collection</h1>
            <p class="mt-4 max-w-2xl text-lg md:text-xl text-orange-50 mx-auto leading-relaxed">Explore curated, diverse recipes from around the world. Filter by cuisine, diet, or difficulty to find your next masterpiece.</p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12 flex flex-col md:flex-row gap-8 relative z-20 w-full">
        
        <!-- Mobile Filter Toggle Button -->
        <div class="md:hidden w-full -mt-14 relative z-30">
            <button onclick="toggleFilters()" class="w-full bg-white text-gray-900 font-extrabold py-4 rounded-2xl shadow-xl flex justify-center items-center border border-gray-100 active:scale-95 transition-transform">
                <i class="fa-solid fa-sliders text-orange-500 mr-2 text-xl"></i> Search & Filters
            </button>
        </div>

        <!-- Sidebar Filters -->
        <div id="filterSidebar" class="w-full md:w-1/4 hidden md:block transition-all duration-300">
            <div class="bg-white border border-gray-100 rounded-3xl shadow-sm p-6 md:p-8 sticky top-24">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-extrabold text-gray-900 flex items-center"><i class="fa-solid fa-filter mr-3 text-orange-500"></i> Filters</h3>
                    <button onclick="toggleFilters()" class="md:hidden text-gray-400 hover:text-gray-800 bg-gray-100 w-8 h-8 rounded-full flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
                </div>
                
                <form action="recipes.php" method="GET">
                    
                    <div class="mb-5">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Search Terms</label>
                        <div class="relative">
                            <input type="text" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" placeholder="Ingredients, titles..." class="w-full pl-10 pr-4 py-3.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 focus:bg-white font-medium">
                            <i class="fa-solid fa-magnifying-glass absolute left-4 top-4 text-gray-400"></i>
                        </div>
                    </div>

                    <div class="mb-5">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Cuisine Category</label>
                        <div class="relative">
                            <select name="category" class="w-full pl-10 pr-4 py-3.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 focus:bg-white cursor-pointer font-medium appearance-none">
                                <option value="">All Categories</option>
                                <?php if(!empty($all_categories)): ?>
                                    <?php foreach($all_categories as $cat): ?>
                                        <option value="<?= htmlspecialchars($cat['name']) ?>" <?= ($_GET['category'] ?? '') == $cat['name'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="Italian" <?= ($_GET['category'] ?? '') == 'Italian' ? 'selected' : '' ?>>Italian</option>
                                    <option value="Asian" <?= ($_GET['category'] ?? '') == 'Asian' ? 'selected' : '' ?>>Asian Cuisine</option>
                                    <option value="Vegan" <?= ($_GET['category'] ?? '') == 'Vegan' ? 'selected' : '' ?>>Vegan Base</option>
                                <?php endif; ?>
                            </select>
                            <i class="fa-solid fa-utensils absolute left-4 top-4 text-gray-400"></i>
                            <i class="fa-solid fa-chevron-down absolute right-4 top-4 text-gray-400 text-sm pointer-events-none"></i>
                        </div>
                    </div>

                    <div class="mb-8">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Difficulty Level</label>
                        <div class="relative">
                            <select name="difficulty" class="w-full pl-10 pr-4 py-3.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 focus:bg-white cursor-pointer font-medium appearance-none">
                                <option value="">Any Difficulty</option>
                                <option value="Easy" <?= ($_GET['difficulty'] ?? '') == 'Easy' ? 'selected' : '' ?>>Beginner (Easy)</option>
                                <option value="Medium" <?= ($_GET['difficulty'] ?? '') == 'Medium' ? 'selected' : '' ?>>Intermediate (Medium)</option>
                                <option value="Hard" <?= ($_GET['difficulty'] ?? '') == 'Hard' ? 'selected' : '' ?>>Advanced (Hard)</option>
                            </select>
                            <i class="fa-solid fa-fire absolute left-4 top-4 text-gray-400"></i>
                            <i class="fa-solid fa-chevron-down absolute right-4 top-4 text-gray-400 text-sm pointer-events-none"></i>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-orange-600 text-white font-bold py-4 rounded-xl hover:bg-orange-700 transition shadow-lg shadow-orange-600/30 transform hover:-translate-y-0.5 text-lg">Apply Filters</button>
                    
                    <?php if(!empty($_GET)): ?>
                        <a href="recipes.php" class="block text-center mt-4 text-sm font-bold text-gray-500 hover:text-orange-600 transition">Clear All Filters <i class="fa-solid fa-rotate-right ml-1"></i></a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Recipe Grid -->
        <div class="w-full md:w-3/4">
            
            <?php if(!empty($_GET)): ?>
                <div class="mb-6 flex flex-col sm:flex-row justify-between items-center bg-white border border-gray-100 p-5 rounded-2xl shadow-sm gap-4">
                    <p class="text-gray-600 font-medium text-center sm:text-left">Found <span class="text-orange-600 font-extrabold text-lg"><?= count($recipes) ?></span> recipes matching your criteria.</p>
                    <a href="recipes.php" class="text-sm font-bold text-orange-600 bg-orange-50 px-4 py-2 rounded-full hover:bg-orange-100 transition whitespace-nowrap">Clear Search</a>
                </div>
            <?php endif; ?>

            <?php if(count($recipes) > 0): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3 gap-6 md:gap-8">
                    <?php foreach($recipes as $recipe): ?>
                        <?php 
                            // Dynamically apply category colors
                            $cat_theme = htmlspecialchars($recipe['cat_color'] ?? 'orange'); 
                            $cat_name = htmlspecialchars($recipe['cat_name'] ?? $recipe['category'] ?? 'Uncategorized');
                        ?>
                        <div class="bg-white rounded-3xl shadow-sm hover:shadow-xl transition duration-300 border border-gray-100 flex flex-col overflow-hidden group">
                            <!-- Linked to recipe_detail.php -->
                            <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="block relative overflow-hidden h-52 bg-gray-900">
                                <?php if(!empty($recipe['image_url'])): ?>
                                    <img class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500 opacity-95 group-hover:opacity-100" 
                                         src="<?= htmlspecialchars($recipe['image_url']) ?>" alt="<?= htmlspecialchars($recipe['title']) ?>">
                                <?php else: ?>
                                    <div class="w-full h-full flex flex-col items-center justify-center text-gray-500 group-hover:scale-105 transition duration-500">
                                        <i class="fa-solid fa-utensils text-5xl mb-2"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="absolute top-3 right-3 flex flex-col gap-2 items-end">
                                    <span class="bg-white/95 backdrop-blur px-3 py-1.5 rounded-full text-xs font-bold text-gray-800 shadow flex items-center">
                                        <i class="fa-solid fa-heart text-red-500 mr-1.5 text-sm"></i> <?= $recipe['like_count'] ?> Likes
                                    </span>
                                </div>
                            </a>
                            
                            <div class="p-6 flex-grow flex flex-col">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="text-xs font-extrabold text-<?= $cat_theme ?>-600 uppercase tracking-wider bg-<?= $cat_theme ?>-50 px-3 py-1 rounded-full"><?= $cat_name ?></span>
                                    <span class="text-xs font-bold text-gray-500 flex items-center"><i class="fa-solid fa-fire text-<?= $cat_theme ?>-400 mr-1"></i> <?= htmlspecialchars($recipe['difficulty']) ?></span>
                                </div>
                                
                                <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="block mb-3 mt-2">
                                    <h3 class="text-xl font-extrabold text-gray-900 leading-tight group-hover:text-<?= $cat_theme ?>-600 transition line-clamp-2"><?= htmlspecialchars($recipe['title']) ?></h3>
                                </a>
                                <p class="text-gray-500 text-sm mb-5 flex-grow line-clamp-2 leading-relaxed"><?= htmlspecialchars($recipe['description']) ?></p>
                                
                                <!-- Recipe Stats Mini-bar -->
                                <div class="flex items-center gap-3 mb-5 text-xs font-bold text-gray-600 bg-gray-50 py-3 px-4 rounded-xl border border-gray-100">
                                    <div title="Prep Time" class="flex items-center"><i class="fa-regular fa-clock mr-1.5 text-orange-400 text-sm"></i> <?= htmlspecialchars($recipe['prep_time'] ?? '15m') ?></div>
                                    <div class="w-px h-4 bg-gray-300"></div>
                                    <div title="Cook Time" class="flex items-center"><i class="fa-solid fa-fire-burner mr-1.5 text-red-400 text-sm"></i> <?= htmlspecialchars($recipe['cook_time'] ?? '30m') ?></div>
                                    <div class="w-px h-4 bg-gray-300 hidden sm:block xl:hidden"></div>
                                    <div title="Servings" class="hidden sm:flex xl:hidden items-center"><i class="fa-solid fa-users mr-1.5 text-blue-400 text-sm"></i> x<?= htmlspecialchars($recipe['servings'] ?? '2') ?></div>
                                </div>
                                
                                <div class="flex items-center justify-between border-t border-gray-100 pt-5 mt-auto">
                                    <div class="flex items-center text-sm text-gray-600">
                                        <div class="w-8 h-8 bg-gray-100 text-gray-700 rounded-full flex items-center justify-center font-bold text-xs mr-3 shadow-sm border border-gray-200">
                                            <?= strtoupper(substr($recipe['first_name'], 0, 1)) ?>
                                        </div>
                                        <span class="font-medium"><?= htmlspecialchars($recipe['first_name']) ?></span>
                                    </div>
                                    <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="text-<?= $cat_theme ?>-600 font-bold text-sm hover:text-<?= $cat_theme ?>-800 transition bg-<?= $cat_theme ?>-50 hover:bg-<?= $cat_theme ?>-100 px-4 py-2 rounded-full">
                                        View <i class="fa-solid fa-arrow-right ml-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-20 md:py-32 bg-white rounded-3xl border border-dashed border-gray-300 shadow-sm mx-4 md:mx-0">
                    <div class="w-24 h-24 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fa-solid fa-magnifying-glass text-4xl text-gray-400"></i>
                    </div>
                    <h3 class="text-2xl font-extrabold text-gray-900 mb-2">No recipes found</h3>
                    <p class="text-gray-500 mt-2 max-w-md mx-auto px-4">We couldn't find any recipes that match your exact filters. Try adjusting your search terms or clearing your filters.</p>
                    <a href="recipes.php" class="mt-8 inline-block bg-gray-900 hover:bg-black text-white font-bold py-3.5 px-8 rounded-xl transition shadow-lg transform hover:-translate-y-0.5">Reset Filters</a>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
    // Logic for Mobile Filter Toggle
    function toggleFilters() {
        const sidebar = document.getElementById('filterSidebar');
        // Toggle the hidden class specifically for mobile behavior
        if(sidebar.classList.contains('hidden')) {
            sidebar.classList.remove('hidden');
            sidebar.classList.add('block');
        } else {
            sidebar.classList.add('hidden');
            sidebar.classList.remove('block');
        }
    }

    // Auto-hide sidebar on resize if user rotates phone
    window.addEventListener('resize', () => {
        if(window.innerWidth >= 768) {
            document.getElementById('filterSidebar').classList.remove('hidden');
            document.getElementById('filterSidebar').classList.add('block');
        } else {
            document.getElementById('filterSidebar').classList.add('hidden');
            document.getElementById('filterSidebar').classList.remove('block');
        }
    });
</script>

<?php include 'includes/footer.php'; ?>