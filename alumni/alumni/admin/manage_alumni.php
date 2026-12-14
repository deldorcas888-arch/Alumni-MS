<?php
session_start();
define('ADMIN_ACCESS', true);

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'includes/email_utils.php';

$message = '';
$messageType = '';

// Handle approval actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $alumni_id = (int)$_POST['alumni_id'];
    
    if ($_POST['action'] === 'approve') {
        try {
            // Get alumni information
            $stmt = $conn->prepare("
                SELECT u.*, ab.batch, ab.courses_id 
                FROM users u 
                LEFT JOIN alumnus_bio ab ON u.users_id = ab.users_id 
                WHERE u.users_id = ? AND u.role = 'alumnus'
            ");
            $stmt->bind_param("i", $alumni_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $alumni = $result->fetch_assoc();
                
                // Begin transaction
                $conn->begin_transaction();
                
                try {
                    // Update user account status
                    $updateUser = $conn->prepare("
                        UPDATE users 
                        SET account_status = 'Approved', 
                            verification_status = 'Pending',
                            updated_at = CURRENT_TIMESTAMP 
                        WHERE users_id = ?
                    ");
                    $updateUser->bind_param("i", $alumni_id);
                    $updateUser->execute();
                    
                    // Update alumnus_bio status
                    $updateBio = $conn->prepare("
                        UPDATE alumnus_bio 
                        SET status = 1 
                        WHERE users_id = ?
                    ");
                    $updateBio->bind_param("i", $alumni_id);
                    $updateBio->execute();
                    
                    // Check if email server is available
                    $emailServerAvailable = isMailServerAvailable();
                    
                    // Send approval notification email
                    $approvalSent = false;
                    $verificationSent = false;
                    
                    if ($emailServerAvailable) {
                        $approvalSent = sendApprovalNotification(
                            $alumni['email'], 
                            $alumni['username'], 
                            $alumni['firstname']
                        );
                        
                        // Send verification email
                        $verificationSent = sendVerificationEmail(
                            $alumni['email'], 
                            $alumni['username'], 
                            $alumni['verification_token'] ?? generateVerificationToken(), 
                            $alumni['firstname']
                        );
                    }
                    
                    $conn->commit();
                    
                    if ($emailServerAvailable) {
                        $message = "Alumni account approved successfully. " . 
                                  ($approvalSent ? "Approval notification sent. " : "Approval notification failed. ") .
                                  ($verificationSent ? "Verification email sent." : "Verification email failed.");
                    } else {
                        $message = "Alumni account approved successfully. <strong>Note:</strong> Email server is not configured. " .
                                  "Please manually notify the user or configure SMTP settings.";
                    }
                    $messageType = 'success';
                    
                    // Log the approval
                    error_log("Admin approved alumni account: " . $alumni['username'] . " (ID: " . $alumni_id . ")");
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = "Error approving account: " . $e->getMessage();
                    $messageType = 'danger';
                    error_log("Approval error: " . $e->getMessage());
                }
            } else {
                $message = "Alumni account not found.";
                $messageType = 'warning';
            }
            
        } catch (Exception $e) {
            $message = "Error processing approval: " . $e->getMessage();
            $messageType = 'danger';
            error_log("Approval processing error: " . $e->getMessage());
        }
        
    } elseif ($_POST['action'] === 'reject') {
        $reason = trim($_POST['rejection_reason'] ?? '');
        
        try {
            $conn->begin_transaction();
            
            // Update user account status
            $updateUser = $conn->prepare("
                UPDATE users 
                SET account_status = 'Rejected', 
                    verification_status = 'Expired',
                    updated_at = CURRENT_TIMESTAMP 
                WHERE users_id = ?
            ");
            $updateUser->bind_param("i", $alumni_id);
            $updateUser->execute();
            
            // Log rejection
            $logStmt = $conn->prepare("
                INSERT INTO admin_logs (admin_id, action, target_user_id, details, created_at) 
                VALUES (?, 'reject_alumni', ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->bind_param("iis", $_SESSION['admin_id'], $alumni_id, $reason);
            $logStmt->execute();
            
            $conn->commit();
            
            $message = "Alumni account rejected successfully.";
            $messageType = 'success';
            
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Error rejecting account: " . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// Fetch alumni accounts for management
$query = "
    SELECT 
        u.users_id,
        u.firstname,
        u.lastname,
        u.email,
        u.username,
        u.account_status,
        u.verification_status,
        u.email_verified,
        u.created_at,
        ab.batch,
        c.course_name
    FROM users u
    LEFT JOIN alumnus_bio ab ON u.users_id = ab.users_id
    LEFT JOIN courses c ON ab.courses_id = c.courses_id
    WHERE u.role = 'alumnus'
    ORDER BY u.created_at DESC
";

$result = $conn->query($query);
$alumni_list = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $alumni_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Alumni Accounts | UNREConnect Admin</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        
        .action-buttons {
            white-space: nowrap;
        }
        
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .card-header {
            background: linear-gradient(135deg, #004d25 0%, #003818 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            border: none;
        }
    </style>
</head>
<body class="bg-light">
    <?php include 'includes/nav.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">
                                <i class="fas fa-users me-2"></i>
                                Manage Alumni Accounts
                            </h4>
                            <a href="email_status.php" class="btn btn-info btn-sm">
                                <i class="fas fa-envelope me-1"></i> Email Status
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php 
                        // Display session messages from other pages
                        if (isset($_SESSION['admin_message'])) {
                            $sessionMessage = $_SESSION['admin_message'];
                            $sessionMessageType = $_SESSION['admin_message_type'];
                            unset($_SESSION['admin_message'], $_SESSION['admin_message_type']);
                        }
                        ?>
                        
                        <?php if (!empty($message)): ?>
                            <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
                                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
                                <?= htmlspecialchars($message) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($sessionMessage)): ?>
                            <div class="alert alert-<?= $sessionMessageType ?> alert-dismissible fade show" role="alert">
                                <i class="fas fa-<?= $sessionMessageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
                                <?= htmlspecialchars($sessionMessage) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <div class="table-responsive">
                            <table id="alumniTable" class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Username</th>
                                        <th>Course</th>
                                        <th>Batch</th>
                                        <th>Status</th>
                                        <th>Verification</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($alumni_list as $alumni): ?>
                                        <tr>
                                            <td><?= $alumni['users_id'] ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($alumni['firstname'] . ' ' . $alumni['lastname']) ?></strong>
                                            </td>
                                            <td><?= htmlspecialchars($alumni['email']) ?></td>
                                            <td><?= htmlspecialchars($alumni['username']) ?></td>
                                            <td><?= htmlspecialchars($alumni['course_name'] ?? 'N/A') ?></td>
                                            <td><?= $alumni['batch'] ?? 'N/A' ?></td>
                                            <td>
                                                <?php
                                                $statusClass = '';
                                                switch ($alumni['account_status']) {
                                                    case 'Pending':
                                                        $statusClass = 'bg-warning';
                                                        break;
                                                    case 'Approved':
                                                        $statusClass = 'bg-success';
                                                        break;
                                                    case 'Rejected':
                                                        $statusClass = 'bg-danger';
                                                        break;
                                                    default:
                                                        $statusClass = 'bg-secondary';
                                                }
                                                ?>
                                                <span class="badge <?= $statusClass ?> status-badge">
                                                    <?= $alumni['account_status'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($alumni['account_status'] === 'Approved'): ?>
                                                    <?php if ($alumni['email_verified']): ?>
                                                        <span class="badge bg-success status-badge">
                                                            <i class="fas fa-check me-1"></i>Verified
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning status-badge">
                                                            <i class="fas fa-clock me-1"></i>Pending
                                                        </span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary status-badge">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= date('M d, Y', strtotime($alumni['created_at'])) ?></td>
                                            <td class="action-buttons">
                                                <?php if ($alumni['account_status'] === 'Pending'): ?>
                                                    <button class="btn btn-success btn-sm me-1" 
                                                            onclick="approveAlumni(<?= $alumni['users_id'] ?>)">
                                                        <i class="fas fa-check me-1"></i>Approve
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" 
                                                            onclick="rejectAlumni(<?= $alumni['users_id'] ?>)">
                                                        <i class="fas fa-times me-1"></i>Reject
                                                    </button>
                                                <?php elseif ($alumni['account_status'] === 'Approved' && !$alumni['email_verified']): ?>
                                                    <button class="btn btn-info btn-sm" 
                                                            onclick="resendVerification(<?= $alumni['users_id'] ?>)">
                                                        <i class="fas fa-envelope me-1"></i>Resend Email
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted">No actions available</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Rejection Modal -->
    <div class="modal fade" id="rejectionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reject Alumni Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="rejectionForm" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="alumni_id" id="rejectAlumniId">
                        
                        <div class="mb-3">
                            <label for="rejection_reason" class="form-label">Reason for Rejection</label>
                            <textarea class="form-control" id="rejection_reason" name="rejection_reason" 
                                      rows="3" placeholder="Please provide a reason for rejection..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Reject Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#alumniTable').DataTable({
                order: [[8, 'desc']], // Sort by created date descending
                pageLength: 25,
                responsive: true,
                language: {
                    search: "Search alumni:",
                    lengthMenu: "Show _MENU_ alumni per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ alumni"
                }
            });
        });
        
        function approveAlumni(alumniId) {
            if (confirm('Are you sure you want to approve this alumni account? This will send verification emails.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="alumni_id" value="${alumniId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function rejectAlumni(alumniId) {
            document.getElementById('rejectAlumniId').value = alumniId;
            new bootstrap.Modal(document.getElementById('rejectionModal')).show();
        }
        
        function resendVerification(alumniId) {
            if (confirm('Resend verification email to this alumni?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'resend_verification.php';
                form.innerHTML = `
                    <input type="hidden" name="alumni_id" value="${alumniId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
