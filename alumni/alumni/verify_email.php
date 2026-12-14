<?php
session_start();
require_once 'admin/db_connect.php';

$message = '';
$messageType = '';

// Check if token is provided
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = trim($_GET['token']);
    
    try {
        // Find the verification record
        $stmt = $conn->prepare("
            SELECT ev.*, u.firstname, u.email, u.username 
            FROM email_verifications ev 
            JOIN users u ON ev.users_id = u.users_id 
            WHERE ev.verification_token = ? AND ev.is_verified = 0
        ");
        
        if ($stmt) {
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $verification = $result->fetch_assoc();
                
                // Check if token is expired (24 hours)
                $expiryTime = strtotime($verification['expires_at']);
                $currentTime = time();
                
                if ($currentTime > $expiryTime) {
                    $message = "This verification link has expired. Please contact the administrator for a new verification link.";
                    $messageType = 'danger';
                } else {
                    // Begin transaction
                    $conn->begin_transaction();
                    
                    try {
                        // Mark verification as complete
                        $updateVerification = $conn->prepare("
                            UPDATE email_verifications 
                            SET is_verified = 1, verified_at = CURRENT_TIMESTAMP 
                            WHERE id = ?
                        ");
                        $updateVerification->bind_param("i", $verification['id']);
                        $updateVerification->execute();
                        
                        // Update user account status and verification status
                        $updateUser = $conn->prepare("
                            UPDATE users 
                            SET account_status = 'Approved', 
                                verification_status = 'Verified', 
                                email_verified = 1 
                            WHERE users_id = ?
                        ");
                        $updateUser->bind_param("i", $verification['users_id']);
                        $updateUser->execute();
                        
                        // Commit transaction
                        $conn->commit();
                        
                        $message = "Congratulations! Your email has been verified successfully. You can now log in to your alumni dashboard.";
                        $messageType = 'success';
                        
                        // Log successful verification
                        error_log("Email verified successfully for user: " . $verification['username']);
                        
                    } catch (Exception $e) {
                        $conn->rollback();
                        $message = "An error occurred during verification. Please try again or contact support.";
                        $messageType = 'danger';
                        error_log("Verification error: " . $e->getMessage());
                    }
                }
            } else {
                $message = "Invalid or already used verification link.";
                $messageType = 'warning';
            }
            $stmt->close();
        } else {
            $message = "Database error occurred. Please try again.";
            $messageType = 'danger';
        }
        
    } catch (Exception $e) {
        $message = "An error occurred. Please try again or contact support.";
        $messageType = 'danger';
        error_log("Verification page error: " . $e->getMessage());
    }
} else {
    $message = "No verification token provided.";
    $messageType = 'warning';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - UNREConnect</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --unre-green: #004d25;
            --unre-light-green: #e9f5ec;
            --unre-gold: #ffd700;
            --unre-dark-green: #003818;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--unre-light-green) 0%, #f8f9fa 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }
        
        .verification-container {
            max-width: 500px;
            width: 100%;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 77, 37, 0.1);
            overflow: hidden;
        }
        
        .verification-header {
            background: linear-gradient(135deg, var(--unre-green) 0%, var(--unre-dark-green) 100%);
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
        }
        
        .verification-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .verification-content {
            padding: 3rem 2rem;
            text-align: center;
        }
        
        .verification-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
        }
        
        .success-icon { color: #28a745; }
        .warning-icon { color: #ffc107; }
        .danger-icon { color: #dc3545; }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--unre-green) 0%, var(--unre-dark-green) 100%);
            border: none;
            color: white;
            padding: 0.75rem 2rem;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 77, 37, 0.3);
            color: white;
        }
        
        .alert {
            border: none;
            border-radius: 10px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="verification-container">
            <div class="verification-header">
                <h1><i class="fas fa-envelope-open me-3"></i>Email Verification</h1>
                <p>UNREConnect Alumni Network</p>
            </div>
            
            <div class="verification-content">
                <?php if ($messageType === 'success'): ?>
                    <div class="verification-icon success-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3 class="text-success mb-3">Verification Successful!</h3>
                <?php elseif ($messageType === 'warning'): ?>
                    <div class="verification-icon warning-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3 class="text-warning mb-3">Verification Issue</h3>
                <?php else: ?>
                    <div class="verification-icon danger-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <h3 class="text-danger mb-3">Verification Failed</h3>
                <?php endif; ?>
                
                <div class="alert alert-<?= $messageType ?>" role="alert">
                    <i class="fas fa-info-circle me-2"></i><?= htmlspecialchars($message) ?>
                </div>
                
                <?php if ($messageType === 'success'): ?>
                    <p class="text-muted mb-4">
                        Your account is now fully activated. You can log in to your alumni dashboard using your username and password.
                    </p>
                    <a href="alumni_login.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                    </a>
                <?php else: ?>
                    <p class="text-muted mb-4">
                        If you continue to experience issues, please contact the system administrator for assistance.
                    </p>
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-home me-2"></i>Back to Home
                    </a>
                <?php endif; ?>
                
                <div class="mt-4">
                    <small class="text-muted">
                        Need help? <a href="mailto:support@unreconnect.com" class="text-decoration-none">Contact Support</a>
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
