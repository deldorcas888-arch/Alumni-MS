<?php 
include 'db_connect.php';

// Include sidebar and topbar
include 'sidebar.php';
include 'topbar.php';

// Initialize variables
$id = $title = $content = $schedule = $banner = '';
$participant_count = 0;

// Fetch event data if editing
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT e.*, 
        (SELECT COUNT(*) FROM event_commits ec WHERE ec.events_id = e.events_id) as participant_count 
        FROM events e WHERE e.events_id= ".intval($_GET['id']));
    if($qry && $qry->num_rows > 0) {
        $data = $qry->fetch_array();
        foreach($data as $k => $val){
            $$k = $val;
        }
    }
}

// Fetch dynamic stats
$stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM events) as totalEvents,
        (SELECT COUNT(*) FROM events WHERE schedule > NOW()) as upcomingEvents,
        (SELECT COUNT(*) FROM event_commits) as participants
")->fetch_assoc();

$totalEvents = $stats['totalEvents'] ?? 0;
$upcomingEvents = $stats['upcomingEvents'] ?? 0;
$pendingApprovals = 0; // Placeholder
$participants = $stats['participants'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Events - Alumni Portal</title>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<!-- jQuery TE -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jquery-te@1.4.0/jquery-te-1.4.0.min.css">
<script src="https://cdn.jsdelivr.net/npm/jquery-te@1.4.0/jquery-te-1.4.0.min.js"></script>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap');

:root {
    --brand: #012a4a;
    --brand-2: #01497c;
    --hover: #FFD700;
    --bg: #f5f7fa;
    --card-bg: #ffffff;
    --text: #2d3748;
    --text-muted: #718096;
    --border: #e2e8f0;
    --radius: 10px;
    --shadow: 0 2px 15px -3px rgba(0, 0, 0, 0.07);
    --transition: all 0.2s ease-in-out;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: var(--bg);
    color: var(--text);
    line-height: 1.6;
    font-size: 0.95rem;
    padding-top: 65px;
    min-height: 100vh;
}

/* Typography */
h1, h2, h3, h4, h5, h6 {
    color: var(--brand);
    font-weight: 700;
    line-height: 1.3;
    margin-bottom: 1rem;
}

h2 { font-size: 1.5rem; }
h3 { font-size: 1.3rem; }

/* ===== TOPBAR (no sidebar) ===== */
.topbar {
    width: 100%;
    background: var(--brand);
    color: #fff;
    padding: 0.85rem 1.25rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 3px 12px rgba(0,0,0,0.15);
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1000;
}
.topbar .logo {
    font-size: 1.25rem;
    font-weight: 600;
    letter-spacing: .3px;
    display:flex; align-items:center; gap:.5rem;
}
.topbar .logo i{font-size:1.1rem}
.topbar .nav-links a{
    color:#e9eef5; text-decoration:none; margin-left:1rem;
    padding:.4rem .7rem; border-radius:8px; transition:.25s;
}
.topbar .nav-links a:hover{ color:var(--hover); background:rgba(255,255,255,.08); }
.topbar .user-info { display: flex; align-items: center; gap:.6rem; }
.topbar .avatar {
    width: 36px; height: 36px;
    border-radius: 50%;
    background: #4dabf7;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .95rem;
    color: #fff;
}

/* ===== LAYOUT ===== */
.main-wrapper {
    padding: 1.5rem 2rem 2rem;
    max-width: calc(1400px - 220px);
    margin-left: 220px; /* Account for sidebar width */
    margin-top: 3.5rem; /* Account for fixed topbar */
    transition: all 0.3s ease;
    min-height: calc(100vh - 3.5rem);
    background-color: #f8fafc;
}

/* Adjust layout when sidebar is toggled */
body.sidebar-collapsed .main-wrapper {
    margin-left: 60px; /* Collapsed sidebar width */
    max-width: calc(100% - 60px);
}

/* Responsive adjustments */
@media (max-width: 1199.98px) {
    .main-wrapper {
        padding: 1.25rem 1.5rem 1.5rem;
    }
}

@media (max-width: 991.98px) {
    .main-wrapper {
        margin-left: 0;
        max-width: 100%;
        padding: 1rem;
        margin-top: 3.5rem;
    }
    
    body.sidebar-collapsed .main-wrapper {
        margin-left: 0;
        max-width: 100%;
    }
}

/* Ensure content is not hidden behind fixed elements */
body {
    padding-top: 0;
    padding-left: 0;
    min-height: 100vh;
    background-color: #f1f5f9;
}

.page-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 15px;
}

/* Grid Layout */
.grid-container {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.5rem;
}

@media (min-width: 992px) {
    .grid-container {
        grid-template-columns: 1fr 2fr;
    }
}

/* ===== CARDS ===== */
.card {
    background: var(--card-bg);
    border: none;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    transition: var(--transition);
    margin-bottom: 1.5rem;
    overflow: hidden;
}

.card-header {
    background: var(--card-bg);
    border-bottom: 1px solid var(--border);
    padding: 1.25rem 1.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.card-body {
    padding: 1.5rem;
}

.card-title {
    font-weight: 600;
    color: var(--brand);
    margin: 0;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.card-title i {
    color: var(--brand-2);
}

/* Dashboard Stats Cards */
.dashboard-cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 1.25rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: var(--card-bg);
    border-radius: var(--radius);
    padding: 1.5rem;
    box-shadow: var(--shadow);
    transition: var(--transition);
    border-left: 4px solid var(--brand);
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
}

.stat-card .card-title {
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    margin-bottom: 0.5rem;
}

.stat-card .card-value {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--brand);
    margin: 0;
    line-height: 1.2;
}

.stat-card .card-desc {
    font-size: 0.85rem;
    color: var(--text-muted);
    margin-top: 0.5rem;
    opacity: 0.8;
}

/* ===== SECTIONS ===== */
.section {
    margin-bottom: 2.5rem;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.section-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--brand);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.section-title i {
    color: var(--brand-2);
}

.section-actions {
    display: flex;
    gap: 0.75rem;
}

/* ===== FORMS ===== */
.form-group {
    margin-bottom: 1.25rem;
}

.form-label {
    font-weight: 500;
    color: var(--text);
    margin-bottom: 0.5rem;
    display: block;
}

.form-control, .form-select {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid var(--border);
    border-radius: 8px;
    background-color: #fff;
    font-size: 0.95rem;
    transition: var(--transition);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.form-control:focus, .form-select:focus {
    border-color: var(--brand-2);
    box-shadow: 0 0 0 3px rgba(1, 73, 124, 0.15);
    outline: none;
}

textarea.form-control {
    min-height: 120px;
    resize: vertical;
}

/* Buttons */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.65rem 1.25rem;
    font-weight: 500;
    line-height: 1.5;
    text-align: center;
    text-decoration: none;
    white-space: nowrap;
    vertical-align: middle;
    cursor: pointer;
    user-select: none;
    border: 1px solid transparent;
    border-radius: 8px;
    transition: var(--transition);
    gap: 0.5rem;
}

.btn i {
    font-size: 0.9em;
}

.btn-primary {
    background-color: var(--brand);
    color: white;
    border: none;
    padding: 0.7rem 1.5rem;
    font-weight: 600;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.btn-primary:hover, .btn-primary:focus {
    background-color: var(--brand-2);
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
}

.btn-outline-secondary {
    background-color: transparent;
    color: var(--text-muted);
    border: 1px solid var(--border);
}

.btn-outline-secondary:hover {
    background-color: #f8f9fa;
    border-color: #dee2e6;
}

.btn-danger {
    background-color: #e53e3e;
    color: white;
}

.btn-danger:hover {
    background-color: #c53030;
    color: white;
}

/* Form Groups */
.form-row {
    display: flex;
    flex-wrap: wrap;
    margin-right: -0.75rem;
    margin-left: -0.75rem;
}

.form-col {
    padding-right: 0.75rem;
    padding-left: 0.75rem;
    flex: 1 0 0%;
}

/* File Input */
.file-upload {
    position: relative;
    overflow: hidden;
    display: inline-block;
    width: 100%;
}

.file-upload-input {
    position: absolute;
    left: 0;
    top: 0;
    opacity: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
}

/* Image Preview */
#banner-field {
    width: 100%;
    max-height: 280px;
    border-radius: var(--radius);
    object-fit: cover;
    background: #f8fafc;
    border: 1px dashed var(--border);
    padding: 0.5rem;
    transition: var(--transition);
}

#banner-field:hover {
    border-color: var(--brand-2);
    background: #f0f7ff;
}

/* ===== TABLES ===== */
.table-wrap {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    margin: 1.5rem 0;
    border-radius: var(--radius);
    box-shadow: 0 0 0 1px var(--border);
}

table {
    width: 100%;
    border-collapse: collapse;
    background: var(--card-bg);
    border-radius: var(--radius);
    overflow: hidden;
}

thead {
    background-color: var(--brand);
    color: white;
}

th, td {
    padding: 1rem 1.25rem;
    text-align: left;
    border-bottom: 1px solid var(--border);
}

th {
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.5px;
    color: rgba(255, 255, 255, 0.9);
}

tbody tr {
    transition: var(--transition);
}

tbody tr:last-child td {
    border-bottom: none;
}

tbody tr:hover {
    background-color: rgba(1, 73, 124, 0.03);
}

/* Status Badges */
.badge {
    display: inline-flex;
    align-items: center;
    padding: 0.35em 0.75em;
    font-size: 0.75rem;
    font-weight: 600;
    line-height: 1;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: 50rem;
    text-transform: capitalize;
}

.badge-success {
    background-color: rgba(72, 187, 120, 0.1);
    color: #38a169;
}

.badge-warning {
    background-color: rgba(237, 137, 54, 0.1);
    color: #dd6b20;
}

.badge-danger {
    background-color: rgba(229, 62, 62, 0.1);
    color: #e53e3e;
}

/* Action Buttons */
.btn-action {
    width: 32px;
    height: 32px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
}

.btn-action i {
    font-size: 0.9em;
}

/* Responsive Table */
@media (max-width: 768px) {
    .table-responsive {
        display: block;
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .table {
        width: 100%;
        margin-bottom: 1rem;
        background-color: transparent;
    }
    
    .table thead {
        display: none;
    }
    
    .table tbody tr {
        display: block;
        margin-bottom: 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 0.75rem;
    }
    
    .table tbody td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.5rem;
        border: none;
        border-bottom: 1px solid var(--border);
    }
    
    .table tbody td:last-child {
        border-bottom: none;
    }
    
    .table tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--text-muted);
        margin-right: 1rem;
        flex: 0 0 120px;
    }
    
    .table tbody td .btn-group {
        margin-left: auto;
    }
}

/* ===== TOAST ===== */
.toast-notification {
    position: fixed; top: 22px; right: -420px;
    background: var(--brand); color: white;
    padding: .9rem 1.2rem;
    border-radius: 10px;
    box-shadow: 0 6px 20px rgba(0,0,0,.2);
    z-index: 1050;
    transition: all .5s ease;
}
.toast-notification.show { right: 20px; }
.toast-notification.success { background:#28a745; }
.toast-notification.error { background:#dc3545; }

/* small helpers */
.muted{color:#6b7b8c; font-size:.9rem}
</style>
</head>
<body>

<!-- CONTENT -->
<div class="main-wrapper">
  <div class="page-container">

    <!-- Dashboard Cards -->
    <div class="dashboard-cards">
        <div class="card"><div class="card-body">
            <div class="card-title">Total Events</div>
            <div class="card-value"><?= (int)$totalEvents; ?></div>
            <div class="muted">All-time created</div>
        </div></div>
        <div class="card"><div class="card-body">
            <div class="card-title">Upcoming Events</div>
            <div class="card-value"><?= (int)$upcomingEvents; ?></div>
            <div class="muted">Scheduled &gt; now</div>
        </div></div>
        <div class="card"><div class="card-body">
            <div class="card-title">Pending Approvals</div>
            <div class="card-value"><?= (int)$pendingApprovals; ?></div>
            <div class="muted">Awaiting review</div>
        </div></div>
        <div class="card"><div class="card-body">
            <div class="card-title">Participants</div>
            <div class="card-value"><?= (int)($participants ?? 0); ?></div>
            <div class="muted">Total commitments</div>
        </div></div>
    </div>

    <!-- Event Form -->
    <div class="card section-card">
        <div class="card-body">
            <div class="section-title mb-3">Manage Event</div>
            <form id="manage-event" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= isset($id) ? (int)$id : '' ?>">
                <input type="hidden" name="old_banner" value="<?= isset($banner) ? htmlspecialchars($banner) : '' ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Event</label>
                        <input type="text" class="form-control" name="title" value="<?= isset($title) ? htmlspecialchars($title) : '' ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Schedule</label>
                        <input type="datetime-local" class="form-control" name="schedule"
                               value="<?= isset($schedule) && $schedule ? date('Y-m-d\TH:i', strtotime($schedule)) : '' ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="content" class="form-control jqte" rows="8" required><?= isset($content) ? html_entity_decode($content) : '' ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Banner Image</label>
                        <input type="file" class="form-control" name="banner" onchange="displayImg2(this)" accept="image/*">
                    </div>
                    <div class="col-md-6">
                        <img src="<?= isset($banner) && $banner ? 'assets/uploads/events/'.htmlspecialchars($banner) : '' ?>" alt="" id="banner-field">
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Event</button>
                    <button type="reset" class="btn btn-outline-secondary" onclick="resetBanner()">Reset</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Event Table -->
    <div class="card section-card">
        <div class="card-body">
            <div class="section-title mb-3">Existing Events</div>
            <div class="table-wrap">
              <table class="table table-hover align-middle">
                  <thead>
                      <tr>
                          <th>Event</th>
                          <th>Schedule</th>
                          <th>Status</th>
                          <th>Participants</th>
                          <th>Actions</th>
                      </tr>
                  </thead>
                  <tbody>
                      <?php
                      $events = $conn->query("
                          SELECT e.*, COUNT(ec.events_id) AS participants_count
                          FROM events e
                          LEFT JOIN event_commits ec ON ec.events_id = e.events_id
                          GROUP BY e.events_id
                          ORDER BY e.schedule DESC
                      ");
                      while($row = $events->fetch_assoc()):
                          $isUpcoming = (strtotime($row['schedule']) > time());
                      ?>
                      <tr>
                          <td><?= htmlspecialchars($row['title']); ?></td>
                          <td><?= date("Y-m-d H:i", strtotime($row['schedule'])); ?></td>
                          <td>
                              <span class="badge <?= $isUpcoming ? 'bg-success' : 'bg-secondary'; ?>">
                                  <?= $isUpcoming ? 'Upcoming' : 'Past'; ?>
                              </span>
                          </td>
                          <td><?= (int)$row['participants_count']; ?></td>
                          <td class="text-nowrap">
                              <button class="btn btn-sm btn-primary" onclick="location.href='?id=<?= (int)$row['events_id']; ?>'">
                                  <i class="fas fa-edit"></i>
                              </button>
                              <button class="btn btn-sm btn-danger" onclick="deleteEvent(<?= (int)$row['events_id']; ?>)">
                                  <i class="fas fa-trash"></i>
                              </button>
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

<script>
// Init jqte
$(function(){ $('.jqte').jqte(); });

// Toast
function alert_toast(msg,type='info'){
    let toast=$('<div class="toast-notification '+type+'">'+msg+'</div>');
    $('body').append(toast);
    setTimeout(()=>toast.addClass('show'),100);
    setTimeout(()=>{toast.removeClass('show'); setTimeout(()=>toast.remove(),300)},3500);
}

// Save Event
$('#manage-event').on('submit', function(e){
    e.preventDefault();
    const formData=new FormData(this);
    $.ajax({
        url:'ajax.php?action=save_event',
        data:formData, method:'POST',
        cache:false, contentType:false, processData:false,
        dataType:'json',
        success:function(resp){
            // handle both proper JSON and string JSON
            try{ if(typeof resp==='string') resp=JSON.parse(resp); }catch(e){}
            if(resp && resp.status==='success'){
                alert_toast(resp.message || 'Event saved!','success');
                setTimeout(()=>location.reload(),1200);
            }else{
                alert_toast((resp && resp.message) || 'Failed to save event.','error');
            }
        },
        error:function(xhr){ 
            alert_toast('Error saving event: '+ (xhr.status||'network'),'error'); 
        }
    });
});

// Delete Event
function deleteEvent(id){
    if(confirm("Are you sure you want to delete this event?")){
        $.ajax({
            url:'ajax.php?action=delete_event',
            method:'POST',
            data:{id:id},
            dataType:'json',
            success:function(resp){
                try{ if(typeof resp==='string') resp=JSON.parse(resp); }catch(e){}
                if(resp && resp.status==='success'){
                    alert_toast('Event deleted!','success');
                    setTimeout(()=>location.reload(),800);
                }else{
                    alert_toast((resp && resp.message) || 'Delete failed.','error');
                }
            },
            error:function(){ alert_toast('Error deleting event.','error'); }
        });
    }
}

// Banner preview
function displayImg2(input){
    if(input.files && input.files[0]){
        let reader=new FileReader();
        reader.onload=e=>$('#banner-field').attr('src',e.target.result);
        reader.readAsDataURL(input.files[0]);
    }
}

// Reset banner preview
function resetBanner(){
    const old = '<?= isset($banner) && $banner ? 'assets/uploads/'.htmlspecialchars($banner) : '' ?>';
    $('#banner-field').attr('src', old);
}
</script>
</body>
</html>
