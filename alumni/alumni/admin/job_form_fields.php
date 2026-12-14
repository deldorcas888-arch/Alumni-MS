<!-- Company Information -->
<div class="mb-3">
    <label for="company" class="form-label">Company <span class="text-danger">*</span></label>
    <input type="text" class="form-control" id="company" name="company" required maxlength="250" />
</div>

<div class="mb-3">
    <label for="company_website" class="form-label">Company Website</label>
    <input type="url" class="form-control" id="company_website" name="company_website" maxlength="255" placeholder="https://example.com" />
</div>

<div class="mb-3">
    <label for="company_logo" class="form-label">Company Logo URL (optional)</label>
    <input type="url" class="form-control" id="company_logo" name="company_logo" placeholder="https://example.com/logo.png" />
</div>

<div class="mb-3">
    <label for="company_description" class="form-label">Company Description</label>
    <textarea class="form-control" id="company_description" name="company_description" rows="3"></textarea>
</div>

<!-- Job Details -->
<div class="mb-3">
    <label for="job_title" class="form-label">Job Title <span class="text-danger">*</span></label>
    <input type="text" class="form-control" id="job_title" name="job_title" required maxlength="255" />
</div>

<div class="mb-3">
    <label for="job_type" class="form-label">Job Type <span class="text-danger">*</span></label>
    <select class="form-select" id="job_type" name="job_type" required>
        <option value="Full-time" selected>Full-time</option>
        <option value="Part-time">Part-time</option>
        <option value="Contract">Contract</option>
        <option value="Internship">Internship</option>
        <option value="Temporary">Temporary</option>
    </select>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="location" name="location" required maxlength="255" />
        </div>
    </div>
    <div class="col-md-6">
        <div class="mb-3">
            <label for="salary_range" class="form-label">Salary Range</label>
            <input type="text" class="form-control" id="salary_range" name="salary_range" placeholder="e.g., $50,000 - $70,000 per year" />
        </div>
    </div>
</div>

<!-- Job Description -->
<div class="mb-3">
    <label for="description" class="form-label">Job Description <span class="text-danger">*</span></label>
    <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
</div>

<div class="mb-3">
    <label for="requirements" class="form-label">Requirements</label>
    <textarea class="form-control" id="requirements" name="requirements" rows="3" placeholder="List job requirements here..."></textarea>
</div>

<div class="mb-3">
    <label for="benefits" class="form-label">Benefits</label>
    <textarea class="form-control" id="benefits" name="benefits" rows="2" placeholder="List job benefits here..."></textarea>
</div>

<!-- Application Details -->
<div class="mb-3">
    <label for="application_instructions" class="form-label">Application Instructions</label>
    <textarea class="form-control" id="application_instructions" name="application_instructions" rows="2" placeholder="How should candidates apply?"></textarea>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="application_deadline" class="form-label">Application Deadline</label>
            <input type="date" class="form-control" id="application_deadline" name="application_deadline" />
        </div>
    </div>
    <div class="col-md-6">
        <div class="mb-3">
            <label for="status" class="form-label">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="Draft">Draft</option>
                <option value="Published" selected>Published</option>
                <option value="Closed">Closed</option>
            </select>
        </div>
    </div>
</div>

<div class="mb-3">
    <label for="contact_email" class="form-label">Contact Email</label>
    <input type="email" class="form-control" id="contact_email" name="contact_email" placeholder="hr@example.com" />
</div>

<!-- Hidden Fields -->
<input type="hidden" name="action" value="save_job" />
<input type="hidden" name="users_id" value="<?= htmlspecialchars($_SESSION['login_id'] ?? '') ?>" />
