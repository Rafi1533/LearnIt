<?php
session_start();
require 'db_connection.php';

// Debug: Log session variables
file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for session conflict (student session active)
if (isset($_SESSION['student_id'])) {
    unset($_SESSION['student_id'], $_SESSION['student_name'], $_SESSION['email'], $_SESSION['class'], $_SESSION['school']);
    file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: Cleared student session variables\n", FILE_APPEND);
}

// Verify admin session
if (!isset($_SESSION['admin'])) {
    file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: Admin session not set, redirecting to admin_login.php\n", FILE_APPEND);
    header("Location: admin_login.php?error=Session expired. Please log in again.");
    exit();
}

// Verify admin exists
$query = "SELECT id FROM admins WHERE username = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: Failed to prepare admin query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: admin_login.php?error=Database error. Please try again.");
    exit();
}
$stmt->bind_param('s', $_SESSION['admin']);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows == 0) {
    unset($_SESSION['admin']);
    file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: Invalid admin session, redirecting to admin_login.php\n", FILE_APPEND);
    header("Location: admin_login.php?error=Invalid session. Please log in again.");
    exit();
}
$stmt->bind_result($admin_id);
$stmt->fetch();
$stmt->close();

// Get quiz_id and log raw input
$raw_quiz_id = $_GET['quiz_id'] ?? 'not provided';
$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: Raw quiz_id: $raw_quiz_id, Parsed quiz_id: $quiz_id\n", FILE_APPEND);
if ($quiz_id <= 0) {
    file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: Invalid quiz_id: $quiz_id (raw: $raw_quiz_id)\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Invalid quiz ID provided in URL.");
    exit();
}

// Verify quiz exists and belongs to admin
$sql = "SELECT title FROM academic_quizzes WHERE id = ? AND admin_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: Failed to prepare quiz query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Database error while fetching quiz.");
    exit();
}
$stmt->bind_param("ii", $quiz_id, $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$quiz = $result->fetch_assoc();
$stmt->close();

if (!$quiz) {
    file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: Invalid quiz or unauthorized access for quiz_id: $quiz_id\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Quiz not found or you are not authorized to view its attempts.");
    exit();
}

// Function to check if a column exists
function columnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    return $result->num_rows > 0;
}

// Check if email column exists in students table
$email_exists = columnExists($conn, 'students', 'email');
if (!$email_exists) {
    file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: Email column not found in students table\n", FILE_APPEND);
}

// Fetch student attempts
$sql = "SELECT a.id, a.total_marks, a.submitted_at, s.first_name, s.last_name" . ($email_exists ? ", s.email" : "") . " 
        FROM academic_quiz_attempts a 
        JOIN students s ON a.student_id = s.id 
        WHERE a.quiz_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_view_quiz_attempts.php: Failed to prepare attempts query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Database error while fetching attempts.");
    exit();
}
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$result = $stmt->get_result();
$attempts = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Close database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Attempts - LearnIt</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background: #f8fafc;
            color: #2d3748;
        }
        .navbar {
            background: #1a202c;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: background-color 0.3s ease;
        }
        .navbar:hover {
            background: #2d3748;
        }
        .navbar a {
            color: #e2e8f0;
            text-decoration: none;
            font-weight: 500;
            margin: 0 1rem;
            transition: color 0.3s ease;
            position: relative;
        }
        .navbar a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -4px;
            left: 0;
            background-color: #4299e1;
            transition: width 0.3s ease;
        }
        .navbar a:hover::after {
            width: 100%;
        }
        .navbar a:hover {
            color: #4299e1;
        }
        .navbar-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #ffffff;
        }
        .main-content {
            flex-grow: 1;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 2rem;
        }
        .content-container {
            background: #ffffff;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 800px;
        }
        .content-header {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1a202c;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .content-box {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        .content-box h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.75rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background: #e0e7ff;
            font-weight: 600;
        }
        tr:nth-child(even) {
            background: #f7fafc;
        }
        a {
            color: #4299e1;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .no-data {
            font-size: 0.9rem;
            color: #4a5568;
            text-align: center;
            padding: 1rem;
        }
        .error {
            color: #e53e3e;
            font-size: 0.9rem;
            text-align: center;
            margin-bottom: 1rem;
        }
        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }
            .content-container {
                padding: 1.5rem;
            }
            table {
                font-size: 0.9rem;
            }
            th, td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div>
            <a href="home.php">Home</a>
            <a href="contact.php">Contact Us</a>
        </div>
        <span class="navbar-title">Quiz Attempts</span>
        <div>
            <a href="academic_teacher_dashboard.php">Back to Dashboard</a>
            <a href="admin_logout.php">Logout</a>
        </div>
    </div>
    <div class="main-content">
        <div class="content-container">
            <div class="content-header">Attempts for <?php echo htmlspecialchars($quiz['title']); ?></div>
            <div class="content-box">
                <?php if (!empty($_GET['error'])): ?>
                    <p class="error"><?php echo htmlspecialchars($_GET['error']); ?></p>
                <?php endif; ?>
                <?php if (!$email_exists): ?>
                    <p class="error">Note: Email column not found in students table. Displaying available data only.</p>
                <?php endif; ?>
                <?php if (empty($attempts)): ?>
                    <p class="no-data">No student attempts found for this quiz.</p>
                <?php else: ?>
                    <h3>Student Attempts</h3>
                    <table>
                        <tr>
                            <th>Student</th>
                            <?php if ($email_exists): ?>
                                <th>Email</th>
                            <?php endif; ?>
                            <th>Total Marks</th>
                            <th>Submitted At</th>
                            <th>Action</th>
                        </tr>
                        <?php foreach ($attempts as $attempt): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($attempt['first_name'] . ' ' . $attempt['last_name']); ?></td>
                                <?php if ($email_exists): ?>
                                    <td><?php echo htmlspecialchars($attempt['email'] ?? 'N/A'); ?></td>
                                <?php endif; ?>
                                <td><?php echo htmlspecialchars($attempt['total_marks']); ?></td>
                                <td><?php echo htmlspecialchars($attempt['submitted_at']); ?></td>
                                <td><a href="academic_view_results.php?attempt_id=<?php echo $attempt['id']; ?>">View Results</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>