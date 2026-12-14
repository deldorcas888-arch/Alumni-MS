<?php
// Start session if not started
if (session_status() === PHP_SESSION_NONE) session_start();

// Include database connection
require_once __DIR__ . '/../admin/db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['alumni_id'])) {
    header("Location: ../alumni_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forum List - UNREConnect</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body { background: #f4f6f9; font-family:'Segoe UI', sans-serif; color:#333; }
.masthead { min-height: 23vh; height: 23vh; background: #2c3e50; color: white; display:flex; align-items:center; justify-content:center; }
.masthead h3 { font-weight:700; }
.page-title button { transition: all 0.3s ease; }
.page-title button:hover { transform: translateY(-2px); box-shadow:0 4px 12px rgba(52,152,219,0.3); }

.card.Forum-list { transition: transform 0.3s ease, box-shadow 0.3s ease; cursor: pointer; border-radius:10px; }
.card.Forum-list:hover { transform: translateY(-5px); box-shadow: 0 12px 24px rgba(0,0,0,0.12); }
.card-body { display:flex; flex-direction:column; }
.card h3 { color:#2c3e50; font-weight:700; }
.card p { color:#7f8c8d; }
.badge { border-radius:20px; }
.btn-view-topic { margin-top:auto; transition: all 0.3s ease; }
.btn-view-topic:hover { transform: translateY(-2px); box-shadow:0 4px 12px rgba(52,152,219,0.3); }

.input-group-text { background: #2c3e50; color:white; border:none; }
.form-control:focus { border-color:#3498db; box-shadow:0 0 0 0.2rem rgba(52,152,219,0.25); }

@media (max-width:768px) {
    .masthead { min-height: 20vh; height:20vh; }
    .card h3 { font-size:1rem; }
}
</style>
</head>
<body>

<header class="masthead">
    <div class="container text-center">
        <h3>Forum List</h3>
        <div class="row justify-content-center mt-3">
            <button class="btn btn-light col-sm-4" type="button" id="new_forum">
                <i class="fa fa-plus"></i> Create New Topic
            </button>
        </div>
    </div>
</header>

<div class="container my-4">
    <div class="card mb-4 shadow-sm p-3">
        <div class="row g-3 align-items-center">
            <div class="col-md-8">
                <div class="input-group">
                    <span class="input-group-text"><i class="fa fa-search"></i></span>
                    <input type="text" class="form-control" id="filter" placeholder="Filter topics">
                </div>
            </div>
            <div class="col-md-4 text-end">
                <span class="text-muted me-3"><i class="fa fa-user"></i> <?= htmlspecialchars($_SESSION['alumni_name'] ?? 'Unknown User') ?></span>
                <button class="btn btn-primary" id="search">Search</button>
            </div>
        </div>
    </div>

<?php
$query = "SELECT f.*, CONCAT(u.firstname,' ',u.lastname) as user_name 
          FROM forum_topics f 
          INNER JOIN users u ON u.users_id = f.users_id 
          WHERE f.`delete` IS NULL 
          ORDER BY f.date_created DESC";
$result = $conn->query($query);

if ($result && $result->num_rows > 0):
    while ($row = $result->fetch_assoc()):
        $desc = strip_tags($row['description']);
        $count_comments = 0;
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM forum_comments WHERE forum_topics_id = ?");
        $stmt->bind_param("i", $row['forum_topics_id']);
        $stmt->execute();
        $res = $stmt->get_result();
        if($r = $res->fetch_assoc()) $count_comments = $r['count'];
?>
    <div class="card Forum-list shadow-sm mb-3" data-id="<?= $row['forum_topics_id'] ?>">
        <div class="card-body">
            <div class="row align-items-center justify-content-between">
                <div class="col-md-10">
                    <?php if(isset($_SESSION['alumni_id']) && $_SESSION['alumni_id']==$row['users_id']): ?>
                    <div class="dropdown float-end ms-2">
                        <a class="text-dark" href="#" data-bs-toggle="dropdown"><i class="fa fa-ellipsis-v"></i></a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item edit_forum" data-id="<?= $row['forum_topics_id'] ?>" href="#">Edit</a></li>
                            <li><a class="dropdown-item delete_forum" data-id="<?= $row['forum_topics_id'] ?>" href="#">Delete</a></li>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <h3><?= htmlspecialchars(ucwords($row['title'])) ?></h3>
                    <hr>
                    <p class="truncate"><?= htmlspecialchars($desc) ?></p>
                    <hr class="divider" style="max-width:80%;">
                    <span class="badge bg-info text-white px-3 py-1">Topic Created by: <?= htmlspecialchars($row['user_name']) ?></span>
                    <span class="badge bg-secondary text-white px-3 py-1 ms-2"><i class="fa fa-comments"></i> <?= $count_comments ?> Comments</span>
                </div>
                <div class="col-md-2 text-end mt-3 mt-md-0">
                    <button class="btn btn-primary btn-view-topic" data-id="<?= $row['forum_topics_id'] ?>">View Topic</button>
                </div>
            </div>
        </div>
    </div>
<?php endwhile; else: ?>
    <div class="alert alert-info text-center">No forum topics found.</div>
<?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    // New topic
    document.getElementById('new_forum').addEventListener('click', function(){
        uni_modal("New Topic", "manage_forum.php", 'mid-large');
    });

    // View topic
    document.querySelectorAll('.btn-view-topic').forEach(btn=>{
        btn.addEventListener('click', function(){
            location.href='index.php?page=view_forum&id=' + this.dataset.id;
        });
    });

    // Edit forum
    document.querySelectorAll('.edit_forum').forEach(btn=>{
        btn.addEventListener('click', function(){
            uni_modal("Edit Topic", "manage_forum.php?id=" + this.dataset.id, 'mid-large');
        });
    });

    // Delete forum
    document.querySelectorAll('.delete_forum').forEach(btn=>{
        btn.addEventListener('click', function(){
            _conf("Are you sure to delete this Topic?", delete_forum, [this.dataset.id], 'mid-large');
        });
    });

    function delete_forum(id){
        start_load();
        fetch('admin/ajax.php?action=delete_forum', {
            method:'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'id=' + encodeURIComponent(id)
        }).then(resp=>resp.text())
          .then(resp=>{
            if(resp==1){
                alert_toast("Data successfully deleted",'success');
                setTimeout(()=>location.reload(),1500);
            }
          });
    }

    // Filter topics
    document.getElementById('search').addEventListener('click', function(){
        const txt = document.getElementById('filter').value.toLowerCase();
        document.querySelectorAll('.Forum-list').forEach(card=>{
            const content = Array.from(card.querySelectorAll('h3,p,span')).map(el=>el.textContent.toLowerCase()).join(' ');
            card.style.display = content.includes(txt) || txt==='' ? '' : 'none';
        });
    });

    document.getElementById('filter').addEventListener('keypress', function(e){
        if(e.key==='Enter') document.getElementById('search').click();
    });
});
</script>
</body>
</html>
