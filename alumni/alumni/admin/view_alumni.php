<?php 
session_start();
if(!isset($_SESSION['login_id']) || $_SESSION['login_role'] != 'Admin'){
    header('location:../admin_login.php');
    exit;
}

include 'db_connect.php';

if(isset($_GET['id'])){
    $id = intval($_GET['id']);
    $qry = $conn->prepare("SELECT u.*, ab.alumnus_bio_id, ab.batch, ab.status, c.course
                           FROM users u
                           INNER JOIN alumnus_bio ab ON ab.users_id = u.users_id
                           INNER JOIN courses c ON c.courses_id = ab.courses_id
                           WHERE ab.alumnus_bio_id = ?");
    $qry->bind_param("i", $id);
    $qry->execute();
    $result = $qry->get_result();
    $alumni = $result->fetch_assoc();
    
    if(!$alumni) {
        header('location: alumni.php');
        exit;
    }
} else {
    header('location: alumni.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Alumni Details - UNRE Admin</title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<!-- Custom Styles -->
<style>
body {
    font-family: 'Inter', sans-serif;
    background: #f4f6f9;
}
#page-content-wrapper { margin-left: 250px; padding: 80px 30px 30px; }
.card { border-radius: 12px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.1); }
.bg-unre-green { background-color: #004d25; color: #fff; }
.text-unre-green { color: #004d25; }
.profile-img {
    width: 150px;
    height: 150px;
    object-fit: cover;
    border-radius: 50%;
    border: 4px solid #fff;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
.info-table th { width: 35%; font-weight: 600; color: #495057; border: none; padding: 0.5rem 0; }
.info-table td { border: none; padding: 0.5rem 0; color: #6c757d; }
.badge-status { font-size: 0.85em; padding: 0.35em 0.65em; border-radius: 12px; }
.btn-action { min-width: 120px; }
.toast-container { position: fixed; bottom: 20px; right: 20px; z-index: 1055; }
@media (max-width:768px){ #page-content-wrapper { margin-left: 0; padding: 20px; } }
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'topbar.php'; ?>

<div id="page-content-wrapper">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header bg-unre-green d-flex align-items-center">
                <i class="fas fa-user me-2"></i>
                <h4 class="mb-0">Alumni Details</h4>
            </div>
            <div class="card-body">
                <div class="row gy-4">
                    <!-- Profile Section -->
                    <div class="col-md-3 text-center border-end">
                        <?php if(!empty($alumni['avatar']) && file_exists('assets/uploads/' . $alumni['avatar'])): ?>
                            <img src="assets/uploads/<?= htmlspecialchars($alumni['avatar']) ?>" 
                                 class="profile-img mb-3" alt="Profile Photo">
                        <?php else: ?>
                            <div class="bg-secondary profile-img d-flex align-items-center justify-content-center mb-3">
                                <i class="fas fa-user fa-4x text-white"></i>
                            </div>
                        <?php endif; ?>
                        <h5 class="fw-bold text-dark"><?= htmlspecialchars($alumni['firstname'] . ' ' . $alumni['lastname']) ?></h5>
                        <span class="badge <?= $alumni['status'] == 1 ? 'bg-success' : 'bg-warning text-dark' ?> badge-status">
                            <i class="fas <?= $alumni['status'] == 1 ? 'fa-check-circle' : 'fa-clock' ?> me-1"></i>
                            <?= $alumni['status'] == 1 ? 'Verified' : 'Pending' ?>
                        </span>
                    </div>
                    <!-- Info Section -->
                    <div class="col-md-9">
                        <div class="row gy-3">
                            <!-- Personal Info -->
                            <div class="col-md-6">
                                <h6 class="text-unre-green fw-bold mb-3"><i class="fas fa-user me-2"></i>Personal Info</h6>
                                <table class="table info-table">
                                    <tbody>
                                        <tr><th>First Name:</th><td><?= htmlspecialchars($alumni['firstname']) ?></td></tr>
                                        <tr><th>Middle Name:</th><td><?= htmlspecialchars($alumni['middlename'] ?: 'N/A') ?></td></tr>
                                        <tr><th>Last Name:</th><td><?= htmlspecialchars($alumni['lastname']) ?></td></tr>
                                        <tr><th>Gender:</th><td><?= htmlspecialchars($alumni['gender']) ?></td></tr>
                                        <tr><th>Phone:</th><td><?= htmlspecialchars($alumni['contact'] ?: 'N/A') ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <!-- Academic Info -->
                            <div class="col-md-6">
                                <h6 class="text-unre-green fw-bold mb-3"><i class="fas fa-graduation-cap me-2"></i>Academic Info</h6>
                                <table class="table info-table">
                                    <tbody>
                                        <tr><th>Course:</th><td><?= htmlspecialchars($alumni['course']) ?></td></tr>
                                        <tr><th>Batch Year:</th><td><?= htmlspecialchars($alumni['batch']) ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Contact & Status -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <h6 class="text-unre-green fw-bold mb-3"><i class="fas fa-envelope me-2"></i>Contact & Account</h6>
                                <table class="table info-table">
                                    <tbody>
                                        <tr><th>Email:</th><td><a href="mailto:<?= htmlspecialchars($alumni['email']) ?>" class="text-decoration-none"><?= htmlspecialchars($alumni['email']) ?></a></td></tr>
                                        <tr><th>Account Status:</th><td>
                                            <span class="badge <?= $alumni['status'] == 1 ? 'bg-success' : 'bg-warning text-dark' ?>">
                                                <i class="fas <?= $alumni['status'] == 1 ? 'fa-check-circle' : 'fa-clock' ?> me-1"></i>
                                                <?= $alumni['status'] == 1 ? 'Verified' : 'Pending' ?>
                                            </span>
                                        </td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="mt-4 d-flex justify-content-between align-items-center">
                            <a href="alumni.php" class="btn btn-outline-secondary btn-action"><i class="fas fa-arrow-left me-1"></i> Back</a>
                            <div class="d-flex gap-2">
                                <?php if($alumni['status'] == 0): ?>
                                    <button type="button" class="btn btn-success btn-action verify_alumni" data-id="<?= $alumni['alumnus_bio_id'] ?>">
                                        <i class="fas fa-check me-1"></i> Verify
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-primary btn-action" onclick="window.print()">
                                    <i class="fas fa-print me-1"></i> Print
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast-container"></div>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Toast notification
function showToast(msg, type='info'){
    const toast = $('<div class="toast align-items-center text-white border-0 mb-2" role="alert" aria-live="assertive" aria-atomic="true">'+
        '<div class="d-flex">'+
        '<div class="toast-body">'+msg+'</div>'+
        '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>'+
        '</div></div>');
    if(type==='success') toast.addClass('bg-success');
    if(type==='danger') toast.addClass('bg-danger');
    if(type==='warning') toast.addClass('bg-warning text-dark');
    if(type==='info') toast.addClass('bg-info');
    $('.toast-container').append(toast);
    const bsToast = new bootstrap.Toast(toast[0], {delay:4000});
    bsToast.show();
    toast.on('hidden.bs.toast', function(){ $(this).remove(); });
}

// Verify Alumni
$('.verify_alumni').click(function(){
    const id = $(this).data('id');
    const btn = $(this);
    if(confirm('Verify this alumni?')){
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Verifying...');
        $.post('ajax.php?action=verify_alumni', {id: id}, function(res){
            if(res.status==='success'){
                showToast(res.msg || 'Alumni verified successfully!', 'success');
                setTimeout(()=>location.reload(), 1500);
            } else {
                showToast(res.msg || 'Error verifying alumni', 'danger');
                btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i> Verify');
            }
        }, 'json').fail(function(){
            showToast('Network error', 'danger');
            btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i> Verify');
        });
    }
});
</script>

</body>
</html>
