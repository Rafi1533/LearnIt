<?php
session_start();
include 'db_connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Username validation
    if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $username)) {
        echo "<script>alert('Username must start with a letter and contain only letters, numbers, or underscores!');</script>";
        exit;
    }
    if (strlen($username) > 50) {
        echo "<script>alert('Username must be less than 50 characters!');</script>";
        exit;
    }

    // Email validation
    if (!preg_match('/^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/', $email)) {
        echo "<script>alert('Email must be lowercase and contain @!');</script>";
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Invalid email format!');</script>";
        exit;
    }
    if (strlen($email) > 100) {
        echo "<script>alert('Email must be less than 100 characters!');</script>";
        exit;
    }

    // Phone validation
    if (!preg_match('/^\d{11}$/', $phone)) {
        echo "<script>alert('Phone number must be exactly 11 digits!');</script>";
        exit;
    }

    // Password validation
    if (strlen($password) < 6) {
        echo "<script>alert('Password must be at least 6 characters!');</script>";
        exit;
    }
    if ($password !== $confirm_password) {
        echo "<script>alert('Passwords do not match!');</script>";
        exit;
    }

    // Check for duplicate email
    $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        echo "<script>alert('Email already exists!');</script>";
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Hash password and insert into database
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO admins (username, email, phone, password) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $email, $phone, $password_hash);

    if ($stmt->execute()) {
        // Log signup
        file_put_contents('signup_debug.log', "User $username ($email) signed up at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        echo "<script>alert('Signup successful!'); window.location='admin_login.php';</script>";
    } else {
        echo "<script>alert('Error: " . htmlspecialchars($conn->error) . "');</script>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Signup - LearnIT</title>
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

        /* Sign Up Form Section */
        .signup-container {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 5rem 2rem; /* Start below nav bar */
            width: 100%;
            min-height: 100vh;
        }

        .signup-form {
            max-width: 400px;
            width: 100%;
            padding: 2rem;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: slideIn 0.5s ease-in-out;
            background-color: rgba(255, 255, 255, 0.34);
        }

        @keyframes slideIn {
            from {
                transform: translateY(20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .signup-form:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(123, 31, 162, 0.4);
        }

        .signup-form h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.75rem;
            font-weight: 600;
            color: #000000ff;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative; /* For validation feedback positioning */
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
            background: rgba(255, 255, 255, 0.1);
            color: #001147ff;
            font-size: 1rem;
            transition: background 0.3s ease, box-shadow 0.3s ease;
        }

        .form-group input:focus {
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 8px rgba(123, 31, 162, 0.5);
            outline: none;
        }

        .form-group input::placeholder {
            color: #001629ff;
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

        /* Validation Feedback */
        .validation-feedback {
            font-size: 0.85rem;
            color: #e0e7ff;
            margin-top: 0.25rem;
            text-align: left;
            display: none; /* Hidden by default */
        }

        .validation-feedback.error {
            color: #cd0000ff;
            display: block;
        }

        .validation-feedback.valid {
            color: #00943eff;
            display: block;
        }

        .validation-feedback.weak {
            color: #a95d00ff;
            display: block;
        }

        .validation-feedback.strong {
            color: #00923dff;
            display: block;
        }

        /* Background Video */
        .video-background {
            position: fixed;
            top: 0;
            left: 0;
            height: 100%;
            width: 100%;
            object-fit: cover;
            z-index: -2; /* Behind body::before */
            opacity: 1;
        }

        .video-overlay {
            position: fixed;
            top: 0;
            left: 0;
            height: 100%;
            width: 100%;
            background: rgba(234, 179, 0, 0.162);
            z-index: -1;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .signup-container {
                padding: 4.5rem 1.5rem;
            }

            .signup-form {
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

            .signup-form h2 {
                font-size: 1.5rem;
            }

            .form-group label {
                font-size: 0.9rem;
            }

            .form-group input,
            .form-group button {
                font-size: 0.9rem;
            }

            .validation-feedback {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <video autoplay muted loop class="video-background">
        <source src="signupbg.mp4" type="video/mp4">
        Your browser does not support the video tag.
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

    <div class="signup-container">
        <div class="signup-form glass">
            <h2>Admin Signup</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Enter your username" required>
                    <div class="validation-feedback" id="usernameFeedback"></div>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required>
                    <div class="validation-feedback" id="emailFeedback"></div>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone" placeholder="Enter your phone number" required>
                    <div class="validation-feedback" id="phoneFeedback"></div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    <div class="validation-feedback" id="passwordFeedback"></div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                    <div class="validation-feedback" id="confirmPasswordFeedback"></div>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn">Sign Up</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const nav = document.querySelector('nav');
            nav.classList.toggle('scrolled', window.scrollY > 0);
        });

        // Client-side form validation
        const emailInput = document.getElementById('email');
        const phoneInput = document.getElementById('phone');
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');

        const emailFeedback = document.getElementById('emailFeedback');
        const phoneFeedback = document.getElementById('phoneFeedback');
        const passwordFeedback = document.getElementById('passwordFeedback');
        const confirmPasswordFeedback = document.getElementById('confirmPasswordFeedback');

        // Email validation: lowercase and must contain @
        emailInput.addEventListener('input', () => {
            const email = emailInput.value;
            const emailRegex = /^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/;
            if (!emailRegex.test(email)) {
                emailFeedback.textContent = 'Email must be lowercase and contain @';
                emailFeedback.className = 'validation-feedback error';
            } else if (!email.includes('@')) {
                emailFeedback.textContent = 'Email must contain @';
                emailFeedback.className = 'validation-feedback error';
            } else {
                emailFeedback.textContent = 'Valid email';
                emailFeedback.className = 'validation-feedback valid';
            }
        });

        // Phone validation: exactly 11 digits
        phoneInput.addEventListener('input', () => {
            const phone = phoneInput.value;
            const phoneRegex = /^\d{11}$/;
            if (!phoneRegex.test(phone)) {
                phoneFeedback.textContent = 'Phone number must be exactly 11 digits';
                phoneFeedback.className = 'validation-feedback error';
            } else {
                phoneFeedback.textContent = 'Valid phone number';
                phoneFeedback.className = 'validation-feedback valid';
            }
        });

        // Password validation: minimum 6 characters with strength feedback
        passwordInput.addEventListener('input', () => {
            const password = passwordInput.value;
            if (password.length < 6) {
                passwordFeedback.textContent = 'Password must be at least 6 characters';
                passwordFeedback.className = 'validation-feedback error';
            } else if (password.length >= 6 && password.length <= 8) {
                passwordFeedback.textContent = 'Weak password';
                passwordFeedback.className = 'validation-feedback weak';
            } else {
                passwordFeedback.textContent = 'Strong password';
                passwordFeedback.className = 'validation-feedback strong';
            }
        });

        // Confirm password validation
        confirmPasswordInput.addEventListener('input', () => {
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            if (password !== confirmPassword) {
                confirmPasswordFeedback.textContent = 'Passwords do not match';
                confirmPasswordFeedback.className = 'validation-feedback error';
            } else {
                confirmPasswordFeedback.textContent = 'Passwords match';
                confirmPasswordFeedback.className = 'validation-feedback valid';
            }
        });
    </script>
</body>
</html>