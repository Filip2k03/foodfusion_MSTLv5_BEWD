<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';

// 1. Get the recipe ID from the URL (e.g., recipe_detail.php?id=1)
$recipe_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$recipe_id) abort(404);

// 2. Handle Comment Submission (PRG Pattern)
$comment_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text'])) {
    require_login(); 
    $comment_text = trim($_POST['comment_text']);
    
    if (!empty($comment_text)) {
        $stmt = $pdo->prepare("INSERT INTO comments (user_id, recipe_id, comment_text) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $recipe_id, $comment_text]);
        header("Location: recipe_detail.php?id=" . $recipe_id . "&comment=success#comments");
        exit();
    }
}
if(isset($_GET['comment']) && $_GET['comment'] == 'success') {
    $comment_msg = "<div class='bg-green-50 border border-green-200 text-green-700 p-4 rounded-xl shadow-sm mb-6 flex items-center'><i class='fa-solid fa-check-circle mr-2'></i> Comment added successfully!</div>";
}

// 3. Fetch Recipe Details (UPGRADED: Joins Categories & Likes)
$stmt = $pdo->prepare("
    SELECT r.*, u.first_name, u.last_name, 
           c.name as cat_name, c.theme_color as cat_color,
           (SELECT COUNT(*) FROM recipe_likes WHERE recipe_id = r.id) as like_count
    FROM recipes r 
    JOIN users u ON r.user_id = u.id 
    LEFT JOIN categories c ON r.category_id = c.id
    WHERE r.id = ?
");
$stmt->execute([$recipe_id]);
$recipe = $stmt->fetch();
if (!$recipe) abort(404);

// 4. Fetch Comments for this recipe
$stmt = $pdo->prepare("SELECT c.*, u.first_name, u.last_name FROM comments c JOIN users u ON c.user_id = u.id WHERE c.recipe_id = ? ORDER BY c.created_at DESC");
$stmt->execute([$recipe_id]);
$comments = $stmt->fetchAll();

// 5. Fetch Recommended / Related Recipes
$stmt = $pdo->prepare("
    SELECT r.*, u.first_name, u.last_name, c.name as cat_name, c.theme_color as cat_color 
    FROM recipes r 
    JOIN users u ON r.user_id = u.id 
    LEFT JOIN categories c ON r.category_id = c.id
    WHERE r.category_id = ? AND r.id != ? 
    ORDER BY r.created_at DESC LIMIT 3
");
$stmt->execute([$recipe['category_id'], $recipe_id]);
$recommended_recipes = $stmt->fetchAll();

// 6. Check User Interaction States (Has the user already liked/saved this?)
$user_liked = false;
$user_saved = false;
if (is_logged_in()) {
    $stmt_check = $pdo->prepare("SELECT id FROM recipe_likes WHERE user_id = ? AND recipe_id = ?");
    $stmt_check->execute([$_SESSION['user_id'], $recipe_id]);
    $user_liked = (bool)$stmt_check->fetch();

    $stmt_check = $pdo->prepare("SELECT id FROM wishlists WHERE user_id = ? AND recipe_id = ?");
    $stmt_check->execute([$_SESSION['user_id'], $recipe_id]);
    $user_saved = (bool)$stmt_check->fetch();
}

// Set dynamic theme color
$theme = htmlspecialchars($recipe['cat_color'] ?? 'orange');
$cat_name = htmlspecialchars($recipe['cat_name'] ?? $recipe['category'] ?? 'Uncategorized');

include 'includes/header.php';
?>

<!-- UPGRADED: Custom Print Styles for a beautiful text-only PDF -->
<style>
    @media print {
        /* 1. Hide Global UI Elements (Navbar, Footer, Modals) */
        nav, footer, #cookieBanner, .modal, #mobileMenuOverlay { display: none !important; }
        
        /* 2. Normalize Body & Main container for Print */
        body { background: white !important; font-family: Georgia, serif !important; }
        main { display: block !important; padding: 0 !important; margin: 0 !important; }
        
        /* 3. Explicitly hide non-print sections (Comments, Recommendations, Images) */
        .no-print, .no-print * { display: none !important; }
        img { display: none !important; }
        
        /* 4. Force High Contrast (Black text, transparent backgrounds) */
        * { 
            color: #000 !important; 
            background: transparent !important; 
            box-shadow: none !important; 
            text-shadow: none !important; 
        }
        
        /* 5. Fix Hero Section (Remove fixed heights and absolute positioning) */
        .print-hero { 
            height: auto !important; 
            padding-bottom: 15px !important;
            border-bottom: 2px solid #000 !important;
            margin-bottom: 20px !important;
        }
        .print-hero-text { 
            position: static !important; 
            padding: 0 !important; 
        }
        .print-title { 
            font-size: 28pt !important; 
            margin: 15px 0 !important; 
            line-height: 1.1 !important;
        }
        
        /* 6. Formatting Borders & Badges */
        .print-badge { border: 1px solid #000 !important; padding: 2px 8px !important; }
        .print-avatar { border: 1px solid #000 !important; }
        .print-step-num { border: 1px solid #000 !important; border-radius: 50% !important; }
        .print-tip-box { border: 2px dashed #000 !important; padding: 20px !important; margin-top: 20px !important; }
        
        /* 7. Clean up metrics bar */
        .print-stats { 
            border: 1px solid #000 !important; 
            border-left: none !important;
            border-right: none !important;
            border-radius: 0 !important; 
            margin: 20px 0 !important; 
            padding: 15px 0 !important;
        }
        
        /* 8. Prevent page breaks inside lists and flex containers */
        p, li, .flex { page-break-inside: avoid; }
    }
</style>

<div class="bg-gray-50 min-h-screen py-6 md:py-10 pb-24 md:pb-12">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8" id="printable-recipe">
        
        <!-- Recipe Hero Section -->
        <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden mb-8 relative print-reset">
            <!-- Added print-hero class -->
            <div class="h-80 sm:h-[500px] relative w-full group print-hero">
                <!-- Added no-print class to image and gradient -->
                <img src="<?= htmlspecialchars($recipe['image_url'] ?? 'https://images.unsplash.com/photo-1495521821757-a1efb6729352?ixlib=rb-1.2.1&auto=format&fit=crop&w=1200&q=80') ?>" 
                     alt="<?= htmlspecialchars($recipe['title']) ?>" 
                     class="w-full h-full object-cover transition duration-700 group-hover:scale-105 no-print">
                <div class="absolute inset-0 bg-gradient-to-t from-gray-900/90 via-gray-900/40 to-transparent no-print"></div>
                
                <!-- Floating Action Buttons (Top) -->
                <div class="absolute top-6 left-6 right-6 flex justify-between items-start no-print">
                    <a href="javascript:history.back()" class="bg-white/20 hover:bg-white/40 backdrop-blur-md text-white w-12 h-12 rounded-full flex items-center justify-center transition shadow-sm border border-white/20">
                        <i class="fa-solid fa-arrow-left text-xl"></i>
                    </a>
                    <div class="flex gap-3">
                        <button onclick="window.print()" class="bg-white/20 hover:bg-white/40 backdrop-blur-md text-white w-12 h-12 rounded-full flex items-center justify-center transition shadow-sm border border-white/20 tooltip" title="Print/Save as PDF">
                            <i class="fa-solid fa-print"></i>
                        </button>
                        <button onclick="shareResource('<?= htmlspecialchars(addslashes($recipe['title'])) ?>', window.location.href)" class="bg-white/20 hover:bg-white/40 backdrop-blur-md text-white w-12 h-12 rounded-full flex items-center justify-center transition shadow-sm border border-white/20 tooltip" title="Share">
                            <i class="fa-solid fa-share-nodes"></i>
                        </button>
                    </div>
                </div>

                <!-- Added print-hero-text and print-badge/print-title classes -->
                <div class="absolute bottom-8 left-8 right-8 text-white print-hero-text">
                    <div class="flex flex-wrap gap-2 mb-4">
                        <span class="bg-<?= $theme ?>-500 px-4 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-widest shadow-md print-badge"><?= $cat_name ?></span>
                        <span class="bg-white/20 backdrop-blur-md px-4 py-1.5 rounded-full text-xs font-bold uppercase tracking-widest shadow-md border border-white/10 print-badge"><i class="fa-solid fa-fire text-<?= $theme ?>-300 mr-1"></i> <?= htmlspecialchars($recipe['difficulty']) ?></span>
                        
                        <?php if(!empty($recipe['dietary_preference']) && $recipe['dietary_preference'] !== 'None'): ?>
                            <span class="bg-green-500/90 backdrop-blur-md px-4 py-1.5 rounded-full text-xs font-bold uppercase tracking-widest shadow-md border border-green-400/20 print-badge"><i class="fa-solid fa-leaf mr-1"></i> <?= htmlspecialchars($recipe['dietary_preference']) ?></span>
                        <?php endif; ?>
                    </div>
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold mt-3 leading-tight drop-shadow-lg print-title"><?= htmlspecialchars($recipe['title']) ?></h1>
                </div>
            </div>
            
            <div class="p-6 md:p-10">
                <!-- Meta Bar: User Info & Actions -->
                <div class="flex flex-col sm:flex-row items-center justify-between border-b border-gray-100 pb-8 mb-8 gap-6 no-print">
                    <div class="flex items-center w-full sm:w-auto">
                        <div class="w-16 h-16 bg-gray-100 text-gray-700 rounded-full flex items-center justify-center font-extrabold text-2xl mr-4 border-2 border-gray-200 shadow-sm print-avatar">
                            <?= strtoupper(substr($recipe['first_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 uppercase tracking-widest font-bold mb-1">Recipe Crafted By</p>
                            <p class="font-extrabold text-gray-900 text-xl"><?= htmlspecialchars($recipe['first_name'] . ' ' . $recipe['last_name']) ?></p>
                        </div>
                    </div>
                    <div class="flex w-full sm:w-auto gap-3">
                        <button onclick="toggleInteraction('like', <?= $recipe['id'] ?>)" id="btn-like" class="flex-1 sm:flex-none <?= $user_liked ? 'bg-red-50 text-red-500 border-red-200' : 'bg-gray-50 hover:bg-red-50 text-gray-600 hover:text-red-500 border-gray-200' ?> px-6 py-3 rounded-2xl font-bold transition flex justify-center items-center shadow-sm border">
                            <i class="<?= $user_liked ? 'fa-solid' : 'fa-regular' ?> fa-heart mr-2 text-xl" id="icon-like"></i> 
                            <span id="text-like"><?= $recipe['like_count'] ?> Likes</span>
                        </button>
                        <button onclick="toggleInteraction('save', <?= $recipe['id'] ?>)" id="btn-save" class="flex-1 sm:flex-none <?= $user_saved ? 'bg-blue-50 text-blue-500 border-blue-200' : 'bg-gray-50 hover:bg-blue-50 text-gray-600 hover:text-blue-500 border-gray-200' ?> px-6 py-3 rounded-2xl font-bold transition flex justify-center items-center shadow-sm border">
                            <i class="<?= $user_saved ? 'fa-solid' : 'fa-regular' ?> fa-bookmark mr-2 text-xl" id="icon-save"></i> 
                            <span id="text-save"><?= $user_saved ? 'Saved' : 'Save' ?></span>
                        </button>
                    </div>
                </div>

                <!-- Recipe Metrics Bar (Prep, Cook, Servings) -->
                <!-- Added print-stats class -->
                <div class="bg-<?= $theme ?>-50 rounded-[2rem] p-6 md:p-8 mb-10 flex flex-wrap justify-around items-center text-center border border-<?= $theme ?>-100 shadow-inner print-stats">
                    <div class="flex flex-col items-center p-2">
                        <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-sm mb-3 text-<?= $theme ?>-500 text-xl"><i class="fa-regular fa-clock"></i></div>
                        <span class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Prep Time</span>
                        <span class="text-xl font-extrabold text-gray-900"><?= htmlspecialchars($recipe['prep_time'] ?? '15 mins') ?></span>
                    </div>
                    <div class="hidden sm:block w-px h-16 bg-<?= $theme ?>-200"></div>
                    <div class="flex flex-col items-center p-2">
                        <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-sm mb-3 text-red-500 text-xl"><i class="fa-solid fa-fire-burner"></i></div>
                        <span class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Cook Time</span>
                        <span class="text-xl font-extrabold text-gray-900"><?= htmlspecialchars($recipe['cook_time'] ?? '30 mins') ?></span>
                    </div>
                    <div class="hidden sm:block w-px h-16 bg-<?= $theme ?>-200"></div>
                    <div class="flex flex-col items-center p-2">
                        <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-sm mb-3 text-blue-500 text-xl"><i class="fa-solid fa-users"></i></div>
                        <span class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Servings</span>
                        <span class="text-xl font-extrabold text-gray-900"><?= htmlspecialchars($recipe['servings'] ?? '2') ?> People</span>
                    </div>
                </div>

                <!-- Main Content Split (Ingredients vs Instructions) -->
                <div class="flex flex-col lg:flex-row gap-12">
                    
                    <!-- Left Sidebar: Interactive Ingredients -->
                    <div class="w-full lg:w-1/3">
                        <div class="sticky top-24">
                            <div class="flex items-center justify-between mb-6">
                                <h3 class="text-2xl font-extrabold text-gray-900 flex items-center"><i class="fa-solid fa-basket-shopping text-<?= $theme ?>-500 mr-3"></i> Ingredients</h3>
                            </div>
                            
                            <div class="bg-gray-50 p-6 rounded-3xl border border-gray-100 shadow-inner">
                                <p class="text-xs text-gray-400 font-bold uppercase tracking-widest mb-4 no-print">Click items to cross them off</p>
                                <ul class="space-y-3 text-gray-800 font-medium">
                                    <?php 
                                    $ingredients_list = explode("\n", htmlspecialchars($recipe['ingredients'] ?? "Ingredients not listed."));
                                    foreach($ingredients_list as $ingredient): 
                                        if(trim($ingredient)): 
                                    ?>
                                        <li class="flex items-start cursor-pointer transition-all duration-200 hover:text-<?= $theme ?>-600 group" onclick="this.classList.toggle('line-through'); this.classList.toggle('text-gray-400'); this.querySelector('.check-icon').classList.toggle('text-gray-300'); this.querySelector('.check-icon').classList.toggle('text-<?= $theme ?>-500');">
                                            <i class="fa-regular fa-circle-check check-icon text-gray-300 mt-1 mr-3 text-lg transition-colors group-hover:text-<?= $theme ?>-400"></i>
                                            <span class="leading-relaxed pt-0.5 select-none"><?= trim(str_replace('-', '', $ingredient)) ?></span>
                                        </li>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Instructions & Tips -->
                    <div class="w-full lg:w-2/3">
                        <h3 class="text-2xl font-extrabold text-gray-900 mb-6 flex items-center"><i class="fa-solid fa-list-ul text-<?= $theme ?>-500 mr-3"></i> Preparation Steps</h3>
                        
                        <div class="bg-white">
                            <?php 
                            // Split description into steps if numbers are used, else just show paragraphs
                            $steps = explode("\n", htmlspecialchars($recipe['description']));
                            $step_num = 1;
                            foreach($steps as $step): 
                                if(trim($step)):
                                    // Remove manual numbers if they exist so we can style them
                                    $clean_step = preg_replace('/^[0-9]+[\.\)]\s*/', '', trim($step));
                            ?>
                                <div class="flex mb-8 group">
                                    <div class="mr-6 shrink-0">
                                        <!-- Added print-step-num class -->
                                        <div class="w-10 h-10 bg-<?= $theme ?>-50 text-<?= $theme ?>-600 rounded-full flex items-center justify-center font-extrabold border border-<?= $theme ?>-100 shadow-sm group-hover:bg-<?= $theme ?>-500 group-hover:text-white transition-colors duration-300 print-step-num">
                                            <?= $step_num++ ?>
                                        </div>
                                    </div>
                                    <p class="text-gray-700 text-lg leading-relaxed pt-1.5"><?= $clean_step ?></p>
                                </div>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>

                        <!-- Chef's Tips Section -->
                        <!-- Added print-tip-box class -->
                        <?php if(!empty($recipe['tips'])): ?>
                            <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-3xl p-8 mt-10 relative overflow-hidden shadow-lg transform transition hover:-translate-y-1 print-tip-box">
                                <i class="fa-solid fa-lightbulb text-[120px] text-white/5 absolute -right-6 -bottom-6 transform -rotate-12 pointer-events-none no-print"></i>
                                <h4 class="text-xl font-extrabold text-white mb-3 relative z-10 flex items-center tracking-wide"><i class="fa-solid fa-star text-yellow-400 mr-3"></i> Chef's Secret Tip</h4>
                                <p class="text-gray-300 relative z-10 italic text-lg leading-relaxed">"<?= htmlspecialchars($recipe['tips']) ?>"</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recommended Recipes Section (No-Print) -->
        <?php if(!empty($recommended_recipes)): ?>
        <div class="mb-12 no-print">
            <h3 class="text-2xl font-extrabold text-gray-900 mb-6 border-l-4 border-<?= $theme ?>-500 pl-4">You Might Also Like</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                <?php foreach($recommended_recipes as $rec): ?>
                    <?php $rec_theme = htmlspecialchars($rec['cat_color'] ?? 'orange'); ?>
                    <div class="bg-white rounded-2xl shadow-sm hover:shadow-xl transition duration-300 border border-gray-100 overflow-hidden flex flex-col group cursor-pointer" onclick="window.location.href='recipe_detail.php?id=<?= $rec['id'] ?>'">
                        <div class="relative overflow-hidden h-40 block bg-gray-100">
                            <?php if(!empty($rec['image_url'])): ?>
                                <img class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500" src="<?= htmlspecialchars($rec['image_url']) ?>" alt="Recipe">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-gray-400"><i class="fa-solid fa-utensils text-4xl"></i></div>
                            <?php endif; ?>
                            <div class="absolute top-2 right-2 bg-white/90 backdrop-blur px-2 py-1 rounded text-xs font-bold text-gray-800 shadow">
                                <?= htmlspecialchars($rec['difficulty']) ?>
                            </div>
                        </div>
                        <div class="p-5 flex-grow flex flex-col">
                            <span class="text-xs font-bold text-<?= $rec_theme ?>-600 uppercase tracking-wider mb-1"><?= htmlspecialchars($rec['cat_name'] ?? $rec['category']) ?></span>
                            <h4 class="text-lg font-bold text-gray-900 leading-tight group-hover:text-<?= $rec_theme ?>-600 transition line-clamp-1 mb-3"><?= htmlspecialchars($rec['title']) ?></h4>
                            <div class="mt-auto border-t border-gray-50 pt-3 flex items-center text-xs text-gray-500">
                                <div class="w-6 h-6 bg-gray-200 text-gray-700 rounded-full flex items-center justify-center font-bold mr-2 text-[10px]">
                                    <?= strtoupper(substr($rec['first_name'], 0, 1)) ?>
                                </div>
                                <span class="font-medium"><?= htmlspecialchars($rec['first_name']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Comments Section (No-Print) -->
        <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-8 no-print" id="comments">
            <h3 class="text-2xl font-extrabold text-gray-900 mb-8"><i class="fa-regular fa-comments text-<?= $theme ?>-500 mr-3"></i> Community Comments (<?= count($comments) ?>)</h3>
            
            <?= $comment_msg ?>

            <!-- Add Comment Form -->
            <?php if(is_logged_in()): ?>
                <form action="recipe_detail.php?id=<?= $recipe['id'] ?>" method="POST" class="mb-10 bg-gray-50 p-6 rounded-3xl border border-gray-100 shadow-inner">
                    <div class="flex items-start gap-4">
                        <div class="hidden sm:flex w-12 h-12 bg-white text-gray-700 rounded-full items-center justify-center font-extrabold text-xl shrink-0 shadow-sm border border-gray-200">
                            <?= strtoupper(substr($_SESSION['first_name'], 0, 1)) ?>
                        </div>
                        <div class="flex-grow">
                            <textarea name="comment_text" rows="3" required placeholder="Did you try making this? Share your thoughts and tweaks!" class="w-full px-5 py-4 border border-gray-200 rounded-2xl focus:ring-4 focus:ring-<?= $theme ?>-500/20 focus:border-<?= $theme ?>-500 outline-none transition mb-3 bg-white font-medium"></textarea>
                            <div class="flex justify-end">
                                <button type="submit" class="bg-gray-900 text-white font-bold py-3 px-8 rounded-xl hover:bg-black transition shadow-lg transform hover:-translate-y-0.5">Post Comment</button>
                            </div>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="bg-gray-50 p-10 rounded-3xl border border-dashed border-gray-300 text-center mb-10">
                    <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-4 shadow-sm border border-gray-100">
                        <i class="fa-solid fa-lock text-2xl text-gray-400"></i>
                    </div>
                    <p class="text-gray-600 mb-6 text-lg font-medium">You must be logged in to join the conversation.</p>
                    <button onclick="openModal('loginModal')" class="bg-gray-900 text-white font-bold py-3 px-10 rounded-xl hover:bg-black transition shadow-lg">Log In to Comment</button>
                </div>
            <?php endif; ?>

            <!-- Comment List -->
            <div class="space-y-6">
                <?php foreach($comments as $comment): ?>
                    <div class="flex group">
                        <div class="w-12 h-12 bg-gray-100 text-gray-600 rounded-full flex items-center justify-center font-extrabold mr-4 shrink-0 text-lg border border-gray-200 shadow-sm">
                            <?= strtoupper(substr($comment['first_name'], 0, 1)) ?>
                        </div>
                        <div class="bg-white rounded-2xl rounded-tl-none p-6 flex-grow border border-gray-100 shadow-sm hover:shadow-md transition">
                            <div class="flex justify-between items-center mb-3 border-b border-gray-50 pb-3">
                                <h4 class="font-extrabold text-gray-900"><?= htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']) ?></h4>
                                <span class="text-xs text-gray-400 font-bold bg-gray-50 px-3 py-1 rounded-full"><i class="fa-regular fa-clock mr-1.5"></i> <?= date("M j, Y - g:i A", strtotime($comment['created_at'])) ?></span>
                            </div>
                            <p class="text-gray-700 text-base leading-relaxed"><?= nl2br(htmlspecialchars($comment['comment_text'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if(empty($comments)): ?>
                    <div class="text-center py-12 text-gray-400 border-2 border-dashed border-gray-100 rounded-3xl bg-white">
                        <i class="fa-regular fa-comment-dots text-5xl mb-4 text-gray-200"></i>
                        <p class="italic text-lg font-medium">No comments yet. Be the first to share your thoughts!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<!-- AJAX Interaction Script (Like & Save) & Share Utility -->
<script>
async function toggleInteraction(action, recipeId) {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('recipe_id', recipeId);

    try {
        const response = await fetch('actions/interact.php', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.status === 'success') {
            const icon = document.getElementById(`icon-${action}`);
            const text = document.getElementById(`text-${action}`);
            const btn = document.getElementById(`btn-${action}`);

            if (data.action === 'liked') {
                icon.classList.replace('fa-regular', 'fa-solid');
                btn.classList.remove('bg-gray-50', 'text-gray-600', 'border-gray-200', 'hover:bg-red-50');
                btn.classList.add('text-red-500', 'bg-red-50', 'border-red-200');
                // Increment visual counter
                let count = parseInt(text.innerText);
                text.innerText = (count + 1) + " Likes";
            } else if (data.action === 'unliked') {
                icon.classList.replace('fa-solid', 'fa-regular');
                btn.classList.add('bg-gray-50', 'text-gray-600', 'border-gray-200', 'hover:bg-red-50');
                btn.classList.remove('text-red-500', 'bg-red-50', 'border-red-200');
                // Decrement visual counter
                let count = parseInt(text.innerText);
                text.innerText = (count - 1) + " Likes";
            } else if (data.action === 'saved') {
                icon.classList.replace('fa-regular', 'fa-solid');
                text.innerText = 'Saved';
                btn.classList.remove('bg-gray-50', 'text-gray-600', 'border-gray-200', 'hover:bg-blue-50');
                btn.classList.add('text-blue-500', 'bg-blue-50', 'border-blue-200');
            } else if (data.action === 'unsaved') {
                icon.classList.replace('fa-solid', 'fa-regular');
                text.innerText = 'Save';
                btn.classList.add('bg-gray-50', 'text-gray-600', 'border-gray-200', 'hover:bg-blue-50');
                btn.classList.remove('text-blue-500', 'bg-blue-50', 'border-blue-200');
            }
        } else {
            // Trigger login modal if user is not authenticated
            if(typeof openModal === 'function') openModal('loginModal');
        }
    } catch (err) {
        console.error("Failed to process interaction", err);
    }
}

// Native Web Share API Logic
function shareResource(title, url) {
    if (navigator.share) {
        navigator.share({
            title: 'FoodFusion Recipe: ' + title,
            text: 'Check out this amazing recipe I found on FoodFusion!',
            url: url
        }).catch(console.error);
    } else {
        const el = document.createElement('textarea');
        el.value = url;
        document.body.appendChild(el);
        el.select();
        try {
            document.execCommand('copy');
            alert('Recipe link copied to clipboard!');
        } catch (err) {
            console.error('Failed to copy text: ', err);
        }
        document.body.removeChild(el);
    }
}
</script>

<?php include 'includes/footer.php'; ?>