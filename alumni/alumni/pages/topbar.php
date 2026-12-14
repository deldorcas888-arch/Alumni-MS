<?php
require_once 'config.php';

if (!isset($_SESSION['alumni_id'])) {
    header('Location: ../index.php');
    exit();
}

$alumni_name = $_SESSION['alumni_name'] ?? 'User';
$first_name = explode(' ', trim($alumni_name))[0] ?: 'User';
$alumni_avatar = 'default-avatar.jpg';

$alumni_query = $conn->prepare('SELECT avatar FROM users WHERE users_id = ?');
if ($alumni_query) {
    $alumni_query->bind_param('i', $_SESSION['alumni_id']);
    if ($alumni_query->execute()) {
        $result = $alumni_query->get_result();
        if ($result && $result->num_rows > 0) {
            $alumni_data = $result->fetch_assoc();
            if (!empty($alumni_data['avatar'])) {
                $alumni_avatar = $alumni_data['avatar'];
            }
        }
    }
    $alumni_query->close();
}
?>

<nav class="navbar navbar-expand portal-topbar">
  <div class="d-flex align-items-center w-100">
    <button class="portal-menu-toggle" id="sidebarToggle" type="button" aria-label="Open navigation" aria-controls="sidebar-wrapper" aria-expanded="false">
      <i class="fas fa-bars" aria-hidden="true"></i>
    </button>
    <a class="navbar-brand d-flex align-items-center me-auto" href="homepage.php?page=home">
      <img src="../admin/assets/img/logo.png" alt="" class="me-2">
      <span>UNREConnect</span>
    </a>
    <div class="dropdown">
      <button class="nav-link btn btn-link dropdown-toggle d-flex align-items-center text-decoration-none" id="userDropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <?php if ($alumni_avatar !== 'default-avatar.jpg'): ?>
          <img src="../admin/assets/uploads/<?= htmlspecialchars($alumni_avatar, ENT_QUOTES, 'UTF-8') ?>"
               class="rounded-circle me-2" width="34" height="34" alt="" style="object-fit: cover;">
        <?php else: ?>
          <span class="rounded-circle d-inline-flex align-items-center justify-content-center me-2"
                style="width: 34px; height: 34px; background: var(--portal-green-soft); color: var(--portal-green);">
            <i class="fas fa-user" aria-hidden="true"></i>
          </span>
        <?php endif; ?>
        <span class="d-none d-sm-inline"><?= htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8') ?></span>
      </button>
      <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
        <li><a class="dropdown-item" href="homepage.php?page=my_account"><i class="fas fa-user me-2" aria-hidden="true"></i>My Profile</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-arrow-right-from-bracket me-2" aria-hidden="true"></i>Sign out</a></li>
      </ul>
    </div>
  </div>
</nav>
