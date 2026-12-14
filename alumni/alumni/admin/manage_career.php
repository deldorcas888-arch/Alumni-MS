<?php 
include 'db_connect.php';

// Initialize variables to avoid undefined variable notices
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$company = $company_website = $company_description = $job_title = $job_type = '';
$location = $salary_range = $description = $requirements = $benefits = '';
$application_deadline = $contact_email = $application_instructions = '';

if($id > 0){
    $stmt = $conn->prepare("SELECT * FROM job_listings WHERE job_listings_id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0) {
        $job = $result->fetch_assoc();
        
        // Map database fields to variables
        $company = $job['company'];
        $company_website = $job['company_website'];
        $company_description = $job['company_description'];
        $job_title = $job['job_title'];
        $job_type = $job['job_type'];
        $location = $job['location'];
        $salary_range = $job['salary_range'];
        $description = $job['description'];
        $requirements = $job['requirements'];
        $benefits = $job['benefits'];
        $application_deadline = $job['application_deadline'];
        $contact_email = $job['contact_email'];
        $application_instructions = $job['application_instructions'];
    } else {
        echo "<script>alert('Job posting not found'); location.href = 'jobs.php';</script>";
        exit();
    }
}
?>

<style>
    .job-form .form-group {
        margin-bottom: 1.5rem;
    }
    .job-form label {
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #495057;
    }
    .job-form .form-control, .job-form .form-select {
        border-radius: 0.375rem;
        border: 1px solid #ced4da;
        padding: 0.5rem 0.75rem;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    .job-form .form-control:focus, .job-form .form-select:focus {
        border-color: #80bdff;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
    .job-form .section-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #2c3e50;
        padding-bottom: 0.5rem;
        margin: 1.5rem 0 1rem;
        border-bottom: 2px solid #f1f1f1;
    }
    .job-form .btn-post {
        background-color: #28a745;
        border: none;
        padding: 0.5rem 2rem;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    .job-form .btn-post:hover {
        background-color: #218838;
        transform: translateY(-1px);
    }
    .job-form .form-section {
        background: #fff;
        border-radius: 0.5rem;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
</style>

<div class="container-fluid job-form">
    <form action="" id="manage-career">
        <input type="hidden" name="id" value="<?php echo isset($_GET['id']) ? $_GET['id']:'' ?>">
        
        <div class="form-section">
            <h5 class="section-title"><i class="fas fa-building me-2"></i>Company Information</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="company" class="form-label">Company Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="company" name="company" required 
                           value="<?php echo isset($company) ? htmlspecialchars($company) : '' ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="company_website" class="form-label">Company Website</label>
                    <input type="url" class="form-control" id="company_website" name="company_website" 
                           placeholder="https://" value="<?php echo isset($company_website) ? htmlspecialchars($company_website) : '' ?>">
                </div>
            </div>
            <div class="mb-3">
                <label for="company_description" class="form-label">About Company</label>
                <textarea class="form-control" id="company_description" name="company_description" 
                          rows="3" placeholder="Brief description about your company"><?php echo isset($company_description) ? htmlspecialchars($company_description) : '' ?></textarea>
            </div>
        </div>

        <div class="form-section">
            <h5 class="section-title"><i class="fas fa-briefcase me-2"></i>Job Details</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="title" class="form-label">Job Title <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="title" name="title" required
                           value="<?php echo isset($job_title) ? htmlspecialchars($job_title) : '' ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="job_type" class="form-label">Job Type <span class="text-danger">*</span></label>
                    <select class="form-select" id="job_type" name="job_type" required>
                        <option value="" disabled selected>Select job type</option>
                        <option value="Full-time" <?php echo (isset($job_type) && $job_type == 'Full-time') ? 'selected' : '' ?>>Full-time</option>
                        <option value="Part-time" <?php echo (isset($job_type) && $job_type == 'Part-time') ? 'selected' : '' ?>>Part-time</option>
                        <option value="Contract" <?php echo (isset($job_type) && $job_type == 'Contract') ? 'selected' : '' ?>>Contract</option>
                        <option value="Internship" <?php echo (isset($job_type) && $job_type == 'Internship') ? 'selected' : '' ?>>Internship</option>
                        <option value="Temporary" <?php echo (isset($job_type) && $job_type == 'Temporary') ? 'selected' : '' ?>>Temporary</option>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="location" name="location" required
                           value="<?php echo isset($location) ? htmlspecialchars($location) : '' ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="salary_range" class="form-label">Salary Range</label>
                    <input type="text" class="form-control" id="salary_range" name="salary_range"
                           placeholder="e.g. $50,000 - $70,000 per year"
                           value="<?php echo isset($salary_range) ? htmlspecialchars($salary_range) : '' ?>">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="description" class="form-label">Job Description <span class="text-danger">*</span></label>
                <div class="mb-2 small text-muted">
                    Describe the responsibilities, required skills, and qualifications for this position
                </div>
                <textarea name="description" id="description" class="form-control text-jqte" rows="8" required><?php 
                    echo isset($description) ? htmlspecialchars($description) : '' 
                ?></textarea>
            </div>
            
            <div class="mb-3">
                <label for="requirements" class="form-label">Requirements</label>
                <div class="mb-2 small text-muted">
                    List the required skills and qualifications (one per line)
                </div>
                <textarea name="requirements" id="requirements" class="form-control" rows="4" 
                          placeholder="• Bachelor's degree in related field\n• 2+ years of experience\n• Strong communication skills"><?php 
                    echo isset($requirements) ? htmlspecialchars($requirements) : '' 
                ?></textarea>
            </div>
            
            <div class="mb-3">
                <label for="benefits" class="form-label">Benefits</label>
                <div class="mb-2 small text-muted">
                    List the benefits offered (one per line)
                </div>
                <textarea name="benefits" id="benefits" class="form-control" rows="3" 
                          placeholder="• Health insurance\n• 401(k) matching\n• Paid time off"><?php 
                    echo isset($benefits) ? htmlspecialchars($benefits) : '' 
                ?></textarea>
            </div>
        </div>
        
        <div class="form-section">
            <h5 class="section-title"><i class="fas fa-calendar-alt me-2"></i>Application Details</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="application_deadline" class="form-label">Application Deadline</label>
                    <input type="date" class="form-control" id="application_deadline" name="application_deadline"
                           value="<?php echo isset($application_deadline) ? $application_deadline : '' ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="contact_email" class="form-label">Contact Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="contact_email" name="contact_email" required
                           value="<?php echo isset($contact_email) ? htmlspecialchars($contact_email) : '' ?>">
                </div>
            </div>
            <div class="mb-3">
                <label for="application_instructions" class="form-label">Application Instructions</label>
                <textarea class="form-control" id="application_instructions" name="application_instructions" 
                          rows="3" placeholder="How should candidates apply?"><?php 
                    echo isset($application_instructions) ? htmlspecialchars($application_instructions) : '' 
                ?></textarea>
            </div>
        </div>
        
        <div class="d-flex justify-content-between mt-4">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">
                <i class="fas fa-times me-1"></i> Cancel
            </button>
            <button type="submit" class="btn btn-primary btn-post">
                <i class="fas fa-paper-plane me-1"></i> <?php echo isset($_GET['id']) ? 'Update' : 'Post' ?> Job
            </button>
        </div>
    </form>
</div>

<script>
    $(document).ready(function() {
        // Initialize rich text editor
        $('.text-jqte').jqte({
            link: true,
            unlink: false,
            formats: [
                ["p", "Normal"],
                ["h2", "Heading 2", "<h2>", "</h2>"],
                ["h3", "Heading 3", "<h3>", "</h3>"],
                ["h4", "Heading 4", "<h4>", "</h4>"]
            ],
            funcclean: function() {
                $('#description').val($('#description').val().replace(/\r?\n|\r/g, ''));
            }
        });

        // Form submission
        $('#manage-career').submit(function(e) {
            e.preventDefault();
            
            // Basic form validation
            let isValid = true;
            $('[required]').each(function() {
                if ($(this).val() === '') {
                    $(this).addClass('is-invalid');
                    isValid = false;
                } else {
                    $(this).removeClass('is-invalid');
                }
            });
            
            if (!isValid) {
                alert_toast('Please fill in all required fields', 'error');
                return false;
            }
            
            start_load();
            
            // Prepare form data
            const formData = new FormData(this);
            
            // Send AJAX request
            $.ajax({
                url: 'ajax.php?action=save_career',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(resp) {
                    if (resp == 1) {
                        alert_toast('Job posting ' + ($('input[name="id"]').val() ? 'updated' : 'created') + ' successfully!', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        alert_toast('Error: ' + resp, 'error');
                        end_load();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error:', error);
                    alert_toast('An error occurred. Please try again.', 'error');
                    end_load();
                }
            });
        });
        
        // Add visual feedback for required fields
        $('input[required], select[required], textarea[required]').on('input change', function() {
            if ($(this).val()) {
                $(this).removeClass('is-invalid');
            } else {
                $(this).addClass('is-invalid');
            }
        });
    });
</script>