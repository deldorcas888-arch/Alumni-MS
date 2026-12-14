<?php
require_once 'config.php';
?>

<aside class="sidebar-wrapper" id="sidebar-wrapper" aria-label="Main navigation">
  <div class="sidebar-brand">
    <strong>Alumni network</strong>
    <span>Stay connected. Keep growing.</span>
  </div>
  <nav class="list-group list-group-flush">
    <a href="homepage.php?page=home" class="list-group-item list-group-item-action <?= is_active('home') ?>">
      <i class="fas fa-house" aria-hidden="true"></i> Dashboard
    </a>
    <a href="homepage.php?page=my_account" class="list-group-item list-group-item-action <?= is_active('my_account') ?>">
      <i class="fas fa-user" aria-hidden="true"></i> My Profile
    </a>
    <a href="homepage.php?page=events" class="list-group-item list-group-item-action <?= is_active('events') ?>">
      <i class="fas fa-calendar-days" aria-hidden="true"></i> Events
    </a>
    <a href="homepage.php?page=jobs" class="list-group-item list-group-item-action <?= is_active('jobs') ?>">
      <i class="fas fa-briefcase" aria-hidden="true"></i> Job Postings
    </a>
    <a href="homepage.php?page=forum" class="list-group-item list-group-item-action <?= is_active('forum') ?>">
      <i class="fas fa-comments" aria-hidden="true"></i> Forums
    </a>
    <a href="homepage.php?page=alumni_list" class="list-group-item list-group-item-action <?= is_active('alumni_list') ?>">
      <i class="fas fa-user-graduate" aria-hidden="true"></i> Alumni Directory
    </a>
    <a href="homepage.php?page=gallery" class="list-group-item list-group-item-action <?= is_active('gallery') ?>">
      <i class="fas fa-images" aria-hidden="true"></i> Gallery
    </a>
    <a href="homepage.php?page=about" class="list-group-item list-group-item-action <?= is_active('about') ?>">
      <i class="fas fa-circle-info" aria-hidden="true"></i> About
    </a>
  </nav>
</aside>
<button type="button" class="portal-sidebar-backdrop" id="sidebarBackdrop" aria-label="Close navigation" tabindex="-1"></button>
