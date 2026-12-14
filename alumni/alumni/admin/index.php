<?php
session_start();
define('ADMIN_ACCESS', true);

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';

// Get statistics
$stats = [];

// Total alumni
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'alumnus'");
$stats['total_alumni'] = $result ? $result->fetch_assoc()['total'] : 0;

// Pending approval
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'alumnus' AND account_status = 'Pending'");
$stats['pending_approval'] = $result ? $result->fetch_assoc()['total'] : 0;

// Approved but not verified
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'alumnus' AND account_status = 'Approved' AND email_verified = 0");
$stats['pending_verification'] = $result ? $result->fetch_assoc()['total'] : 0;

// Fully verified
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'alumnus' AND account_status = 'Approved' AND email_verified = 1");
$stats['verified'] = $result ? $result->fetch_assoc()['total'] : 0;

// Recent registrations (last 7 days)
$result = $conn->query("
    SELECT COUNT(*) as total FROM users 
    WHERE role = 'alumnus' 
    AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$stats['recent_registrations'] = $result ? $result->fetch_assoc()['total'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | UNREConnect</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        
        .quick-action-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }
        
        .quick-action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .welcome-section {
            background: linear-gradient(135deg, #004d25 0%, #003818 100%);
            color: white;
            border-radius: 20px;
            padding: 2rem;
        }
    </style>
</head>
<body class="bg-light">
    <?php include 'includes/nav.php'; ?>
    
    <div class="container-fluid py-4">
        <!-- Welcome Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="welcome-section">
                    <h2 class="mb-2">
                        <i class="fas fa-tachometer-alt me-3"></i>
                        Welcome back, <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Administrator') ?>!
                    </h2>
                    <p class="mb-0 opacity-75">Here's what's happening with the alumni system today.</p>
                </div>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card stat-card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-1"><?= $stats['total_alumni'] ?></h3>
                                <p class="mb-0">Total Alumni</p>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card stat-card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-1"><?= $stats['pending_approval'] ?></h3>
                                <p class="mb-0">Pending Approval</p>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card stat-card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-1"><?= $stats['pending_verification'] ?></h3>
                                <p class="mb-0">Pending Verification</p>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card stat-card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-1"><?= $stats['verified'] ?></h3>
                                <p class="mb-0">Verified Accounts</p>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-12">
                <h4 class="mb-3">
                    <i class="fas fa-bolt me-2"></i>Quick Actions
                </h4>
            </div>
        </div>
        
        <div class="row">
            <div class="col-xl-4 col-md-6 mb-3">
                <div class="card quick-action-card">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-users text-primary" style="font-size: 3rem;"></i>
                        </div>
                        <h5 class="card-title">Manage Alumni</h5>
                        <p class="card-text">Approve, reject, and manage alumni account registrations.</p>
                        <a href="manage_alumni.php" class="btn btn-primary">
                            <i class="fas fa-arrow-right me-2"></i>Go to Management
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-4 col-md-6 mb-3">
                <div class="card quick-action-card">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-calendar text-success" style="font-size: 3rem;"></i>
                        </div>
                        <h5 class="card-title">Manage Events</h5>
                        <p class="card-text">Create and manage alumni events and activities.</p>
                        <a href="events.php" class="btn btn-success">
                            <i class="fas fa-arrow-right me-2"></i>Manage Events
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-4 col-md-6 mb-3">
                <div class="card quick-action-card">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-chart-bar text-info" style="font-size: 3rem;"></i>
                        </div>
                        <h5 class="card-title">View Reports</h5>
                        <p class="card-text">Generate reports and view system analytics.</p>
                        <a href="reports.php" class="btn btn-info">
                            <i class="fas fa-arrow-right me-2"></i>View Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i>Recent Activity
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Recent Registrations</h6>
                                <p class="text-muted">
                                    <?= $stats['recent_registrations'] ?> new alumni registrations in the last 7 days
                                </p>
                            </div>
                            <div class="col-md-6">
                                <h6>System Status</h6>
                                <p class="text-muted">
                                    <?php if ($stats['pending_approval'] > 0): ?>
                                        <span class="text-warning">
                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                            <?= $stats['pending_approval'] ?> accounts need approval
                                        </span>
                                    <?php else: ?>
                                        <span class="text-success">
                                            <i class="fas fa-check-circle me-1"></i>
                                            All pending accounts have been processed
                                        </span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

