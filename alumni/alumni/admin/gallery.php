<?php 
session_start();
include 'db_connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gallery Management - UNREConnect</title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- DataTables -->
<link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
body { background: #f4f6f9; font-family: 'Inter', sans-serif; }
#page-content-wrapper { margin-left: 250px; padding: 80px 30px 30px; min-height: 100vh; }
.card { border-radius: 12px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.1); }
.bg-unre-green { background-color: #004d25; color: #fff; }
img#gimg-preview { max-height: 23vh; width: 100%; object-fit: contain; border-radius: 8px; }
.gimg { max-height: 80px; max-width: 80px; object-fit: cover; border-radius: 8px; }
.toast-container { position: fixed; bottom: 20px; right: 20px; z-index: 1055; }

/* Responsive adjustments */
@media (max-width: 768px) {
    #page-content-wrapper { margin-left: 0; padding: 20px 15px; }
    .col-md-4, .col-md-8 { margin-bottom: 20px; }
}
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'topbar.php'; ?>

<div id="page-content-wrapper">
  <div class="container-fluid">
    <div class="row">
      <!-- Upload Form -->
      <div class="col-md-4">
        <form id="manage-gallery" enctype="multipart/form-data">
          <div class="card shadow-sm">
            <div class="card-header bg-unre-green text-white">Upload</div>
            <div class="card-body">
              <input type="hidden" name="id">
              <div class="mb-3">
                <label for="img" class="form-label">Image</label>
                <input type="file" class="form-control" name="img" id="img" onchange="displayImg(this)">
              </div>
              <div class="text-center mb-3">
                <img src="" id="gimg-preview" class="img-fluid rounded border" alt="Preview">
              </div>
              <div class="mb-3">
                <label for="about" class="form-label">Short Description</label>
                <textarea class="form-control" name="about" id="about" rows="3"></textarea>
              </div>
            </div>
            <div class="card-footer text-center">
              <button class="btn btn-primary me-2" type="submit"><i class="fa fa-save"></i> Save</button>
              <button class="btn btn-secondary" type="button" onclick="$('#manage-gallery').trigger('reset'); $('#gimg-preview').attr('src','');"><i class="fa fa-times"></i> Cancel</button>
            </div>
          </div>
        </form>
      </div>

      <!-- Gallery List -->
      <div class="col-md-8">
        <div class="card shadow-sm">
          <div class="card-header bg-unre-green text-white"><b>Gallery List</b></div>
          <div class="card-body p-0">
            <table class="table table-striped table-bordered mb-0" id="galleryTable">
              <thead class="table-dark">
                <tr>
                  <th class="text-center" style="width: 40px;">#</th>
                  <th class="text-center" style="width: 100px;">IMG</th>
                  <th>Gallery</th>
                  <th class="text-center" style="width: 140px;">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php 
                $i = 1;
                $img = [];
                $fpath = 'assets/uploads/gallery';
                $files= is_dir($fpath) ? scandir($fpath) : [];
                foreach($files as $val){
                  if(!in_array($val, ['.','..'])){
                    $n = explode('_',$val);
                    $img[$n[0]] = $val;
                  }
                }
                $gallery = $conn->query("SELECT * FROM gallery ORDER BY gallery_id ASC");
                while($row=$gallery->fetch_assoc()):
                ?>
                <tr>
                  <td class="text-center"><?= $i++ ?></td>
                  <td class="text-center">
                    <img src="<?= isset($img[$row['gallery_id']]) && is_file($fpath.'/'.$img[$row['gallery_id']]) ? $fpath.'/'.$img[$row['gallery_id']] : '' ?>" class="gimg" alt="Gallery Image">
                  </td>
                  <td><?= htmlspecialchars($row['about']) ?></td>
                  <td class="text-center">
                    <button class="btn btn-sm btn-outline-primary edit_gallery" type="button" 
                      data-id="<?= $row['gallery_id'] ?>" 
                      data-about="<?= htmlspecialchars($row['about']) ?>" 
                      data-src="<?= isset($img[$row['gallery_id']]) && is_file($fpath.'/'.$img[$row['gallery_id']]) ? $fpath.'/'.$img[$row['gallery_id']] : '' ?>">
                      <i class="fa fa-edit"></i> Edit
                    </button>
                    <button class="btn btn-sm btn-outline-danger delete_gallery" type="button" data-id="<?= $row['gallery_id'] ?>"><i class="fa fa-trash"></i> Delete</button>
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
</div>

<div class="toast-container"></div>

<!-- JS libs -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
function displayImg(input) {
  if(input.files && input.files[0]){
    const reader = new FileReader();
    reader.onload = e => $('#gimg-preview').attr('src', e.target.result);
    reader.readAsDataURL(input.files[0]);
  }
}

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
  toast.on('hidden.bs.toast', () => toast.remove());
}

$(document).ready(function(){
  $('#galleryTable').DataTable();

  $('#manage-gallery').submit(function(e){
    e.preventDefault();
    start_load();
    $.ajax({
      url:'ajax.php?action=save_gallery',
      data: new FormData($(this)[0]),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      success:function(resp){
        if(resp == 1 || resp == 2){
          showToast("Data successfully "+(resp==1?'added':'updated'), 'success');
          setTimeout(()=>location.reload(),1200);
        } else {
          showToast("Error occurred", 'danger');
          end_load();
        }
      }
    });
  });

  $('.edit_gallery').click(function(){
    start_load();
    const form = $('#manage-gallery');
    form.get(0).reset();
    form.find("[name='id']").val($(this).data('id'));
    form.find("[name='about']").val($(this).data('about'));
    form.find("#gimg-preview").attr('src', $(this).data('src'));
    end_load();
  });

  $('.delete_gallery').click(function(){
    const id = $(this).data('id');
    if(confirm("Are you sure to delete this image?")){
      $.post('ajax.php?action=delete_gallery',{id:id}, function(resp){
        if(resp==1){
          showToast("Data successfully deleted", 'success');
          setTimeout(()=>location.reload(),1200);
        } else {
          showToast("Failed to delete data", 'danger');
        }
      }).fail(()=>showToast("Network error occurred", 'danger'));
    }
  });
});

function start_load(){
  $('body').append('<div id="preloader" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.3);z-index:9999;">'+
  '<div class="spinner-border text-primary" role="status" style="position:absolute;top:50%;left:50%;transform:translate(-50%, -50%);"></div></div>');
}
function end_load(){ $('#preloader').remove(); }
</script>

</body>
</html>
