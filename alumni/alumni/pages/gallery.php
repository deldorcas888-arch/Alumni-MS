<?php
// Check if session is not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../admin/db_connect.php';

// Add HTML doctype and head section
echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumni Gallery</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Lightbox CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet">
</head>
<body>';

// Get all distinct categories for filtering
$categories = ['all' => 'All'];
$gallery_items = [];
$pk_column = 'id'; // Initialize $pk_column with a default value

// Add image count per category
$category_counts = [];
$total_images = 0;

try {
    // Check if gallery table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'gallery'");
    if($table_check->num_rows > 0) {
        // Get all distinct categories with counts
        $category_query = $conn->query("SELECT category, COUNT(*) as count FROM gallery WHERE category IS NOT NULL AND category != '' GROUP BY category");
        while($cat = $category_query->fetch_assoc()) {
            $categories[$cat['category']] = ucfirst($cat['category']) . ' (' . $cat['count'] . ')';
            $category_counts[$cat['category']] = $cat['count'];
            $total_images += $cat['count'];
        }
        
        // Get primary key column
        $pk_query = $conn->query("SHOW KEYS FROM gallery WHERE Key_name = 'PRIMARY'");
        if($pk_row = $pk_query->fetch_assoc()) {
            $pk_column = $pk_row['Column_name'];
        }
        
        // Get gallery items with additional data
        $gallery_query = $conn->query("SELECT g.*, 
            (SELECT COUNT(*) FROM gallery_likes WHERE gallery_id = g.{$pk_column}) as like_count,
            (SELECT COUNT(*) FROM gallery_comments WHERE gallery_id = g.{$pk_column}) as comment_count
            FROM gallery g 
            ORDER BY g.date_created DESC");
            
        while($item = $gallery_query->fetch_assoc()) {
            // Add additional processing if needed
            $gallery_items[] = $item;
        }
    }
} catch (Exception $e) {
    // Log error
    error_log("Gallery Error: " . $e->getMessage());
}
?>

<!-- Add Lightbox CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">

<style>
/* Modern Gallery Styles */
.gallery-container {
    padding: 2rem 0;
}

/* Filter Buttons */
.gallery-filter {
    margin-bottom: 2rem;
    text-align: center;
}

.filter-btn {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    color: #495057;
    padding: 0.5rem 1.5rem;
    margin: 0.25rem;
    border-radius: 50px;
    transition: all 0.3s ease;
}

.filter-btn:hover, .filter-btn.active {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

/* Improved gallery grid with better image handling */
.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
    padding: 1rem 0;
    will-change: transform, opacity;
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    opacity: 0;
    transition: opacity 0.5s ease-in-out;
}

.gallery-grid.images-loaded {
    opacity: 1;
}

/* Grid sizer for masonry layout */
.gallery-grid-sizer,
.gallery-card {
    width: 100%;
}

.gallery-card {
    position: relative;
    border-radius: 0.5rem;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), 
                box-shadow 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    will-change: transform, opacity;
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    transform: translateZ(0);
    -webkit-transform: translateZ(0);
    opacity: 0;
    animation: fadeInUp 0.5s cubic-bezier(0.4, 0, 0.2, 1) forwards;
}

@keyframes fadeInUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.gallery-card:hover {
    transform: translateY(-5px) scale(1.02) !important;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    z-index: 2;
}

.gallery-img-container {
    position: relative;
    width: 100%;
    overflow: hidden;
    background: #f8f9fa;
    will-change: transform;
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
}

.gallery-img-wrapper {
    position: relative;
    width: 100%;
    height: 0;
    overflow: hidden;
}

.gallery-img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease-out;
    will-change: transform;
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    opacity: 1;
    transform: scale(1);
}

/* Loading placeholder */
.gallery-img-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: #f8f9fa;
    z-index: 1;
    transition: opacity 0.3s ease-in-out;
}

.gallery-card.loading .gallery-img-container::before {
    background: linear-gradient(90deg, #f8f9fa 25%, #e9ecef 50%, #f8f9fa 75%);
    background-size: 200% 100%;
    animation: loading 1.5s ease-in-out infinite;
}

.gallery-card.loaded .gallery-img-container::before {
    opacity: 0;
    pointer-events: none;
}

@keyframes loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

/* Optimize animations for performance */
@media (prefers-reduced-motion: reduce) {
    .gallery-card,
    .gallery-img,
    .gallery-card:hover {
        animation: none !important;
        transition: none !important;
    }
}

.gallery-card:hover .gallery-img {
    transform: scale(1.05);
}

.gallery-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    opacity: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: opacity 0.3s ease;
}

.gallery-card:hover .gallery-overlay {
    opacity: 1;
}

.gallery-actions {
    display: flex;
    gap: 1rem;
}

.gallery-action-btn {
    background: rgba(255, 255, 255, 0.9);
    color: #333;
    border: none;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    text-decoration: none;
}

.gallery-action-btn:hover {
    background: #007bff;
    color: white;
    transform: scale(1.1);
}

.gallery-info {
    padding: 1.25rem;
}

.gallery-title {
    font-size: 1.1rem;
    margin-bottom: 0.5rem;
    color: #333;
}

.gallery-category {
    display: inline-block;
    background: #f0f8ff;
    color: #007bff;
    padding: 0.25rem 0.75rem;
    border-radius: 50px;
    font-size: 0.8rem;
    margin-bottom: 0.75rem;
}

.gallery-description {
    color: #6c757d;
    font-size: 0.9rem;
    margin-bottom: 0.75rem;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.gallery-date {
    font-size: 0.8rem;
    color: #adb5bd;
}

/* Loading Animation */
.gallery-loading {
    text-align: center;
    padding: 2rem;
    display: none;
}

.loading-spinner {
    width: 3rem;
    height: 3rem;
    border: 0.25rem solid #f3f3f3;
    border-top: 0.25rem solid #007bff;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 1rem;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .gallery-grid {
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    }
}

/* Lightbox Overrides */
.lb-data .lb-caption {
    font-size: 1rem;
    line-height: 1.5;
}

.lb-data .lb-details {
    width: 100%;
    padding: 15px;
}

/* Social Sharing */
.social-share {
    display: flex;
    gap: 0.5rem;
    margin-top: 1rem;
}

.social-share a {
    color: #6c757d;
    transition: color 0.2s;
}

.social-share a:hover {
    color: #007bff;
}
</style>

<!-- Enhanced Gallery Header -->
<header class="masthead">
    <div class="container h-100">
        <div class="row h-100 align-items-center justify-content-center text-center">
            <div class="col-lg-10 align-self-end">
                <h1 class="text-white font-weight-bold mb-4">Our Gallery</h1>
                <p class="text-white-75 mb-4"><?php echo $total_images; ?>+ moments captured</p>
                
                <!-- Search and Filter Bar -->
                <div class="row justify-content-center mb-4">
                    <div class="col-md-8">
                        <div class="input-group">
                            <input type="text" id="gallerySearch" class="form-control" placeholder="Search images..." aria-label="Search images">
                            <button class="btn btn-light" type="button" id="searchButton">
                                <i class="fas fa-search"></i>
                            </button>
                            <button class="btn btn-outline-light ms-2" type="button" id="filterToggle">
                                <i class="fas fa-filter"></i> Filters
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Category Filters -->
                <div class="category-filters mb-4" id="categoryFilters" style="display: none;">
                    <div class="btn-group flex-wrap" role="group">
                        <?php foreach($categories as $key => $label): ?>
                            <button type="button" class="btn btn-outline-light m-1 filter-btn" data-filter="<?php echo htmlspecialchars($key); ?>">
                                <?php echo htmlspecialchars($label); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Sort Options -->
                <div class="sort-options mb-3">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-light sort-option active" data-sort="date-desc">
                            <i class="far fa-clock"></i> Newest
                        </button>
                        <button type="button" class="btn btn-outline-light sort-option" data-sort="popular">
                            <i class="fas fa-fire"></i> Popular
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Add Custom CSS -->
<style>
/* Modern Gallery Styles */
.gallery-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 2rem 1.5rem;
    font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

.gallery-header {
    margin-bottom: 2.5rem;
    text-align: center;
}

.gallery-title {
    font-size: 2.25rem;
    color: #2d3748;
    margin-bottom: 1.5rem;
    font-weight: 700;
    position: relative;
    display: inline-block;
}

.gallery-title::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: #4a6cf7;
    border-radius: 2px;
}

.gallery-controls {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 1.5rem;
    margin-bottom: 2rem;
    align-items: center;
}

.filter-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    justify-content: center;
}

.filter-btn {
    padding: 0.6rem 1.25rem;
    border: 2px solid #e2e8f0;
    background: white;
    color: #4a5568;
    border-radius: 50px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
}

.filter-btn:hover, .filter-btn.active {
    background: #4a6cf7;
    color: white;
    border-color: #4a6cf7;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(74, 108, 247, 0.2);
}

.search-box {
    position: relative;
    max-width: 300px;
    width: 100%;
}

.search-box i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #a0aec0;
}

#gallerySearch {
    width: 100%;
    padding: 0.6rem 1rem 0.6rem 40px;
    border: 2px solid #e2e8f0;
    border-radius: 50px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

#gallerySearch:focus {
    outline: none;
    border-color: #4a6cf7;
    box-shadow: 0 0 0 3px rgba(74, 108, 247, 0.2);
}

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.75rem;
    padding: 0.5rem;
    margin: 0 auto;
    width: 100%;
}

.gallery-item {
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: white;
    position: relative;
}

.gallery-item:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12);
}

.gallery-item-inner {
    position: relative;
    width: 100%;
    overflow: hidden;
}

.gallery-img-container {
    position: relative;
    width: 100%;
    padding-bottom: var(--aspect-ratio, 75%);
    background: #f8fafc;
    overflow: hidden;
}

.gallery-img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.8s cubic-bezier(0.215, 0.61, 0.355, 1);
}

.gallery-item:hover .gallery-img {
    transform: scale(1.05);
}

.gallery-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(transparent, rgba(0, 0, 0, 0.8));
    padding: 1.5rem;
    color: white;
    transform: translateY(100%);
    transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    backdrop-filter: blur(4px);
}

.gallery-item:hover .gallery-overlay {
    transform: translateY(0);
}

.action-btn {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.9);
    color: #333;
    border: none;
    transition: all 0.2s ease;
}

.action-btn:hover {
    background: #fff;
    transform: scale(1.1);
}

.like-btn.liked {
    color: #dc3545;
}

.gallery-info {
    transform: translateY(20px);
    transition: transform 0.3s ease;
    margin-top: auto;
}

.gallery-card:hover .gallery-info {
    transform: translateY(0);
}

.gallery-title {
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: white;
    text-shadow: 0 1px 3px rgba(0,0,0,0.3);
}

.gallery-desc {
    font-size: 0.85rem;
    margin-bottom: 0.75rem;
    color: rgba(255, 255, 255, 0.9);
    line-height: 1.4;
}

.gallery-meta {
    display: flex;
    align-items: center;
    font-size: 0.8rem;
}

/* Filter Buttons */
.filter-btn {
    transition: all 0.3s ease;
    margin: 2px;
}

.filter-btn.active, .filter-btn:hover {
    background: #0d6efd;
    color: white;
    border-color: #0d6efd;
}

/* Loading Animation */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.gallery-card {
    animation: fadeIn 0.5s ease-out forwards;
    opacity: 0;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .gallery-grid {
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        padding: 1rem;
    }
    
    .gallery-title {
        font-size: 1rem;
    }
    
    .gallery-desc {
        display: none;
    }
}

/* Lightbox Customization */
.lb-data .lb-caption {
    font-size: 1rem;
    line-height: 1.4;
}

.lb-data .lb-details {
    width: 100%;
    padding: 1rem;
}
</style>

<!-- Add Required JavaScript Libraries -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
<script src="https://unpkg.com/masonry-layout@4.2.2/dist/masonry.pkgd.min.js"></script>
<script src="https://unpkg.com/imagesloaded@5.0.0/imagesloaded.pkgd.min.js"></script>
<script src="https://unpkg.com/intersection-observer@0.12.0/intersection-observer.js"></script>

<!-- Gallery Content -->
<div class="gallery-container">
    <div class="gallery-header">
        <h2 class="gallery-title">Alumni Gallery</h2>
        <div class="gallery-controls">
            <div class="filter-buttons">
                <button class="filter-btn active" data-filter="all">All</button>
                <button class="filter-btn" data-filter="events">Events</button>
                <button class="filter-btn" data-filter="campus">Campus</button>
                <button class="filter-btn" data-filter="alumni">Alumni</button>
            </div>
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="gallerySearch" placeholder="Search gallery...">
            </div>
        </div>
    </div>
    
    <div class="gallery-grid">
        <?php if (!empty($gallery_items)): ?>
            <?php foreach($gallery_items as $item): 
                $image_url = !empty($item['image_path']) ? '../' . $item['image_path'] : 'path/to/placeholder.jpg';
                $category = !empty($item['category']) ? strtolower($item['category']) : 'uncategorized';
                $title = htmlspecialchars($item['title'] ?? 'Gallery Image');
                $description = htmlspecialchars($item['description'] ?? '');
                $date = !empty($item['date_created']) ? date('M d, Y', strtotime($item['date_created'])) : '';
                $width = $item['width'] ?? 400;
                $height = $item['height'] ?? 300;
                $aspect_ratio = $height / $width * 100;
            ?>
            <div class="gallery-item" data-category="<?php echo $category; ?>">
                <div class="gallery-item-inner">
                    <div class="gallery-img-container" style="--aspect-ratio: <?php echo $aspect_ratio; ?>%">
                        <img src="<?php echo $image_url; ?>" 
                             alt="<?php echo $title; ?>" 
                             class="gallery-img"
                             loading="eager"
                             width="<?php echo $width; ?>"
                             height="<?php echo $height; ?>">
                        <div class="gallery-overlay">
                            <div class="gallery-overlay-content">
                                <h3 class="gallery-item-title"><?php echo $title; ?></h3>
                                <?php if ($description): ?>
                                    <p class="gallery-item-desc"><?php echo $description; ?></p>
                                <?php endif; ?>
                                <div class="gallery-meta">
                                    <span class="gallery-date">
                                        <i class="far fa-calendar-alt"></i> <?php echo $date; ?>
                                    </span>
                                    <span class="gallery-category">
                                        <i class="fas fa-tag"></i> <?php echo ucfirst($category); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i> No gallery items found.
                </div>
            </div>
        <?php endif; ?>
    </div><!-- /.gallery-grid -->
    </div><!-- /.gallery-grid -->
</div><!-- /.gallery-container -->

<!-- Loading Spinner -->
    <div id="loadingSpinner" class="text-center py-5" style="display: none;">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <p class="mt-2">Loading more images...</p>
    </div>

    <!-- JavaScript for Gallery Functionality -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize variables
        let currentPage = 1;
        let isLoading = false;
        let currentFilter = 'all';
        let currentSort = 'date-desc';
        let searchQuery = '';
        
        // Initialize Masonry
        const grid = document.querySelector('.gallery-grid');
        let msnry;
        
        if (grid) {
            imagesLoaded(grid, function() {
                msnry = new Masonry(grid, {
                    itemSelector: '.gallery-card',
                    columnWidth: '.gallery-card',
                    percentPosition: true,
                    transitionDuration: '0.3s'
                });
                
                // Animate items in sequence
                const items = document.querySelectorAll('.gallery-card');
                items.forEach((item, index) => {
                    setTimeout(() => {
                        item.style.opacity = '1';
                    }, 50 * index);
                });
            });
        }

        // Filter functionality
        const filterButtons = document.querySelectorAll('.filter-btn');
        filterButtons.forEach(button => {
            button.addEventListener('click', function() {
                const filter = this.getAttribute('data-filter');
                currentFilter = filter;
                currentPage = 1;
                
                // Update active state
                filterButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                filterGallery();
            });
        });

        // Sort functionality
        const sortButtons = document.querySelectorAll('.sort-option');
        sortButtons.forEach(button => {
            button.addEventListener('click', function() {
                const sort = this.getAttribute('data-sort');
                currentSort = sort;
                
                // Update active state
                sortButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                sortGallery();
            });
        });

        // Search functionality
        const searchInput = document.getElementById('gallerySearch');
        const searchButton = document.getElementById('searchButton');
        let searchTimeout;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                searchQuery = this.value.toLowerCase().trim();
                currentPage = 1;
                filterGallery();
            }, 500);
        });
        
        searchButton.addEventListener('click', function() {
            searchQuery = searchInput.value.toLowerCase().trim();
            currentPage = 1;
            filterGallery();
        });

        // Toggle filter panel
        const filterToggle = document.getElementById('filterToggle');
        const categoryFilters = document.getElementById('categoryFilters');
        
        if (filterToggle && categoryFilters) {
            filterToggle.addEventListener('click', function() {
                const isVisible = categoryFilters.style.display === 'block';
                categoryFilters.style.display = isVisible ? 'none' : 'block';
                this.querySelector('i').className = isVisible ? 'fas fa-filter' : 'fas fa-times';
                this.innerHTML = isVisible ? '<i class="fas fa-filter"></i> Filters' : '<i class="fas fa-times"></i> Close';
            });
        }

        // Like functionality
        document.addEventListener('click', function(e) {
            if (e.target.closest('.like-btn')) {
                const likeBtn = e.target.closest('.like-btn');
                const itemId = likeBtn.getAttribute('data-id');
                const likeCountEl = likeBtn.querySelector('.like-count');
                
                // Toggle like state
                const isLiked = likeBtn.classList.toggle('liked');
                const currentLikes = parseInt(likeCountEl.textContent);
                likeCountEl.textContent = isLiked ? currentLikes + 1 : currentLikes - 1;
                
                // Here you would typically make an AJAX call to update the like in the database
                // updateLikeStatus(itemId, isLiked);
            }
        });

        // Share functionality
        document.addEventListener('click', function(e) {
            if (e.target.closest('.share-btn')) {
                const shareBtn = e.target.closest('.share-btn');
                const itemId = shareBtn.getAttribute('data-id');
                const itemUrl = window.location.href.split('?')[0] + '?gallery=' + itemId;
                
                // Simple share implementation - you can enhance this with Web Share API
                if (navigator.share) {
                    navigator.share({
                        title: 'Check this out!',
                        text: 'I found this in the alumni gallery',
                        url: itemUrl,
                    })
                    .catch(error => console.log('Error sharing:', error));
                } else {
                    // Fallback for browsers that don't support Web Share API
                    prompt('Copy link to share:', itemUrl);
                }
            }
        });

        // Infinite scroll
        window.addEventListener('scroll', function() {
            if (isLoading) return;
            
            const scrollPosition = window.innerHeight + window.pageYOffset;
            const pageHeight = document.documentElement.scrollHeight - 500; // Load more before reaching bottom
            
            if (scrollPosition >= pageHeight) {
                loadMoreItems();
            }
        });

        // Filter function
        function filterGallery() {
            const items = document.querySelectorAll('.gallery-card');
            let visibleCount = 0;
            
            items.forEach(item => {
                const category = item.getAttribute('data-category');
                const title = item.querySelector('.gallery-title')?.textContent.toLowerCase() || '';
                const desc = item.querySelector('.gallery-desc')?.textContent.toLowerCase() || '';
                
                const matchesFilter = currentFilter === 'all' || category === currentFilter;
                const matchesSearch = !searchQuery || 
                    title.includes(searchQuery) || 
                    desc.includes(searchQuery);
                
                if (matchesFilter && matchesSearch) {
                    item.style.display = 'block';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Show/hide empty state
            const emptyState = document.querySelector('.empty-state-container');
            if (emptyState) {
                emptyState.style.display = visibleCount > 0 ? 'none' : 'block';
            }
            
            // Re-layout Masonry
            if (msnry) {
                msnry.layout();
            }
        }
        
        // Sort function
        function sortGallery() {
            const container = document.querySelector('.gallery-grid');
            const items = Array.from(document.querySelectorAll('.gallery-card'));
            
            items.sort((a, b) => {
                if (currentSort === 'date-desc') {
                    return b.getAttribute('data-date') - a.getAttribute('data-date');
                } else if (currentSort === 'popular') {
                    return parseInt(b.getAttribute('data-likes')) - parseInt(a.getAttribute('data-likes'));
                }
                return 0;
            });
            
            // Re-append items in sorted order
            items.forEach(item => container.appendChild(item));
            
            // Re-layout Masonry
            if (msnry) {
                msnry.reloadItems();
                msnry.layout();
            }
        }
        
        // Load more items function (simplified example)
        function loadMoreItems() {
            if (isLoading) return;
            
            // In a real implementation, you would fetch more items from the server here
            // For now, we'll just show a loading spinner
            const loadingSpinner = document.getElementById('loadingSpinner');
            if (loadingSpinner) {
                loadingSpinner.style.display = 'block';
                isLoading = true;
                
                // Simulate loading delay
                setTimeout(() => {
                    loadingSpinner.style.display = 'none';
                    isLoading = false;
                    
                    // In a real implementation, you would append new items here
                    // and update the Masonry layout
                    if (msnry) {
                        msnry.layout();
                    }
                }, 1000);
            }
        }
        
        // Initialize lightbox
        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true,
            'showImageNumberLabel': true,
            'alwaysShowNavOnTouchDevices': true
        });
    });
    </script>
    
    <!-- Add this just before the closing body tag if not already present -->
    <script>
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    </script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/masonry/4.2.2/masonry.pkgd.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/imagesloaded/4.1.4/imagesloaded.pkgd.min.js"></script>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize variables
            let currentPage = 1;
            const itemsPerPage = 12;
            let isLoading = false;
            let allItems = [];
            let filteredItems = [];
            let activeFilter = 'all';
            
            // Get DOM elements
            const galleryGrid = document.querySelector('.gallery-grid');
            const filterButtons = document.querySelectorAll('.filter-btn');
            const loadMoreBtn = document.getElementById('load-more');
            const loadingIndicator = document.querySelector('.gallery-loading');
            
            // Initialize Masonry
            const msnry = new Masonry(galleryGrid, {
                itemSelector: '.gallery-card',
                columnWidth: '.gallery-card',
                percentPosition: true,
                transitionDuration: '0.3s'
            });
            
            // Initialize Lightbox
            lightbox.option({
                'resizeDuration': 200,
                'wrapAround': true,
                'showImageNumberLabel': true,
                'disableScrolling': true,
                'albumLabel': 'Image %1 of %2'
            });
            
            // Filter functionality
            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Update active filter button
                    document.querySelector('.filter-btn.active').classList.remove('active');
                    this.classList.add('active');
                    
                    // Set active filter and reset pagination
                    activeFilter = this.dataset.filter;
                    currentPage = 1;
                    
                    // Show loading indicator
                    showLoading(true);
                    
                    // Apply filter
                    setTimeout(() => {
                        applyFilter();
                        showLoading(false);
                    }, 300);
                });
            });
            
            // Load more functionality
            if (loadMoreBtn) {
                loadMoreBtn.addEventListener('click', loadMoreItems);
                
                // Infinite scroll
                window.addEventListener('scroll', function() {
                    if (isScrolledToBottom() && !isLoading) {
                        loadMoreItems();
                    }
                });
            }
            
            // Check if scrolled to bottom
            function isScrolledToBottom() {
                return window.innerHeight + window.scrollY >= document.body.offsetHeight - 500;
            }
            
            // Show/hide loading indicator
            function showLoading(show) {
                if (show) {
                    loadingIndicator.style.display = 'block';
                    isLoading = true;
                } else {
                    loadingIndicator.style.display = 'none';
                    isLoading = false;
                }
            }
            
            // Apply filter to gallery items
            function applyFilter() {
                const items = document.querySelectorAll('.gallery-card');
                let visibleCount = 0;
                
                items.forEach(item => {
                    const itemCategory = item.dataset.category || 'uncategorized';
                    
                    if (activeFilter === 'all' || itemCategory === activeFilter) {
                        item.style.display = 'block';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });
                
                // Update masonry layout
                imagesLoaded(galleryGrid, function() {
                    msnry.layout();
                });
                
                // Show/hide load more button
                if (loadMoreBtn) {
                    loadMoreBtn.style.display = visibleCount > 0 ? 'inline-block' : 'none';
                }
            }
            
            // Load more items
            function loadMoreItems() {
                if (isLoading) return;
                
                showLoading(true);
                currentPage++;
                
                // In a real implementation, you would fetch more items from the server here
                // For now, we'll just show a message
                setTimeout(() => {
                    showLoading(false);
                    alert('Loading more items...');
                    // In a real implementation, you would append new items to the gallery
                    // and call msnry.appended(newItems) to update the layout
                }, 1000);
            }
            
            // Initialize share buttons
            document.querySelectorAll('.share-btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const url = this.dataset.url;
                    const title = this.dataset.title;
                    
                    // Update share links
                    const shareContainer = this.closest('.gallery-card').querySelector('.social-share');
                    const shareUrl = encodeURIComponent(url);
                    const shareText = encodeURIComponent('Check this out: ' + title);
                    
                    shareContainer.querySelector('.share-facebook').href = `https://www.facebook.com/sharer/sharer.php?u=${shareUrl}`;
                    shareContainer.querySelector('.share-twitter').href = `https://twitter.com/intent/tweet?url=${shareUrl}&text=${shareText}`;
                    shareContainer.querySelector('.share-linkedin').href = `https://www.linkedin.com/shareArticle?mini=true&url=${shareUrl}&title=${title}`;
                    shareContainer.querySelector('.share-whatsapp').href = `https://wa.me/?text=${shareText}%20${shareUrl}`;
                    
                    // Toggle share menu
                    shareContainer.classList.toggle('d-none');
                    
                    // Close when clicking outside
                    document.addEventListener('click', function closeShareMenu(e) {
                        if (!shareContainer.contains(e.target) && e.target !== button) {
                            shareContainer.classList.add('d-none');
                            document.removeEventListener('click', closeShareMenu);
                        }
                    });
                });
            });
            
            // Initialize tooltips
            if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });
            }
            
            // Lazy load images
            if ('loading' in HTMLImageElement.prototype) {
                // Native lazy loading is supported
                const lazyImages = document.querySelectorAll('img[loading="lazy"]');
                lazyImages.forEach(img => {
                    img.loading = 'lazy';
                });
            } else {
                // Fallback for browsers that don't support native lazy loading
                const lazyLoad = function() {
                    const lazyImages = document.querySelectorAll('img[loading="lazy"]');
                    
                    const imageObserver = new IntersectionObserver(function(entries, observer) {
                        entries.forEach(function(entry) {
                            if (entry.isIntersecting) {
                                const lazyImage = entry.target;
                                lazyImage.src = lazyImage.dataset.src;
                                lazyImage.classList.remove('lazy');
                                imageObserver.unobserve(lazyImage);
                            }
                        });
                    });
                    
                    lazyImages.forEach(function(lazyImage) {
                        imageObserver.observe(lazyImage);
                    });
                };
                
                // Run lazy load after the page has loaded
                window.addEventListener('load', lazyLoad);
            }
            
            // Initial layout
            imagesLoaded(galleryGrid, function() {
                msnry.layout();
                showLoading(false);
            });
        });
        </script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize variables
        const galleryGrid = document.querySelector('.gallery-grid');
        const galleryCards = document.querySelectorAll('.gallery-card');
        
        // Show gallery grid immediately
        if (galleryGrid) galleryGrid.style.opacity = '1';
        
        // Initialize Masonry layout immediately
        if (typeof Masonry !== 'undefined' && galleryGrid) {
            const msnry = new Masonry(galleryGrid, {
                itemSelector: '.gallery-card',
                columnWidth: '.gallery-grid-sizer',
                percentPosition: true
            });
            
            // Update layout when all images are loaded
            imagesLoaded(galleryGrid).on('progress', function() {
                msnry.layout();
            });
        }

        // Handle book gallery click
        $(document).on('click', '.book-gallery', function(e) {
            e.preventDefault();
            uni_modal("Submit Booking Request", "booking.php?gallery_id=" + $(this).data('id'));
        });
        
        // Handle gallery image click for lightbox
        $(document).on('click', '.gallery-img', function(e) {
            e.preventDefault();
            if (this.complete) {
                viewer_modal($(this).attr('src'));
            }
        });
        
        // Close any open modals when clicking outside
        $(document).on('click', function(e) {
            if ($(e.target).hasClass('modal')) {
                $('.modal').hide();
            }
        });
    });
</script>

<?php 
// Close database connection if it exists
if (isset($conn) && $conn) {
    $conn->close();
}
?>

<!-- Close main container and body/html tags -->
</div><!-- /.container -->

<!-- Include jQuery and Bootstrap JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>