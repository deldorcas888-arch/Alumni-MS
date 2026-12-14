<?php
session_start();
include 'db_connect.php';

// Redirect if not admin
if (!isset($_SESSION['login_role']) || $_SESSION['login_role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Forum List</title>

<!-- Bootstrap 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<!-- DataTables CSS -->
<link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">

<style>
body {
    font-family: 'Inter', sans-serif;
    background: #f4f6f9;
}
#page-content-wrapper { margin-left: 250px; padding: 80px 30px 30px; }
.card { border-radius: 12px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.1); }
.bg-unre-green { background-color: #004d25; color: #fff; }
.btn-action { min-width: 40px; }
.truncate { 
    white-space: nowrap; 
    overflow: hidden; 
    text-overflow: ellipsis; 
    max-width: 350px;
}
td p { margin: 0; }
.toast-container { position: fixed; bottom: 20px; right: 20px; z-index: 1055; }
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'topbar.php'; ?>

<div id="page-content-wrapper">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="mb-0">Forum List</h3>
            <button class="btn btn-primary btn-sm" id="new_forum">
                <i class="fa fa-plus"></i> New
            </button>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table id="forumsTable" class="table table-striped table-bordered mb-0">
                    <colgroup>
                        <col width="5%">
                        <col width="20%">
                        <col width="30%">
                        <col width="20%">
                        <col width="10%">
                        <col width="15%">
                    </colgroup>
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center">#</th>
                            <th>Topic</th>
                            <th>Description</th>
                            <th>Created By</th>
                            <th class="text-center">Comments</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $i = 1;
                        $Forum = $conn->query("
                            SELECT f.*, CONCAT(u.firstname, ' ', u.lastname) AS name 
                            FROM forum_topics f 
                            INNER JOIN users u ON u.users_id = f.users_id 
                            ORDER BY f.forum_topics_id DESC
                        ");
                        while($row = $Forum->fetch_assoc()):
                            $desc = strip_tags(html_entity_decode($row['description']));
                            $count_comments = $conn->query("SELECT * FROM forum_comments WHERE forum_topics_id = ".intval($row['forum_topics_id']))->num_rows;
                        ?>
                        <tr>
                            <td class="text-center"><?= $i++ ?></td>
                            <td><b><?= ucwords(htmlspecialchars($row['title'])) ?></b></td>
                            <td><p class="truncate" title="<?= htmlspecialchars($desc) ?>"><?= htmlspecialchars($desc) ?></p></td>
                            <td><b><?= ucwords(htmlspecialchars($row['name'])) ?></b></td>
                            <td class="text-center"><b><?= number_format($count_comments) ?></b></td>
                            <td class="text-center">
                                <div class="btn-group" role="group">
                                    <a class="btn btn-sm btn-outline-primary" href="../index.php?page=view_forum&id=<?= $row['forum_topics_id'] ?>" target="_blank">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline-secondary edit_forum" data-id="<?= $row['forum_topics_id'] ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger delete_forum" data-id="<?= $row['forum_topics_id'] ?>">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container"></div>

<!-- JS libs -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function(){
    $('#forumsTable').DataTable({
        "order": [[0,'desc']],
        "columnDefs": [
            { "orderable": false, "targets": [2,5] }
        ]
    });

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

    $('#new_forum').click(function(){
        uni_modal("New Entry", "manage_forum.php", 'mid-large');
    });

    $('.edit_forum').click(function(){
        var id = $(this).data('id');
        uni_modal("Manage Forum", "manage_forum.php?id=" + id, 'mid-large');
    });

    $('.delete_forum').click(function(){
        var id = $(this).data('id');
        if(confirm("Are you sure to delete this topic?")){
            $.post('ajax.php?action=delete_forum',{id:id},function(resp){
                if(resp == 1){
                    showToast("Forum successfully deleted!", 'success');
                    setTimeout(()=>location.reload(),1200);
                } else {
                    showToast("Failed to delete forum.", 'danger');
                }
            }).fail(function(){
                showToast("Network error occurred", 'danger');
            });
        }
    });
});
</script>

</body>
</html>
