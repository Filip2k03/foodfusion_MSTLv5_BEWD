<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';

// Route Protection: Kick unauthenticated users back to the public index page
require_login();

// Check for flash messages to display after redirect
$message = '';
if (isset($_SESSION['status_msg'])) {
    $message = $_SESSION['status_msg'];
    unset($_SESSION['status_msg']);
}

// Fetch Categories dynamically for the filter buttons
$categories = [];
try {
    $cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $cat_stmt->fetchAll();
} catch (PDOException $e) {
    // Failsafe
}

// Handle form submission for new recipes
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_name = $_POST['category']; 
    $difficulty = $_POST['difficulty'];
    
    $prep_time = trim($_POST['prep_time'] ?? '15 mins');
    $cook_time = trim($_POST['cook_time'] ?? '30 mins');
    $servings = intval($_POST['servings'] ?? 2);
    $ingredients = trim($_POST['ingredients'] ?? '');
    $dietary_preference = $_POST['dietary_preference'] ?? 'None';
    $tips = trim($_POST['tips'] ?? '');

    $user_id = $_SESSION['user_id'];
    $image_path = ''; 
    $error_msg = '';

    // Look up the category_id from the new categories table
    $category_id = null;
    try {
        $cat_stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $cat_stmt->execute([$category_name]);
        $cat_row = $cat_stmt->fetch();
        if ($cat_row) {
            $category_id = $cat_row['id'];
        }
    } catch (PDOException $e) {}

    // Handle File Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/community/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_info = pathinfo($_FILES['image']['name']);
        $file_extension = strtolower($file_info['extension']);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = uniqid('recipe_', true) . '.' . $file_extension;
            $target_file = $upload_dir . $new_filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_path = $target_file;
            } else {
                $error_msg = "<div class='bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded shadow-sm mb-6 flex items-center'><i class='fa-solid fa-triangle-exclamation mr-3'></i> Failed to save uploaded image.</div>";
            }
        } else {
            $error_msg = "<div class='bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded shadow-sm mb-6 flex items-center'><i class='fa-solid fa-triangle-exclamation mr-3'></i> Invalid image format. Only JPG, PNG, GIF, and WEBP are allowed.</div>";
        }
    }

    // Insert into Database
    if (empty($error_msg) && !empty($title) && !empty($description)) {
        try {
            // Removed the old 'category' string column entirely from the insert statement
            $stmt = $pdo->prepare("INSERT INTO recipes (user_id, title, description, category_id, difficulty, image_url, prep_time, cook_time, servings, ingredients, dietary_preference, tips) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $title, $description, $category_id, $difficulty, $image_path, $prep_time, $cook_time, $servings, $ingredients, $dietary_preference, $tips])) {
                $_SESSION['status_msg'] = "<div class='bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm mb-6 flex items-center'><i class='fa-solid fa-check-circle mr-3'></i> <svg class=\"w-5 h-5 inline\" fill=\"currentColor\" viewBox=\"0 0 24 24\" xmlns=\"http://www.w3.org/2000/svg\"><path d=\"M12 2C13.1 2 14 2.9 14 4V5H16V7H14V8C14 9.1 13.1 10 12 10C10.9 10 10 9.1 10 8V7H8V5H10V4C10 2.9 10.9 2 12 2ZM12 12C13.66 12 15 13.34 15 15V16H18V18H15V19C15 20.66 13.66 22 12 22C10.34 22 9 20.66 9 19V18H6V16H9V15C9 13.34 10.34 12 12 12Z\"/></svg> Awesome! Your recipe has been published to the feed.</div>";
            }
        } catch (PDOException $e) {
            $_SESSION['status_msg'] = "<div class='bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded shadow-sm mb-6 flex items-center'><i class='fa-solid fa-triangle-exclamation mr-3'></i> Error saving recipe to database.</div>";
        }
    } else if (!empty($error_msg)) {
        $_SESSION['status_msg'] = $error_msg;
    } else {
        $_SESSION['status_msg'] = "<div class='bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded shadow-sm mb-6 flex items-center'><i class='fa-solid fa-triangle-exclamation mr-3'></i> Please fill in all required fields.</div>";
    }

    header("Location: community.php");
    exit();
}

// Handle Search & Filtering
$search_query = $_GET['search'] ?? '';
$cat_filter = $_GET['category'] ?? '';

$sql = "SELECT r.*, u.first_name, u.last_name, 
               c.name as cat_name, c.theme_color as cat_color,
               (SELECT COUNT(*) FROM recipe_likes WHERE recipe_id = r.id) as like_count
        FROM recipes r 
        JOIN users u ON r.user_id = u.id 
        LEFT JOIN categories c ON r.category_id = c.id
        WHERE 1=1";

$params = [];

if (!empty($search_query)) {
    // Fixed: Search now targets c.name instead of r.category
    $sql .= " AND (r.title LIKE ? OR c.name LIKE ? OR r.ingredients LIKE ?)";
    array_push($params, "%$search_query%", "%$search_query%", "%$search_query%");
}

if (!empty($cat_filter)) {
    // Fixed: Filter strictly by c.name 
    $sql .= " AND c.name = ?";
    array_push($params, $cat_filter);
}

$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$community_recipes = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="bg-gray-50 min-h-screen pb-24 md:pb-12 flex flex-col">
    <!-- Premium Hero Section -->
    <div class="bg-gradient-to-r from-orange-600 to-orange-500 py-16 md:py-24 relative overflow-hidden shadow-inner border-b-4 border-orange-700">
        <div class="absolute inset-0 opacity-20">
            <img src="https://images.unsplash.com/photo-1556910103-1c02745aae4d?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80" alt="Kitchen Background" class="w-full h-full object-cover">
        </div>
        <i class="fa-solid fa-users absolute -right-10 -bottom-10 text-[120px] md:text-[180px] text-white/10 transform -rotate-12 pointer-events-none"></i>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10">
            <span class="bg-orange-800/50 text-orange-100 text-xs font-bold px-4 py-1.5 rounded-full uppercase tracking-widest mb-4 inline-block backdrop-blur-sm border border-orange-400/30">Social Feed</span>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold text-white mb-4 drop-shadow-md tracking-tight">Community Cookbook</h1>
            <p class="text-orange-50 text-lg md:text-xl max-w-2xl mx-auto leading-relaxed drop-shadow">Discover and share culinary creations with the FoodFusion family. Get inspired by home chefs around the globe.</p>
            
            <div class="mt-8 flex justify-center hidden md:flex">
                <button onclick="openUploadModal()" class="bg-white text-orange-600 hover:bg-gray-50 font-bold py-4 px-10 rounded-xl transition shadow-xl transform hover:-translate-y-0.5 flex items-center text-lg border border-orange-100">
                    <i class="fa-solid fa-cloud-arrow-up mr-3 text-orange-500"></i> Share Your Recipe
                </button>
            </div>
        </div>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-20 w-full">
        
        <!-- Search Bar & Swipeable Filters -->
        <div class="bg-white rounded-3xl shadow-xl border border-gray-100 p-4 md:p-6 mb-8 flex flex-col md:flex-row justify-between items-center gap-4">
            <form action="community.php" method="GET" class="w-full flex flex-col md:flex-row gap-4 items-center">
                
                <div class="relative w-full flex-grow">
                    <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" placeholder="Search community recipes or ingredients..." class="w-full pl-12 pr-4 py-3.5 md:py-4 rounded-xl border border-gray-200 focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 focus:bg-white shadow-sm font-medium text-base">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-4 md:top-5 text-gray-400 text-lg"></i>
                </div>

                <!-- Mobile-Optimized Horizontal Scroll Categories -->
                <div class="flex items-center w-full md:w-auto overflow-x-auto pb-2 md:pb-0 scrollbar-hide gap-2 shrink-0" style="-ms-overflow-style: none; scrollbar-width: none;">
                    <style> .scrollbar-hide::-webkit-scrollbar { display: none; } </style>
                    
                    <button type="submit" name="category" value="" class="whitespace-nowrap px-6 py-3.5 md:py-4 rounded-xl font-bold text-sm transition shadow-sm <?= empty($cat_filter) ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                        All
                    </button>
                    <?php foreach($categories as $cat): ?>
                        <button type="submit" name="category" value="<?= htmlspecialchars($cat['name']) ?>" class="whitespace-nowrap px-6 py-3.5 md:py-4 rounded-xl font-bold text-sm transition shadow-sm <?= $cat_filter === $cat['name'] ? 'bg-' . htmlspecialchars($cat['theme_color']) . '-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                            <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?> mr-1"></i> <?= htmlspecialchars($cat['name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                
                <?php if(!empty($search_query) || !empty($cat_filter)): ?>
                    <a href="community.php" class="w-full md:w-auto text-center bg-orange-50 hover:bg-orange-100 text-orange-600 font-bold px-6 py-3.5 md:py-4 rounded-xl transition whitespace-nowrap shrink-0">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <?= $message ?>
        
        <?php if(!empty($search_query) || !empty($cat_filter)): ?>
            <div class="mb-6 px-2 text-gray-600 font-medium text-sm md:text-base">
                Found <span class="text-orange-600 font-extrabold"><?= count($community_recipes) ?></span> community recipes matching your filters.
            </div>
        <?php endif; ?>

        <!-- Community Feed Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
            <?php foreach($community_recipes as $recipe): ?>
                <?php 
                    $cat_theme = htmlspecialchars($recipe['cat_color'] ?? 'orange'); 
                    $cat_name = htmlspecialchars($recipe['cat_name'] ?? 'Uncategorized');
                ?>
                <div class="bg-white rounded-3xl shadow-sm hover:shadow-xl transition duration-300 border border-gray-100 flex flex-col overflow-hidden group">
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
                                <span class="font-medium"><?= htmlspecialchars($recipe['first_name'] . ' ' . $recipe['last_name']) ?></span>
                            </div>
                            <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="text-<?= $cat_theme ?>-600 font-bold text-sm hover:text-<?= $cat_theme ?>-800 transition bg-<?= $cat_theme ?>-50 hover:bg-<?= $cat_theme ?>-100 px-4 py-2 rounded-full">
                                View <i class="fa-solid fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if(empty($community_recipes)): ?>
                <div class="col-span-1 sm:col-span-2 lg:col-span-3 text-center py-20 md:py-32 bg-white rounded-3xl border border-dashed border-gray-300 shadow-sm mx-4 md:mx-0">
                    <div class="w-24 h-24 bg-orange-50 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fa-solid fa-users-slash text-4xl text-orange-400"></i>
                    </div>
                    <h3 class="text-2xl font-extrabold text-gray-900 mb-2">No recipes found</h3>
                    <p class="text-gray-500 mt-2 max-w-md mx-auto px-4">We couldn't find any community recipes matching your search. Why not be the first to share one?</p>
                    <button onclick="openUploadModal()" class="mt-8 inline-block bg-orange-600 hover:bg-orange-700 text-white font-bold py-3.5 px-8 rounded-xl transition shadow-lg transform hover:-translate-y-0.5">Upload a Recipe</button>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- ========================================== -->
<!-- MOBILE FLOATING ACTION BUTTON (FAB)        -->
<!-- Visible only on mobile screens (md:hidden) -->
<!-- ========================================== -->
<button onclick="openUploadModal()" class="md:hidden fixed bottom-24 right-5 bg-orange-600 text-white w-14 h-14 rounded-full shadow-[0_10px_25px_rgba(234,88,12,0.5)] flex items-center justify-center text-2xl z-[85] hover:bg-orange-700 transition-transform transform active:scale-90 border-2 border-white">
    <i class="fa-solid fa-plus"></i>
</button>

<?php 
include 'includes/upload_modal.php'; 
include 'includes/footer.php'; 
?>