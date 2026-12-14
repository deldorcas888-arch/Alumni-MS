<?php 
session_start();
include 'db_connect.php';

$meta = [];
try {
    $meta_qry = $conn->query("SELECT meta_field, meta_value FROM system_settings");
    if($meta_qry && $meta_qry->num_rows > 0) {
        while($row = $meta_qry->fetch_assoc()){
            $meta[$row['meta_field']] = $row['meta_value'];
        }
    }
} catch (Exception $e) {
    // Log error or handle it appropriately
    error_log("Error in site settings: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Site Settings - UNREConnect</title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<!-- jQuery TE for rich text -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/jqte/1.4.0/jquery-te.min.css" rel="stylesheet">

<style>
body { background: #f4f6f9; font-family: 'Inter', sans-serif; }
#page-content-wrapper { margin-left: 250px; padding: 80px 30px 30px; min-height: 100vh; }
.card { border-radius: 12px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.1); }
.bg-unre-green { background-color: #004d25; color: #fff; }
#cimg { max-height: 200px; max-width: 100%; object-fit: contain; border-radius: 8px; margin-top: 10px; border: 1px solid #ddd; }
.toast-container { position: fixed; bottom: 20px; right: 20px; z-index: 1055; }

/* Responsive adjustments */
@media (max-width: 768px) {
    #page-content-wrapper { margin-left: 0; padding: 20px 15px; }
    .col-lg-6 { max-width: 100%; }
}
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'topbar.php'; ?>

<div id="page-content-wrapper">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-lg-6">
        <div class="card shadow-sm">
          <div class="card-header bg-unre-green text-white">
            <h4 class="mb-0"><i class="fas fa-cogs"></i> Site Settings</h4>
          </div>
          <div class="card-body">
            <form id="manage-settings" enctype="multipart/form-data">
              <div class="mb-3">
                <label class="form-label fw-bold">System Name</label>
                <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($meta['name'] ?? '') ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-bold">Email</label>
                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($meta['email'] ?? '') ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-bold">Contact</label>
                <input type="text" class="form-control" name="contact" value="<?= htmlspecialchars($meta['contact'] ?? '') ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-bold">About Content</label>
                <textarea name="about" class="form-control text-jqte" rows="5"><?= htmlspecialchars($meta['about_content'] ?? '') ?></textarea>
              </div>
              <div class="mb-3">
                <label class="form-label fw-bold">Cover Image</label>
                <input type="file" class="form-control" name="img" onchange="displayImg(this)">
                <img id="cimg" src="<?= !empty($meta['cover_img']) && is_file('assets/uploads/' . $meta['cover_img']) ? 'assets/uploads/'.htmlspecialchars($meta['cover_img']) : '' ?>" <?= empty($meta['cover_img']) ? 'style="display:none;"' : '' ?> alt="Cover Image">
              </div>
              <button type="submit" class="btn btn-primary w-100"><i class="fa fa-save"></i> Save</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="toast-container"></div>

<!-- JS libs -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jqte/1.4.0/jquery-te.min.js"></script>

<script>
function displayImg(input) {
  if(input.files && input.files[0]){
    const reader = new FileReader();
    reader.onload = e => $('#cimg').attr('src', e.target.result).show();
    reader.readAsDataURL(input.files[0]);
  }
}

function showToast(msg, type='info'){
  const toast = $(`
    <div class="toast align-items-center text-white border-0 mb-2" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="d-flex">
        <div class="toast-body">${msg}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>
  `);
  if(type==='success') toast.addClass('bg-success');
  if(type==='danger') toast.addClass('bg-danger');
  if(type==='warning') toast.addClass('bg-warning text-dark');
  if(type==='info') toast.addClass('bg-info');
  $('.toast-container').append(toast);
  const bsToast = new bootstrap.Toast(toast[0], {delay:4000});
  bsToast.show();
  toast.on('hidden.bs.toast', () => toast.remove());
}

function start_load(){
  if($('#preloader').length==0){
    $('body').append('<div id="preloader" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.3);z-index:1050;">'+
      '<div class="spinner-border text-primary" role="status" style="position:absolute;top:50%;left:50%;transform:translate(-50%, -50%);"></div></div>');
  }
}

function end_load(){ $('#preloader').remove(); }

$(document).ready(function(){
  $('.text-jqte').jqte();

  $('#manage-settings').submit(function(e){
    e.preventDefault();
    start_load();
    $.ajax({
      url:'ajax.php?action=save_settings',
      data: new FormData(this),
      cache: false,
      contentType: false,
      processData: false,
      method:'POST',
      success:function(resp){
        if(resp==1){
          showToast('Data successfully saved.', 'success');
          setTimeout(()=>location.reload(),1200);
        } else {
          showToast('Failed to save data.', 'danger');
          end_load();
        }
      },
      error:function(){
        showToast('An error occurred.', 'danger');
        end_load();
      }
    });
  });
});
</script>

</body>
</html>
