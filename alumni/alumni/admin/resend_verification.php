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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alumni_id'])) {
    $alumni_id = (int)$_POST['alumni_id'];
    
    try {
        // Get alumni information
        $stmt = $conn->prepare("
            SELECT u.*, ab.batch, ab.courses_id 
            FROM users u 
            LEFT JOIN alumnus_bio ab ON u.users_id = ab.users_id 
            WHERE u.users_id = ? AND u.role = 'alumnus' AND u.account_status = 'Approved'
        ");
        $stmt->bind_param("i", $alumni_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $alumni = $result->fetch_assoc();
            
            // Check if verification record exists
            $verificationStmt = $conn->prepare("
                SELECT * FROM email_verifications 
                WHERE users_id = ? AND is_verified = 0
            ");
            $verificationStmt->bind_param("i", $alumni_id);
            $verificationStmt->execute();
            $verificationResult = $verificationStmt->get_result();
            
            if ($verificationResult->num_rows > 0) {
                $verification = $verificationResult->fetch_assoc();
                
                // Check if token is expired
                if (isTokenExpired($verification['expires_at'])) {
                    // Generate new token and expiry
                    $newToken = generateVerificationToken();
                    $newExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
                    
                    // Update verification record
                    $updateStmt = $conn->prepare("
                        UPDATE email_verifications 
                        SET verification_token = ?, expires_at = ?, updated_at = CURRENT_TIMESTAMP 
                        WHERE id = ?
                    ");
                    $updateStmt->bind_param("ssi", $newToken, $newExpiry, $verification['id']);
                    $updateStmt->execute();
                    
                    $verificationToken = $newToken;
                } else {
                    $verificationToken = $verification['verification_token'];
                }
                
                // Check if email server is available
                $emailServerAvailable = isMailServerAvailable();
                
                if ($emailServerAvailable) {
                    // Send verification email
                    $emailSent = sendVerificationEmail(
                        $alumni['email'], 
                        $alumni['username'], 
                        $verificationToken, 
                        $alumni['firstname']
                    );
                    
                    if ($emailSent) {
                        $message = "Verification email resent successfully to " . $alumni['email'];
                        $messageType = 'success';
                        
                        // Log the resend
                        error_log("Verification email resent to: " . $alumni['email'] . " (ID: " . $alumni_id . ")");
                    } else {
                        $message = "Failed to send verification email. Please check email configuration.";
                        $messageType = 'danger';
                    }
                } else {
                    $message = "Email server is not configured. Cannot send verification email. " .
                              "Please configure SMTP settings or manually provide the verification link to the user.";
                    $messageType = 'warning';
                }
                
            } else {
                // Create new verification record if none exists
                $newToken = generateVerificationToken();
                $newExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
                
                $insertStmt = $conn->prepare("
                    INSERT INTO email_verifications (users_id, email, verification_token, expires_at) 
                    VALUES (?, ?, ?, ?)
                ");
                $insertStmt->bind_param("isss", $alumni_id, $alumni['email'], $newToken, $newExpiry);
                $insertStmt->execute();
                
                // Check if email server is available
                $emailServerAvailable = isMailServerAvailable();
                
                if ($emailServerAvailable) {
                    // Send verification email
                    $emailSent = sendVerificationEmail(
                        $alumni['email'], 
                        $alumni['username'], 
                        $newToken, 
                        $alumni['firstname']
                    );
                    
                    if ($emailSent) {
                        $message = "New verification email sent successfully to " . $alumni['email'];
                        $messageType = 'success';
                    } else {
                        $message = "Failed to send verification email. Please check email configuration.";
                        $messageType = 'danger';
                    }
                } else {
                    $message = "Email server is not configured. Cannot send verification email. " .
                              "Please configure SMTP settings or manually provide the verification link to the user.";
                    $messageType = 'warning';
                }
            }
            
        } else {
            $message = "Alumni account not found or not approved.";
            $messageType = 'warning';
        }
        
    } catch (Exception $e) {
        $message = "Error resending verification: " . $e->getMessage();
        $messageType = 'danger';
        error_log("Resend verification error: " . $e->getMessage());
    }
}

// Redirect back to manage alumni page with message
$_SESSION['admin_message'] = $message;
$_SESSION['admin_message_type'] = $messageType;

header("Location: manage_alumni.php");
exit();
?>

