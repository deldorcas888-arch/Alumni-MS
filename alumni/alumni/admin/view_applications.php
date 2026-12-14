<?php include 'db_connect.php' ?>
<?php
if(isset($_GET['id'])){
	$qry = $conn->query("SELECT a.*, c.company, c.job_title FROM application a INNER JOIN careers c ON c.id = a.career_id WHERE a.id = ".intval($_GET['id']));
	foreach($qry->fetch_array() as $k => $val){
		$$k = $val;
	}
}
?>
<div class="container-field">
	<div class="col-lg-12">
		<h4><b><?php echo ucwords($lastname . ', ' . $firstname . ' ' . $middlename) ?></b></h4>
		<hr>
		<p><b>Email:</b> <?php echo $email ?></p>
		<p><b>Job Applied:</b> <?php echo $job_title ?></p>
		<p><b>Company:</b> <?php echo $company ?></p>
		<p><b>Resume:</b><br><a href="assets/resume/<?php echo $resume_path ?>" target="_blank" class="btn btn-outline-primary btn-sm">Download Resume</a></p>
	</div>
</div>
<div class="modal-footer">
	<button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
</div>