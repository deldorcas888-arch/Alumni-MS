<?php
// Database connection
$db_connect_path = __DIR__ . '/../admin/db_connect.php';
if (!file_exists($db_connect_path)) die("Database connection file not found.");
require_once $db_connect_path;

if (!isset($conn) || $conn->connect_error) die("Database connection failed: " . ($conn->connect_error ?? ""));

// Start session
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['alumni_id'])) header("Location: ../alumni_login.php");

// Handle profile image upload
$upload_message = '';
$upload_status = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_image'])) {
    $file = $_FILES['profile_image'];
    $allowed_types = ['image/jpeg','image/jpg','image/png','image/gif'];
    $max_size = 5*1024*1024;
    if ($file['error'] === UPLOAD_ERR_OK) {
        if (in_array($file['type'], $allowed_types) && $file['size'] <= $max_size) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_filename = 'alumni_' . $_SESSION['alumni_id'] . '_' . time() . '.' . $ext;
            $upload_path = '../admin/assets/uploads/' . $new_filename;
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                $stmt = $conn->prepare("UPDATE users SET avatar=? WHERE users_id=?");
                $stmt->bind_param("si", $new_filename, $_SESSION['alumni_id']);
                if ($stmt->execute()) {
                    $upload_message = "Profile image updated successfully!";
                    $upload_status = "success";
                    $alumni['avatar'] = $new_filename;
                } else { $upload_message = "Database update error: ".$conn->error; $upload_status="error";}
                $stmt->close();
            } else { $upload_message = "File upload failed."; $upload_status="error";}
        } else { $upload_message = "Invalid type or size >5MB"; $upload_status="error";}
    } else { $upload_message = "Upload error: ".$file['error']; $upload_status="error";}
}

// Fetch alumni info
$alumni = ['avatar'=>'default-avatar.jpg','firstname'=>'','lastname'=>'','middlename'=>'','gender'=>'','batch'=>'','department'=>'','connected_to'=>'','dob'=>'','email'=>'','phone'=>'','course_name'=>'','status'=>0];
$stmt = $conn->prepare("
    SELECT ab.*, u.*, c.course AS course_name
    FROM users u
    LEFT JOIN alumnus_bio ab ON ab.users_id=u.users_id
    LEFT JOIN courses c ON ab.courses_id=c.courses_id
    WHERE u.users_id=? LIMIT 1
");
$stmt->bind_param("i", $_SESSION['alumni_id']);
$stmt->execute();
$res = $stmt->get_result();
if($res->num_rows>0) $alumni = array_merge($alumni, $res->fetch_assoc());
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile - UNREConnect</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; color:#333; }
.profile-container { max-width: 1000px; margin:2rem auto; padding:0 15px; }
.profile-card { background:#fff; border-radius:12px; box-shadow:0 5px 20px rgba(0,0,0,0.1); overflow:hidden; }
.profile-header { background:#2c3e50; color:#fff; text-align:center; padding:2rem; }
.profile-avatar { width:150px; height:150px; border-radius:50%; border:5px solid #fff; margin:0 auto 1rem; overflow:hidden; box-shadow:0 5px 15px rgba(0,0,0,0.2);}
.profile-avatar img { width:100%; height:100%; object-fit:cover;}
.profile-name { font-size:1.8rem; font-weight:700; margin:0.5rem 0;}
.profile-title { color:#bdc3c7; font-size:1.1rem; margin-bottom:1rem;}
.profile-badge { display:inline-block; background:#3498db; color:#fff; padding:0.3rem 1rem; border-radius:20px; font-size:0.9rem; font-weight:600;}
.profile-badge i { margin-right:5px;}
.profile-content { padding:2rem; }
.section-title { color:#2c3e50; font-size:1.3rem; font-weight:600; margin-bottom:1.5rem; border-bottom:2px solid #e1e5eb; padding-bottom:0.5rem;}
.info-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(300px,1fr)); gap:1.5rem;}
.info-item { margin-bottom:1.2rem; }
.info-label { font-size:0.85rem; color:#7f8c8d; text-transform:uppercase; letter-spacing:0.5px; font-weight:600; margin-bottom:0.3rem;}
.info-value { font-size:1.05rem; font-weight:500; }
.info-value.empty { color:#95a5a6; font-style:italic;}
.upload-section { background:#f8f9fa; border-radius:8px; padding:1.5rem; border:1px solid #e1e5eb; margin-bottom:2rem;}
.current-avatar img { border:3px solid #fff; box-shadow:0 2px 10px rgba(0,0,0,0.1);}
.upload-form .btn { padding:0.5rem 1.5rem; font-weight:600; transition:0.3s;}
.upload-form .btn:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(52,152,219,0.3);}
.form-control:focus { border-color:#3498db; box-shadow:0 0 0 0.2rem rgba(52,152,219,0.25);}
.alert { border-radius:8px; border:none; }
.alert-success { background:#d4edda; color:#155724; border-left:4px solid #28a745;}
.alert-danger { background:#f8d7da; color:#721c24; border-left:4px solid #dc3545;}
.social-links { display:flex; gap:1rem; justify-content:center; margin-top:2rem; }
.social-link { display:flex; align-items:center; justify-content:center; width:40px; height:40px; border-radius:50%; background:#f1f3f6; color:#2c3e50; transition:0.3s; text-decoration:none;}
.social-link:hover { background:#3498db; color:#fff; transform:translateY(-3px);}
@media(max-width:768px){.info-grid{grid-template-columns:1fr;}.profile-name{font-size:1.5rem;}.current-avatar img{width:100px;height:100px;}}
</style>
</head>
<body>

<div class="profile-container">
  <div class="profile-card">
    <div class="profile-header">
      <div class="profile-avatar">
        <img src="../admin/assets/uploads/<?= htmlspecialchars(!empty($alumni['avatar'])?$alumni['avatar']:'default-avatar.jpg') ?>" alt="Profile">
      </div>
      <h1 class="profile-name"><?= htmlspecialchars(trim(($alumni['firstname'] ?? '') . ' ' . ($alumni['lastname'] ?? ''))) ?></h1>
      <div class="profile-title">Alumni Member</div>
      <span class="profile-badge"><i class="fas <?=($alumni['status']==1?'fa-check-circle':'fa-clock')?>"></i> <?=($alumni['status']==1?'Verified':'Pending Verification')?></span>
    </div>

    <div class="profile-content">
      <div class="upload-section">
        <h3 class="section-title">Update Profile Image</h3>
        <?php if(!empty($upload_message)): ?>
        <div class="alert alert-<?= $upload_status==='success'?'success':'danger'?> alert-dismissible fade show" role="alert">
          <?= htmlspecialchars($upload_message) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <div class="row align-items-center">
          <div class="col-md-4 text-center">
            <div class="current-avatar mb-3">
              <img src="../admin/assets/uploads/<?= htmlspecialchars(!empty($alumni['avatar'])?$alumni['avatar']:'default-avatar.jpg') ?>" class="img-thumbnail rounded-circle" style="width:120px;height:120px;object-fit:cover;">
            </div>
          </div>
          <div class="col-md-8">
            <form method="POST" enctype="multipart/form-data" class="upload-form">
              <div class="mb-3">
                <label for="profile_image" class="form-label">Choose New Profile Image</label>
                <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/jpeg,image/jpg,image/png,image/gif" required>
                <div class="form-text"><small>Formats: JPG, PNG, GIF. Max size: 5MB.</small></div>
              </div>
              <button type="submit" class="btn btn-primary"><i class="fas fa-upload me-2"></i>Upload New Image</button>
            </form>
          </div>
        </div>
      </div>

      <h3 class="section-title">Personal Information</h3>
      <div class="info-grid">
        <?php
        $info_fields = [
          'First Name'=> $alumni['firstname'] ?? '',
          'Last Name'=> $alumni['lastname'] ?? '',
          'Middle Name'=> $alumni['middlename'] ?? 'Not provided',
          'Gender'=> $alumni['gender'] ?? '',
          'Date of Birth'=> !empty($alumni['dob'])?date('F j, Y',strtotime($alumni['dob'])):'Not provided',
          'Email'=> $alumni['email'] ?? '',
          'Phone'=> $alumni['phone'] ?? 'Not provided',
          'Batch Year'=> $alumni['batch'] ?? '',
          'Course Graduated'=> $alumni['course_name'] ?? '',
          'Department'=> $alumni['department'] ?? 'Not specified',
          'Current Employment'=> $alumni['connected_to'] ?? 'Not specified'
        ];
        foreach($info_fields as $label=>$value){
            $empty_class = empty($value) || $value==='Not provided' ? 'empty' : '';
            echo "<div class='info-item'><div class='info-label'>{$label}</div><div class='info-value {$empty_class}'>".htmlspecialchars($value)."</div></div>";
        }
        ?>
      </div>

      <div class="social-links">
        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
        <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('profile_image').addEventListener('change', function(e){
    const file = e.target.files[0];
    if(file){
        const reader = new FileReader();
        reader.onload=function(e){
            const preview = document.createElement('img');
            preview.src=e.target.result;
            preview.className='img-thumbnail rounded-circle';
            preview.style.cssText='width:120px;height:120px;object-fit:cover;border:3px solid white;box-shadow:0 2px 10px rgba(0,0,0,0.1);';
            document.querySelector('.current-avatar').innerHTML='';
            document.querySelector('.current-avatar').appendChild(preview);
        };
        reader.readAsDataURL(file);
    }
});
document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.alert').forEach(function(alert){
        setTimeout(()=>{new bootstrap.Alert(alert).close()},5000);
    });
});
</script>

</body>
</html>
