<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Include database connection with error handling
$db_connect_path = __DIR__ . '/../admin/db_connect.php';
if (!file_exists($db_connect_path)) {
    die("Error: Database connection file not found at: " . $db_connect_path);
}

require_once $db_connect_path;

// Check if connection was successful
if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed: " . ($conn->connect_error ?? "No connection"));
}

$error = '';
$success = '';

// PROCESS FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    echo "<div class='alert alert-info'>Debug: Form submitted! Processing registration...</div>";
    // Validate required fields (using exact database column names)
    $required_fields = ['firstname', 'lastname', 'gender', 'dob', 'contact', 'address', 'email', 'username', 'password', 'batch', 'courses_id'];
    $missing_fields = [];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $missing_fields[] = ucfirst(str_replace('_', ' ', $field));
        }
    }
    
    if (!empty($missing_fields)) {
        $error = 'Please fill in all required fields: ' . implode(', ', $missing_fields);
    } else {
        // Sanitize inputs
        $firstname = trim($_POST['firstname']);
        $middlename = trim($_POST['middlename'] ?? '');
        $lastname = trim($_POST['lastname']);
        $gender = $_POST['gender'];
        $dob = $_POST['dob'];
        $contact = trim($_POST['contact']);
        $address = trim($_POST['address']);
        $email = trim($_POST['email']);
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $batch = (int)$_POST['batch'];
        $courses_id = (int)$_POST['courses_id'];
        
        // Debug: Show received data
        echo "<div class='alert alert-info'>Debug: Received data - Email: " . htmlspecialchars($email) . ", Username: " . htmlspecialchars($username) . "</div>";
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        }
        // Validate password length
        elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        }
        // Check if email or username already exists
        else {
            $checkStmt = $conn->prepare("SELECT users_id FROM users WHERE email = ? OR username = ?");
            $checkStmt->bind_param("ss", $email, $username);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows > 0) {
                $error = 'Email or username already exists. Please choose different ones.';
            } else {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                                 try {
                     // Debug: Log the data being inserted
                     error_log("Attempting registration for: " . $email . " (username: " . $username . ")");
                     
                     // Additional debugging - show what we're trying to insert
                     echo "<div class='alert alert-info'>Debug: Attempting to insert user with email: " . htmlspecialchars($email) . "</div>";
                    
                    // Check if users table exists and has correct structure
                    $checkTable = $conn->query("SHOW TABLES LIKE 'users'");
                    if ($checkTable->num_rows == 0) {
                        throw new Exception("Users table does not exist. Please contact administrator.");
                    }
                    
                    // Check if alumnus_bio table exists
                    $checkBioTable = $conn->query("SHOW TABLES LIKE 'alumnus_bio'");
                    if ($checkBioTable->num_rows == 0) {
                        throw new Exception("Alumnus_bio table does not exist. Please contact administrator.");
                    }
                    
                    // Check table structure
                    $usersColumns = $conn->query("SHOW COLUMNS FROM users");
                    $bioColumns = $conn->query("SHOW COLUMNS FROM alumnus_bio");
                    
                    if (!$usersColumns || !$bioColumns) {
                        throw new Exception("Unable to verify table structure. Please contact administrator.");
                    }
                    
                    $conn->begin_transaction();
                    
                    // Insert into users table (all personal info goes here based on your schema)
                    $userStmt = $conn->prepare("
                        INSERT INTO users (firstname, middlename, lastname, gender, dob, contact, address, email, username, password, role, account_status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'alumnus', 'Pending')
                    ");
                    
                    if (!$userStmt) {
                        throw new Exception("Prepare failed for users table: " . $conn->error);
                    }
                    
                    $userStmt->bind_param("ssssssssss", $firstname, $middlename, $lastname, $gender, $dob, $contact, $address, $email, $username, $hashedPassword);
                    
                                         if (!$userStmt->execute()) {
                         throw new Exception("Execute failed for users table: " . $userStmt->error);
                     }
                     
                     $users_id = $conn->insert_id;
                     error_log("User inserted with ID: " . $users_id);
                     echo "<div class='alert alert-success'>Debug: User inserted successfully with ID: " . $users_id . "</div>";
                    
                    // Insert into alumnus_bio table (only batch, courses_id, and status)
                    $bioStmt = $conn->prepare("
                        INSERT INTO alumnus_bio (users_id, batch, courses_id, status) 
                        VALUES (?, ?, ?, 0)
                    ");
                    
                    if (!$bioStmt) {
                        throw new Exception("Prepare failed for alumnus_bio table: " . $conn->error);
                    }
                    
                    $bioStmt->bind_param("iii", $users_id, $batch, $courses_id);
                    
                    if (!$bioStmt->execute()) {
                        throw new Exception("Execute failed for alumnus_bio table: " . $bioStmt->error);
                    }
                    
                    error_log("Alumni bio inserted successfully");
                    
                                         // Create email verification record
                     $verificationToken = bin2hex(random_bytes(32));
                     $expiryTime = date('Y-m-d H:i:s', strtotime('+24 hours'));
                     
                     $verificationStmt = $conn->prepare("
                         INSERT INTO email_verifications (users_id, email, verification_token, expires_at) 
                         VALUES (?, ?, ?, ?)
                     ");
                     
                     if (!$verificationStmt) {
                         throw new Exception("Failed to create verification record: " . $conn->error);
                     }
                     
                     $verificationStmt->bind_param("isss", $users_id, $email, $verificationToken, $expiryTime);
                     
                     if (!$verificationStmt->execute()) {
                         throw new Exception("Failed to insert verification record: " . $verificationStmt->error);
                     }
                     
                     $conn->commit();
                     error_log("Transaction committed successfully with verification record");
                     echo "<div class='alert alert-success'>Debug: Transaction committed successfully with verification record!</div>";
                     
                     // Set success message in session and redirect
                     $_SESSION['registration_success'] = true;
                     $_SESSION['registered_email'] = $email;
                     $_SESSION['verification_token'] = $verificationToken;
                     
                     // For modal context, use JavaScript redirect
                     echo "<script>
                         alert('Registration successful! Please wait for admin approval and email verification.');
                         window.location.href = 'register_msg.php';
                     </script>";
                     exit;
                    
                } catch (Exception $e) {
                    if (isset($conn) && $conn->connect_errno === 0 && $conn->ping()) {
                        $conn->rollback();
                    }
                    $error = 'Registration failed: ' . $e->getMessage();
                    error_log("Registration error: " . $e->getMessage());
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumni Registration | UNREConnect</title>
    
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
            padding: 2rem 0;
        }
        
        .registration-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 77, 37, 0.1);
            overflow: hidden;
        }
        
        .registration-header {
            background: linear-gradient(135deg, var(--unre-green) 0%, var(--unre-dark-green) 100%);
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
        }
        
        .registration-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .registration-header p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .registration-form {
            padding: 3rem 2rem;
        }
        
        .form-section {
            margin-bottom: 2.5rem;
        }
        
        .section-title {
            color: var(--unre-green);
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--unre-light-green);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-label {
            color: var(--unre-green);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--unre-green);
            box-shadow: 0 0 0 0.2rem rgba(0, 77, 37, 0.1);
        }
        
        .btn-register {
            background: linear-gradient(135deg, var(--unre-green) 0%, var(--unre-dark-green) 100%);
            border: none;
            color: white;
            padding: 1rem 3rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 77, 37, 0.3);
            color: white;
        }
        
        .btn-register:disabled {
            opacity: 0.7;
            transform: none;
        }
        
        .alert {
            border: none;
            border-radius: 10px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .alert-success {
            background-color: #d1e7dd;
            color: #0f5132;
        }
        
        .required {
            color: #dc3545;
        }
        
        .back-link {
            color: var(--unre-green);
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            transition: color 0.3s ease;
        }
        
        .back-link:hover {
            color: var(--unre-dark-green);
        }
        
        @media (max-width: 768px) {
            .registration-container {
                margin: 1rem;
                border-radius: 15px;
            }
            
            .registration-header {
                padding: 2rem 1.5rem;
            }
            
            .registration-header h1 {
                font-size: 2rem;
            }
            
            .registration-form {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="../index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>
        
        <div class="registration-container">
            <div class="registration-header">
                <h1><i class="fas fa-user-graduate me-3"></i>Alumni Registration</h1>
                <p>Join the University of Natural Resources and Environment Alumni Network</p>
            </div>
            
                         <div class="registration-form">
                 <?php if (!empty($error)): ?>
                     <div class="alert alert-danger" role="alert">
                         <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                     </div>
                 <?php endif; ?>
                 
                 <?php if (!empty($success)): ?>
                     <div class="alert alert-success" role="alert">
                         <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                     </div>
                 <?php endif; ?>
                 
                 <!-- Debug Information (remove in production) -->
                 <?php if (isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
                     <div class="alert alert-info" role="alert">
                         <h6><i class="fas fa-info-circle me-2"></i>Debug Information</h6>
                         <p><strong>Database Connection:</strong> <?php echo isset($conn) && !$conn->connect_error ? 'Connected' : 'Failed'; ?></p>
                         <p><strong>Users Table:</strong> <?php 
                             $check = $conn->query("SHOW TABLES LIKE 'users'");
                             echo $check && $check->num_rows > 0 ? 'Exists' : 'Missing';
                         ?></p>
                         <p><strong>Alumnus Bio Table:</strong> <?php 
                             $check = $conn->query("SHOW TABLES LIKE 'alumnus_bio'");
                             echo $check && $check->num_rows > 0 ? 'Exists' : 'Missing';
                         ?></p>
                         <p><strong>Session Status:</strong> <?php echo session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive'; ?></p>
                     </div>
                 <?php endif; ?>
                
                                 <!-- Debug Links -->
                 <div class="text-end mb-3">
                     <a href="?debug=1" class="btn btn-sm btn-outline-info me-2">
                         <i class="fas fa-bug me-1"></i>Debug Info
                     </a>
                     <a href="../test_registration.php" target="_blank" class="btn btn-sm btn-outline-warning">
                         <i class="fas fa-database me-1"></i>Test Database
                     </a>
                 </div>
                 
                 <form method="POST" action="" id="registrationForm" novalidate>
                    <!-- Personal Information -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-user"></i> Personal Information
                        </h3>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="firstname" class="form-label">First Name <span class="required">*</span></label>
                                <input type="text" class="form-control" id="firstname" name="firstname" 
                                       value="<?php echo htmlspecialchars($_POST['firstname'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="lastname" class="form-label">Last Name <span class="required">*</span></label>
                                <input type="text" class="form-control" id="lastname" name="lastname" 
                                       value="<?php echo htmlspecialchars($_POST['lastname'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="middlename" class="form-label">Middle Name</label>
                                <input type="text" class="form-control" id="middlename" name="middlename" 
                                       value="<?php echo htmlspecialchars($_POST['middlename'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="gender" class="form-label">Gender <span class="required">*</span></label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male" <?php echo (($_POST['gender'] ?? '') === 'Male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo (($_POST['gender'] ?? '') === 'Female') ? 'selected' : ''; ?>>Female</option>
                                    <option value="Other" <?php echo (($_POST['gender'] ?? '') === 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="dob" class="form-label">Date of Birth <span class="required">*</span></label>
                                <input type="date" class="form-control" id="dob" name="dob" 
                                       value="<?php echo htmlspecialchars($_POST['dob'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="contact" class="form-label">Contact Number <span class="required">*</span></label>
                                <input type="tel" class="form-control" id="contact" name="contact" 
                                       placeholder="e.g., +63 912 345 6789" 
                                       value="<?php echo htmlspecialchars($_POST['contact'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Address <span class="required">*</span></label>
                            <textarea class="form-control" id="address" name="address" rows="3" 
                                      placeholder="Complete address" required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Account Information -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-key"></i> Account Information
                        </h3>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address <span class="required">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="your.email@example.com" 
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username <span class="required">*</span></label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       placeholder="Choose a unique username" 
                                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password <span class="required">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Minimum 6 characters" required>
                            <div class="form-text">Password must be at least 6 characters long.</div>
                        </div>
                    </div>
                    
                    <!-- Academic Information -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-graduation-cap"></i> Academic Information
                        </h3>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="courses_id" class="form-label">Course/Program <span class="required">*</span></label>
                                <select class="form-select" id="courses_id" name="courses_id" required>
                                    <option value="">Select your course</option>
                                    <option value="1" <?php echo (($_POST['courses_id'] ?? '') == '1') ? 'selected' : ''; ?>>BS Information Technology</option>
                                    <option value="2" <?php echo (($_POST['courses_id'] ?? '') == '2') ? 'selected' : ''; ?>>BS Computer Science</option>
                                    <option value="3" <?php echo (($_POST['courses_id'] ?? '') == '3') ? 'selected' : ''; ?>>BS Environmental Science</option>
                                    <option value="4" <?php echo (($_POST['courses_id'] ?? '') == '4') ? 'selected' : ''; ?>>BS Natural Resources Management</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="batch" class="form-label">Graduation Year/Batch <span class="required">*</span></label>
                                <input type="number" class="form-control" id="batch" name="batch" 
                                       placeholder="e.g., 2020" min="1950" max="2030" 
                                       value="<?php echo htmlspecialchars($_POST['batch'] ?? ''); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-register" id="submitBtn">
                            <i class="fas fa-user-plus me-2"></i>Register as Alumni
                        </button>
                    </div>
                    
                    <div class="text-center mt-4">
                        <small class="text-muted">
                            Already have an account? 
                            <a href="../alumni_login.php" class="text-decoration-none" style="color: var(--unre-green); font-weight: 500;">Login here</a>
                        </small>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
         <script>
         // Form validation and enhancement
         document.getElementById('registrationForm').addEventListener('submit', function(e) {
             console.log('Form submission started');
             
             const submitBtn = document.getElementById('submitBtn');
             submitBtn.disabled = true;
             submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
             
             // Log form data for debugging
             const formData = new FormData(this);
             console.log('Form data:', Object.fromEntries(formData));
             
             // Re-enable button after 3 seconds to prevent permanent disable on validation errors
             setTimeout(() => {
                 if (submitBtn.disabled) {
                     submitBtn.disabled = false;
                     submitBtn.innerHTML = '<i class="fas fa-user-plus me-2"></i>Register as Alumni';
                 }
             }, 3000);
         });
        
        // Contact number formatting
        document.getElementById('contact').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                if (value.startsWith('63')) {
                    value = '+' + value;
                } else if (value.startsWith('0')) {
                    value = '+63' + value.substring(1);
                } else if (!value.startsWith('+')) {
                    value = '+63' + value;
                }
            }
            e.target.value = value;
        });
        
        // Real-time validation feedback
        document.getElementById('password').addEventListener('input', function(e) {
            const password = e.target.value;
            const feedback = e.target.nextElementSibling;
            
            if (password.length < 6) {
                feedback.style.color = '#dc3545';
                feedback.textContent = 'Password must be at least 6 characters long.';
            } else {
                feedback.style.color = '#198754';
                feedback.textContent = 'Password strength: Good';
            }
        });
    </script>
</body>
</html>
