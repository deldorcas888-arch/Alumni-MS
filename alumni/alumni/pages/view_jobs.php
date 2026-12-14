<?php 
// Use absolute path for database connection
$db_connect_path = __DIR__ . '/../admin/db_connect.php';
if (!file_exists($db_connect_path)) die("Database connection file not found.");
require_once $db_connect_path;

if(isset($_GET['id'])){
    $id = intval($_GET['id']);
    $qry = $conn->query("SELECT * FROM job_listings WHERE job_listings_id = $id");
    
    if($qry && $qry->num_rows > 0) {
        $job = $qry->fetch_assoc();
    } else {
        echo "<div class='alert alert-danger'>Job not found.</div>";
        exit;
    }
}
?>
<div class="container-fluid">
	<p>Company: <b><large><?php echo htmlspecialchars(ucwords($job['company'] ?? '')) ?></large></b></p>
	<p>Job Title: <b><large><?php echo htmlspecialchars(ucwords($job['job_title'] ?? '')) ?></large></b></p>
	<p>Location: <i class="fa fa-map-marker"></i> <b><large><?php echo htmlspecialchars($job['location'] ?? 'Not specified') ?></large></b></p>
	<hr class="divider">
	<?php echo !empty($job['description']) ? html_entity_decode($job['description']) : 'No description provided.'; ?>
</div>
<div class="modal-footer display">
	<div class="row">
		<div class="col-md-12">
			<button class="btn float-right btn-secondary" type="button" data-dismiss="modal">Close</button>
		</div>
	</div>
</div>
<style>
	p{
		margin:unset;
	}
	#uni_modal .modal-footer{
		display: none;
	}
	#uni_modal .modal-footer.display {
		display: block;
	}
</style>
<script>
	$('.text-jqte').jqte();
	$('#manage-career').submit(function(e){
		e.preventDefault()
		start_load()
		$.ajax({
			url:'admin/ajax.php?action=save_career',
			method:'POST',
			data:$(this).serialize(),
			success:function(resp){
				if(resp == 1){
					alert_toast("Data successfully saved.",'success')
					setTimeout(function(){
						location.reload()
					},1000)
				}
			}
		})
	})
</script>