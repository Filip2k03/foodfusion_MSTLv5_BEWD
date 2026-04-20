<?php
session_start();
include 'includes/header.php';
?>

<!-- Hero Section -->
<div class="relative bg-gray-900 text-white">
    <div class="absolute inset-0 overflow-hidden">
        <img src="https://images.unsplash.com/photo-1556910103-1c02745aae4d?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80" alt="Cooking background" class="w-full h-full object-cover opacity-30">
    </div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24 text-center">
        <h1 class="text-4xl md:text-6xl font-extrabold tracking-tight mb-4">Our Culinary Philosophy</h1>
        <p class="mt-4 max-w-2xl mx-auto text-xl text-gray-300">We believe that cooking is more than just preparing food; it's a universal language that brings people together, sparks creativity, and nourishes the soul.</p>
    </div>
</div>

<!-- Values Section -->
<div class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-3xl font-extrabold text-gray-900">What Drives Us</h2>
            <div class="w-24 h-1 bg-orange-500 mx-auto mt-4 rounded"></div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-10 text-center">
            <div class="p-6">
                <div class="w-16 h-16 bg-orange-100 text-orange-600 rounded-full flex items-center justify-center mx-auto mb-6 text-2xl">
                    <i class="fa-solid fa-users"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Community First</h3>
                <p class="text-gray-600">We foster a vibrant environment where home cooks of all levels can connect, share, and learn from one another without judgment.</p>
            </div>
            
            <div class="p-6">
                <div class="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-6 text-2xl">
                    <i class="fa-solid fa-seedling"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Sustainable Cooking</h3>
                <p class="text-gray-600">We promote sustainable practices, utilizing local ingredients and educating our community on renewable energy and mindful consumption.</p>
            </div>
            
            <div class="p-6">
                <div class="w-16 h-16 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center mx-auto mb-6 text-2xl">
                    <i class="fa-solid fa-lightbulb"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Endless Creativity</h3>
                <p class="text-gray-600">From kitchen hacks to complex techniques, we provide the resources to ignite your culinary imagination and explore global cuisines.</p>
            </div>
        </div>
    </div>
</div>

<!-- Team Section -->
<div class="bg-gray-50 py-16 border-t border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-extrabold text-gray-900 text-center mb-12">Meet the FoodFusion Team</h2>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <!-- Team Member 1 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center hover:shadow-lg transition">
                <img class="w-24 h-24 rounded-full mx-auto mb-4 object-cover" src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80" alt="Jane Doe">
                <h3 class="text-lg font-bold text-gray-900">Elena Rossi</h3>
                <p class="text-orange-600 text-sm font-medium mb-3">Founder & Head Chef</p>
                <p class="text-gray-500 text-sm">A Michelin-trained chef with a passion for bringing gourmet techniques to the home kitchen.</p>
            </div>
            
            <!-- Team Member 2 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center hover:shadow-lg transition">
                <img class="w-24 h-24 rounded-full mx-auto mb-4 object-cover" src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80" alt="John Smith">
                <h3 class="text-lg font-bold text-gray-900">Marcus Chen</h3>
                <p class="text-orange-600 text-sm font-medium mb-3">Community Manager</p>
                <p class="text-gray-500 text-sm">Dedicated to cultivating our vibrant online forum and ensuring everyone feels welcome.</p>
            </div>
            
            <!-- Team Member 3 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center hover:shadow-lg transition">
                <img class="w-24 h-24 rounded-full mx-auto mb-4 object-cover" src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80" alt="Sarah Johnson">
                <h3 class="text-lg font-bold text-gray-900">Aisha Patel</h3>
                <p class="text-orange-600 text-sm font-medium mb-3">Content Director</p>
                <p class="text-gray-500 text-sm">Curates the educational resources, videos, and recipe collections on our platform.</p>
            </div>
            
            <!-- Team Member 4 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center hover:shadow-lg transition">
                <img class="w-24 h-24 rounded-full mx-auto mb-4 object-cover" src="https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80" alt="Michael Brown">
                <h3 class="text-lg font-bold text-gray-900">David Kim</h3>
                <p class="text-orange-600 text-sm font-medium mb-3">Lead Developer</p>
                <p class="text-gray-500 text-sm">The technical wizard who keeps the FoodFusion website secure, fast, and feature-rich.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>