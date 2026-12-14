<?php
require_once 'config.php';
// Sidebar navigation for the alumni portal
?>
<style>
  :root {
    --unre-blue: #003366;      /* Dark blue - primary color */
    --unre-gold: #D4AF37;      /* Gold - secondary color */
    --unre-light-blue: #1E5B8F; /* Lighter blue for hover states */
    --unre-off-white: #F5F5F5;  /* Off-white for text */
  }
  
  #sidebar-wrapper {
    min-height: calc(100vh - 70px); /* Account for topbar height */
    background: var(--unre-blue);
    color: var(--unre-off-white);
    transition: all 0.3s ease;
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
    position: fixed;
    width: 250px; /* Fixed width for sidebar */
    top: 70px; /* Match topbar height */
    left: 0;
    overflow-y: auto; /* Enable scrolling if content is too long */
    z-index: 1000; /* Ensure it stays above other content */
  }
  
  #sidebar-wrapper .sidebar-heading {
    padding: 1.5rem 1rem;
    font-size: 1.5rem;
    font-weight: 700;
    text-align: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    background-color: rgba(0, 0, 0, 0.1);
    color: var(--unre-gold);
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
  }
  
  #sidebar-wrapper .list-group-item:hover {
    background-color: var(--unre-light-blue);
    color: white;
    border-left: 4px solid var(--unre-gold);
    padding-left: 16px;
  }
  
  #sidebar-wrapper .list-group-item.active {
    background-color: var(--unre-light-blue);
    color: white;
    border-left: 4px solid var(--unre-gold);
    font-weight: 600;
  }
  
  #sidebar-wrapper .list-group-item i {
    margin-right: 12px;
    width: 20px;
    text-align: center;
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

<div class="sidebar-wrapper" id="sidebar-wrapper">
  
  <div class="list-group list-group-flush">
    <a href="homepage.php?page=home" class="list-group-item list-group-item-action <?= is_active('home') ?>">
      <i class="fas fa-home me-2"></i> Dashboard
    </a>
    <a href="homepage.php?page=my_account" class="list-group-item list-group-item-action <?= is_active('my_account') ?>">
      <i class="fas fa-user me-2"></i> My Profile
    </a>
    <a href="homepage.php?page=events" class="list-group-item list-group-item-action <?= is_active('events') ?>">
      <i class="fas fa-calendar-alt me-2"></i> Events
    </a>
    <a href="homepage.php?page=jobs" class="list-group-item list-group-item-action <?= is_active('jobs') ?>">
      <i class="fas fa-briefcase me-2"></i> Job Postings
    </a>
    <a href="homepage.php?page=forum" class="list-group-item list-group-item-action <?= is_active('forum') ?>">
      <i class="fas fa-comments me-2"></i> Forums
    </a>
    <a href="homepage.php?page=alumni_list" class="list-group-item list-group-item-action <?= is_active('alumni_list') ?>">
      <i class="fas fa-user-graduate me-2"></i> Alumni Directory
    </a>
    <a href="homepage.php?page=gallery" class="list-group-item list-group-item-action <?= is_active('gallery') ?>">
      <i class="fas fa-images me-2"></i> Gallery
    </a>
    <a href="homepage.php?page=about" class="list-group-item list-group-item-action <?= is_active('about') ?>">
      <i class="fas fa-info-circle me-2"></i> About
    </a>
  </div>
</div>
