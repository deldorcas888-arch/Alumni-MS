<?php
/**
 * Email Configuration System
 * Supports multiple email providers with easy configuration
 */

// Prevent direct access
if (!defined('ADMIN_ACCESS')) {
    die('Direct access not allowed');
}

class EmailConfig {
    private $configFile;
    private $config;
    
    public function __construct() {
        $this->configFile = __DIR__ . '/../config/email_config.json';
        $this->loadConfig();
    }
    
    /**
     * Load email configuration from file
     */
    private function loadConfig() {
        if (file_exists($this->configFile)) {
            $configData = file_get_contents($this->configFile);
            $this->config = json_decode($configData, true) ?: [];
        } else {
            $this->config = $this->getDefaultConfig();
        }
    }
    
    /**
     * Get default email configuration
     */
    private function getDefaultConfig() {
        return [
            'provider' => 'none',
            'smtp' => [
                'host' => '',
                'port' => 587,
                'encryption' => 'tls',
                'username' => '',
                'password' => '',
                'from_email' => '',
                'from_name' => 'UNREConnect'
            ],
            'sendgrid' => [
                'api_key' => '',
                'from_email' => '',
                'from_name' => 'UNREConnect'
            ],
            'gmail' => [
                'username' => '',
                'password' => '',
                'app_password' => '',
                'from_email' => '',
                'from_name' => 'UNREConnect'
            ],
            'mailgun' => [
                'domain' => '',
                'api_key' => '',
                'from_email' => '',
                'from_name' => 'UNREConnect'
            ]
        ];
    }
    
    /**
     * Save email configuration
     */
    public function saveConfig($config) {
        // Ensure config directory exists
        $configDir = dirname($this->configFile);
        if (!is_dir($configDir)) {
            mkdir($configDir, 0755, true);
        }
        
        $this->config = array_merge($this->getDefaultConfig(), $config);
        
        if (file_put_contents($this->configFile, json_encode($this->config, JSON_PRETTY_PRINT))) {
            return true;
        }
        return false;
    }
    
    /**
     * Get current configuration
     */
    public function getConfig() {
        return $this->config;
    }
    
    /**
     * Test email configuration
     */
    public function testConfig($provider = null) {
        $provider = $provider ?: $this->config['provider'];
        
        switch ($provider) {
            case 'smtp':
                return $this->testSMTP();
            case 'sendgrid':
                return $this->testSendGrid();
            case 'gmail':
                return $this->testGmail();
            case 'mailgun':
                return $this->testMailgun();
            default:
                return ['success' => false, 'message' => 'No email provider configured'];
        }
    }
    
    /**
     * Test SMTP configuration
     */
    private function testSMTP() {
        $smtp = $this->config['smtp'];
        
        if (empty($smtp['host']) || empty($smtp['username']) || empty($smtp['password'])) {
            return ['success' => false, 'message' => 'SMTP configuration incomplete'];
        }
        
        try {
            // Test connection using PHPMailer if available, otherwise use basic socket test
            if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                return $this->testSMTPWithPHPMailer();
            } else {
                return $this->testSMTPBasic($smtp);
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'SMTP test failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Basic SMTP connection test
     */
    private function testSMTPBasic($smtp) {
        $host = $smtp['host'];
        $port = $smtp['port'];
        
        $socket = @fsockopen($host, $port, $errno, $errstr, 10);
        
        if (!$socket) {
            return ['success' => false, 'message' => "Cannot connect to $host:$port - $errstr ($errno)"];
        }
        
        fclose($socket);
        return ['success' => true, 'message' => "SMTP connection successful to $host:$port"];
    }
    
    /**
     * Test SendGrid configuration
     */
    private function testSendGrid() {
        $sendgrid = $this->config['sendgrid'];
        
        if (empty($sendgrid['api_key']) || empty($sendgrid['from_email'])) {
            return ['success' => false, 'message' => 'SendGrid configuration incomplete'];
        }
        
        // Test API key validity by making a simple request
        $url = 'https://api.sendgrid.com/v3/user/profile';
        $headers = [
            'Authorization: Bearer ' . $sendgrid['api_key'],
            'Content-Type: application/json'
        ];
        
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => 10
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            return ['success' => false, 'message' => 'SendGrid API connection failed'];
        }
        
        $data = json_decode($response, true);
        if (isset($data['email'])) {
            return ['success' => true, 'message' => 'SendGrid API key valid - Connected as ' . $data['email']];
        } else {
            return ['success' => false, 'message' => 'SendGrid API key invalid'];
        }
    }
    
    /**
     * Test Gmail configuration
     */
    private function testGmail() {
        $gmail = $this->config['gmail'];
        
        if (empty($gmail['username']) || empty($gmail['app_password'])) {
            return ['success' => false, 'message' => 'Gmail configuration incomplete'];
        }
        
        // Test Gmail SMTP connection
        $smtpConfig = [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'encryption' => 'tls',
            'username' => $gmail['username'],
            'password' => $gmail['app_password']
        ];
        
        $this->config['smtp'] = $smtpConfig;
        return $this->testSMTPBasic($smtpConfig);
    }
    
    /**
     * Test Mailgun configuration
     */
    private function testMailgun() {
        $mailgun = $this->config['mailgun'];
        
        if (empty($mailgun['api_key']) || empty($mailgun['domain'])) {
            return ['success' => false, 'message' => 'Mailgun configuration incomplete'];
        }
        
        // Test API key validity
        $url = "https://api.mailgun.net/v3/domains/{$mailgun['domain']}";
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => [
                    'Authorization: Basic ' . base64_encode('api:' . $mailgun['api_key']),
                    'Content-Type: application/json'
                ],
                'timeout' => 10
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            return ['success' => false, 'message' => 'Mailgun API connection failed'];
        }
        
        $data = json_decode($response, true);
        if (isset($data['domain'])) {
            return ['success' => true, 'message' => 'Mailgun API key valid - Domain: ' . $data['domain']['name']];
        } else {
            return ['success' => false, 'message' => 'Mailgun API key invalid'];
        }
    }
    
    /**
     * Get available email providers
     */
    public function getProviders() {
        return [
            'none' => 'No Email Service',
            'smtp' => 'Custom SMTP Server',
            'sendgrid' => 'SendGrid',
            'gmail' => 'Gmail',
            'mailgun' => 'Mailgun'
        ];
    }
    
    /**
     * Get provider configuration fields
     */
    public function getProviderFields($provider) {
        $fields = [
            'smtp' => [
                'host' => ['type' => 'text', 'label' => 'SMTP Host', 'required' => true],
                'port' => ['type' => 'number', 'label' => 'Port', 'required' => true, 'default' => 587],
                'encryption' => ['type' => 'select', 'label' => 'Encryption', 'options' => ['tls', 'ssl', 'none'], 'required' => true],
                'username' => ['type' => 'text', 'label' => 'Username', 'required' => true],
                'password' => ['type' => 'password', 'label' => 'Password', 'required' => true],
                'from_email' => ['type' => 'email', 'label' => 'From Email', 'required' => true],
                'from_name' => ['type' => 'text', 'label' => 'From Name', 'required' => false]
            ],
            'sendgrid' => [
                'api_key' => ['type' => 'password', 'label' => 'API Key', 'required' => true],
                'from_email' => ['type' => 'email', 'label' => 'From Email', 'required' => true],
                'from_name' => ['type' => 'text', 'label' => 'From Name', 'required' => false]
            ],
            'gmail' => [
                'username' => ['type' => 'email', 'label' => 'Gmail Address', 'required' => true],
                'app_password' => ['type' => 'password', 'label' => 'App Password', 'required' => true],
                'from_email' => ['type' => 'email', 'label' => 'From Email', 'required' => true],
                'from_name' => ['type' => 'text', 'label' => 'From Name', 'required' => false]
            ],
            'mailgun' => [
                'domain' => ['type' => 'text', 'label' => 'Domain', 'required' => true],
                'api_key' => ['type' => 'password', 'label' => 'API Key', 'required' => true],
                'from_email' => ['type' => 'email', 'label' => 'From Email', 'required' => true],
                'from_name' => ['type' => 'text', 'label' => 'From Name', 'required' => false]
            ]
        ];
        
        return $fields[$provider] ?? [];
    }
}

// Initialize email config
$emailConfig = new EmailConfig();
?>
