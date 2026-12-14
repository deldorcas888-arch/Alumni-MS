<?php 
// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once __DIR__ . '/../admin/db_connect.php';

// Page-specific variables
$page_title = 'Alumni Directory';
$page_description = 'Browse and connect with fellow alumni';

// Get search parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$batch = isset($_GET['batch']) ? intval($_GET['batch']) : 0;
$course = isset($_GET['course']) ? intval($_GET['course']) : 0;

// Build query
$where = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(CONCAT(u.firstname, ' ', u.lastname) LIKE ? OR ab.batch LIKE ? OR c.course LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($batch > 0) {
    $where[] = "ab.batch = ?";
    $params[] = $batch;
    $types .= 'i';
}

if ($course > 0) {
    $where[] = "ab.courses_id = ?";
    $params[] = $course;
    $types .= 'i';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Pagination setup
$per_page = 9;
$count_query = "SELECT COUNT(ab.alumnus_bio_id) as total 
                FROM alumnus_bio ab 
                JOIN users u ON ab.users_id = u.users_id
                LEFT JOIN courses c ON ab.courses_id = c.courses_id
                $where_clause";

$count_stmt = $conn->prepare($count_query);
if (!empty($params)) $count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = max(1, ceil($total_records / $per_page));
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, min($page, $total_pages));
$offset = ($page - 1) * $per_page;

// Fetch alumni data
$query = "SELECT ab.*, u.*, c.course as course_name, 
          CONCAT(u.lastname, ', ', u.firstname, IF(u.middlename != '', CONCAT(' ', u.middlename), '')) as name
          FROM alumnus_bio ab
          JOIN users u ON ab.users_id = u.users_id
          LEFT JOIN courses c ON ab.courses_id = c.courses_id
          $where_clause
          ORDER BY u.lastname, u.firstname, u.middlename ASC
          LIMIT ?, ?";
$stmt = $conn->prepare($query);
$params[] = $offset;
$params[] = $per_page;
$types .= 'ii';
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$alumni = $stmt->get_result();
$stmt->close();

// Fetch filters
$batches = $conn->query("SELECT DISTINCT batch FROM alumnus_bio ORDER BY batch DESC");
$courses = $conn->query("SELECT * FROM courses ORDER BY course ASC");
$fpath = 'admin/assets/uploads';
?>

<style>
/* Card & Grid Styles */
.alumni-card, .card.alumni-list {
    transition: transform 0.25s ease, box-shadow 0.25s ease;
    border: 1px solid rgba(0,0,0,0.1);
    height: 100%;
    display: flex;
    flex-direction: column;
}
.alumni-card:hover, .alumni-list:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.12);
}
.card-img-top {
    width: 100%;
    height: 200px;
    object-fit: cover;
    transition: transform 0.3s ease;
}
.card:hover .card-img-top {
    transform: scale(1.05);
}
.card-title { font-weight: 600; }
.alumni-info i { width: 20px; color: var(--bs-primary); margin-right: 5px; }
#alumniContainer { display: flex; flex-wrap: wrap; margin: 0 -10px; }
.col-12.col-md-6.col-lg-4 { padding: 0 10px; margin-bottom: 20px; height: 380px; }
.container.py-4 { max-width: 1400px; margin: 0 auto; overflow: hidden; display: flex; flex-direction: column; flex: 1; }
#alumniGrid { flex: 1; overflow-y: auto; padding: 5px 0; margin: 0 -10px; }
</style>

<header class="masthead bg-primary text-white">
    <div class="container-fluid h-100">
        <div class="row h-100 align-items-center justify-content-center text-center">
            <div class="col-lg-8 align-self-end mb-4 page-title">
                <h3>Alumnus/Alumnae Directory</h3>
                <hr class="divider my-4 bg-light" />
            </div>
        </div>
    </div>
</header>

<div class="container py-4">
    <div class="main-content">
        <!-- Filters -->
        <div class="row mb-4 g-3 bg-light p-3 rounded-3">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-primary text-white"><i class="fas fa-search"></i></span>
                    <input type="text" id="searchInput" class="form-control" placeholder="Search alumni...">
                </div>
            </div>
            <div class="col-md-3">
                <select class="form-select" id="batchFilter">
                    <option value="">All Batches</option>
                    <?php while($batch = $batches->fetch_assoc()): ?>
                        <option value="<?php echo $batch['batch'] ?>">Batch of <?php echo $batch['batch'] ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" id="courseFilter">
                    <option value="">All Courses</option>
                    <?php while($course = $courses->fetch_assoc()): ?>
                        <option value="<?php echo $course['courses_id'] ?>"><?php echo htmlspecialchars($course['course']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <!-- Loading Spinner -->
        <div id="loadingSpinner" class="text-center my-5" style="display:none;">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Loading alumni data...</p>
        </div>

        <!-- Alumni Grid -->
        <div id="alumniGrid">
            <div class="row g-4" id="alumniContainer">
                <?php if($alumni->num_rows > 0): ?>
                    <?php while($row = $alumni->fetch_assoc()): ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="card alumni-list h-100 shadow-sm" data-id="<?php echo $row['alumnus_bio_id'] ?>">
                                <div class="position-relative">
                                    <img src="<?php echo !empty($row['avatar']) ? $fpath.'/'.$row['avatar'] : 'admin/assets/img/default-avatar.png' ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($row['name']) ?>">
                                    <div class="position-absolute bottom-0 start-0 w-100 p-2" style="background: linear-gradient(transparent, rgba(0,0,0,0.7));">
                                        <h5 class="card-title text-white mb-0"><?php echo htmlspecialchars($row['name']) ?></h5>
                                    </div>
                                </div>
                                <div class="card-body alumni-info">
                                    <?php if(!empty($row['batch'])): ?>
                                    <div class="d-flex align-items-center mb-2"><i class="fas fa-graduation-cap"></i> Batch of <?php echo $row['batch'] ?></div>
                                    <?php endif; ?>
                                    <?php if(!empty($row['course'])): ?>
                                    <div class="d-flex align-items-center mb-2"><i class="fas fa-book"></i> <?php echo htmlspecialchars($row['course']) ?></div>
                                    <?php endif; ?>
                                    <?php if(!empty($row['email'])): ?>
                                    <div class="d-flex align-items-center"><i class="fas fa-envelope"></i> <a href="mailto:<?php echo $row['email'] ?>" class="text-decoration-none"><?php echo htmlspecialchars($row['email']) ?></a></div>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer bg-transparent border-top-0 text-end">
                                    <a href="index.php?page=view_alumni&id=<?php echo $row['alumnus_bio_id'] ?>" class="btn btn-sm btn-outline-primary">View Profile <i class="fas fa-arrow-right ms-1"></i></a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i> No alumni found matching your criteria.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pagination -->
        <?php if($total_pages > 1): ?>
        <nav aria-label="Alumni pagination" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if($page > 1): ?>
                <li class="page-item"><a class="page-link" href="?page=<?php echo $page-1 ?>">Previous</a></li>
                <?php endif; ?>
                <?php for($i=1;$i<=$total_pages;$i++): ?>
                <li class="page-item <?php echo $i==$page?'active':'' ?>"><a class="page-link" href="?page=<?php echo $i ?>"><?php echo $i ?></a></li>
                <?php endfor; ?>
                <?php if($page < $total_pages): ?>
                <li class="page-item"><a class="page-link" href="?page=<?php echo $page+1 ?>">Next</a></li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<script>
$(document).ready(function(){
    // Card click redirect
    $(document).on('click', '.card.alumni-list', function(e){
        if(!$(e.target).closest('a, button').length){
            window.location.href = `index.php?page=view_alumni&id=${$(this).data('id')}`;
        }
    });

    // Filters
    const searchInput = $('#searchInput');
    const batchFilter = $('#batchFilter');
    const courseFilter = $('#courseFilter');
    let searchTimeout;

    function filterAlumni(){
        const searchTerm = searchInput.val();
        const batch = batchFilter.val();
        const course = courseFilter.val();

        $('#loadingSpinner').show();
        $('#alumniContainer').fadeOut(200);

        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(()=>{
            $.ajax({
                url: 'ajax.php?action=filter_alumni',
                type: 'GET',
                data: {search:searchTerm, batch:batch, course:course},
                dataType: 'json',
                success: function(resp){
                    if(resp.status=='success'){
                        $('#alumniContainer').html(resp.html).fadeIn(300);
                    }else{
                        $('#alumniContainer').html(`<div class="col-12"><div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>${resp.message}</div></div>`).fadeIn(300);
                    }
                },
                error: function(){ alert('Error filtering alumni.'); },
                complete: function(){ $('#loadingSpinner').hide(); }
            });
        }, 500);
    }

    searchInput.on('input', filterAlumni);
    batchFilter.on('change', filterAlumni);
    courseFilter.on('change', filterAlumni);
});
</script>
