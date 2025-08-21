<?php
session_start();
include 'db_connection.php';

if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_username = $_SESSION['admin'];

// Fetch admin details from the database
$sql = "SELECT * FROM admins WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $admin_username);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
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
            z-index: -2;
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

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, #6a1b9a, #ec407a);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: background 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 2px 10px rgba(123, 31, 162, 0.4);
        }

        .navbar.scrolled {
            background: linear-gradient(135deg, rgba(106, 27, 154, 0.95), rgba(236, 64, 122, 0.95));
            box-shadow: 0 4px 15px rgba(123, 31, 162, 0.6);
        }

        .navbar > div {
            display: flex;
            align-items: center;
            padding: 0 2rem;
        }

        .navbar a {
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

        .navbar a::before {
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

        .navbar a:hover::before {
            transform: scaleX(1);
        }

        .navbar a:hover {
            background: rgba(236, 64, 122, 0.2);
            transform: scale(1.05);
        }

        .navbar .title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.25rem;
            font-weight: 600;
            color: #ffffff;
        }

        /* Sidebar */
        .sidebar {
            width: 240px;
            background: rgba(13, 27, 42, 0.8);
            backdrop-filter: blur(10px);
            color: #e0e7ff;
            padding: 1.5rem 0;
            position: fixed;
            top: 64px;
            left: 0;
            height: calc(100vh - 64px);
            transition: width 0.3s ease;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar:hover {
            width: 250px;
        }

        .sidebar .admin-name {
            font-size: 1rem;
            font-weight: 500;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: #bbdefb;
        }

        .sidebar a {
            display: block;
            color: #e0e7ff;
            padding: 0.75rem 1.5rem;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 500;
            transition: background 0.3s ease, padding-left 0.3s ease, color 0.3s ease;
        }

        .sidebar a:hover {
            background: rgba(123, 31, 162, 0.3);
            padding-left: 2rem;
            color: #ffffff;
        }

        .sidebar .logout {
            margin: 1rem 1.5rem 0;
            background: linear-gradient(135deg, #d81b60, #7b1fa2);
            border-radius: 8px;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .sidebar .logout:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(216, 27, 96, 0.4);
        }

        /* Main Content */
        .main-content {
            margin-left: 240px;
            padding: 2rem;
            flex-grow: 1;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .content-container {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            gap: 2rem;
            flex-wrap: wrap;
            max-width: 1200px;
            margin: 0 auto;
        }

        .section {
            background: rgba(30, 27, 75, 0.2);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            width: 300px;
            text-align: center;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .section:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(123, 31, 162, 0.4);
        }

        .section h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: #ffffff;
            margin-bottom: 0.5rem;
        }

        .section p {
            font-size: 1rem;
            color: #bbdefb;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .sidebar {
                width: 200px;
            }

            .main-content {
                margin-left: 200px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
                top: auto;
                padding: 1rem 0;
                border-right: none;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }

            .content-container {
                flex-direction: column;
                gap: 1.5rem;
            }

            .section {
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <div class="navbar">
        <div>
            <a href="home.html">Home</a>
        </div>
        <span class="title">Admin Panel</span>
        <div>
            <a href="admin_dashboard.php">Refresh</a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="admin-name">
            Hello, <?php echo $admin['username']; ?>
        </div>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="contentupload.php">Upload Contents</a>
        <a href="contentdisplay.php">See Contents</a>
        <a href="manage_questions.php">Manage Learning Styles Quiz</a>
        <a href="admin_upload.php">Upload Learning Styles Quiz</a>
        <a href="image_generator.php">Image Generator</a>
        <a href="admin_logout.php" class="logout">Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="content-container">
            <!-- Upload Contents Section (Clickable) -->
            <div class="section" onclick="window.location='contentupload.php';">
                <h3>Upload Contents</h3>
                <p>Upload new content to the system.</p>
            </div>

            <!-- See Contents Section (Clickable) -->
            <div class="section" onclick="window.location='contentdisplay.php';">
                <h3>See Contents</h3>
                <p>View all uploaded content.</p>
            </div>
            <div class="section" onclick="window.location='academic_teacher_dashboard.php';">
                <h3>Quiz Section</h3>
                <p>Academic Quiz For All Subjects.</p>
            </div>
        </div>
    </div>

    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            navbar.classList.toggle('scrolled', window.scrollY > 0);
        });
    </script>
</body>
</html>