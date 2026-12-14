<?php 
session_start();
include 'db_connect.php';

// Redirect if not admin
if (!isset($_SESSION['login_role']) || $_SESSION['login_role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

// Query alumni info with course
$alumni = $conn->query("
    SELECT 
        a.alumnus_bio_id, a.batch, a.status, 
        u.firstname, u.middlename, u.lastname, u.email, u.contact, u.gender, u.avatar,
        c.course
    FROM alumnus_bio a
    INNER JOIN users u ON u.users_id = a.users_id
    INNER JOIN courses c ON c.courses_id = a.courses_id
    ORDER BY CONCAT(u.lastname, ', ', u.firstname, ' ', u.middlename) ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Alumni Management - UNREConnect</title>

<!-- Bootstrap 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<!-- DataTables CSS -->
<link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
    font-family: 'Segoe UI', sans-serif;
}
#page-content-wrapper {
    margin-left: 250px;
    padding: 80px 30px 30px;
    min-height: 100vh;
}
.card {
    border-radius: 15px;
}
.card-header {
    background: #006400;
    color: #fff;
    font-weight: 600;
    border-top-left-radius: 15px;
    border-top-right-radius: 15px;
}
.table-hover tbody tr:hover {
    background-color: #f1f8ff;
    cursor: pointer;
}
.avatar-sm {
    width: 45px;
    height: 45px;
    object-fit: cover;
    border-radius: 50%;
    margin-right: 10px;
    border: 2px solid #ddd;
}
.badge-status {
    font-size: 0.85em;
    padding: 0.35em 0.65em;
    border-radius: 12px;
}
.action-btns .btn {
    margin-right: 5px;
}
.toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1055;
}
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'topbar.php'; ?>

<div id="page-content-wrapper">
    <div class="container-fluid">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4><i class="fas fa-users me-2"></i>Alumni Management</h4>
            </div>
            <div class="card-body p-3">
                <div class="table-responsive">
                    <table id="alumniTable" class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width:50px;">#</th>
                                <th>Name</th>
                                <th>Course</th>
                                <th>Batch</th>
                                <th>Email</th>
                                <th>Contact</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width:150px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $i = 1;
                            while($row = $alumni->fetch_assoc()):
                                $full_name = ucwords($row['lastname'] . ', ' . $row['firstname'] . ' ' . $row['middlename']);
                                $avatar = !empty($row['avatar']) ? $row['avatar'] : 'default_avatar.jpg';
                            ?>
                            <tr>
                                <td class="text-center"><?= $i++ ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="assets/uploads/<?= htmlspecialchars($avatar) ?>" alt="Avatar" class="avatar-sm">
                                        <div>
                                            <strong><?= htmlspecialchars($full_name) ?></strong>
                                            <br><small class="text-muted"><?= htmlspecialchars($row['gender']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($row['course']) ?></td>
                                <td><?= htmlspecialchars($row['batch']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td><?= htmlspecialchars($row['contact'] ?: 'N/A') ?></td>
                                <td class="text-center">
                                    <?php if($row['status'] == 1): ?>
                                        <span class="badge badge-success badge-status">Verified</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning badge-status">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center action-btns">
                                    <a href="view_alumni.php?id=<?= $row['alumnus_bio_id'] ?>" class="btn btn-sm btn-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if($row['status'] == 0): ?>
                                        <button class="btn btn-sm btn-success verify-alumni" data-id="<?= $row['alumnus_bio_id'] ?>" title="Verify">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container"></div>

<!-- JS libs -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function(){
    $('#alumniTable').DataTable({
        "order": [[0, 'asc']],
        "columnDefs": [{ "orderable": false, "targets": [7] }]
    });

    $('.verify-alumni').click(function(){
        var id = $(this).data('id');
        var btn = $(this);
        if(confirm("Verify this alumni and send notification?")){
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            $.post('ajax.php?action=verify_alumni', {id: id}, function(res){
                if(res.status === 'success'){
                    showToast('Alumni verified successfully!', 'success');
                    btn.closest('tr').find('td:nth-child(7)').html('<span class="badge badge-success badge-status">Verified</span>');
                    btn.remove();
                } else {
                    showToast(res.msg || 'Verification failed.', 'danger');
                    btn.prop('disabled', false).html('<i class="fas fa-check"></i>');
                }
            }, 'json').fail(function(){
                showToast('Network error occurred.', 'danger');
                btn.prop('disabled', false).html('<i class="fas fa-check"></i>');
            });
        }
    });

    function showToast(message, type){
        var toastClass = type === 'success' ? 'bg-success' : 'bg-danger';
        var toast = $('<div class="toast align-items-center text-white '+toastClass+' border-0 mb-2" role="alert" aria-live="assertive" aria-atomic="true">'+
            '<div class="d-flex">'+
            '<div class="toast-body">'+message+'</div>'+
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>'+
            '</div></div>');
        $('.toast-container').append(toast);
        var bsToast = new bootstrap.Toast(toast[0], { delay: 4000 });
        bsToast.show();
        toast.on('hidden.bs.toast', function(){ $(this).remove(); });
    }
});
</script>

</body>
</html>
