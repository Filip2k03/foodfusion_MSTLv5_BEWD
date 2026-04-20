<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';

// Handle Search & Filtering
$search_query = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';

$sql = "SELECT * FROM culinary_resources WHERE 1=1";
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

<div class="bg-gray-50 min-h-screen pb-24 md:pb-12 flex flex-col">
    <!-- Premium Hero Section -->
    <div class="bg-gradient-to-r from-orange-600 to-orange-500 py-16 md:py-24 relative overflow-hidden shadow-inner border-b-4 border-orange-700">
        <!-- Background Overlay -->
        <div class="absolute inset-0 opacity-20">
            <img src="https://images.unsplash.com/photo-1556910103-1c02745aae4d?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80" alt="Kitchen Background" class="w-full h-full object-cover">
        </div>
        <i class="fa-solid fa-book-open absolute -right-10 -bottom-10 text-[120px] md:text-[180px] text-white/10 transform -rotate-12 pointer-events-none"></i>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10">
            <span class="bg-orange-800/50 text-orange-100 text-xs font-bold px-4 py-1.5 rounded-full uppercase tracking-widest mb-4 inline-block backdrop-blur-sm border border-orange-400/30">Skill Building</span>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold text-white mb-4 drop-shadow-md tracking-tight">Culinary Resources</h1>
            <p class="text-orange-50 text-lg md:text-xl max-w-2xl mx-auto leading-relaxed drop-shadow">Elevate your kitchen skills with our premium collection of downloadable guides, recipe cards, and 4k masterclass videos.</p>
        </div>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-20 w-full">
        <!-- Search & Filter Bar -->
        <div class="bg-white rounded-3xl shadow-xl border border-gray-100 p-4 md:p-6 mb-10">
            <form action="culinary_resources.php" method="GET" class="flex flex-col md:flex-row gap-4 items-center">
                
                <!-- Search Input -->
                <div class="relative w-full flex-grow">
                    <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" placeholder="Search masterclasses, guides, or techniques..." class="w-full pl-12 pr-4 py-3.5 md:py-4 rounded-xl border border-gray-200 focus:ring-2 focus:ring-orange-500 outline-none transition bg-gray-50 focus:bg-white shadow-sm font-medium text-base">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-4 md:top-5 text-gray-400 text-lg"></i>
                </div>

                <!-- Mobile-Optimized Horizontal Scroll Filters -->
                <div class="flex items-center w-full md:w-auto overflow-x-auto pb-2 md:pb-0 scrollbar-hide gap-2 shrink-0" style="-ms-overflow-style: none; scrollbar-width: none;">
                    <style> .scrollbar-hide::-webkit-scrollbar { display: none; } </style>
                    
                    <button type="submit" name="type" value="" class="whitespace-nowrap px-6 py-3.5 md:py-4 rounded-xl font-bold text-sm transition shadow-sm <?= empty($type_filter) ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                        All
                    </button>
                    <button type="submit" name="type" value="Video" class="whitespace-nowrap px-6 py-3.5 md:py-4 rounded-xl font-bold text-sm transition shadow-sm <?= $type_filter == 'Video' ? 'bg-red-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                        <i class="fa-solid fa-play-circle mr-1"></i> Video
                    </button>
                    <button type="submit" name="type" value="Recipe Card" class="whitespace-nowrap px-6 py-3.5 md:py-4 rounded-xl font-bold text-sm transition shadow-sm <?= $type_filter == 'Recipe Card' ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                        <i class="fa-solid fa-file-pdf mr-1"></i> Cards
                    </button>
                    <button type="submit" name="type" value="Tutorial" class="whitespace-nowrap px-6 py-3.5 md:py-4 rounded-xl font-bold text-sm transition shadow-sm <?= $type_filter == 'Tutorial' ? 'bg-blue-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                        <i class="fa-solid fa-book-open mr-1"></i> Tutorials
                    </button>
                </div>

                <?php if(!empty($search_query) || !empty($type_filter)): ?>
                    <a href="culinary_resources.php" class="w-full md:w-auto text-center bg-orange-50 hover:bg-orange-100 text-orange-600 font-bold px-6 py-3.5 md:py-4 rounded-xl transition whitespace-nowrap shrink-0">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Results Summary -->
        <?php if(!empty($search_query) || !empty($type_filter)): ?>
            <div class="mb-6 px-2 text-gray-600 font-medium text-sm md:text-base">
                Found <span class="text-orange-600 font-extrabold"><?= count($resources) ?></span> resources matching your filters.
            </div>
        <?php endif; ?>

        <!-- Featured Hero Resource (Only shows if not searching) -->
        <?php if($featured_resource): ?>
            <div class="mb-12 bg-white rounded-[2rem] shadow-md border border-gray-100 overflow-hidden flex flex-col md:flex-row group">
                <!-- Image Side -->
                <div class="md:w-1/2 relative h-64 md:h-auto bg-gray-900 overflow-hidden">
                    <img src="<?= htmlspecialchars($featured_resource['image_url'] ?? 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80') ?>" alt="<?= htmlspecialchars($featured_resource['title']) ?>" class="w-full h-full object-cover transform group-hover:scale-105 group-hover:opacity-90 transition duration-700 opacity-80">
                    <div class="absolute top-6 left-6 bg-orange-500 text-white px-4 py-2 rounded-xl text-xs font-extrabold shadow-lg flex items-center tracking-widest uppercase border border-orange-400">
                        <i class="fa-solid fa-star mr-2 text-yellow-300"></i> Featured <?= htmlspecialchars($featured_resource['type']) ?>
                    </div>
                </div>
                <!-- Content Side -->
                <div class="md:w-1/2 p-8 md:p-12 flex flex-col justify-center relative bg-white">
                    <i class="fa-solid fa-utensils absolute right-6 bottom-6 text-[100px] text-gray-50 transform -rotate-12 pointer-events-none"></i>
                    
                    <div class="relative z-10">
                        <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-4 leading-tight group-hover:text-orange-600 transition"><?= htmlspecialchars($featured_resource['title']) ?></h2>
                        <p class="text-gray-500 text-base md:text-lg mb-8 leading-relaxed"><?= htmlspecialchars($featured_resource['description']) ?></p>
                        
                        <div class="flex flex-col sm:flex-row gap-4">
                            <?php if ($featured_resource['type'] == 'Video'): ?>
                                <?php $embedUrl = getYoutubeEmbedUrl($featured_resource['file_url']); ?>
                                <button onclick="openVideoModal('<?= $embedUrl ?>', '<?= htmlspecialchars(addslashes($featured_resource['title'])) ?>')" class="bg-red-600 hover:bg-red-700 text-white font-bold py-3.5 px-8 rounded-xl transition flex items-center justify-center shadow-lg shadow-red-600/30 transform hover:-translate-y-0.5">
                                    <i class="fa-solid fa-play mr-2"></i> Watch Masterclass
                                </button>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars($featured_resource['file_url']) ?>" download target="_blank" class="bg-orange-600 hover:bg-orange-700 text-white font-bold py-3.5 px-8 rounded-xl transition flex items-center justify-center shadow-lg shadow-orange-600/30 transform hover:-translate-y-0.5">
                                    <i class="fa-solid fa-cloud-arrow-down mr-2"></i> Download PDF
                                </a>
                            <?php endif; ?>
                            
                            <button onclick="shareResource('<?= htmlspecialchars(addslashes($featured_resource['title'])) ?>', '<?= htmlspecialchars($featured_resource['file_url']) ?>')" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3.5 px-6 rounded-xl transition flex items-center justify-center">
                                <i class="fa-solid fa-share-nodes mr-2"></i> Share
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Resources Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
            <?php foreach($resources as $resource): ?>
                <div class="bg-white rounded-3xl shadow-sm hover:shadow-xl transition duration-300 border border-gray-100 flex flex-col overflow-hidden group">
                    
                    <!-- Image Area -->
                    <div class="relative h-48 md:h-56 overflow-hidden bg-gray-900">
                        <?php if(!empty($resource['image_url'])): ?>
                            <img src="<?= htmlspecialchars($resource['image_url']) ?>" alt="<?= htmlspecialchars($resource['title']) ?>" class="w-full h-full object-cover transform group-hover:scale-105 group-hover:opacity-80 transition duration-500 opacity-90">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-gray-600 group-hover:scale-105 transition duration-500">
                                <i class="fa-solid fa-image text-5xl"></i>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Play Button Overlay for Videos -->
                        <?php if ($resource['type'] == 'Video'): ?>
                            <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition duration-300 pointer-events-none">
                                <div class="bg-white/20 backdrop-blur-sm rounded-full p-4 shadow-2xl">
                                    <i class="fa-solid fa-play text-white text-4xl ml-1 drop-shadow-lg"></i>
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
                            } elseif ($resource['type'] == 'Recipe Card') {
                                $badgeColor = 'bg-green-500 text-white';
                                $icon = 'fa-file-pdf';
                            } elseif ($resource['type'] == 'Tutorial') {
                                $badgeColor = 'bg-blue-500 text-white';
                                $icon = 'fa-book-open';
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
                    <div class="p-6 md:p-8 flex flex-col flex-grow">
                        <h3 class="text-xl font-extrabold text-gray-900 mb-3 leading-tight group-hover:text-orange-600 transition line-clamp-2"><?= htmlspecialchars($resource['title']) ?></h3>
                        <p class="text-gray-500 text-sm mb-6 flex-grow line-clamp-3 leading-relaxed"><?= htmlspecialchars($resource['description']) ?></p>
                        
                        <!-- Action Buttons -->
                        <?php if ($resource['type'] == 'Video'): ?>
                            <?php $embedUrl = getYoutubeEmbedUrl($resource['file_url']); ?>
                            <button onclick="openVideoModal('<?= $embedUrl ?>', '<?= htmlspecialchars(addslashes($resource['title'])) ?>')" class="w-full bg-red-50 hover:bg-red-600 text-red-600 hover:text-white font-bold py-3.5 rounded-xl transition flex items-center justify-center shadow-sm">
                                <i class="fa-solid fa-play mr-2"></i> Watch Masterclass
                            </button>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($resource['file_url']) ?>" download target="_blank" class="w-full bg-orange-50 hover:bg-orange-600 text-orange-600 hover:text-white font-bold py-3.5 rounded-xl transition flex items-center justify-center shadow-sm">
                                <i class="fa-solid fa-cloud-arrow-down mr-2"></i> Download PDF
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if(empty($resources) && !$featured_resource): ?>
                <div class="col-span-1 sm:col-span-2 lg:col-span-3 text-center py-20 bg-white rounded-3xl border border-dashed border-gray-300 shadow-sm mx-4 sm:mx-0">
                    <div class="w-20 h-20 bg-orange-50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-box-open text-4xl text-orange-400"></i>
                    </div>
                    <h3 class="text-xl md:text-2xl font-extrabold text-gray-900 mb-2">No resources found</h3>
                    <p class="text-gray-500 mb-6 text-sm md:text-base px-4">We couldn't find any guides or videos matching your search criteria.</p>
                    <a href="culinary_resources.php" class="bg-gray-900 text-white font-bold py-3 px-8 rounded-xl hover:bg-black transition shadow-lg">Clear Filters</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- VIDEO PLAYER MODAL                         -->
<!-- ========================================== -->
<div id="videoModal" class="fixed inset-0 bg-black/95 backdrop-blur-md z-[9999] hidden items-center justify-center p-4 md:p-10 transition-opacity">
    <div class="w-full max-w-5xl bg-gray-900 rounded-2xl md:rounded-3xl overflow-hidden shadow-[0_20px_50px_rgba(0,0,0,0.5)] border border-gray-800 flex flex-col max-h-screen">
        
        <!-- Modal Header -->
        <div class="flex justify-between items-center p-4 md:p-6 border-b border-gray-800">
            <h3 id="videoModalTitle" class="text-white font-bold text-lg md:text-xl truncate pr-4">Video Title</h3>
            <button onclick="closeVideoModal()" class="text-gray-400 hover:text-white bg-gray-800 hover:bg-gray-700 w-10 h-10 rounded-full flex items-center justify-center transition shrink-0">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        
        <!-- Video Iframe Container (Responsive 16:9 Aspect Ratio) -->
        <div class="relative w-full pb-[56.25%] bg-black">
            <iframe id="videoIframe" class="absolute top-0 left-0 w-full h-full" src="" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
        </div>
    </div>
</div>

<script>
    // 1. In-Page Video Modal Logic
    function openVideoModal(url, title) {
        const modal = document.getElementById('videoModal');
        const iframe = document.getElementById('videoIframe');
        const titleEl = document.getElementById('videoModalTitle');
        
        iframe.src = url + "?autoplay=1"; // Append autoplay
        titleEl.innerText = title;
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden'; // Stop background scrolling
    }

    function closeVideoModal() {
        const modal = document.getElementById('videoModal');
        const iframe = document.getElementById('videoIframe');
        
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        
        iframe.src = ''; // Clear source to stop video playback instantly
        document.body.style.overflow = 'auto'; // Restore scrolling
    }

    // Close modal if user clicks the dark background outside the video
    document.getElementById('videoModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeVideoModal();
        }
    });

    // 2. Native Web Share API Logic
    function shareResource(title, url) {
        // Construct the full URL if it's a relative path (e.g., #download)
        const fullUrl = url.startsWith('http') ? url : window.location.origin + '/' + url;
        
        if (navigator.share) {
            navigator.share({
                title: 'FoodFusion Resource: ' + title,
                text: 'Check out this amazing culinary guide I found on FoodFusion!',
                url: fullUrl
            }).catch(console.error);
        } else {
            // Fallback for Desktop: Copy to clipboard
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

    // 3. Simple Toast Notification System (For Desktop Share Fallback)
    function showToast(message) {
        const toast = document.createElement('div');
        toast.className = 'fixed bottom-24 md:bottom-10 left-1/2 transform -translate-x-1/2 bg-gray-900 text-white px-6 py-3 rounded-full shadow-2xl z-[9999] font-bold text-sm transition-opacity duration-300 opacity-0';
        toast.innerHTML = '<i class="fa-solid fa-check-circle text-green-400 mr-2"></i>' + message;
        
        document.body.appendChild(toast);
        
        // Fade in
        setTimeout(() => toast.classList.remove('opacity-0'), 10);
        
        // Fade out and remove
        setTimeout(() => {
            toast.classList.add('opacity-0');
            setTimeout(() => document.body.removeChild(toast), 300);
        }, 3000);
    }
</script>

<?php include 'includes/footer.php'; ?>