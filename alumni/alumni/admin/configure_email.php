<?php
session_start();
define('ADMIN_ACCESS', true);

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'includes/email_config.php';
require_once 'includes/email_sender.php';

$emailConfig = new EmailConfig();
$emailSender = new EmailSender();

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'save_config':
                $config = [
                    'provider' => $_POST['provider'],
                    'smtp' => [
                        'host' => $_POST['smtp_host'] ?? '',
                        'port' => (int)($_POST['smtp_port'] ?? 587),
                        'encryption' => $_POST['smtp_encryption'] ?? 'tls',
                        'username' => $_POST['smtp_username'] ?? '',
                        'password' => $_POST['smtp_password'] ?? '',
                        'from_email' => $_POST['smtp_from_email'] ?? '',
                        'from_name' => $_POST['smtp_from_name'] ?? 'UNREConnect'
                    ],
                    'sendgrid' => [
                        'api_key' => $_POST['sendgrid_api_key'] ?? '',
                        'from_email' => $_POST['sendgrid_from_email'] ?? '',
                        'from_name' => $_POST['sendgrid_from_name'] ?? 'UNREConnect'
                    ],
                    'gmail' => [
                        'username' => $_POST['gmail_username'] ?? '',
                        'app_password' => $_POST['gmail_app_password'] ?? '',
                        'from_email' => $_POST['gmail_from_email'] ?? '',
                        'from_name' => $_POST['gmail_from_name'] ?? 'UNREConnect'
                    ],
                    'mailgun' => [
                        'domain' => $_POST['mailgun_domain'] ?? '',
                        'api_key' => $_POST['mailgun_api_key'] ?? '',
                        'from_email' => $_POST['mailgun_from_email'] ?? '',
                        'from_name' => $_POST['mailgun_from_name'] ?? 'UNREConnect'
                    ]
                ];
                
                if ($emailConfig->saveConfig($config)) {
                    $message = "Email configuration saved successfully!";
                    $messageType = 'success';
                    
                    // Reload configuration
                    $emailConfig = new EmailConfig();
                    $emailSender = new EmailSender();
                } else {
                    $message = "Failed to save email configuration.";
                    $messageType = 'danger';
                }
                break;
                
            case 'test_config':
                $testResult = $emailSender->testConfiguration();
                $message = $testResult['message'];
                $messageType = $testResult['success'] ? 'success' : 'danger';
                break;
        }
    }
}

$currentConfig = $emailConfig->getConfig();
$providers = $emailConfig->getProviders();
$currentProvider = $currentConfig['provider'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configure Email Services - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .provider-section {
            display: none;
        }
        .provider-section.active {
            display: block;
        }
        .config-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .config-card.active {
            border-color: #007bff;
            box-shadow: 0 0 10px rgba(0,123,255,0.1);
        }
        .help-text {
            font-size: 0.875rem;
            color: #6c757d;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-cog"></i> Configure Email Services</h2>
                    <div>
                        <a href="email_status.php" class="btn btn-info me-2">
                            <i class="fas fa-envelope"></i> Email Status
                        </a>
                        <a href="manage_alumni.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Manage Alumni
                        </a>
                    </div>
                </div>
                
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-server"></i> Email Provider Configuration</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="save_config">
                                    
                                    <!-- Provider Selection -->
                                    <div class="mb-4">
                                        <label for="provider" class="form-label"><strong>Select Email Provider</strong></label>
                                        <select class="form-select" id="provider" name="provider" onchange="showProviderSection()">
                                            <?php foreach ($providers as $key => $name): ?>
                                                <option value="<?php echo $key; ?>" <?php echo $currentProvider === $key ? 'selected' : ''; ?>>
                                                    <?php echo $name; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="help-text">Choose the email service you want to use for sending verification emails.</div>
                                    </div>
                                    
                                    <!-- SMTP Configuration -->
                                    <div id="smtp-section" class="provider-section <?php echo $currentProvider === 'smtp' ? 'active' : ''; ?>">
                                        <h6 class="mb-3"><i class="fas fa-server"></i> SMTP Server Settings</h6>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="smtp_host" class="form-label">SMTP Host</label>
                                                <input type="text" class="form-control" id="smtp_host" name="smtp_host" 
                                                       value="<?php echo htmlspecialchars($currentConfig['smtp']['host']); ?>" required>
                                                <div class="help-text">e.g., smtp.gmail.com, smtp.sendgrid.net</div>
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label for="smtp_port" class="form-label">Port</label>
                                                <input type="number" class="form-control" id="smtp_port" name="smtp_port" 
                                                       value="<?php echo $currentConfig['smtp']['port']; ?>" required>
                                                <div class="help-text">Common: 587 (TLS), 465 (SSL)</div>
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label for="smtp_encryption" class="form-label">Encryption</label>
                                                <select class="form-select" id="smtp_encryption" name="smtp_encryption">
                                                    <option value="tls" <?php echo $currentConfig['smtp']['encryption'] === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                                    <option value="ssl" <?php echo $currentConfig['smtp']['encryption'] === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                                    <option value="none" <?php echo $currentConfig['smtp']['encryption'] === 'none' ? 'selected' : ''; ?>>None</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="smtp_username" class="form-label">Username</label>
                                                <input type="text" class="form-control" id="smtp_username" name="smtp_username" 
                                                       value="<?php echo htmlspecialchars($currentConfig['smtp']['username']); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="smtp_password" class="form-label">Password</label>
                                                <input type="password" class="form-control" id="smtp_password" name="smtp_password" 
                                                       value="<?php echo htmlspecialchars($currentConfig['smtp']['password']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="smtp_from_email" class="form-label">From Email</label>
                                                <input type="email" class="form-control" id="smtp_from_email" name="smtp_from_email" 
                                                       value="<?php echo htmlspecialchars($currentConfig['smtp']['from_email']); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="smtp_from_name" class="form-label">From Name</label>
                                                <input type="text" class="form-control" id="smtp_from_name" name="smtp_from_name" 
                                                       value="<?php echo htmlspecialchars($currentConfig['smtp']['from_name']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- SendGrid Configuration -->
                                    <div id="sendgrid-section" class="provider-section <?php echo $currentProvider === 'sendgrid' ? 'active' : ''; ?>">
                                        <h6 class="mb-3"><i class="fas fa-cloud"></i> SendGrid Configuration</h6>
                                        <div class="mb-3">
                                            <label for="sendgrid_api_key" class="form-label">API Key</label>
                                            <input type="password" class="form-control" id="sendgrid_api_key" name="sendgrid_api_key" 
                                                   value="<?php echo htmlspecialchars($currentConfig['sendgrid']['api_key']); ?>" required>
                                            <div class="help-text">Get your API key from SendGrid dashboard</div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="sendgrid_from_email" class="form-label">From Email</label>
                                                <input type="email" class="form-control" id="sendgrid_from_email" name="sendgrid_from_email" 
                                                       value="<?php echo htmlspecialchars($currentConfig['sendgrid']['from_email']); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="sendgrid_from_name" class="form-label">From Name</label>
                                                <input type="text" class="form-control" id="sendgrid_from_name" name="sendgrid_from_name" 
                                                       value="<?php echo htmlspecialchars($currentConfig['sendgrid']['from_name']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Gmail Configuration -->
                                    <div id="gmail-section" class="provider-section <?php echo $currentProvider === 'gmail' ? 'active' : ''; ?>">
                                        <h6 class="mb-3"><i class="fas fa-envelope"></i> Gmail Configuration</h6>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle"></i>
                                            <strong>Note:</strong> For Gmail, you need to use an App Password, not your regular password. 
                                            <a href="https://support.google.com/accounts/answer/185833" target="_blank">Learn how to create an App Password</a>
                                        </div>
                                        <div class="mb-3">
                                            <label for="gmail_username" class="form-label">Gmail Address</label>
                                            <input type="email" class="form-control" id="gmail_username" name="gmail_username" 
                                                   value="<?php echo htmlspecialchars($currentConfig['gmail']['username']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="gmail_app_password" class="form-label">App Password</label>
                                            <input type="password" class="form-control" id="gmail_app_password" name="gmail_app_password" 
                                                   value="<?php echo htmlspecialchars($currentConfig['gmail']['app_password']); ?>" required>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="gmail_from_email" class="form-label">From Email</label>
                                                <input type="email" class="form-control" id="gmail_from_email" name="gmail_from_email" 
                                                       value="<?php echo htmlspecialchars($currentConfig['gmail']['from_email']); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="gmail_from_name" class="form-label">From Name</label>
                                                <input type="text" class="form-control" id="gmail_from_name" name="gmail_from_name" 
                                                   value="<?php echo htmlspecialchars($currentConfig['gmail']['from_name']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Mailgun Configuration -->
                                    <div id="mailgun-section" class="provider-section <?php echo $currentProvider === 'mailgun' ? 'active' : ''; ?>">
                                        <h6 class="mb-3"><i class="fas fa-shield-alt"></i> Mailgun Configuration</h6>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="mailgun_domain" class="form-label">Domain</label>
                                                <input type="text" class="form-control" id="mailgun_domain" name="mailgun_domain" 
                                                       value="<?php echo htmlspecialchars($currentConfig['mailgun']['domain']); ?>" required>
                                                <div class="help-text">e.g., mg.yourdomain.com</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="mailgun_api_key" class="form-label">API Key</label>
                                                <input type="password" class="form-control" id="mailgun_api_key" name="mailgun_api_key" 
                                                       value="<?php echo htmlspecialchars($currentConfig['mailgun']['api_key']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="mailgun_from_email" class="form-label">From Email</label>
                                                <input type="email" class="form-control" id="mailgun_from_email" name="mailgun_from_email" 
                                                       value="<?php echo htmlspecialchars($currentConfig['mailgun']['from_email']); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="mailgun_from_name" class="form-label">From Name</label>
                                                <input type="text" class="form-control" id="mailgun_from_name" name="mailgun_from_name" 
                                                   value="<?php echo htmlspecialchars($currentConfig['mailgun']['from_name']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Save Configuration
                                        </button>
                                        <button type="button" class="btn btn-info" onclick="testConfiguration()">
                                            <i class="fas fa-paper-plane"></i> Test Configuration
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-info-circle"></i> Configuration Help</h6>
                            </div>
                            <div class="card-body">
                                <div id="help-content">
                                    <h6>Quick Setup Guide</h6>
                                    <p><strong>Gmail (Recommended for testing):</strong></p>
                                    <ol>
                                        <li>Enable 2-factor authentication</li>
                                        <li>Generate an App Password</li>
                                        <li>Use your Gmail address and App Password</li>
                                    </ol>
                                    
                                    <p><strong>SendGrid:</strong></p>
                                    <ol>
                                        <li>Create a SendGrid account</li>
                                        <li>Verify your sender email</li>
                                        <li>Get your API key</li>
                                    </ol>
                                    
                                    <p><strong>Custom SMTP:</strong></p>
                                    <ol>
                                        <li>Get SMTP details from your hosting provider</li>
                                        <li>Use the provided host, port, and credentials</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-cog"></i> Current Status</h6>
                            </div>
                            <div class="card-body">
                                <p><strong>Provider:</strong> <?php echo ucfirst($currentProvider); ?></p>
                                <p><strong>Status:</strong> 
                                    <?php if ($emailSender->isProviderAvailable()): ?>
                                        <span class="badge bg-success">Configured</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Not Configured</span>
                                    <?php endif; ?>
                                </p>
                                
                                <?php if ($emailSender->isProviderAvailable()): ?>
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle"></i>
                                        Email service is configured and ready to use.
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        No email provider configured. Verification emails will not be sent.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showProviderSection() {
            const provider = document.getElementById('provider').value;
            const sections = document.querySelectorAll('.provider-section');
            
            sections.forEach(section => {
                section.classList.remove('active');
            });
            
            if (provider !== 'none') {
                const activeSection = document.getElementById(provider + '-section');
                if (activeSection) {
                    activeSection.classList.add('active');
                }
            }
        }
        
        function testConfiguration() {
            if (confirm('This will send a test email to verify your configuration. Continue?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="test_config">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            showProviderSection();
        });
    </script>
</body>
</html>
