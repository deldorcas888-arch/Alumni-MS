<?php
require_once 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['alumni_id'])) {
    header("Location: ../index.php");
    exit();
}

// Get base URL for proper logout path
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/alumni';
$logout_path = $base_url . '/logout.php';

// Get alumni name from session
$alumni_name = $_SESSION['alumni_name'] ?? 'User';
$first_name = explode(' ', $alumni_name)[0] ?? 'User';

// Fetch alumni data including avatar
$alumni_avatar = 'default-avatar.jpg';
$alumni_query = $conn->prepare("SELECT avatar FROM users WHERE users_id = ?");
if ($alumni_query) {
    $alumni_query->bind_param("i", $_SESSION['alumni_id']);
    if ($alumni_query->execute()) {
        $result = $alumni_query->get_result();
        if ($result->num_rows > 0) {
            $alumni_data = $result->fetch_assoc();
            if (!empty($alumni_data['avatar'])) {
                $alumni_avatar = $alumni_data['avatar'];
            }
        }
    }
    $alumni_query->close();
}
?>
<style>
/* Ensure dropdown is visible and properly styled */
.dropdown-menu {
    z-index: 1050;
    margin-top: 0.5rem;
}

.dropdown-toggle::after {
    margin-left: 0.3rem;
}

/* Profile icon styling */
.profile-icon {
    transition: transform 0.2s ease-in-out;
}

.profile-icon:hover {
    transform: scale(1.05);
}

/* Ensure dropdowns don't cause horizontal scroll */
.navbar {
    overflow: visible;
}

/* Fix dropdown positioning */
.dropdown-menu-end {
    right: 0;
    left: auto;
}

/* Ensure container doesn't cause horizontal scroll */
.container-fluid {
    max-width: 100%;
    padding-right: var(--bs-gutter-x, 1rem);
    padding-left: var(--bs-gutter-x, 1rem);
    margin-right: auto;
    margin-left: auto;
}

/* Prevent text overflow in navbar */
.navbar-brand {
    max-width: 70%;
}

/* Ensure dropdown is clickable when navbar is collapsed */
@media (max-width: 991.98px) {
    .navbar-collapse {
        max-height: calc(100vh - 56px);
        overflow-y: auto;
    }
    
    .dropdown-menu {
        position: static !important;
        float: none;
    }
}

/* Logo and topbar styling */
.navbar-brand img {
  max-height: 50px;
  width: auto;
  transition: all 0.3s ease;
}

/* Add smooth transition for scroll effects */
.navbar {
  transition: all 0.3s ease;
}

/* Optional: Add a subtle shadow on scroll */
.navbar.scrolled {
  background-color: rgba(13, 110, 253, 0.95) !important;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}
</style>

<nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color: rgba(0, 0, 0, 0.3) !important; backdrop-filter: blur(10px); width: 100%; left: 0; right: 0;">
  <div class="container-fluid px-3">
    <!-- Logo -->
    <a class="navbar-brand me-auto d-flex align-items-center" href="homepage.php?page=home" style="padding: 0.5rem 0; max-width: 80%;">
      <img src="../admin/assets/img/logo.png" alt="UNREConnect Logo" height="50" class="d-inline-block me-2" style="max-width: 100%; height: auto;">
      <span class="text-white fw-bold fs-4 d-none d-sm-inline text-truncate">UNREConnect</span>
    </a>
    
    <!-- Mobile menu button -->
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" 
            aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav ms-auto" style="flex-shrink: 0;">
        <li class="nav-item dropdown position-static">
          <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" 
             role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <?php if ($alumni_avatar !== 'default-avatar.jpg'): ?>
              <img src="../admin/assets/uploads/<?= htmlspecialchars($alumni_avatar) ?>" 
                   class="rounded-circle me-2 profile-icon" width="32" height="32" alt="Profile"
                   style="object-fit: cover;">
            <?php else: ?>
              <div class="rounded-circle bg-light text-primary d-flex align-items-center justify-content-center me-2 profile-icon" 
                   style="width: 32px; height: 32px;">
                <i class="fas fa-user"></i>
              </div>
            <?php endif; ?>
            <span class="d-none d-lg-inline">
              <?= htmlspecialchars($first_name) ?>
            </span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end position-absolute" style="right: 0; left: auto;" aria-labelledby="userDropdown">
            <li>
              <a class="dropdown-item" href="index.php?page=my_account">
                <i class="fas fa-user me-2"></i> My Profile
              </a>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <a class="dropdown-item" href="<?= $logout_path ?>">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
              </a>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Add some space below the fixed navbar -->
<div style="height: 70px;"></div>

<style>
/* Logo and topbar styling */
.navbar-brand img {
  max-height: 50px;
  width: auto;
  transition: all 0.3s ease;
}

/* Add smooth transition for scroll effects */
.navbar {
  transition: all 0.3s ease;
}

/* Optional: Add a subtle shadow on scroll */
.navbar.scrolled {
  background-color: rgba(13, 110, 253, 0.95) !important;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}
</style>

<script>
// Ensure dropdown functionality works
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Bootstrap dropdown
    const dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
    const dropdownList = dropdownElementList.map(function(dropdownToggleEl) {
        return new bootstrap.Dropdown(dropdownToggleEl);
    });
    
    // Add click event for mobile dropdown toggle
    const userDropdown = document.getElementById('userDropdown');
    if (userDropdown) {
        userDropdown.addEventListener('click', function(e) {
            e.preventDefault();
            const dropdownMenu = this.nextElementSibling;
            if (dropdownMenu && dropdownMenu.classList.contains('dropdown-menu')) {
                dropdownMenu.classList.toggle('show');
            }
        });
    }

    // Add scroll effect for transparent navbar
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    }
});
</script>
