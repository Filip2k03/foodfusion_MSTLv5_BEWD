<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';

// Handle Search & Filtering
$search_query = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';

$sql = "SELECT * FROM educational_resources WHERE 1=1";
$params = [];

if (!empty($search_query)) {
    $sql .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

if (!empty($type_filter)) {
    $sql .= " AND type = ?";
    $params[] = $type_filter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$resources = $stmt->fetchAll();

// Extract the first item to act as a "Featured" Hero Resource
$featured_resource = null;
if (empty($search_query) && empty($type_filter) && count($resources) > 0) {
    $featured_resource = array_shift($resources); 
}

// Helper function to safely convert standard YouTube links to Embed links for the Modal
function getYoutubeEmbedUrl($url) {
    if (preg_match('/youtube\.com\/watch\?v=([^\&\?\/]+)/', $url, $id)) {
        return 'https://www.youtube.com/embed/' . $id[1];
    } else if (preg_match('/youtu\.be\/([^\&\?\/]+)/', $url, $id)) {
        return 'https://www.youtube.com/embed/' . $id[1];
    }
    return htmlspecialchars($url);
}

include 'includes/header.php';
?>

<!-- UPGRADED: Custom Print Styles for a beautiful text-only PDF Directory -->
<style>
    @media print {
        /* 1. Hide Global UI Elements */
        nav, footer, #cookieBanner, .modal, #mobileMenuOverlay, form, .no-print, button { display: none !important; }
        
        /* 2. Normalize Body & Main container for Print */
        body { background: white !important; font-family: Georgia, serif !important; }
        main { display: block !important; padding: 0 !important; margin: 0 !important; }
        
        /* 3. Explicitly hide images and icons */
        img, i.fa-solid, i.fa-regular, i.fa-brands { display: none !important; }
        
        /* 4. Force High Contrast (Black text, transparent backgrounds) */
        * { 
            color: #000 !important; 
            background: transparent !important; 
            box-shadow: none !important; 
            text-shadow: none !important; 
        }
        
        /* 5. Clean up Hero Section */
        .print-hero { 
            padding: 20px 0 !important;
            border-bottom: 2px solid #000 !important;
            margin-bottom: 30px !important;
        }
        .print-hero h1 { font-size: 32pt !important; margin-bottom: 10px !important; }
        
        /* 6. Convert Grid to Stacked List for better readability */
        .grid { display: block !important; }
        .print-card { 
            border: 1px solid #ccc !important; 
            border-radius: 0 !important;
            page-break-inside: avoid !important; 
            margin-bottom: 20px !important; 
            padding: 15px !important;
        }
        
        /* 7. Show URLs in print so users know where the links go */
        a.print-link::after {
            content: " (" attr(href) ")";
            font-size: 0.8em;
            color: #555 !important;
            word-break: break-all;
        }
    }
</style>

<div class="bg-gray-50 min-h-screen pb-24 md:pb-12 flex flex-col">
    <!-- Premium Hero Section -->
    <!-- Added print-hero class -->
    <div class="bg-gradient-to-r from-green-700 to-green-600 py-16 md:py-24 relative overflow-hidden shadow-inner border-b-4 border-green-800 print-hero">
        <!-- Background Overlay -->
        <div class="absolute inset-0 opacity-20 no-print">
            <img src="https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80" alt="Sustainable Environment Background" class="w-full h-full object-cover">
        </div>
        <i class="fa-solid fa-leaf absolute -left-10 -top-10 text-[120px] md:text-[180px] text-white/10 transform rotate-12 pointer-events-none no-print"></i>
        <i class="fa-solid fa-earth-americas absolute -right-10 -bottom-10 text-[120px] md:text-[180px] text-white/10 transform -rotate-12 pointer-events-none no-print"></i>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10">
            <span class="bg-green-900/50 text-green-100 text-xs font-bold px-4 py-1.5 rounded-full uppercase tracking-widest mb-4 inline-block backdrop-blur-sm border border-green-400/30 print-badge">The Green Initiative</span>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold text-white mb-4 drop-shadow-md tracking-tight">Educational Resources</h1>
            <p class="text-green-50 text-lg md:text-xl max-w-2xl mx-auto leading-relaxed drop-shadow">Explore our downloadable materials, infographics, and videos on renewable energy, zero-waste cooking, and sustainable food practices.</p>
        </div>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-20 w-full">
        <!-- Search & Filter Bar (Hidden on Print) -->
        <div class="bg-white rounded-3xl shadow-xl border border-gray-100 p-4 md:p-6 mb-10 no-print">
            <form action="educational_resources.php" method="GET" class="flex flex-col md:flex-row gap-4 items-center">
                
                <!-- Search Input -->
                <div class="relative w-full flex-grow">
                    <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" placeholder="Search sustainability topics, energy guides..." class="w-full pl-12 pr-4 py-3.5 md:py-4 rounded-xl border border-gray-200 focus:ring-2 focus:ring-green-500 outline-none transition bg-gray-50 focus:bg-white shadow-sm font-medium text-base">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-4 md:top-5 text-gray-400 text-lg"></i>
                </div>

                <!-- Mobile-Optimized Horizontal Scroll Filters -->
                <div class="flex items-center w-full md:w-auto overflow-x-auto pb-2 md:pb-0 scrollbar-hide gap-2 shrink-0" style="-ms-overflow-style: none; scrollbar-width: none;">
                    <style> .scrollbar-hide::-webkit-scrollbar { display: none; } </style>
                    
                    <button type="submit" name="type" value="" class="whitespace-nowrap px-6 py-3.5 md:py-4 rounded-xl font-bold text-sm transition shadow-sm <?= empty($type_filter) ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                        All
                    </button>
                    <button type="submit" name="type" value="Video" class="whitespace-nowrap px-6 py-3.5 md:py-4 rounded-xl font-bold text-sm transition shadow-sm <?= $type_filter == 'Video' ? 'bg-red-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                        <i class="fa-solid fa-play-circle mr-1"></i> Documentaries
                    </button>
                    <button type="submit" name="type" value="Infographic" class="whitespace-nowrap px-6 py-3.5 md:py-4 rounded-xl font-bold text-sm transition shadow-sm <?= $type_filter == 'Infographic' ? 'bg-teal-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                        <i class="fa-solid fa-chart-pie mr-1"></i> Infographics
                    </button>
                    <button type="submit" name="type" value="Document" class="whitespace-nowrap px-6 py-3.5 md:py-4 rounded-xl font-bold text-sm transition shadow-sm <?= $type_filter == 'Document' ? 'bg-blue-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                        <i class="fa-solid fa-file-lines mr-1"></i> Documents
                    </button>
                </div>

                <div class="flex gap-2 w-full md:w-auto shrink-0">
                    <?php if(!empty($search_query) || !empty($type_filter)): ?>
                        <a href="educational_resources.php" class="flex-1 md:flex-none text-center bg-green-50 hover:bg-green-100 text-green-700 font-bold px-6 py-3.5 md:py-4 rounded-xl transition whitespace-nowrap">Clear</a>
                    <?php endif; ?>
                    
                    <!-- NEW: Print / Save PDF Button -->
                    <button type="button" onclick="window.print()" class="flex-1 md:flex-none bg-gray-900 hover:bg-black text-white font-bold px-6 py-3.5 md:py-4 rounded-xl transition shadow-md whitespace-nowrap flex items-center justify-center">
                        <i class="fa-solid fa-print mr-2"></i> Save PDF
                    </button>
                </div>
            </form>
        </div>

        <!-- Results Summary -->
        <?php if(!empty($search_query) || !empty($type_filter)): ?>
            <div class="mb-6 px-2 text-gray-600 font-medium text-sm md:text-base no-print">
                Found <span class="text-green-600 font-extrabold"><?= count($resources) ?></span> educational materials matching your filters.
            </div>
        <?php endif; ?>

        <!-- Featured Hero Resource (Only shows if not searching) -->
        <?php if($featured_resource): ?>
            <div class="mb-12 bg-white rounded-[2rem] shadow-md border border-gray-100 overflow-hidden flex flex-col md:flex-row group print-card">
                <!-- Image Side (Hidden on Print) -->
                <div class="md:w-1/2 relative h-64 md:h-auto bg-gray-900 overflow-hidden no-print">
                    <img src="<?= htmlspecialchars($featured_resource['image_url'] ?? 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80') ?>" alt="<?= htmlspecialchars($featured_resource['title']) ?>" class="w-full h-full object-cover transform group-hover:scale-105 group-hover:opacity-90 transition duration-700 opacity-80">
                    <div class="absolute top-6 left-6 bg-green-500 text-white px-4 py-2 rounded-xl text-xs font-extrabold shadow-lg flex items-center tracking-widest uppercase border border-green-400">
                        <i class="fa-solid fa-star mr-2 text-yellow-300"></i> Featured <?= htmlspecialchars($featured_resource['type']) ?>
                    </div>
                </div>
                <!-- Content Side -->
                <div class="md:w-1/2 p-8 md:p-12 flex flex-col justify-center relative bg-white print-card-content">
                    <i class="fa-solid fa-leaf absolute right-6 bottom-6 text-[100px] text-gray-50 transform -rotate-12 pointer-events-none no-print"></i>
                    
                    <div class="relative z-10">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-2 block md:hidden print:block">Featured <?= htmlspecialchars($featured_resource['type']) ?></span>
                        <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-4 leading-tight group-hover:text-green-600 transition"><?= htmlspecialchars($featured_resource['title']) ?></h2>
                        <p class="text-gray-500 text-base md:text-lg mb-8 leading-relaxed"><?= htmlspecialchars($featured_resource['description']) ?></p>
                        
                        <div class="flex flex-col sm:flex-row gap-4 no-print">
                            <?php if ($featured_resource['type'] == 'Video'): ?>
                                <?php $embedUrl = getYoutubeEmbedUrl($featured_resource['file_url']); ?>
                                <button onclick="openVideoModal('<?= $embedUrl ?>', '<?= htmlspecialchars(addslashes($featured_resource['title'])) ?>')" class="bg-red-600 hover:bg-red-700 text-white font-bold py-3.5 px-8 rounded-xl transition flex items-center justify-center shadow-lg shadow-red-600/30 transform hover:-translate-y-0.5">
                                    <i class="fa-solid fa-play mr-2"></i> Watch Documentary
                                </button>
                            <?php elseif ($featured_resource['type'] == 'Infographic'): ?>
                                <button onclick="openImageModal('<?= htmlspecialchars($featured_resource['file_url']) ?>', '<?= htmlspecialchars(addslashes($featured_resource['title'])) ?>')" class="bg-teal-600 hover:bg-teal-700 text-white font-bold py-3.5 px-8 rounded-xl transition flex items-center justify-center shadow-lg shadow-teal-600/30 transform hover:-translate-y-0.5">
                                    <i class="fa-solid fa-eye mr-2"></i> View Infographic
                                </button>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars($featured_resource['file_url']) ?>" download target="_blank" class="bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 px-8 rounded-xl transition flex items-center justify-center shadow-lg shadow-green-600/30 transform hover:-translate-y-0.5">
                                    <i class="fa-solid fa-cloud-arrow-down mr-2"></i> Download PDF
                                </a>
                            <?php endif; ?>
                            
                            <button onclick="shareResource('<?= htmlspecialchars(addslashes($featured_resource['title'])) ?>', '<?= htmlspecialchars($featured_resource['file_url']) ?>')" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3.5 px-6 rounded-xl transition flex items-center justify-center">
                                <i class="fa-solid fa-share-nodes mr-2"></i> Share
                            </button>
                        </div>
                        
                        <!-- Print-Only Links -->
                        <div class="hidden print:block mt-4">
                            <a href="<?= htmlspecialchars($featured_resource['file_url']) ?>" class="print-link text-blue-600 underline font-bold">Access Resource</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Resources Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
            <?php foreach($resources as $resource): ?>
                <div class="bg-white rounded-3xl shadow-sm hover:shadow-xl transition duration-300 border border-gray-100 flex flex-col overflow-hidden group print-card">
                    
                    <!-- Image Area (Hidden on Print) -->
                    <div class="relative h-48 md:h-56 overflow-hidden bg-gray-900 no-print">
                        <?php if(!empty($resource['image_url'])): ?>
                            <img src="<?= htmlspecialchars($resource['image_url']) ?>" alt="<?= htmlspecialchars($resource['title']) ?>" class="w-full h-full object-cover transform group-hover:scale-105 group-hover:opacity-80 transition duration-500 opacity-90">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-gray-600 group-hover:scale-105 transition duration-500">
                                <i class="fa-solid fa-leaf text-5xl"></i>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Play Button Overlay for Videos -->
                        <?php if ($resource['type'] == 'Video'): ?>
                            <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition duration-300 pointer-events-none">
                                <div class="bg-white/20 backdrop-blur-sm rounded-full p-4 shadow-2xl">
                                    <i class="fa-solid fa-play text-white text-4xl ml-1 drop-shadow-lg"></i>
                                </div>
                            </div>
                        <?php elseif ($resource['type'] == 'Infographic'): ?>
                            <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition duration-300 pointer-events-none">
                                <div class="bg-white/20 backdrop-blur-sm rounded-full p-4 shadow-2xl">
                                    <i class="fa-solid fa-expand text-white text-4xl drop-shadow-lg"></i>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Dynamic Type Badge -->
                        <?php 
                            $badgeColor = 'bg-gray-800 text-white';
                            $icon = 'fa-file';
                            if ($resource['type'] == 'Video') {
                                $badgeColor = 'bg-red-500 text-white';
                                $icon = 'fa-play-circle';
                            } elseif ($resource['type'] == 'Infographic') {
                                $badgeColor = 'bg-teal-500 text-white';
                                $icon = 'fa-chart-pie';
                            } elseif ($resource['type'] == 'Document') {
                                $badgeColor = 'bg-blue-500 text-white';
                                $icon = 'fa-file-lines';
                            }
                        ?>
                        <div class="absolute top-4 left-4 <?= $badgeColor ?> px-3 py-1.5 rounded-lg text-xs font-bold shadow-md flex items-center tracking-wide uppercase">
                            <i class="fa-solid <?= $icon ?> mr-1.5 text-sm"></i> <?= htmlspecialchars($resource['type']) ?>
                        </div>
                        
                        <!-- Native Share Button -->
                        <button onclick="shareResource('<?= htmlspecialchars(addslashes($resource['title'])) ?>', '<?= htmlspecialchars($resource['file_url']) ?>')" class="absolute top-4 right-4 bg-white/90 backdrop-blur hover:bg-white text-gray-700 w-8 h-8 rounded-full flex items-center justify-center shadow-md transition transform hover:scale-110 z-10 border border-gray-200" title="Share Resource">
                            <i class="fa-solid fa-share-nodes text-sm"></i>
                        </button>
                    </div>
                    
                    <!-- Content Area -->
                    <div class="p-6 md:p-8 flex flex-col flex-grow print-card-content">
                        <!-- Show type on print since image badge is hidden -->
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-2 hidden print:block"><?= htmlspecialchars($resource['type']) ?></span>
                        
                        <h3 class="text-xl font-extrabold text-gray-900 mb-3 leading-tight group-hover:text-green-600 transition line-clamp-2"><?= htmlspecialchars($resource['title']) ?></h3>
                        <p class="text-gray-500 text-sm mb-6 flex-grow line-clamp-3 leading-relaxed"><?= htmlspecialchars($resource['description']) ?></p>
                        
                        <!-- Action Buttons (Hidden on Print) -->
                        <div class="mt-auto no-print">
                            <?php if ($resource['type'] == 'Video'): ?>
                                <?php $embedUrl = getYoutubeEmbedUrl($resource['file_url']); ?>
                                <button onclick="openVideoModal('<?= $embedUrl ?>', '<?= htmlspecialchars(addslashes($resource['title'])) ?>')" class="w-full bg-red-50 hover:bg-red-600 text-red-600 hover:text-white font-bold py-3.5 rounded-xl transition flex items-center justify-center shadow-sm">
                                    <i class="fa-solid fa-play mr-2"></i> Watch Documentary
                                </button>
                            <?php elseif ($resource['type'] == 'Infographic'): ?>
                                <button onclick="openImageModal('<?= htmlspecialchars($resource['file_url']) ?>', '<?= htmlspecialchars(addslashes($resource['title'])) ?>')" class="w-full bg-teal-50 hover:bg-teal-600 text-teal-700 hover:text-white font-bold py-3.5 rounded-xl transition flex items-center justify-center shadow-sm">
                                    <i class="fa-solid fa-eye mr-2"></i> View Chart
                                </button>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars($resource['file_url']) ?>" download target="_blank" class="w-full bg-green-50 hover:bg-green-600 text-green-700 hover:text-white font-bold py-3.5 rounded-xl transition flex items-center justify-center shadow-sm">
                                    <i class="fa-solid fa-cloud-arrow-down mr-2"></i> Download Document
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Print-Only Links -->
                        <div class="hidden print:block mt-4">
                            <a href="<?= htmlspecialchars($resource['file_url']) ?>" class="print-link text-blue-600 underline font-bold">Access Resource</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if(empty($resources) && !$featured_resource): ?>
                <div class="col-span-1 sm:col-span-2 lg:col-span-3 text-center py-20 bg-white rounded-3xl border border-dashed border-gray-300 shadow-sm mx-4 sm:mx-0 no-print">
                    <div class="w-20 h-20 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-seedling text-4xl text-green-400"></i>
                    </div>
                    <h3 class="text-xl md:text-2xl font-extrabold text-gray-900 mb-2">No educational materials found</h3>
                    <p class="text-gray-500 mb-6 text-sm md:text-base px-4">We couldn't find any resources matching your search criteria.</p>
                    <a href="educational_resources.php" class="bg-green-600 text-white font-bold py-3 px-8 rounded-xl hover:bg-green-700 transition shadow-lg">Clear Filters</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MOBILE FLOATING ACTION BUTTON (FAB)        -->
<!-- ========================================== -->
<a href="contact.php" class="md:hidden fixed bottom-24 right-5 bg-green-600 text-white w-14 h-14 rounded-full shadow-[0_10px_25px_rgba(22,163,74,0.5)] flex items-center justify-center text-2xl z-[85] hover:bg-green-700 transition-transform transform active:scale-90 border-2 border-white no-print" title="Suggest a Topic">
    <i class="fa-solid fa-lightbulb"></i>
</a>

<!-- ========================================== -->
<!-- VIDEO PLAYER MODAL                         -->
<!-- ========================================== -->
<div id="videoModal" class="fixed inset-0 bg-black/95 backdrop-blur-md z-[9999] hidden items-center justify-center p-4 md:p-10 transition-opacity no-print">
    <div class="w-full max-w-5xl bg-gray-900 rounded-2xl md:rounded-3xl overflow-hidden shadow-[0_20px_50px_rgba(0,0,0,0.5)] border border-gray-800 flex flex-col max-h-screen">
        <div class="flex justify-between items-center p-4 md:p-6 border-b border-gray-800">
            <h3 id="videoModalTitle" class="text-white font-bold text-lg md:text-xl truncate pr-4">Video Title</h3>
            <button onclick="closeVideoModal()" class="text-gray-400 hover:text-white bg-gray-800 hover:bg-gray-700 w-10 h-10 rounded-full flex items-center justify-center transition shrink-0">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        <div class="relative w-full pb-[56.25%] bg-black">
            <iframe id="videoIframe" class="absolute top-0 left-0 w-full h-full" src="" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- IMAGE/INFOGRAPHIC PREVIEW MODAL            -->
<!-- ========================================== -->
<div id="imageModal" class="fixed inset-0 bg-black/95 backdrop-blur-md z-[9999] hidden flex-col items-center justify-center p-4 transition-opacity no-print">
    <div class="w-full flex justify-end p-4 absolute top-0 right-0 z-10">
        <button onclick="closeImageModal()" class="text-gray-400 hover:text-white bg-gray-800/80 hover:bg-gray-700 w-12 h-12 rounded-full flex items-center justify-center transition backdrop-blur-sm">
            <i class="fa-solid fa-xmark text-2xl"></i>
        </button>
    </div>
    <div class="w-full max-w-5xl h-full flex flex-col items-center justify-center relative">
        <img id="modalImagePreview" src="" alt="Preview" class="max-w-full max-h-[80vh] object-contain rounded-xl shadow-2xl">
        <h3 id="imageModalTitle" class="text-white font-bold text-xl mt-6 text-center px-4">Title</h3>
    </div>
</div>

<!-- ========================================== -->
<!-- INTERACTIVE SCRIPTS                        -->
<!-- ========================================== -->
<script>
    // 1. In-Page Video Modal Logic
    function openVideoModal(url, title) {
        const modal = document.getElementById('videoModal');
        const iframe = document.getElementById('videoIframe');
        const titleEl = document.getElementById('videoModalTitle');
        
        iframe.src = url + "?autoplay=1"; 
        titleEl.innerText = title;
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden'; 
    }

    function closeVideoModal() {
        const modal = document.getElementById('videoModal');
        const iframe = document.getElementById('videoIframe');
        
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        
        iframe.src = ''; 
        document.body.style.overflow = 'auto'; 
    }

    // 2. Infographic Image Modal Logic
    function openImageModal(imgSrc, title) {
        const modal = document.getElementById('imageModal');
        const img = document.getElementById('modalImagePreview');
        const titleEl = document.getElementById('imageModalTitle');

        img.src = imgSrc;
        titleEl.innerText = title;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    function closeImageModal() {
        const modal = document.getElementById('imageModal');
        const img = document.getElementById('modalImagePreview');

        modal.classList.add('hidden');
        modal.classList.remove('flex');
        
        img.src = '';
        document.body.style.overflow = 'auto';
    }

    // Close modals if user clicks the dark background outside the content
    document.getElementById('videoModal').addEventListener('click', function(e) {
        if (e.target === this) closeVideoModal();
    });
    document.getElementById('imageModal').addEventListener('click', function(e) {
        if (e.target === this) closeImageModal();
    });

    // 3. Native Web Share API Logic
    function shareResource(title, url) {
        const fullUrl = url.startsWith('http') ? url : window.location.origin + '/' + url;
        if (navigator.share) {
            navigator.share({
                title: 'FoodFusion Green Initiative: ' + title,
                text: 'Check out this amazing educational resource I found on FoodFusion!',
                url: fullUrl
            }).catch(console.error);
        } else {
            const el = document.createElement('textarea');
            el.value = fullUrl;
            document.body.appendChild(el);
            el.select();
            try {
                document.execCommand('copy');
                showToast('Link copied to clipboard!');
            } catch (err) {
                console.error('Failed to copy text: ', err);
            }
            document.body.removeChild(el);
        }
    }

    // 4. Simple Toast Notification System
    function showToast(message) {
        const toast = document.createElement('div');
        toast.className = 'fixed bottom-24 md:bottom-10 left-1/2 transform -translate-x-1/2 bg-gray-900 text-white px-6 py-3 rounded-full shadow-2xl z-[9999] font-bold text-sm transition-opacity duration-300 opacity-0 no-print';
        toast.innerHTML = '<i class="fa-solid fa-check-circle text-green-400 mr-2"></i>' + message;
        
        document.body.appendChild(toast);
        setTimeout(() => toast.classList.remove('opacity-0'), 10);
        setTimeout(() => {
            toast.classList.add('opacity-0');
            setTimeout(() => document.body.removeChild(toast), 300);
        }, 3000);
    }
</script>

<?php include 'includes/footer.php'; ?>