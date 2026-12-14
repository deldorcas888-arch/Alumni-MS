<?php
/**
 * Email Utilities for Alumni System
 * Handles sending verification emails and other notifications
 */

// Prevent direct access
if (!defined('ADMIN_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Send verification email to alumni
 */
function sendVerificationEmail($email, $username, $verificationToken, $firstName) {
    $subject = "UNREConnect - Verify Your Alumni Account";
    
    // Create verification link
    $verificationLink = "http://" . $_SERVER['HTTP_HOST'] . "/UNREConnect/verify_email.php?token=" . $verificationToken;
    
    // HTML Email content
    $htmlMessage = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Verify Your Alumni Account</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #004d25; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
            .button { display: inline-block; background: #004d25; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 14px; }
            .warning { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🎓 UNREConnect</h1>
                <p>Alumni Network Verification</p>
            </div>
            <div class='content'>
                <h2>Hello {$firstName}!</h2>
                <p>Welcome to the UNREConnect Alumni Network! Your account has been approved by our administrators.</p>
                
                <p>To complete your registration and access your alumni dashboard, please verify your email address by clicking the button below:</p>
                
                <div style='text-align: center;'>
                    <a href='{$verificationLink}' class='button'>Verify Email Address</a>
                </div>
                
                <div class='warning'>
                    <strong>Important:</strong> This verification link will expire in 24 hours for security reasons.
                </div>
                
                <p>If the button above doesn't work, you can copy and paste this link into your browser:</p>
                <p style='word-break: break-all; background: #f0f0f0; padding: 10px; border-radius: 3px;'>{$verificationLink}</p>
                
                <p>After verification, you'll be able to:</p>
                <ul>
                    <li>Access your alumni dashboard</li>
                    <li>Update your profile information</li>
                    <li>Connect with other alumni</li>
                    <li>Stay updated with university events</li>
                </ul>
                
                <p>If you didn't create this account, please ignore this email.</p>
                
                <p>Best regards,<br>
                <strong>UNREConnect Team</strong></p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
                <p>&copy; " . date('Y') . " UNREConnect. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>";
    
    // Plain text version
    $textMessage = "
    UNREConnect - Verify Your Alumni Account
    
    Hello {$firstName}!
    
    Welcome to the UNREConnect Alumni Network! Your account has been approved by our administrators.
    
    To complete your registration and access your alumni dashboard, please verify your email address by visiting this link:
    
    {$verificationLink}
    
    Important: This verification link will expire in 24 hours for security reasons.
    
    After verification, you'll be able to:
    - Access your alumni dashboard
    - Update your profile information
    - Connect with other alumni
    - Stay updated with university events
    
    If you didn't create this account, please ignore this email.
    
    Best regards,
    UNREConnect Team
    
    This is an automated message. Please do not reply to this email.
    © " . date('Y') . " UNREConnect. All rights reserved.";
    
    // Try to use enhanced email sender if available
    if (class_exists('EmailSender')) {
        try {
            $emailSender = new EmailSender();
            if ($emailSender->isProviderAvailable()) {
                $result = $emailSender->sendEmail($email, $subject, $htmlMessage, $textMessage);
                error_log("Enhanced email sender used for {$email}. Success: " . ($result ? 'Yes' : 'No'));
                return $result;
            }
        } catch (Exception $e) {
            error_log("Enhanced email sender error: " . $e->getMessage());
        }
    }
    
    // Fallback to basic mail() function
    try {
        // Check if mail function is available
        if (!function_exists('mail')) {
            error_log("Mail function not available on this system");
            return false;
        }
        
        // Email headers
        $headers = array(
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: UNREConnect <noreply@unreconnect.com>',
            'Reply-To: noreply@unreconnect.com',
            'X-Mailer: PHP/' . phpversion()
        );
        
        // Send email
        $mailSent = @mail($email, $subject, $htmlMessage, implode("\r\n", $headers));
        
        // Log email attempt
        error_log("Fallback mail() used for {$email}. Success: " . ($mailSent ? 'Yes' : 'No'));
        
        return $mailSent;
        
    } catch (Exception $e) {
        error_log("Email sending error: " . $e->getMessage());
        return false;
    }
}

/**
 * Send account approval notification email
 */
function sendApprovalNotification($email, $username, $firstName) {
    $subject = "UNREConnect - Your Alumni Account Has Been Approved!";
    
    $htmlMessage = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Account Approved</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #28a745; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 14px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>✅ Account Approved!</h1>
                <p>UNREConnect Alumni Network</p>
            </div>
            <div class='content'>
                <h2>Congratulations {$firstName}!</h2>
                <p>Great news! Your alumni account has been approved by our administrators.</p>
                
                <p>You should receive a separate verification email shortly. Please check your inbox and click the verification link to activate your account.</p>
                
                <p>If you don't receive the verification email within the next few minutes, please check your spam folder.</p>
                
                <p>Once verified, you'll be able to log in to your alumni dashboard using your username: <strong>{$username}</strong></p>
                
                <p>Best regards,<br>
                <strong>UNREConnect Team</strong></p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
                <p>&copy; " . date('Y') . " UNREConnect. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>";
    
    $textMessage = "
    UNREConnect - Your Alumni Account Has Been Approved!
    
    Congratulations {$firstName}!
    
    Great news! Your alumni account has been approved by our administrators.
    
    You should receive a separate verification email shortly. Please check your inbox and click the verification link to activate your account.
    
    If you don't receive the verification email within the next few minutes, please check your spam folder.
    
    Once verified, you'll be able to log in to your alumni dashboard using your username: {$username}
    
    Best regards,
    UNREConnect Team
    
    This is an automated message. Please do not reply to this email.
    © " . date('Y') . " UNREConnect. All rights reserved.";
    
    // Try to use enhanced email sender if available
    if (class_exists('EmailSender')) {
        try {
            $emailSender = new EmailSender();
            if ($emailSender->isProviderAvailable()) {
                $result = $emailSender->sendEmail($email, $subject, $htmlMessage, $textMessage);
                error_log("Enhanced email sender used for approval notification to {$email}. Success: " . ($result ? 'Yes' : 'No'));
                return $result;
            }
        } catch (Exception $e) {
            error_log("Enhanced email sender error: " . $e->getMessage());
        }
    }
    
    // Fallback to basic mail() function
    try {
        if (!function_exists('mail')) {
            error_log("Mail function not available on this system");
            return false;
        }
        
        $headers = array(
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: UNREConnect <noreply@unreconnect.com>',
            'Reply-To: noreply@unreconnect.com',
            'X-Mailer: PHP/' . phpversion()
        );
        
        return @mail($email, $subject, $htmlMessage, implode("\r\n", $headers));
        
    } catch (Exception $e) {
        error_log("Email sending error: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate a secure verification token
 */
function generateVerificationToken() {
    return bin2hex(random_bytes(32));
}

/**
 * Check if verification token is expired
 */
function isTokenExpired($expiresAt) {
    $expiryTime = strtotime($expiresAt);
    $currentTime = time();
    return $currentTime > $expiryTime;
}

/**
 * Check if mail server is available
 */
function isMailServerAvailable() {
    // Check if mail function exists
    if (!function_exists('mail')) {
        return false;
    }
    
    // Try to check mail server connection (basic check)
    $mailServer = ini_get('SMTP');
    if (empty($mailServer)) {
        $mailServer = 'localhost';
    }
    
    // For XAMPP, we'll assume it's not available by default
    // This can be overridden by setting up a proper mail server
    return false; // Default to false for XAMPP environments
}

/**
 * Get email status message
 */
function getEmailStatusMessage() {
    if (isMailServerAvailable()) {
        return "Email server is available and configured.";
    } else {
        return "Email server is not available. Please configure SMTP settings or use an external email service.";
    }
}
?>
