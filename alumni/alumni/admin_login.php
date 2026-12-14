<?php
session_start();
include './admin/db_connect.php'; // Adjust path if needed

$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($username === '' || $password === '') {
        echo "<script>alert('Please enter both username and password.'); window.history.back();</script>";
        exit;
    }

    $query = $conn->prepare("SELECT * FROM users WHERE username = ? AND role = 'Admin' AND account_status = 'Approved'");
    $query->bind_param("s", $username);
    $query->execute();
    $result = $query->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['login_id'] = $user['users_id'];
            $_SESSION['login_name'] = $user['firstname'] . ' ' . $user['lastname'];
            $_SESSION['login_username'] = $user['username'];
            $_SESSION['login_role'] = $user['role'];

            header("Location: admin/home.php");
            exit;
        } else {
            echo "<script>alert('Incorrect password'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Admin account not found or not approved'); window.history.back();</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en" >
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Login - UNREConnect</title>

    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&display=swap" rel="stylesheet" />

    <style>
        body {
            font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Navbar styles consistent with index.php */
        nav.navbar {
            background-color: #004d25;
            box-shadow: 0 2px 6px rgb(0 0 0 / 0.15);
            font-weight: 600;
            letter-spacing: 0.02em;
        }
        nav.navbar .navbar-brand {
            color: #ffd700;
            font-size: 1.6rem;
            font-weight: 900;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        nav.navbar .navbar-brand:hover {
            color: #fff176;
        }
        nav.navbar .nav-link {
            color: #fff !important;
            transition: color 0.3s ease;
            font-weight: 500;
        }
        nav.navbar .nav-link:hover,
        nav.navbar .nav-link:focus {
            color: #ffd700 !important;
        }
        nav.navbar .dropdown-menu {
            border-radius: 0.3rem;
            border-color: #004d25;
            box-shadow: 0 4px 15px rgb(0 77 37 / 0.2);
        }
        nav.navbar .dropdown-item:hover,
        nav.navbar .dropdown-item:focus {
            background-color: #ffd700;
            color: #004d25 !important;
        }

        /* Center login form container */
        .login-container {
            flex: 1 0 auto;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem 1rem;
        }

        .login-card {
            background-color: white;
            padding: 2.5rem 2rem;
            border-radius: 10px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 8px 25px rgba(0, 77, 37, 0.15);
            transition: box-shadow 0.3s ease;
        }
        .login-card:hover {
            box-shadow: 0 12px 40px rgba(0, 77, 37, 0.25);
        }
        .login-card h2 {
            color: #004d25;
            margin-bottom: 1.5rem;
            text-align: center;
            font-weight: 900;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            font-size: 2rem;
        }
        .form-label {
            font-weight: 600;
            color: #004d25;
        }
        .form-control:focus {
            border-color: #ffd700;
            box-shadow: 0 0 5px #ffd700;
        }
        .btn-login {
            background-color: #ffd700;
            color: #004d25;
            font-weight: 700;
            transition: background-color 0.3s ease, color 0.3s ease;
            width: 100%;
            padding: 0.75rem;
            border-radius: 50px;
            border: none;
            font-size: 1.1rem;
            box-shadow: 0 6px 12px rgb(255 215 0 / 0.5);
        }
        .btn-login:hover,
        .btn-login:focus {
            background-color: #e6c200;
            color: #003311;
            box-shadow: 0 8px 18px rgb(230 194 0 / 0.7);
            outline: none;
        }
        .footer-text {
            margin-top: 2rem;
            font-size: 0.9rem;
            text-align: center;
            color: #666;
            user-select: none;
        }

        /* Footer to bottom */
        footer {
            background-color: #004d25;
            color: #ffd700;
            padding: 1rem 0;
            text-align: center;
            font-weight: 500;
            letter-spacing: 0.05em;
            user-select: none;
            flex-shrink: 0;
        }
    </style>
</head>
<body>

<!-- Navbar (same as index.php) -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
  <div class="container">
    <a class="navbar-brand" href="index.php">UNREConnect</a>
    <button
      class="navbar-toggler"
      type="button"
      data-bs-toggle="collapse"
      data-bs-target="#navbarContent"
      aria-controls="navbarContent"
      aria-expanded="false"
      aria-label="Toggle navigation"
    >
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="navbarContent">
      <ul class="navbar-nav me-2">
        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php#about">About</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php#gallery">Gallery</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php#events">Events</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php#contact">Contact</a></li>
        <li class="nav-item dropdown">
          <a
            class="nav-link dropdown-toggle active"
            href="#"
            id="loginDropdown"
            role="button"
            data-bs-toggle="dropdown"
            aria-expanded="false"
          >
            Login
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="loginDropdown">
            <li><a class="dropdown-item active" href="admin_login.php">Admin Login</a></li>
            <li><a class="dropdown-item" href="alumni_login.php">Alumni Login</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Login form container -->
<div class="login-container">
    <div class="login-card shadow">
        <h2>Admin Login</h2>
        <form method="post" action="" novalidate>
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input
                    type="text"
                    class="form-control"
                    id="username"
                    name="username"
                    placeholder="Enter your username"
                    required
                    autofocus
                    autocomplete="username"
                />
            </div>
            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <input
                    type="password"
                    class="form-control"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                    autocomplete="current-password"
                />
            </div>
            <button type="submit" class="btn btn-login">Login</button>
        </form>
        <div class="footer-text">&copy; University of Natural Resources and Environment - UNREConnect <?php echo date("Y"); ?></div>
    </div>
</div>

<!-- Footer -->
<footer>
    <div class="container">
        <p>© <?php echo date("Y"); ?> University of Natural Resources and Environment - UNREConnect. All rights reserved.</p>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
