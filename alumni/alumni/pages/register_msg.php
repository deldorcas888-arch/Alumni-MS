<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Successful | UNREConnect</title>
    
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
            padding: 2rem;
        }
        
        .success-container {
            max-width: 600px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 77, 37, 0.1);
            overflow: hidden;
            text-align: center;
        }
        
        .success-header {
            background: linear-gradient(135deg, #198754 0%, #157347 100%);
            color: white;
            padding: 3rem 2rem;
        }
        
        .success-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }
        
        .success-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .success-content {
            padding: 3rem 2rem;
        }
        
        .success-message {
            font-size: 1.2rem;
            color: #495057;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .next-steps {
            background: var(--unre-light-green);
            border-radius: 15px;
            padding: 2rem;
            margin: 2rem 0;
            text-align: left;
        }
        
        .next-steps h3 {
            color: var(--unre-green);
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .next-steps ul {
            margin: 0;
            padding-left: 1.5rem;
        }
        
        .next-steps li {
            margin-bottom: 0.5rem;
            color: #495057;
        }
        
        .btn-home {
            background: linear-gradient(135deg, var(--unre-green) 0%, var(--unre-dark-green) 100%);
            border: none;
            color: white;
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-home:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 77, 37, 0.3);
            color: white;
        }
        
        .btn-login {
            background: transparent;
            border: 2px solid var(--unre-green);
            color: var(--unre-green);
            padding: 0.75rem 2rem;
            font-size: 1rem;
            font-weight: 500;
            border-radius: 50px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-left: 1rem;
        }
        
        .btn-login:hover {
            background: var(--unre-green);
            color: white;
        }
        
        @media (max-width: 768px) {
            .success-container {
                margin: 1rem;
                border-radius: 15px;
            }
            
            .success-header {
                padding: 2rem 1.5rem;
            }
            
            .success-header h1 {
                font-size: 2rem;
            }
            
            .success-content {
                padding: 2rem 1.5rem;
            }
            
            .btn-login {
                margin-left: 0;
                margin-top: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-header">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Registration Successful!</h1>
            <p class="mb-0">Welcome to the UNRE Alumni Network</p>
        </div>
        
        <div class="success-content">
            <p class="success-message">
                <strong>Thank you for registering!</strong><br>
                Your alumni account has been created successfully and is now pending admin approval.
            </p>
            
            <div class="next-steps">
                <h3><i class="fas fa-clock"></i> What happens next?</h3>
                <ul>
                    <li><strong>Admin Review:</strong> Our administrators will review and verify your alumni status</li>
                    <li><strong>Email Notification:</strong> You'll receive an email once your account is approved</li>
                    <li><strong>Account Access:</strong> After approval, you can log in and access all alumni features</li>
                    <li><strong>Network Connection:</strong> Connect with fellow alumni and stay updated with university news</li>
                </ul>
            </div>
            
            <div class="text-center">
                <a href="../index.php" class="btn-home">
                    <i class="fas fa-home"></i> Back to Home
                </a>
                <a href="../alumni_login.php" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Try Login
                </a>
            </div>
            
            <div class="mt-4">
                <small class="text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    If you have any questions, please contact our support team.
                </small>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
