<?php include 'db_connect.php' ?>
<form id="manage-forum">
	<input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
	<div class="form-group">
		<label for="title">Title</label>
		<input type="text" name="title" required class="form-control" value="<?php echo isset($title) ? $title : '' ?>">
	</div>
	<div class="form-group">
		<label for="description">Description</label>
		<textarea name="description" id="description" class="form-control" required><?php echo isset($description) ? $description : '' ?></textarea>
	</div>
	<div class="form-group">
		<button class="btn btn-primary btn-block">Save</button>
	</div>
</form>
<script>
$('#manage-forum').submit(function(e){
	e.preventDefault();
	start_load();
	$.ajax({
		url: 'ajax.php?action=save_forum',
		method: 'POST',
		data: $(this).serialize(),
		success: function(resp){
			if(resp == 1){
				alert_toast("Forum successfully saved", 'success');
				setTimeout(function(){
					location.reload();
				}, 1000);
			}
		}
	});
});
</script>