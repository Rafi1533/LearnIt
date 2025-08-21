<?php
session_start();
include 'db_connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM admins WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin'] = $admin['username'];
        header("Location: admin_dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - LearnIT</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #1e1b4b, #0d1b2a, #9c27b0);
            color: #e0e7ff;
            line-height: 1.6;
            overflow-x: hidden;
            scroll-behavior: smooth;
            position: relative;
            min-height: 100vh;
        }

        /* Subtle Background Animation */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(123, 31, 162, 0.2), transparent);
            opacity: 0.4;
            animation: pulse 15s infinite ease-in-out;
            z-index: -1;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.3; }
            50% { transform: scale(1.2); opacity: 0.5; }
        }

        /* Glass Effect */
        .glass {
            background: rgba(30, 27, 75, 0.2);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            border-radius: 16px;
        }

        /* Navigation Bar */
        header {
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 10;
        }

        nav {
            background: linear-gradient(135deg, #6a1b9a, #ec407a);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: background 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 2px 10px rgba(123, 31, 162, 0.4);
        }

        nav.scrolled {
            background: linear-gradient(135deg, rgba(106, 27, 154, 0.95), rgba(236, 64, 122, 0.95));
            box-shadow: 0 4px 15px rgba(123, 31, 162, 0.6);
        }

        .logo {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: #ffffff;
        }

        .menu {
            display: flex;
            list-style: none;
            gap: 1.5rem;
        }

        .menu li a {
            color: #ffffff;
            text-decoration: none;
            font-weight: 500;
            font-size: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            transition: background 0.3s ease, transform 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .menu li a::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, #ec407a, #ffffff);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }

        .menu li a:hover::before {
            transform: scaleX(1);
        }

        .menu li a:hover {
            background: rgba(236, 64, 122, 0.2);
            transform: scale(1.05);
        }

        /* Login Form Section */
        .login-container {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 5rem 2rem; /* Start below nav bar */
            width: 100%;
            min-height: 100vh;
        }

        .login-form {
            max-width: 400px;
            width: 100%;
            padding: 2rem;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            background-color:rgba(255, 225, 235, 0.5);
        }

        .login-form:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(123, 31, 162, 0.4);
        }

        .login-form h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.75rem;
            font-weight: 600;
            color: #000000ff;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            font-size: 1rem;
            font-weight: 500;
            color: #000000ff;
            display: block;
            margin-bottom: 0.5rem;
            text-align: left;
        }

        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: none;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.27);
            color: #000000ff;
            font-size: 1rem;
            transition: background 0.3s ease, box-shadow 0.3s ease;
        }

        .form-group input:focus {
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 8px rgba(123, 31, 162, 0.5);
            outline: none;
        }

        .form-group input::placeholder {
            color: #151515a5;
        }

        .form-group button {
            width: 100%;
            padding: 0.75rem;
            font-size: 1rem;
            font-weight: 500;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #7b1fa2, #d81b60);
            color: #ffffff;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .form-group button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.4s ease;
        }

        .form-group button:hover::before {
            left: 100%;
        }

        .form-group button:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(123, 31, 162, 0.4);
        }

        .signup-link {
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #000000ff;
        }

        .signup-link a {
            color: #fb0054ff;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .signup-link a:hover {
            color: #ffffff;
        }

        .error {
            color: #ef5350;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        .video-background {
    position: fixed;
    top: 0;
    left: 0;
    height: 100%;
    width: 100%;
    object-fit: cover;
    z-index: -1;
    opacity: 1; /* Slightly increased for better visibility */
}

.video-overlay {
    position: fixed;
    top: 0;
    left: 0;
    height: 100%;
    width: 100%;
    background: rgba(234, 179, 0, 0.162); /* Lighter overlay for clarity */
    z-index: -1;
}

        /* Responsive Design */
        @media (max-width: 768px) {
            .login-container {
                padding: 4.5rem 1.5rem;
            }

            .login-form {
                max-width: 90%;
                padding: 1.5rem;
            }

            nav {
                flex-direction: column;
                gap: 1rem;
            }

            .menu {
                flex-direction: column;
                align-items: center;
                gap: 0.5rem;
            }
        }

        @media (max-width: 480px) {
            .logo {
                font-size: 1.25rem;
            }

            .menu li a {
                font-size: 0.9rem;
                padding: 0.5rem;
            }

            .login-form h2 {
                font-size: 1.5rem;
            }

            .form-group label {
                font-size: 0.9rem;
            }

            .form-group input,
            .form-group button {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
<video autoplay muted loop class="video-background">
        <source src="signupbg.mp4">
    </video>
    <header>
        <nav>
            <div class="logo">LearnIT</div>
            <ul class="menu">
                <li><a href="home.html">Home</a></li>
                <li><a href="contact.php">Contact Us</a></li>
                <li><a href="admin_login.php">Login</a></li>
            </ul>
        </nav>
    </header>

    <div class="login-container">
        <div class="login-form glass">
            <h2>Admin Login</h2>
            <?php if(isset($error)) { echo "<p class='error'>" . htmlspecialchars($error) . "</p>"; } ?>
            <form action="" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Enter your username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn">Login</button>
                </div>
            </form>
            <div class="signup-link">
                <p>Don't have an account? <a href="admin_signup.php">Sign Up</a></p>
            </div>
        </div>
    </div>

    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const nav = document.querySelector('nav');
            nav.classList.toggle('scrolled', window.scrollY > 0);
        });
    </script>
</body>
</html>