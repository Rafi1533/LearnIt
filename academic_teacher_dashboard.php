<?php
session_start();
require 'db_connection.php';

// Debug: Log session variables
file_put_contents('session_debug.log', "academic_teacher_dashboard.php: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for session conflict (student session active)
if (isset($_SESSION['student_id'])) {
    unset($_SESSION['student_id']);
    unset($_SESSION['student_name']);
    unset($_SESSION['email']);
    unset($_SESSION['class']);
    file_put_contents('session_debug.log', "academic_teacher_dashboard.php: Cleared student session variables\n", FILE_APPEND);
}

// Check if admin session is active
if (!isset($_SESSION['admin'])) {
    file_put_contents('session_debug.log', "academic_teacher_dashboard.php: Admin session not set, redirecting to admin_login.php\n", FILE_APPEND);
    header("Location: admin_login.php");
    exit();
}

// Fetch quizzes created by the teacher
$sql = "SELECT * FROM academic_quizzes WHERE admin_id = (SELECT id FROM admins WHERE username = ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $_SESSION['admin']);
$stmt->execute();
$quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - LearnIt</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            background: linear-gradient(135deg, #6a1b9a, #ec407a); /* Violet to pink gradient */
            overflow-y: auto; /* Enable page scrollbar */
        }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, rgba(65, 27, 154, 1), rgba(219, 64, 236, 0.8)); /* Violet to pink gradient */
            padding: 10px 20px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 1rem;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(12px); /* Glass effect */
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .navbar-logo {
            display: flex;
            align-items: center;
        }

        .navbar-logo img {
            width: 36px;
            height: 36px;
            margin-right: 8px;
            transition: transform 0.3s ease, filter 0.3s ease;
        }

        .navbar-logo img:hover {
            transform: scale(1.1);
            filter: drop-shadow(0 0 8px rgba(138, 43, 226, 0.8));
        }

        .navbar-logo h1 {
            font-size: 1.4rem;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 400;
            text-shadow: 0 0 8px rgba(138, 43, 226, 0.6);
        }

        .navbar-links {
            display: flex;
            align-items: center;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            font-weight: 400;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            transition: transform 0.2s ease, box-shadow 0.3s ease;
        }

        .navbar a:hover {
            transform: scale(1.05);
            box-shadow: 0 0 10px rgba(138, 43, 226, 0.5);
        }

        .navbar a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -2px;
            left: 0;
            background-color: #ec407a; /* Pink underline */
            transition: width 0.3s ease;
        }

        .navbar a:hover::after {
            width: 100%;
        }

        .navbar-title {
            font-size: 1.25rem;
            font-weight: 400;
            text-transform: uppercase;
            text-shadow: 0 0 8px rgba(138, 43, 226, 0.6);
        }

        /* Content Container */
        .chat-container {
            max-width: 800px; /* Match original width */
            margin: 80px auto 20px; /* Space for fixed navbar */
            padding: 20px;
            background: rgba(255, 255, 255, 0.58); /* Glass effect */
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: box-shadow 0.3s ease, transform 0.3s ease;
            position: relative;
            overflow: hidden; /* For hover effect */
        }

        .chat-container:hover {
            box-shadow: 0 6px 16px rgba(138, 43, 226, 0.5);
            border-color: #ec407a; /* Pink border on hover */
            transform: translateY(-4px); /* Lift effect */
        }

        .chat-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(138, 43, 226, 0.2), transparent);
            transition: left 0.5s ease;
            z-index: -1;
        }

        .chat-container:hover::before {
            left: 100%; /* Sweeping light effect */
        }

        .chat-header {
            font-size: 1.8rem;
            color: #000; /* Black text */
            margin-bottom: 20px;
            font-weight: 400;
            letter-spacing: 1px;
            text-align: center;
            text-transform: uppercase;
        }

        .chat-box {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .chat-box h2, .chat-box h3 {
            font-size: 1.3rem;
            font-weight: 400;
            color: #000; /* Black text */
        }

        .chat-box a {
            color: #ec407a; /* Pink links */
            text-decoration: none;
            font-weight: 400;
            transition: color 0.3s ease, transform 0.2s ease;
            display: inline-block;
            margin-bottom: 1rem;
        }

        .chat-box a:hover {
            color: #b22222; /* Darker pink */
            transform: scale(1.05);
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
            background: rgba(255, 255, 255, 0.1); /* Glass effect */
            border-radius: 6px;
            border: 1px solid rgba(138, 43, 226, 0.5); /* Purple border */
        }

        th, td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            color: #000; /* Black text */
        }

        th {
            background: linear-gradient(90deg, #8b008b, #b22222); /* Violet to pink */
            color: white;
            font-weight: 400;
        }

        tr:nth-child(odd) {
            background: rgba(138, 43, 226, 0.05); /* Light purple for odd rows */
        }

        tr:nth-child(even) {
            background: rgba(236, 64, 122, 0.05); /* Light pink for even rows */
        }

        tr:hover {
            background: rgba(138, 43, 226, 0.2); /* Slightly darker purple on hover */
        }

        td a {
            color: #ec407a; /* Pink links */
            text-decoration: none;
            font-weight: 400;
            transition: color 0.3s ease, transform 0.2s ease;
        }

        td a:hover {
            color: #b22222; /* Darker pink */
            transform: scale(1.05);
        }

        .success, .error {
            font-size: 1rem;
            text-align: center;
            font-weight: 400;
            color: #000; /* Black text */
        }

        .success {
            color: #02b83eff; /* Green for success */
        }

        .error {
            color: #ff4d4d; /* Red for errors */
        }

        .no-data {
            font-size: 1rem;
            color: #000; /* Black text */
            text-align: center;
            padding: 1rem;
            font-weight: 400;
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .chat-container {
                width: 100%;
                padding: 15px;
                margin-top: 70px;
            }

            .chat-header {
                font-size: 1.6rem;
            }

            .chat-box h2, .chat-box h3, .no-data, .success, .error {
                font-size: 0.9rem;
            }

            table {
                font-size: 0.8rem;
            }

            th, td {
                padding: 0.5rem;
            }

            .navbar {
                font-size: 0.9rem;
                padding: 8px 15px;
            }

            .navbar-logo img {
                width: 30px;
                height: 30px;
            }

            .navbar-logo h1 {
                font-size: 1.2rem;
            }

            .navbar a {
                padding: 6px 10px;
                margin: 0 8px;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-logo">
            <img src="logo.png" alt="LearnIt Logo">
            <h1>LearnIt</h1>
        </div>
        <span class="navbar-title">Teacher Dashboard</span>
        <div class="navbar-links">
            <a href="home.php">Home</a>
            <a href="admin_dashboard.php">Admin Panel</a>
            <a href="admin_logout.php">Logout</a>
        </div>
    </div>

    <div class="chat-container">
        <div class="chat-header">Teacher Dashboard</div>
        <div class="chat-box">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['admin']); ?>!</h2>
            <?php if (!empty($_GET['success'])): ?>
                <p class="success"><?php echo htmlspecialchars($_GET['success']); ?></p>
            <?php endif; ?>
            <?php if (!empty($_GET['error'])): ?>
                <p class="error"><?php echo htmlspecialchars($_GET['error']); ?></p>
            <?php endif; ?>
            <h3>Your Quizzes</h3>
            <a href="academic_create_quiz.php">Create New Quiz</a>
            <?php if (empty($quizzes)): ?>
                <p class="no-data">No quizzes created yet.</p>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <tr>
                            <th>Title</th>
                            <th>Class</th>
                            <th>Learning Style</th>
                            <th>Subject</th>
                            <th>Chapter</th>
                            <th>Quiz Type</th>
                            <th>Actions</th>
                        </tr>
                        <?php foreach ($quizzes as $quiz): ?>
                            <?php if (!empty($quiz['id']) && $quiz['id'] > 0): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                                    <td><?php echo htmlspecialchars($quiz['class']); ?></td>
                                    <td><?php echo ucfirst($quiz['learning_style']); ?></td>
                                    <td><?php echo htmlspecialchars($quiz['subject']); ?></td>
                                    <td><?php echo htmlspecialchars($quiz['chapter']); ?></td>
                                    <td><?php echo ucfirst($quiz['quiz_type']); ?></td>
                                    <td>
                                        <a href="academic_edit_quiz.php?id=<?php echo $quiz['id']; ?>">Edit</a> |
                                        <a href="academic_delete_quiz.php?id=<?php echo $quiz['id']; ?>" onclick="return confirm('Are you sure?');">Delete</a> |
                                        <a href="academic_view_quiz_attempts.php?quiz_id=<?php echo $quiz['id']; ?>">View Results</a>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php file_put_contents('session_debug.log', "academic_teacher_dashboard.php: Invalid quiz ID found: " . print_r($quiz, true) . "\n", FILE_APPEND); ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>