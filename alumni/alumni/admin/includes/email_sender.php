<?php
/**
 * Enhanced Email Sender Class
 * Supports multiple email providers with fallback options
 */

// Prevent direct access
if (!defined('ADMIN_ACCESS')) {
    die('Direct access not allowed');
}

class EmailSender {
    private $config;
    private $provider;
    
    public function __construct() {
        $this->loadConfig();
    }
    
    /**
     * Load email configuration
     */
    private function loadConfig() {
        $configFile = __DIR__ . '/../config/email_config.json';
        if (file_exists($configFile)) {
            $configData = file_get_contents($configFile);
            $this->config = json_decode($configData, true) ?: [];
        } else {
            $this->config = ['provider' => 'none'];
        }
        $this->provider = $this->config['provider'] ?? 'none';
    }
    
    /**
     * Send email using configured provider
     */
    public function sendEmail($to, $subject, $htmlMessage, $textMessage = '') {
        if ($this->provider === 'none') {
            error_log("No email provider configured");
            return false;
        }
        
        try {
            switch ($this->provider) {
                case 'smtp':
                    return $this->sendViaSMTP($to, $subject, $htmlMessage, $textMessage);
                case 'sendgrid':
                    return $this->sendViaSendGrid($to, $subject, $htmlMessage, $textMessage);
                case 'gmail':
                    return $this->sendViaGmail($to, $subject, $htmlMessage, $textMessage);
                case 'mailgun':
                    return $this->sendViaMailgun($to, $subject, $htmlMessage, $textMessage);
                default:
                    return $this->sendViaPHP($to, $subject, $htmlMessage, $textMessage);
            }
        } catch (Exception $e) {
            error_log("Email sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send via SMTP
     */
    private function sendViaSMTP($to, $subject, $htmlMessage, $textMessage) {
        $smtp = $this->config['smtp'];
        
        // Use PHPMailer if available
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            return $this->sendViaPHPMailer($to, $subject, $htmlMessage, $textMessage);
        }
        
        // Fallback to basic mail() function
        return $this->sendViaPHP($to, $subject, $htmlMessage, $textMessage);
    }
    
    /**
     * Send via PHPMailer
     */
    private function sendViaPHPMailer($to, $subject, $htmlMessage, $textMessage) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = $this->config['smtp']['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['smtp']['username'];
            $mail->Password = $this->config['smtp']['password'];
            $mail->SMTPSecure = $this->config['smtp']['encryption'];
            $mail->Port = $this->config['smtp']['port'];
            
            // Recipients
            $mail->setFrom($this->config['smtp']['from_email'], $this->config['smtp']['from_name']);
            $mail->addAddress($to);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlMessage;
            $mail->AltBody = $textMessage;
            
            return $mail->send();
        } catch (Exception $e) {
            error_log("PHPMailer error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send via SendGrid
     */
    private function sendViaSendGrid($to, $subject, $htmlMessage, $textMessage) {
        $sendgrid = $this->config['sendgrid'];
        
        $data = [
            'personalizations' => [
                [
                    'to' => [
                        ['email' => $to]
                    ]
                ]
            ],
            'from' => [
                'email' => $sendgrid['from_email'],
                'name' => $sendgrid['from_name']
            ],
            'subject' => $subject,
            'content' => [
                [
                    'type' => 'text/html',
                    'value' => $htmlMessage
                ]
            ]
        ];
        
        if (!empty($textMessage)) {
            $data['content'][] = [
                'type' => 'text/plain',
                'value' => $textMessage
            ];
        }
        
        $url = 'https://api.sendgrid.com/v3/mail/send';
        $headers = [
            'Authorization: Bearer ' . $sendgrid['api_key'],
            'Content-Type: application/json'
        ];
        
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => json_encode($data),
                'timeout' => 30
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            error_log("SendGrid API request failed");
            return false;
        }
        
        $httpCode = $this->getHttpResponseCode($http_response_header);
        return $httpCode >= 200 && $httpCode < 300;
    }
    
    /**
     * Send via Gmail
     */
    private function sendViaGmail($to, $subject, $htmlMessage, $textMessage) {
        $gmail = $this->config['gmail'];
        
        // Gmail uses SMTP, so we'll configure it as SMTP
        $smtpConfig = [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'encryption' => 'tls',
            'username' => $gmail['username'],
            'password' => $gmail['app_password'],
            'from_email' => $gmail['from_email'],
            'from_name' => $gmail['from_name']
        ];
        
        $this->config['smtp'] = $smtpConfig;
        return $this->sendViaSMTP($to, $subject, $htmlMessage, $textMessage);
    }
    
    /**
     * Send via Mailgun
     */
    private function sendViaMailgun($to, $subject, $htmlMessage, $textMessage) {
        $mailgun = $this->config['mailgun'];
        
        $data = [
            'from' => $mailgun['from_name'] . ' <' . $mailgun['from_email'] . '>',
            'to' => $to,
            'subject' => $subject,
            'html' => $htmlMessage
        ];
        
        if (!empty($textMessage)) {
            $data['text'] = $textMessage;
        }
        
        $url = "https://api.mailgun.net/v3/{$mailgun['domain']}/messages";
        
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => [
                    'Authorization: Basic ' . base64_encode('api:' . $mailgun['api_key']),
                    'Content-Type: application/x-www-form-urlencoded'
                ],
                'content' => http_build_query($data),
                'timeout' => 30
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            error_log("Mailgun API request failed");
            return false;
        }
        
        $httpCode = $this->getHttpResponseCode($http_response_header);
        return $httpCode >= 200 && $httpCode < 300;
    }
    
    /**
     * Send via PHP mail() function (fallback)
     */
    private function sendViaPHP($to, $subject, $htmlMessage, $textMessage) {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . ($this->config['smtp']['from_name'] ?? 'UNREConnect') . ' <' . ($this->config['smtp']['from_email'] ?? 'noreply@unreconnect.com') . '>',
            'Reply-To: ' . ($this->config['smtp']['from_email'] ?? 'noreply@unreconnect.com'),
            'X-Mailer: PHP/' . phpversion()
        ];
        
        return @mail($to, $subject, $htmlMessage, implode("\r\n", $headers));
    }
    
    /**
     * Get HTTP response code from headers
     */
    private function getHttpResponseCode($headers) {
        if (isset($headers[0])) {
            preg_match('/HTTP\/\d\.\d\s+(\d+)/', $headers[0], $matches);
            return isset($matches[1]) ? (int)$matches[1] : 0;
        }
        return 0;
    }
    
    /**
     * Check if email provider is available
     */
    public function isProviderAvailable() {
        return $this->provider !== 'none';
    }
    
    /**
     * Get current provider name
     */
    public function getCurrentProvider() {
        return $this->provider;
    }
    
    /**
     * Test email configuration
     */
    public function testConfiguration() {
        if ($this->provider === 'none') {
            return ['success' => false, 'message' => 'No email provider configured'];
        }
        
        // Send test email to admin
        $testSubject = 'UNREConnect - Email Configuration Test';
        $testMessage = '
        <html>
        <body>
            <h2>Email Configuration Test</h2>
            <p>This is a test email to verify your email configuration is working properly.</p>
            <p><strong>Provider:</strong> ' . ucfirst($this->provider) . '</p>
            <p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>
            <p>If you receive this email, your email configuration is working correctly!</p>
        </body>
        </html>';
        
        $testText = "Email Configuration Test\n\nThis is a test email to verify your email configuration is working properly.\n\nProvider: " . ucfirst($this->provider) . "\nTime: " . date('Y-m-d H:i:s') . "\n\nIf you receive this email, your email configuration is working correctly!";
        
        // Get admin email from session or config
        $adminEmail = $_SESSION['admin_email'] ?? $this->config['smtp']['from_email'] ?? 'admin@unreconnect.com';
        
        $result = $this->sendEmail($adminEmail, $testSubject, $testMessage, $testText);
        
        if ($result) {
            return ['success' => true, 'message' => 'Test email sent successfully to ' . $adminEmail];
        } else {
            return ['success' => false, 'message' => 'Failed to send test email'];
        }
    }
}
?>
