<?php
// Fetch categories dynamically from the database for the modal
$modal_categories = [];
try {
    // Only attempt if $pdo is available (it should be, since this is included at the bottom of pages)
    if(isset($pdo)) {
        $modal_stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
        $modal_categories = $modal_stmt->fetchAll();
    }
} catch (PDOException $e) {
    // Silent fail: Fallback options will be used if the table doesn't exist yet
}
?>

<!-- Upload Recipe Modal -->
<div id="uploadRecipeModal" class="fixed inset-0 bg-gray-900/80 backdrop-blur-sm z-[9999] hidden items-center justify-center overflow-y-auto pt-10 pb-10">
    <div class="bg-white p-6 md:p-8 rounded-3xl shadow-2xl w-full max-w-3xl relative m-auto mx-4 sm:mx-auto transform transition-all border border-gray-100">
        
        <button type="button" onclick="closeUploadModal()" class="absolute top-4 right-4 md:top-6 md:right-6 text-gray-400 hover:text-gray-800 transition bg-gray-100 hover:bg-gray-200 rounded-full w-10 h-10 flex items-center justify-center text-lg z-20"><i class="fa-solid fa-xmark"></i></button>
        
        <div class="mb-8 border-b border-gray-100 pb-4">
            <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900 flex items-center"><i class="fa-solid fa-cloud-arrow-up text-orange-500 mr-3"></i> Share a Recipe</h2>
            <p class="text-gray-500 text-sm mt-2">Publish your culinary masterpiece to the FoodFusion community.</p>
        </div>
        
        <form action="community.php" method="POST" enctype="multipart/form-data" id="uploadRecipeForm" onsubmit="handleUploadSubmit(event)">
            
            <div class="mb-5">
                <label class="block text-sm font-bold text-gray-700 mb-2">Recipe Title <span class="text-red-500">*</span></label>
                <input type="text" name="title" id="modalTitle" maxlength="100" required placeholder="e.g., Homemade Margherita Pizza" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none transition bg-gray-50 hover:bg-white focus:bg-white" oninput="updateCharCount('modalTitle', 'titleCount', 100)">
                <div class="text-right text-xs text-gray-400 mt-1 font-medium"><span id="titleCount">0</span>/100</div>
            </div>

            <!-- Time & Serving Fields -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-5">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Prep Time</label>
                    <div class="relative">
                        <input type="text" name="prep_time" placeholder="e.g., 15 mins" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white focus:bg-white">
                        <i class="fa-regular fa-clock absolute left-3.5 top-3.5 text-gray-400"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Cook Time</label>
                    <div class="relative">
                        <input type="text" name="cook_time" placeholder="e.g., 45 mins" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white focus:bg-white">
                        <i class="fa-solid fa-fire-burner absolute left-3.5 top-3.5 text-gray-400"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Servings</label>
                    <div class="relative">
                        <input type="number" name="servings" placeholder="e.g., 4" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white focus:bg-white">
                        <i class="fa-solid fa-users absolute left-3.5 top-3.5 text-gray-400"></i>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-5">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Category <span class="text-red-500">*</span></label>
                    <select name="category" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white cursor-pointer font-medium">
                        <option value="">Select Category...</option>
                        <?php if(!empty($modal_categories)): ?>
                            <?php foreach($modal_categories as $cat): ?>
                                <!-- We pass the category name as value to remain compatible with community.php logic -->
                                <option value="<?= htmlspecialchars($cat['name']) ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Fallbacks in case the DB table fails to load -->
                            <option value="Italian">Italian</option>
                            <option value="Asian">Asian</option>
                            <option value="Mexican">Mexican</option>
                            <option value="Vegan">Vegan</option>
                            <option value="American">American</option>
                            <option value="Dessert">Dessert</option>
                            <option value="Other">Other</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Dietary Preference</label>
                    <select name="dietary_preference" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white cursor-pointer font-medium">
                        <option value="None">None (Standard)</option>
                        <option value="Vegetarian">Vegetarian</option>
                        <option value="Vegan">Vegan</option>
                        <option value="Gluten-Free">Gluten-Free</option>
                        <option value="Keto">Keto</option>
                        <option value="Dairy-Free">Dairy-Free</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Difficulty <span class="text-red-500">*</span></label>
                    <select name="difficulty" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white cursor-pointer font-medium">
                        <option value="Easy">Beginner (Easy)</option>
                        <option value="Medium">Intermediate (Medium)</option>
                        <option value="Hard">Advanced (Hard)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Ingredients <span class="text-red-500">*</span></label>
                    <textarea name="ingredients" rows="4" required placeholder="- 2 cups flour&#10;- 1 tsp salt&#10;- 1/2 cup water" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white focus:bg-white leading-relaxed"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Preparation Steps <span class="text-red-500">*</span></label>
                    <textarea name="description" rows="4" required placeholder="1. Preheat the oven...&#10;2. Mix the dry ingredients...&#10;3. Bake for 30 minutes..." class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white focus:bg-white leading-relaxed"></textarea>
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">Chef's Tips (Optional)</label>
                <div class="relative">
                    <input type="text" name="tips" placeholder="e.g., Let the dough rest for an extra hour for a fluffier crust!" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 hover:bg-white focus:bg-white">
                    <i class="fa-solid fa-lightbulb absolute left-3.5 top-3.5 text-orange-400"></i>
                </div>
            </div>

            <!-- UPGRADED: Custom File Upload with Live Image Preview -->
            <div class="mb-8">
                <label class="block text-sm font-bold text-gray-700 mb-2">Upload Photo <span class="text-red-500">*</span></label>
                <div class="flex items-center justify-center w-full">
                    <label class="relative flex flex-col items-center justify-center w-full h-40 border-2 border-gray-300 border-dashed rounded-xl cursor-pointer bg-gray-50 hover:bg-orange-50 hover:border-orange-400 transition group overflow-hidden">
                        
                        <!-- Default Upload Icon State -->
                        <div id="uploadIconState" class="flex flex-col items-center justify-center pt-5 pb-6 z-10 transition-opacity duration-300">
                            <i class="fa-solid fa-cloud-arrow-up text-4xl text-gray-400 group-hover:text-orange-500 mb-2 transition"></i>
                            <p class="mb-1 text-sm text-gray-500"><span class="font-bold text-gray-700">Click to upload</span> or drag and drop</p>
                            <p class="text-xs text-gray-400">PNG, JPG, or WEBP</p>
                        </div>

                        <!-- Live Image Preview State -->
                        <img id="liveImagePreview" src="" alt="Preview" class="absolute inset-0 w-full h-full object-cover hidden z-0 opacity-40 group-hover:opacity-20 transition duration-300">
                        <div id="uploadSuccessState" class="absolute inset-0 flex flex-col items-center justify-center hidden z-10 bg-black/40 backdrop-blur-sm">
                            <i class="fa-solid fa-check-circle text-4xl text-green-400 mb-2"></i>
                            <p id="fileNameDisplay" class="text-sm font-bold text-white px-4 text-center truncate w-full"></p>
                            <p class="text-xs text-gray-300 mt-1">Click to change image</p>
                        </div>

                        <input type="file" name="image" id="fileInput" accept="image/png, image/jpeg, image/webp" required class="hidden" onchange="handleImagePreview(this)" />
                    </label>
                </div>
            </div>

            <button type="submit" id="uploadSubmitBtn" class="w-full bg-gray-900 text-white font-bold py-4 rounded-xl hover:bg-black focus:ring-4 focus:ring-gray-500 transition shadow-lg text-lg flex items-center justify-center transform hover:-translate-y-0.5">
                <i class="fa-solid fa-paper-plane mr-2" id="submitIcon"></i> <span id="submitText">Publish to Community Feed</span>
            </button>
        </form>
    </div>
</div>

<script>
    function openUploadModal() {
        const modal = document.getElementById('uploadRecipeModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden'; 
    }

    function closeUploadModal() {
        const modal = document.getElementById('uploadRecipeModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = 'auto'; 
    }

    // Feature: Character Counter
    function updateCharCount(inputId, countId, maxChars) {
        const input = document.getElementById(inputId);
        const counter = document.getElementById(countId);
        counter.textContent = input.value.length;
        if(input.value.length >= maxChars) {
            counter.classList.add('text-red-500');
        } else {
            counter.classList.remove('text-red-500');
        }
    }

    // Feature: Live Image Preview
    function handleImagePreview(input) {
        const iconState = document.getElementById('uploadIconState');
        const successState = document.getElementById('uploadSuccessState');
        const previewImg = document.getElementById('liveImagePreview');
        const fileNameDisplay = document.getElementById('fileNameDisplay');

        if(input.files && input.files[0]) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewImg.classList.remove('hidden');
                
                iconState.classList.add('hidden');
                successState.classList.remove('hidden');
                successState.classList.add('flex');
                
                fileNameDisplay.textContent = input.files[0].name;
            }
            
            reader.readAsDataURL(input.files[0]);
        } else {
            previewImg.classList.add('hidden');
            previewImg.src = '';
            
            successState.classList.add('hidden');
            successState.classList.remove('flex');
            iconState.classList.remove('hidden');
        }
    }

    // Feature: Interactive Loading State on Submit
    function handleUploadSubmit(e) {
        const btn = document.getElementById('uploadSubmitBtn');
        const icon = document.getElementById('submitIcon');
        const text = document.getElementById('submitText');
        
        // Change button to loading state
        btn.classList.add('opacity-80', 'cursor-not-allowed');
        icon.className = 'fa-solid fa-circle-notch fa-spin mr-2'; // Loading spinner
        text.innerText = 'Uploading Recipe...';
        
        // Let the form submit naturally to community.php
    }

    // Close modal if user clicks outside the form container
    document.getElementById('uploadRecipeModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeUploadModal();
        }
    });
</script>