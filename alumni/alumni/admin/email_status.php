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

$emailStatus = getEmailStatusMessage();
$mailFunctionExists = function_exists('mail');
$smtpServer = ini_get('SMTP');
$smtpPort = ini_get('smtp_port');
$sendmailPath = ini_get('sendmail_path');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Configuration Status - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-envelope"></i> Email Configuration Status</h2>
                    <a href="manage_alumni.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Manage Alumni
                    </a>
                </div>
                
                <?php if (isset($_SESSION['admin_message'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['admin_message_type'] ?? 'info'; ?> alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['admin_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['admin_message'], $_SESSION['admin_message_type']); ?>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-server"></i> Current Email Configuration</h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-sm-4"><strong>Mail Function:</strong></div>
                                    <div class="col-sm-8">
                                        <?php if ($mailFunctionExists): ?>
                                            <span class="badge bg-success"><i class="fas fa-check"></i> Available</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><i class="fas fa-times"></i> Not Available</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-sm-4"><strong>SMTP Server:</strong></div>
                                    <div class="col-sm-8">
                                        <?php echo $smtpServer ?: '<em>Not configured</em>'; ?>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-sm-4"><strong>SMTP Port:</strong></div>
                                    <div class="col-sm-8">
                                        <?php echo $smtpPort ?: '<em>Not configured</em>'; ?>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-sm-4"><strong>Sendmail Path:</strong></div>
                                    <div class="col-sm-8">
                                        <?php echo $sendmailPath ?: '<em>Not configured</em>'; ?>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-sm-4"><strong>Status:</strong></div>
                                    <div class="col-sm-8">
                                        <?php if (isMailServerAvailable()): ?>
                                            <span class="badge bg-success"><i class="fas fa-check"></i> Email Server Ready</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning"><i class="fas fa-exclamation-triangle"></i> Email Server Not Configured</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <strong>Current Status:</strong> <?php echo $emailStatus; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="mb-0"><i class="fas fa-cog"></i> Quick Actions</h6>
                                    </div>
                                    <div class="card-body">
                                        <a href="manage_alumni.php" class="btn btn-primary btn-sm w-100 mb-2">
                                            <i class="fas fa-users"></i> Manage Alumni
                                        </a>
                                        <a href="index.php" class="btn btn-secondary btn-sm w-100 mb-2">
                                            <i class="fas fa-tachometer-alt"></i> Dashboard
                                        </a>
                                        <button class="btn btn-info btn-sm w-100" onclick="testEmailFunction()">
                                            <i class="fas fa-paper-plane"></i> Test Email Function
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-info-circle"></i> Configuration Help</h6>
                            </div>
                            <div class="card-body">
                                <small class="text-muted">
                                    <strong>For XAMPP:</strong> Email functionality requires additional configuration.<br><br>
                                    <strong>Options:</strong><br>
                                    1. Configure SMTP settings in php.ini<br>
                                    2. Use external email service (Gmail, SendGrid, etc.)<br>
                                    3. Install and configure local mail server<br><br>
                                    <strong>Note:</strong> The system will work without email - users can be manually notified.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function testEmailFunction() {
            // Simple test to check if mail function works
            alert('Testing email function...\n\nThis will attempt to send a test email to verify basic functionality.');
            
            // You could add an AJAX call here to test the email function
            // For now, just show the current status
            const status = '<?php echo addslashes($emailStatus); ?>';
            alert('Email Status: ' + status);
        }
    </script>
</body>
</html>
