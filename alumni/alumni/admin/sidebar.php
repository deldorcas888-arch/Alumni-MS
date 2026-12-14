<style>
:root {
    --unre-blue: #004d25;      /* Dark green - primary color */
    --unre-gold: #D4AF37;      /* Gold - secondary color */
    --unre-light-green: #006633; /* Lighter green for hover states */
    --unre-off-white: #F5F5F5;  /* Off-white for text */
}

#sidebar-wrapper {
    height: 100vh;
    width: 250px;
    background: transparent;
    color: var(--unre-off-white);
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1000;
    transition: all 0.3s ease;
    box-sizing: border-box;
    padding-top: 70px; /* Add padding for the header */
}

/* Position the sidebar header at the top */
#sidebar-wrapper .sidebar-heading {
    position: fixed;
    top: 0;
    left: 0;
    width: 250px;
    height: 70px;
    padding: 0 1.5rem;
    display: flex;
    align-items: center;
    background: rgba(0, 0, 0, 0.3);
    backdrop-filter: blur(10px);
    color: var(--unre-gold);
    font-size: 1.25rem;
    font-weight: 700;
    z-index: 1001;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    box-sizing: border-box;
    gap: 1rem; /* Add gap between logo and text */
}

/* Style the list group */
#sidebar-wrapper .list-group {
    padding: 1rem 0;
    margin: 0;
    overflow-y: auto;
    height: 100%;
    background: var(--unre-blue);
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
    border-radius: 0 0 0 8px; /* Rounded bottom corners */
}

#sidebar-wrapper .sidebar-heading img {
    height: 50px;
    width: auto;
    max-width: 50px;
    object-fit: contain;
    flex-shrink: 0; /* Prevent logo from shrinking */
}

#sidebar-wrapper .sidebar-heading span {
    white-space: nowrap; /* Prevent text wrapping */
    overflow: hidden;
    text-overflow: ellipsis;
}

#sidebar-wrapper .list-group {
    padding: 1rem 0;
    flex-grow: 1;
    scrollbar-width: thin;
    scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
}

#sidebar-wrapper .list-group::-webkit-scrollbar {
    width: 4px;
}

#sidebar-wrapper .list-group::-webkit-scrollbar-thumb {
    background-color: rgba(255, 255, 255, 0.2);
    border-radius: 4px;
}

#sidebar-wrapper .list-group::-webkit-scrollbar-track {
    background: transparent;
}

#sidebar-wrapper .list-group-item {
    background: transparent;
    border: none;
    color: var(--unre-off-white);
    padding: 14px 20px;
    font-weight: 500;
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
    margin-bottom: 2px;
    display: flex;
    align-items: center;
    text-decoration: none;
}

#sidebar-wrapper .list-group-item i {
    margin-right: 12px;
    width: 20px;
    text-align: center;
}

#sidebar-wrapper .list-group-item:hover {
    background-color: var(--unre-light-green);
    color: white;
    border-left: 4px solid var(--unre-gold);
    padding-left: 16px;
}

#sidebar-wrapper .list-group-item.active {
    background-color: var(--unre-light-green);
    color: white;
    border-left: 4px solid var(--unre-gold);
    font-weight: 600;
}

/* Main content area adjustment */
.main-content {
    margin-left: 250px; /* Match sidebar width */
    padding: 20px;
    margin-top: 70px; /* Match topbar height */
    transition: margin-left 0.3s ease;
}

/* Collapsed state for sidebar */
body.sidebar-collapsed #sidebar-wrapper {
    left: -250px;
}

body.sidebar-collapsed .main-content {
    margin-left: 0;
}

/* Responsive adjustments */
@media (max-width: 992px) {
    #sidebar-wrapper {
        min-height: auto;
        border-radius: 0 0 10px 0;
        left: -250px; /* Hide sidebar by default on mobile */
        top: 60px; /* Adjust for smaller topbar on mobile */
    }
    
    #sidebar-wrapper.show {
        left: 0; /* Show sidebar when toggled */
    }
    
    .main-content {
        margin-left: 0;
        padding: 15px;
    }
    
    #sidebar-wrapper .sidebar-heading {
        padding: 1rem;
        font-size: 1.2rem;
    }
}
</style>

<div id="sidebar-wrapper">
    <div class="sidebar-heading">
        <img src="assets/img/logo.png" alt="Logo" class="me-2" />
        <span>UNREConnect</span>
    </div>
    <div class="list-group list-group-flush">
        <a href="home.php?page=home" class="list-group-item list-group-item-action <?= (isset($_GET['page']) && $_GET['page'] == 'home') ? 'active' : '' ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="alumni.php?page=alumni" class="list-group-item list-group-item-action <?= (isset($_GET['page']) && $_GET['page'] == 'alumni') ? 'active' : '' ?>">
            <i class="fas fa-user-graduate"></i> Alumni
        </a>
        <a href="events.php?page=events" class="list-group-item list-group-item-action <?= (isset($_GET['page']) && $_GET['page'] == 'events') ? 'active' : '' ?>">
            <i class="fas fa-calendar-alt"></i> Events
        </a>
        <a href="forums.php?page=forums" class="list-group-item list-group-item-action <?= (isset($_GET['page']) && $_GET['page'] == 'forums') ? 'active' : '' ?>">
            <i class="fas fa-comments"></i> Forums
        </a>
        <a href="jobs.php?page=jobs" class="list-group-item list-group-item-action <?= (isset($_GET['page']) && $_GET['page'] == 'jobs') ? 'active' : '' ?>">
            <i class="fas fa-briefcase"></i> Jobs
        </a>
        <a href="gallery.php?page=gallery" class="list-group-item list-group-item-action <?= (isset($_GET['page']) && $_GET['page'] == 'gallery') ? 'active' : '' ?>">
            <i class="fas fa-image"></i> Gallery
        </a>
        <a href="site_settings.php?page=settings" class="list-group-item list-group-item-action <?= (isset($_GET['page']) && $_GET['page'] == 'settings') ? 'active' : '' ?>">
            <i class="fas fa-cogs"></i> Settings
        </a>
    </div>
</div>
