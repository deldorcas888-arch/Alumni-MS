<?php
// Prevent session fixation
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'use_strict_mode' => true,
        'cookie_samesite' => 'Strict',
        'name' => 'ALUMNI_SESSID' // Use a custom session name
    ]);
}

include './admin/db_connect.php';

// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Check for remember me cookie
if (isset($_COOKIE['remember_me']) && !isset($_SESSION['alumni_id'])) {
    $token = $_COOKIE['remember_me'];
    
    // Verify token format before database query
    if (preg_match('/^[a-f0-9]{64}$/', $token)) {
        $query = $conn->prepare("SELECT u.*, ab.alumnus_bio_id FROM users u 
                               INNER JOIN user_tokens ut ON u.users_id = ut.user_id 
                               INNER JOIN alumnus_bio ab ON u.users_id = ab.users_id
                               WHERE ut.token = ? AND ut.expires > NOW()
                               AND u.role = 'alumnus' AND u.account_status = 'Approved' 
                               AND ab.status = 1 LIMIT 1");
        $query->bind_param("s", $token);
        $query->execute();
        $result = $query->get_result();
        
        if ($result->num_rows === 1) {
            $alumni = $result->fetch_assoc();
            
            // Regenerate session ID on authentication
            session_regenerate_id(true);
            
            $_SESSION = [];
            $_SESSION['alumni_id'] = $alumni['users_id'];
            $_SESSION['alumni_bio_id'] = $alumni['alumnus_bio_id'];
            $_SESSION['alumni_name'] = $alumni['firstname'] . ' ' . $alumni['lastname'];
            $_SESSION['alumni_email'] = $alumni['email'];
            $_SESSION['alumni_role'] = $alumni['role'];
            $_SESSION['last_activity'] = time();
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
            
            // Set secure, HTTP-only cookie for remember me
            setcookie(
                'remember_me',
                $token,
                [
                    'expires' => time() + (86400 * 30), // 30 days
                    'path' => '/',
                    'domain' => '',
                    'secure' => isset($_SERVER['HTTPS']),
                    'httponly' => true,
                    'samesite' => 'Strict'
                ]
            );
            
            // Log successful login
            logLoginAttempt($alumni['email'], true, 'Remember me token', $conn);
            
            // Redirect to homepage.php if logged in via remember me
            header("Location: pages/homepage.php");
            exit;
        } else {
            // Clear invalid remember me cookie
            setcookie('remember_me', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => isset($_SERVER['HTTPS']),
                'httponly' => true
            ]);
        }
    } else {
        // Clear invalid token format
        setcookie('remember_me', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true
        ]);
    }
}

// Check if user is already logged in with a valid session
$isLoggedIn = false;
if (isset($_SESSION['alumni_id'])) {
    // Verify session is still valid
    if (verifySession()) {
        $isLoggedIn = true;
        // If session is valid, redirect to homepage.php
        header("Location: pages/template.php");
        exit;
    } else {
        // If session is invalid, clear session and show login form
        session_unset();
        session_destroy();
        // Clear remember me cookie if exists
        if (isset($_COOKIE['remember_me'])) {
            setcookie('remember_me', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
        }
    }
}

// Check for brute force attempts
if (checkBruteForce($_SERVER['REMOTE_ADDR'], $conn)) {
    $login_error = 'Too many failed login attempts. Please try again later.';
    http_response_code(429); // Too Many Requests
}

$login_error = '';

/**
 * Check for brute force attempts
 */
function checkBruteForce($ip, $conn) {
    try {
        // First check if the table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'login_attempts'");
        if ($tableCheck->num_rows === 0) {
            // Table doesn't exist, create it
            $createTable = "CREATE TABLE IF NOT EXISTS `login_attempts` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `email` varchar(255) NOT NULL,
                `ip_address` varchar(45) NOT NULL,
                `user_agent` text NOT NULL,
                `success` tinyint(1) NOT NULL DEFAULT 0,
                `attempt_time` datetime NOT NULL,
                `method` varchar(50) DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `ip_address` (`ip_address`),
                KEY `email` (`email`),
                KEY `attempt_time` (`attempt_time`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            
            if (!$conn->query($createTable)) {
                error_log("Failed to create login_attempts table: " . $conn->error);
                return false; // Don't block login if we can't create the table
            }
        }
        
        // Delete attempts older than 15 minutes
        $timeAgo = date('Y-m-d H:i:s', strtotime('-15 minutes'));
        $delete = $conn->prepare("DELETE FROM login_attempts WHERE attempt_time < ?");
        if ($delete) {
            $delete->bind_param("s", $timeAgo);
            $delete->execute();
        }
        
        // Check if there have been more than 5 failed attempts
        $query = $conn->prepare("SELECT COUNT(*) as attempts FROM login_attempts WHERE ip_address = ? AND success = 0 AND attempt_time > ?");
        if ($query) {
            $timeLimit = date('Y-m-d H:i:s', strtotime('-15 minutes'));
            $query->bind_param("ss", $ip, $timeLimit);
            $query->execute();
            $result = $query->get_result()->fetch_assoc();
            return ($result['attempts'] >= 5);
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Error in checkBruteForce: " . $e->getMessage());
        return false; // Don't block login if there's an error
    }
}

/**
 * Log login attempts
 */
function logLoginAttempt($email, $success, $method, $conn) {
    try {
        // First check if the table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'login_attempts'");
        if ($tableCheck->num_rows === 0) {
            // Table doesn't exist, create it
            $createTable = "CREATE TABLE IF NOT EXISTS `login_attempts` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `email` varchar(255) NOT NULL,
                `ip_address` varchar(45) NOT NULL,
                `user_agent` text NOT NULL,
                `success` tinyint(1) NOT NULL DEFAULT 0,
                `attempt_time` datetime NOT NULL,
                `method` varchar(50) DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `ip_address` (`ip_address`),
                KEY `email` (`email`),
                KEY `attempt_time` (`attempt_time`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            
            if (!$conn->query($createTable)) {
                error_log("Failed to create login_attempts table: " . $conn->error);
                return false;
            }
        }
        
        $ip = $_SERVER['REMOTE_ADDR'];
        $userAgent = $_SERVER['HTTP_USER_AGENT'];
        $success = $success ? 1 : 0;
        
        $stmt = $conn->prepare("INSERT INTO login_attempts (email, ip_address, user_agent, success, attempt_time, method) VALUES (?, ?, ?, ?, NOW(), ?)");
        if ($stmt) {
            $stmt->bind_param("sssis", $email, $ip, $userAgent, $success, $method);
            return $stmt->execute();
        }
        return false;
    } catch (Exception $e) {
        error_log("Error in logLoginAttempt: " . $e->getMessage());
        return false;
    }
}

/**
 * Verify session validity
 */
function verifySession() {
    // Check if session has expired (30 minutes of inactivity)
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        return false;
    }
    
    // Check if user agent has changed
    if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
        return false;
    }
    
    // Check if IP address has changed (optional, can be problematic with mobile networks)
    if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        return false;
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
    
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if ($email === '' || $password === '') {
        $login_error = 'Please enter both email and password.';
    } else {
        // Query users table with join to alumnus_bio to check both account status and verification
        $query = $conn->prepare("
            SELECT u.*, ab.alumnus_bio_id, ab.status as verification_status 
            FROM users u 
            INNER JOIN alumnus_bio ab ON ab.users_id = u.users_id 
            WHERE u.email = ? 
            AND u.role = 'alumnus' 
            AND u.account_status = 'Approved' 
            AND ab.status = 1 
            LIMIT 1
        ");
        $query->bind_param("s", $email);
        $query->execute();
        $result = $query->get_result();

        if ($result->num_rows === 1) {
            $alumni = $result->fetch_assoc();
            if (password_verify($password, $alumni['password'])) {
                $_SESSION['alumni_id'] = $alumni['users_id'];
                $_SESSION['alumni_bio_id'] = $alumni['alumnus_bio_id'];
                $_SESSION['alumni_name'] = $alumni['firstname'] . ' ' . $alumni['lastname'];
                $_SESSION['alumni_email'] = $alumni['email'];
                $_SESSION['alumni_role'] = $alumni['role'];
                
                // Handle remember me functionality
                if (isset($_POST['remember'])) {
                    $token = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
                    
                    // Delete any existing tokens for this user
                    $delete = $conn->prepare("DELETE FROM user_tokens WHERE user_id = ?");
                    $delete->bind_param("i", $alumni['users_id']);
                    $delete->execute();
                    
                    // Insert new token
                    $insert = $conn->prepare("INSERT INTO user_tokens (user_id, token, expires) VALUES (?, ?, ?)");
                    $insert->bind_param("iss", $alumni['users_id'], $token, $expires);
                    $insert->execute();
                    
                    // Set cookie
                    setcookie('remember_me', $token, strtotime('+30 days'), '/', '', true, true);
                }
                
                // Redirect to the requested page or dashboard
                $redirect_url = isset($_POST['redirect']) ? $_POST['redirect'] : 'pages/homepage.php';
                if (empty($redirect_url) || $redirect_url === 'alumni_login.php') {
                    $redirect_url = 'pages/homepage.php';
                }
                
                // Clear any stored redirect URL from session
                if (isset($_SESSION['redirect_url'])) {
                    unset($_SESSION['redirect_url']);
                }
                
                header("Location: $redirect_url");
                exit;
            } else {
                // Check if user exists but is not verified/approved
                $checkQuery = $conn->prepare("
                    SELECT u.account_status, ab.status as verification_status 
                    FROM users u 
                    LEFT JOIN alumnus_bio ab ON ab.users_id = u.users_id 
                    WHERE u.email = ? AND u.role = 'alumnus' 
                    LIMIT 1
                ");
                $checkQuery->bind_param("s", $email);
                $checkQuery->execute();
                $checkResult = $checkQuery->get_result();
                
                if ($checkResult->num_rows === 1) {
                    $userStatus = $checkResult->fetch_assoc();
                    if ($userStatus['account_status'] === 'Pending') {
                        $login_error = 'Your account is pending approval. Please wait for admin verification.';
                    } elseif ($userStatus['verification_status'] == 0) {
                        $login_error = 'Your alumni status is pending verification. Please contact the administrator.';
                    } else {
                        $login_error = 'Invalid email or password.';
                    }
                } else {
                    $login_error = 'Invalid email or password.';
                }
            }
        } else {
            // Check if user exists but is not verified/approved
            $checkQuery = $conn->prepare("
                SELECT u.account_status, ab.status as verification_status 
                FROM users u 
                LEFT JOIN alumnus_bio ab ON ab.users_id = u.users_id 
                WHERE u.email = ? AND u.role = 'alumnus' 
                LIMIT 1
            ");
            $checkQuery->bind_param("s", $email);
            $checkQuery->execute();
            $checkResult = $checkQuery->get_result();
            
            if ($checkResult->num_rows === 1) {
                $userStatus = $checkResult->fetch_assoc();
                if ($userStatus['account_status'] === 'Pending') {
                    $login_error = 'Your account is pending approval. Please wait for admin verification.';
                } elseif ($userStatus['verification_status'] == 0) {
                    $login_error = 'Your alumni status is pending verification. Please contact the administrator.';
                } else {
                    $login_error = 'Invalid email or password.';
                }
            } else {
                $login_error = 'Invalid email or password.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Alumni Login | UNREConnect</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />

    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    
    <!-- Custom CSS -->
    <style>
        .toggle-password {
            cursor: pointer;
        }
        .toggle-password:hover {
            background-color: #f8f9fa;
        }
        .login-card {
            max-width: 400px;
            margin: 2rem auto;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
            background: white;
        }
        .btn-unre-green {
            background-color: #004d25;
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 5px;
            transition: background-color 0.3s;
        }
        .btn-unre-green:hover {
            background-color: #003d1e;
            color: white;
        }
        .form-control:focus {
            border-color: #004d25;
            box-shadow: 0 0 0 0.25rem rgba(0, 77, 37, 0.25);
        }
    </style>

    <style>
        body {
            background-color: #e9f5ec;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
        }
        /* Navigation bar styles (like index.php) */
        nav.navbar {
            background-color: #004d25;
            padding: 0.5rem 1rem;
            font-weight: 600;
        }
        nav.navbar .navbar-brand,
        nav.navbar .nav-link {
            color: #fff;
            transition: color 0.3s ease;
        }
        nav.navbar .nav-link:hover,
        nav.navbar .nav-link.active {
            color: #ffd700; /* gold highlight */
        }
        nav.navbar .navbar-brand:hover {
            color: #ffd700;
        }
        main {
            flex-grow: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .login-card {
            max-width: 400px;
            width: 100%;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.1);
            padding: 2.5rem 2rem;
        }
        .login-card h2 {
            color: #004d25;
            font-weight: 700;
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .btn-unre-green {
            background-color: #004d25;
            border-color: #004d25;
        }
        .btn-unre-green:hover,
        .btn-unre-green:focus {
            background-color: #003818;
            border-color: #003818;
        }
        a {
            color: #004d25;
            text-decoration: none;
            font-weight: 600;
        }
        a:hover {
            text-decoration: underline;
            color: #003818;
        }
        .form-label span.text-danger {
            font-weight: 700;
        }
        .alert {
            font-size: 0.95rem;
        }
    </style>
</head>
<body>

    <!-- Navigation bar like index.php -->
    <nav class="navbar navbar-expand-lg">
      <div class="container">
        <a class="navbar-brand" href="index.php">UNREConnect</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
          aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon" style="color:#fff;"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
            <li class="nav-item"><a class="nav-link" href="pages/about.php">About</a></li>
            <li class="nav-item"><a class="nav-link" href="pages/alumni.php">Alumni</a></li>
            <li class="nav-item"><a class="nav-link" href="pages/contact.php">Contact</a></li>
            <li class="nav-item"><a class="nav-link active" href="alumni_login.php">Alumni Login</a></li>
            <li class="nav-item"><a class="nav-link" href="admin/admin_login.php">Admin Login</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <main>
        <div class="login-card shadow-sm">
            <h2><i class="fas fa-user-graduate me-2"></i>Alumni Login</h2>

            <?php if ($login_error): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($login_error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="alumni_login.php" novalidate>
                <?php if (isset($_GET['redirect'])): ?>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($_GET['redirect']) ?>">
                <?php endif; ?>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email address <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" id="email" name="email" class="form-control" 
                               placeholder="Enter your email" required autofocus 
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" id="password" name="password" class="form-control" 
                               placeholder="Enter your password" required />
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                    <label class="form-check-label" for="remember">Remember me</label>
                    <a href="forgot_password.php" class="float-end">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-unre-green w-100 fw-semibold mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Log In
                </button>
                <div class="text-center">
                    <p class="mb-0">Don't have an account? <a href="pages/signup.php">Sign up</a></p>
                </div>
            </form>

            <div class="mt-4 text-center">
                <small>Don't have an account? 
                    <a href="./pages/signup.php" target="_blank">Sign up</a>
                </small>
            </div>
        </div>
    </main>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="assets/js/login.js"></script>

</body>
</html>
