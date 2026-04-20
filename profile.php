<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';

// Protect page
require_login();

$user_id = $_SESSION['user_id'];
$message = '';

// Handle Actions (PRG Pattern)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    // ACTION: Change Password
    if ($_POST['action'] == 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password !== $confirm_password) {
            $_SESSION['profile_msg'] = "<div class='bg-red-50 text-red-700 p-4 rounded-xl mb-6 border border-red-200'>New passwords do not match.</div>";
        } else {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user_data = $stmt->fetch();

            if (password_verify($current_password, $user_data['password_hash'])) {
                // Hash and update new password
                $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_hash, $user_id]);
                $_SESSION['profile_msg'] = "<div class='bg-green-50 text-green-700 p-4 rounded-xl mb-6 border border-green-200'>Password updated successfully!</div>";
            } else {
                $_SESSION['profile_msg'] = "<div class='bg-red-50 text-red-700 p-4 rounded-xl mb-6 border border-red-200'>Current password is incorrect.</div>";
            }
        }
        header("Location: profile.php?tab=settings");
        exit();
    }

    // ACTION: Delete Recipe
    if ($_POST['action'] == 'delete_recipe') {
        $recipe_id = filter_input(INPUT_POST, 'recipe_id', FILTER_VALIDATE_INT);
        // Ensure the recipe belongs to the logged-in user before deleting!
        $stmt = $pdo->prepare("DELETE FROM recipes WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$recipe_id, $user_id])) {
            $_SESSION['profile_msg'] = "<div class='bg-green-50 text-green-700 p-4 rounded-xl mb-6 border border-green-200'>Recipe deleted successfully.</div>";
        }
        header("Location: profile.php");
        exit();
    }

    // ACTION: Edit Recipe (FIXED for category_id)
    if ($_POST['action'] == 'edit_recipe') {
        $recipe_id = filter_input(INPUT_POST, 'recipe_id', FILTER_VALIDATE_INT);
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $category_name = $_POST['category'];
        $difficulty = $_POST['difficulty'];
        $prep_time = trim($_POST['prep_time']);
        $cook_time = trim($_POST['cook_time']);
        $servings = intval($_POST['servings']);
        $ingredients = trim($_POST['ingredients']);
        $dietary_preference = $_POST['dietary_preference'];
        $tips = trim($_POST['tips']);
        
        // 1. Look up the category_id from the new categories table
        $category_id = null;
        try {
            $cat_stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
            $cat_stmt->execute([$category_name]);
            $cat_row = $cat_stmt->fetch();
            if ($cat_row) {
                $category_id = $cat_row['id'];
            }
        } catch (PDOException $e) {}

        // Handle optional new image upload
        $image_query_part = "";
        $params = [$title, $description, $category_id, $difficulty, $prep_time, $cook_time, $servings, $ingredients, $dietary_preference, $tips];

        if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/community/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $file_info = pathinfo($_FILES['image']['name']);
            $ext = strtolower($file_info['extension']);
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $target_file = $upload_dir . uniqid('recipe_', true) . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    $image_query_part = ", image_url = ?";
                    $params[] = $target_file;
                }
            }
        }

        $params[] = $recipe_id;
        $params[] = $user_id; // Security check

        // FIXED: Uses category_id instead of category
        $sql = "UPDATE recipes SET title=?, description=?, category_id=?, difficulty=?, prep_time=?, cook_time=?, servings=?, ingredients=?, dietary_preference=?, tips=? $image_query_part WHERE id=? AND user_id=?";
        
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            $_SESSION['profile_msg'] = "<div class='bg-green-50 text-green-700 p-4 rounded-xl mb-6 border border-green-200'>Recipe updated successfully!</div>";
        } else {
            $_SESSION['profile_msg'] = "<div class='bg-red-50 text-red-700 p-4 rounded-xl mb-6 border border-red-200'>Failed to update recipe.</div>";
        }
        header("Location: profile.php");
        exit();
    }
}

// Fetch session message
if (isset($_SESSION['profile_msg'])) {
    $message = $_SESSION['profile_msg'];
    unset($_SESSION['profile_msg']);
}

// Fetch User Details
$stmt = $pdo->prepare("SELECT first_name, last_name, email, created_at FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// FIXED: Fetch Recipes submitted by this user (Joined with Categories for colors & modal data)
$stmt = $pdo->prepare("
    SELECT r.*, c.name as category, c.theme_color as cat_color 
    FROM recipes r 
    LEFT JOIN categories c ON r.category_id = c.id 
    WHERE r.user_id = ? 
    ORDER BY r.created_at DESC
");
$stmt->execute([$user_id]);
$my_recipes = $stmt->fetchAll();

// FIXED: Fetch Liked/Saved Recipes (Wishlist) (Joined with Categories for colors)
$stmt = $pdo->prepare("
    SELECT r.*, u.first_name, u.last_name, c.name as category, c.theme_color as cat_color 
    FROM wishlists w 
    JOIN recipes r ON w.recipe_id = r.id 
    JOIN users u ON r.user_id = u.id 
    LEFT JOIN categories c ON r.category_id = c.id
    WHERE w.user_id = ? 
    ORDER BY w.added_at DESC
");
$stmt->execute([$user_id]);
$saved_recipes = $stmt->fetchAll();

$active_tab = $_GET['tab'] ?? 'recipes';

include 'includes/header.php';
?>

<div class="bg-gray-50 min-h-screen py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <?= $message ?>

        <!-- Profile Header Widget -->
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden mb-8">
            <div class="h-32 bg-gradient-to-r from-orange-400 to-orange-600 relative overflow-hidden">
                <i class="fa-solid fa-kitchen-set absolute -right-10 -bottom-10 text-[150px] text-white/20 transform -rotate-12"></i>
            </div>
            <div class="px-8 pb-8 relative">
                <div class="flex flex-col sm:flex-row items-center sm:items-end -mt-12 sm:-mt-16 mb-4 sm:mb-0">
                    <div class="w-24 h-24 sm:w-32 sm:h-32 bg-white rounded-full p-2 shadow-lg mb-4 sm:mb-0 sm:mr-6">
                        <div class="w-full h-full bg-orange-100 rounded-full flex items-center justify-center text-4xl sm:text-5xl font-extrabold text-orange-600 border-2 border-orange-200">
                            <?= strtoupper(substr($user['first_name'], 0, 1)) ?>
                        </div>
                    </div>
                    <div class="text-center sm:text-left pb-2">
                        <h1 class="text-3xl font-extrabold text-gray-900"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h1>
                        <p class="text-gray-500 flex items-center justify-center sm:justify-start mt-1 font-medium">
                            <i class="fa-solid fa-envelope text-orange-400 mr-2"></i> <?= htmlspecialchars($user['email']) ?>
                        </p>
                    </div>
                    <div class="mt-4 sm:mt-0 sm:ml-auto pb-2 flex gap-3">
                        <span class="bg-gray-100 text-gray-600 text-sm font-bold px-4 py-2.5 rounded-xl flex items-center shadow-sm">
                            <i class="fa-regular fa-calendar-check mr-2 text-orange-500"></i> Member since <?= date("M Y", strtotime($user['created_at'])) ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Custom Tabs Navigation -->
            <div class="flex border-t border-gray-100 px-8 bg-gray-50/50">
                <button onclick="switchTab('recipes')" id="tab-btn-recipes" class="tab-btn py-4 px-6 font-bold text-sm border-b-2 transition-colors duration-200 <?= $active_tab == 'recipes' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                    <i class="fa-solid fa-book-open mr-2"></i> My Shared Recipes (<?= count($my_recipes) ?>)
                </button>
                <button onclick="switchTab('saved')" id="tab-btn-saved" class="tab-btn py-4 px-6 font-bold text-sm border-b-2 transition-colors duration-200 <?= $active_tab == 'saved' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                    <i class="fa-solid fa-bookmark mr-2"></i> Saved & Liked (<?= count($saved_recipes) ?>)
                </button>
                <button onclick="switchTab('settings')" id="tab-btn-settings" class="tab-btn py-4 px-6 font-bold text-sm border-b-2 transition-colors duration-200 <?= $active_tab == 'settings' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                    <i class="fa-solid fa-gear mr-2"></i> Account Settings
                </button>
            </div>
        </div>

        <!-- TAB CONTENT: My Recipes -->
        <div id="tab-content-recipes" class="tab-content <?= $active_tab == 'recipes' ? '' : 'hidden' ?>">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Recipes I've Published</h2>
                <button onclick="openUploadModal()" class="bg-orange-600 hover:bg-orange-700 text-white font-bold py-2 px-5 rounded-lg transition shadow-sm flex items-center text-sm">
                    <i class="fa-solid fa-plus mr-2"></i> Post New
                </button>
            </div>

            <?php if(count($my_recipes) > 0): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach($my_recipes as $recipe): ?>
                        <?php 
                            $cat_theme = htmlspecialchars($recipe['cat_color'] ?? 'orange');
                            $cat_name = htmlspecialchars($recipe['category'] ?? 'Uncategorized');
                        ?>
                        <div class="bg-white rounded-2xl shadow-sm hover:shadow-md transition border border-gray-100 overflow-hidden flex flex-col group">
                            <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="relative h-48 block overflow-hidden bg-gray-100">
                                <?php if(!empty($recipe['image_url'])): ?>
                                    <img class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500" 
                                         src="<?= htmlspecialchars($recipe['image_url']) ?>" alt="<?= htmlspecialchars($recipe['title']) ?>">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-gray-400 group-hover:scale-105 transition"><i class="fa-solid fa-utensils text-4xl"></i></div>
                                <?php endif; ?>
                                <div class="absolute top-2 right-2 bg-white/90 backdrop-blur px-2 py-1 rounded text-xs font-bold text-gray-800 shadow">
                                    <?= htmlspecialchars($recipe['difficulty']) ?>
                                </div>
                            </a>
                            <div class="p-5 flex-grow flex flex-col">
                                <span class="text-xs font-bold text-<?= $cat_theme ?>-600 uppercase tracking-wider mb-1"><?= $cat_name ?></span>
                                <h3 class="text-lg font-bold text-gray-900 mb-2 leading-tight"><?= htmlspecialchars($recipe['title']) ?></h3>
                                <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?= htmlspecialchars($recipe['description']) ?></p>
                                
                                <div class="mt-auto border-t border-gray-100 pt-4 flex justify-between items-center text-sm">
                                    <span class="text-gray-400 font-medium"><i class="fa-regular fa-clock mr-1"></i> <?= date("M j, Y", strtotime($recipe['created_at'])) ?></span>
                                    <div class="flex space-x-2">
                                        <!-- Edit Button calls JS function to populate modal -->
                                        <button type="button" onclick="openEditModal(<?= htmlspecialchars(json_encode($recipe)) ?>)" class="text-blue-500 hover:text-blue-700 hover:bg-blue-50 w-8 h-8 rounded-full flex items-center justify-center transition tooltip" title="Edit Recipe">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <!-- Delete Form -->
                                        <form action="profile.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this recipe? This cannot be undone.');" class="inline">
                                            <input type="hidden" name="action" value="delete_recipe">
                                            <input type="hidden" name="recipe_id" value="<?= $recipe['id'] ?>">
                                            <button type="submit" class="text-red-500 hover:text-red-700 hover:bg-red-50 w-8 h-8 rounded-full flex items-center justify-center transition tooltip" title="Delete Recipe">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-3xl p-12 text-center border border-dashed border-gray-300 shadow-sm">
                    <div class="w-20 h-20 bg-orange-50 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl text-orange-400">
                        <i class="fa-solid fa-plate-wheat"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">You haven't shared any recipes yet</h3>
                    <p class="text-gray-500 mb-6">Contribute to the Community Cookbook and show off your culinary skills!</p>
                    <button onclick="openUploadModal()" class="inline-block bg-orange-600 hover:bg-orange-700 text-white font-bold py-3 px-8 rounded-xl transition shadow">Post Your First Recipe</button>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB CONTENT: Saved Recipes -->
        <div id="tab-content-saved" class="tab-content <?= $active_tab == 'saved' ? '' : 'hidden' ?>">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-900">My Wishlist & Favorites</h2>
            </div>
            
            <?php if(count($saved_recipes) > 0): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach($saved_recipes as $recipe): ?>
                        <?php 
                            $cat_theme = htmlspecialchars($recipe['cat_color'] ?? 'orange');
                            $cat_name = htmlspecialchars($recipe['category'] ?? 'Uncategorized');
                        ?>
                        <div class="bg-white rounded-2xl shadow-sm hover:shadow-md transition border border-gray-100 overflow-hidden flex flex-col group">
                            <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="relative h-48 block overflow-hidden bg-gray-100">
                                <?php if(!empty($recipe['image_url'])): ?>
                                    <img class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500" src="<?= htmlspecialchars($recipe['image_url']) ?>" alt="Food">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-gray-400 group-hover:scale-105 transition"><i class="fa-solid fa-utensils text-4xl"></i></div>
                                <?php endif; ?>
                                <div class="absolute top-2 right-2 bg-blue-500 text-white px-2 py-1 rounded text-xs font-bold shadow flex items-center">
                                    <i class="fa-solid fa-bookmark mr-1"></i> Saved
                                </div>
                            </a>
                            <div class="p-5 flex-grow flex flex-col">
                                <span class="text-xs font-bold text-<?= $cat_theme ?>-600 uppercase tracking-wider mb-1"><?= $cat_name ?></span>
                                <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="block mb-2">
                                    <h3 class="text-lg font-bold text-gray-900 leading-tight group-hover:text-blue-600 transition"><?= htmlspecialchars($recipe['title']) ?></h3>
                                </a>
                                <div class="mt-auto pt-3 flex items-center justify-between text-xs text-gray-500 border-t border-gray-50">
                                    <div class="flex items-center">
                                        <i class="fa-solid fa-user-circle text-gray-400 mr-1 text-sm"></i> By <span class="font-semibold text-gray-700 ml-1"><?= htmlspecialchars($recipe['first_name'] . ' ' . $recipe['last_name']) ?></span>
                                    </div>
                                    <a href="recipe_detail.php?id=<?= $recipe['id'] ?>" class="text-orange-600 hover:text-orange-800 font-bold">View <i class="fa-solid fa-arrow-right text-xs ml-1"></i></a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-3xl p-12 text-center border border-dashed border-gray-300 shadow-sm">
                    <div class="w-20 h-20 bg-blue-50 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl text-blue-400">
                        <i class="fa-regular fa-bookmark"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">Your wishlist is empty</h3>
                    <p class="text-gray-500 mb-6">Explore the Recipe Collection and save your favorites to find them easily later!</p>
                    <a href="recipes.php" class="inline-block bg-gray-900 hover:bg-black text-white font-bold py-3 px-8 rounded-xl transition shadow">Browse Recipes</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB CONTENT: Settings -->
        <div id="tab-content-settings" class="tab-content <?= $active_tab == 'settings' ? '' : 'hidden' ?>">
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 max-w-2xl">
                <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center"><i class="fa-solid fa-shield-halved text-orange-500 mr-3"></i> Security Settings</h2>
                
                <form action="profile.php" method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="mb-5">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Current Password</label>
                        <input type="password" name="current_password" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white focus:bg-white">
                    </div>
                    
                    <div class="mb-5 border-t border-gray-100 pt-5">
                        <label class="block text-sm font-bold text-gray-700 mb-2">New Password</label>
                        <input type="password" name="new_password" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white focus:bg-white">
                    </div>
                    
                    <div class="mb-8">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Confirm New Password</label>
                        <input type="password" name="confirm_password" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white focus:bg-white">
                    </div>
                    
                    <button type="submit" class="bg-gray-900 text-white font-bold py-3 px-8 rounded-xl hover:bg-black transition shadow-lg transform hover:-translate-y-0.5">
                        Update Password
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>

<!-- Edit Recipe Modal -->
<div id="editRecipeModal" class="fixed inset-0 bg-gray-900/80 backdrop-blur-sm z-[9999] hidden items-center justify-center overflow-y-auto pt-10 pb-10">
    <div class="bg-white p-8 rounded-3xl shadow-2xl w-full max-w-3xl relative m-auto transform transition-all">
        <button onclick="closeEditModal()" class="absolute top-6 right-6 text-gray-400 hover:text-gray-800 transition bg-gray-100 rounded-full w-10 h-10 flex items-center justify-center text-lg"><i class="fa-solid fa-xmark"></i></button>
        
        <div class="mb-8 border-b border-gray-100 pb-4">
            <h2 class="text-3xl font-extrabold text-gray-900 flex items-center"><i class="fa-solid fa-pen-to-square text-blue-500 mr-3"></i> Edit Recipe</h2>
        </div>
        
        <form action="profile.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit_recipe">
            <input type="hidden" name="recipe_id" id="edit_recipe_id" value="">
            
            <div class="mb-5">
                <label class="block text-sm font-bold text-gray-700 mb-2">Recipe Title</label>
                <input type="text" name="title" id="edit_title" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-5">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Prep Time</label>
                    <input type="text" name="prep_time" id="edit_prep_time" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Cook Time</label>
                    <input type="text" name="cook_time" id="edit_cook_time" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Servings</label>
                    <input type="number" name="servings" id="edit_servings" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-5">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Category</label>
                    <select name="category" id="edit_category" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50">
                        <option value="Italian">Italian</option>
                        <option value="Asian">Asian</option>
                        <option value="Mexican">Mexican</option>
                        <option value="American">American</option>
                        <option value="Dessert">Dessert</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Dietary Preference</label>
                    <select name="dietary_preference" id="edit_dietary" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50">
                        <option value="None">None (Standard)</option>
                        <option value="Vegetarian">Vegetarian</option>
                        <option value="Vegan">Vegan</option>
                        <option value="Gluten-Free">Gluten-Free</option>
                        <option value="Keto">Keto</option>
                        <option value="Dairy-Free">Dairy-Free</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Experience Level</label>
                    <select name="difficulty" id="edit_difficulty" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50">
                        <option value="Easy">Beginner (Easy)</option>
                        <option value="Medium">Intermediate (Medium)</option>
                        <option value="Hard">Advanced (Hard)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Ingredients</label>
                    <textarea name="ingredients" id="edit_ingredients" rows="4" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Preparation Steps</label>
                    <textarea name="description" id="edit_description" rows="4" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50"></textarea>
                </div>
            </div>
            
            <div class="mb-5">
                <label class="block text-sm font-bold text-gray-700 mb-2">Chef's Tips (Optional)</label>
                <input type="text" name="tips" id="edit_tips" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50">
            </div>

            <div class="mb-8">
                <label class="block text-sm font-bold text-gray-700 mb-2">Update Photo (Leave blank to keep current image)</label>
                <div class="flex items-center justify-center w-full">
                    <label class="flex flex-col items-center justify-center w-full h-24 border-2 border-gray-300 border-dashed rounded-xl cursor-pointer bg-gray-50 hover:bg-blue-50 hover:border-blue-300 transition group">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <i class="fa-solid fa-cloud-arrow-up text-2xl text-gray-400 group-hover:text-blue-500 mb-1 transition"></i>
                            <p class="text-xs text-gray-500"><span class="font-bold text-gray-700">Click to replace image</span></p>
                            <p id="editFileNameDisplay" class="text-xs font-bold text-blue-600 mt-1 hidden"></p>
                        </div>
                        <input type="file" name="image" accept="image/*" class="hidden" onchange="updateEditFileName(this)" />
                    </label>
                </div>
            </div>

            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-4 rounded-xl hover:bg-blue-700 transition shadow-lg text-lg transform hover:-translate-y-0.5">Save Changes</button>
        </form>
    </div>
</div>

<script>
    // Tab Switching Logic
    function switchTab(tabId) {
        // Hide all contents
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        // Show target content
        document.getElementById('tab-content-' + tabId).classList.remove('hidden');
        
        // Reset all buttons styling
        document.querySelectorAll('.tab-btn').forEach(el => {
            el.classList.remove('border-orange-500', 'text-orange-600');
            el.classList.add('border-transparent', 'text-gray-500');
        });
        
        // Active button styling
        const activeBtn = document.getElementById('tab-btn-' + tabId);
        activeBtn.classList.remove('border-transparent', 'text-gray-500');
        activeBtn.classList.add('border-orange-500', 'text-orange-600');

        // Update URL to remember tab
        window.history.replaceState(null, null, "?tab=" + tabId);
    }

    // Modal Edit Logic - Uses passed JSON to populate the form dynamically
    function openEditModal(recipe) {
        document.getElementById('edit_recipe_id').value = recipe.id;
        document.getElementById('edit_title').value = recipe.title;
        document.getElementById('edit_prep_time').value = recipe.prep_time;
        document.getElementById('edit_cook_time').value = recipe.cook_time;
        document.getElementById('edit_servings').value = recipe.servings;
        // This will perfectly map because we aliased c.name to "category" in our PHP SQL Join!
        document.getElementById('edit_category').value = recipe.category;
        document.getElementById('edit_dietary').value = recipe.dietary_preference;
        document.getElementById('edit_difficulty').value = recipe.difficulty;
        document.getElementById('edit_ingredients').value = recipe.ingredients;
        document.getElementById('edit_description').value = recipe.description;
        document.getElementById('edit_tips').value = recipe.tips;
        
        const modal = document.getElementById('editRecipeModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden'; 
    }

    function closeEditModal() {
        const modal = document.getElementById('editRecipeModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = 'auto'; 
    }

    function updateEditFileName(input) {
        const display = document.getElementById('editFileNameDisplay');
        if(input.files && input.files[0]) {
            display.textContent = 'Selected: ' + input.files[0].name;
            display.classList.remove('hidden');
        } else {
            display.classList.add('hidden');
        }
    }
</script>

<?php 
include 'includes/upload_modal.php'; 
include 'includes/footer.php'; 
?>