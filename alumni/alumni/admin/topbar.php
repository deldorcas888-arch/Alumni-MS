<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db_connect.php';

// Initialize session variables if not set
$_SESSION['login_id'] = $_SESSION['login_id'] ?? 0;
$_SESSION['login_name'] = $_SESSION['login_name'] ?? 'User';

// Get user info if logged in
$user = [];
if (!empty($_SESSION['login_id'])) {
    $user_qry = $conn->prepare("SELECT * FROM users WHERE users_id = ?");
    $user_qry->bind_param('i', $_SESSION['login_id']);
    $user_qry->execute();
    $user = $user_qry->get_result()->fetch_assoc();
}
$first_name = !empty($user['firstname']) ? $user['firstname'] : 'User';
$alumni_avatar = !empty($user['avatar']) ? $user['avatar'] : 'default-avatar.jpg';
?>
<style>
/* Topbar */
:root {
    --unre-green: #004d25;     /* Dark green - primary color */
    --unre-gold: #D4AF37;      /* Gold - secondary color */
    --unre-light-green: #006633; /* Lighter green for hover states */
    --unre-off-white: #F5F5F5;  /* Off-white for text */
}

.navbar {
    min-height: 70px;
    padding: 0 1.5rem;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1030;
    background-color: rgba(0, 0, 0, 0.3) !important;
    backdrop-filter: blur(10px);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
}

/* When sidebar is present */
body:not(.sidebar-collapsed) .navbar {
    left: 250px; /* Match sidebar width */
    width: calc(100% - 250px);
}

/* When sidebar is collapsed */
body.sidebar-collapsed .navbar {
    left: 0;
    width: 100%;
}

/* Responsive adjustments */
@media (max-width: 992px) {
    .navbar {
        left: 0 !important;
        width: 100% !important;
    }
}

/* Logo in topbar */
.navbar-brand {
    padding: 0.5rem 0;
    margin-right: 1rem;
    display: flex;
    align-items: center;
}

.navbar-brand img {
    height: 50px;
    width: auto;
    max-width: 100%;
}

.profile-icon {
    transition: transform 0.2s ease-in-out;
}

.profile-icon:hover {
    transform: scale(1.05);
}
    border-radius: 50%;
    color: #004d25;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Title */
.navbar-brand-title {
    color: #fff;
    font-weight: 700;
    font-size: 1.4rem;
    user-select: none;
}

/* Dropdown */
.dropdown-toggle::after {
    margin-left: 0.3rem;
}

.dropdown-menu {
    z-index: 2000; /* above topbar */
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .navbar {
        left: 0;
        position: relative;
    }
}
</style>

<nav class="navbar shadow-sm">
    <div class="d-flex align-items-center">
        <div class="logo"><i class="fas fa-university"></i></div>
        <div class="navbar-brand-title">Admin Dashboard</div>
    </div>

    <div class="dropdown">
        <a class="text-white dropdown-toggle" href="#" role="button" id="accountDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['login_name'] ?? 'User') ?>
        </a>
        <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="accountDropdown">
            <a class="dropdown-item" href="javascript:void(0)" id="manage_my_account"><i class="fa fa-cog"></i> Manage Account</a>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="../logout.php?action=logout"><i class="fa fa-power-off"></i> Logout</a>
        </div>
    </div>
</nav>

<script>
$('#manage_my_account').click(function(){
    uni_modal("Manage Account", "manage_user.php?id=<?= $_SESSION['login_id'] ?>&mtype=own");
});
</script>
