<?php
session_start();
require 'db_connection.php';

// Debug: Log session variables
file_put_contents('session_debug.log', "academic_view_results.php: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for session conflict (student session active)
if (isset($_SESSION['student_id'])) {
    unset($_SESSION['student_id'], $_SESSION['student_name'], $_SESSION['email'], $_SESSION['class'], $_SESSION['school']);
    file_put_contents('session_debug.log', "academic_view_results.php: Cleared student session variables\n", FILE_APPEND);
}

// Verify admin session
if (!isset($_SESSION['admin'])) {
    file_put_contents('session_debug.log', "academic_view_results.php: Admin session not set, redirecting to admin_login.php\n", FILE_APPEND);
    header("Location: admin_login.php?error=Session expired. Please log in again.");
    exit();
}

// Verify admin exists
$query = "SELECT id FROM admins WHERE username = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_view_results.php: Failed to prepare admin query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: admin_login.php?error=Database error. Please try again.");
    exit();
}
$stmt->bind_param('s', $_SESSION['admin']);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows == 0) {
    unset($_SESSION['admin']);
    file_put_contents('session_debug.log', "academic_view_results.php: Invalid admin session, redirecting to admin_login.php\n", FILE_APPEND);
    header("Location: admin_login.php?error=Invalid session. Please log in again.");
    exit();
}
$stmt->bind_result($admin_id);
$stmt->fetch();
$stmt->close();

// Get attempt_id and log raw input
$raw_attempt_id = $_GET['attempt_id'] ?? 'not provided';
$attempt_id = isset($_GET['attempt_id']) ? intval($_GET['attempt_id']) : 0;
file_put_contents('session_debug.log', "academic_view_results.php: Raw attempt_id: $raw_attempt_id, Parsed attempt_id: $attempt_id\n", FILE_APPEND);
if ($attempt_id <= 0) {
    file_put_contents('session_debug.log', "academic_view_results.php: Invalid attempt_id: $attempt_id (raw: $raw_attempt_id)\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Invalid attempt ID provided in URL.");
    exit();
}

// Fetch attempt details and verify admin ownership
$sql = "SELECT q.title, q.quiz_type, a.total_marks, a.submitted_at, a.quiz_id, a.student_id, s.first_name, s.last_name 
        FROM academic_quiz_attempts a 
        JOIN academic_quizzes q ON a.quiz_id = q.id 
        JOIN students s ON a.student_id = s.id 
        WHERE a.id = ? AND q.admin_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_view_results.php: Failed to prepare attempt query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Database error while fetching attempt.");
    exit();
}
$stmt->bind_param("ii", $attempt_id, $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$attempt = $result->fetch_assoc();
$stmt->close();

if (!$attempt) {
    file_put_contents('session_debug.log', "academic_view_results.php: Invalid attempt or unauthorized access for attempt_id: $attempt_id\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Invalid attempt or you are not authorized to view its results.");
    exit();
}

// Function to check if a table exists
function tableExists($conn, $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    return $result->num_rows > 0;
}

// Function to check if a column exists
function columnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    return $result->num_rows > 0;
}

// Determine table name (academic_answers or academic_student_responses)
$answers_table = tableExists($conn, 'academic_answers') ? 'academic_answers' : (tableExists($conn, 'academic_student_responses') ? 'academic_student_responses' : null);
if (!$answers_table) {
    file_put_contents('session_debug.log', "academic_view_results.php: No answers table found (neither academic_answers nor academic_student_responses)\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=No responses table found in database.");
    exit();
}

// Check required columns
$required_columns = ['question_id', 'student_id', 'selected_option', 'answer_text', 'marks', 'feedback'];
$missing_columns = [];
foreach ($required_columns as $col) {
    if (!columnExists($conn, $answers_table, $col)) {
        $missing_columns[] = $col;
    }
}
if (!empty($missing_columns)) {
    file_put_contents('session_debug.log', "academic_view_results.php: Missing columns in $answers_table: " . implode(', ', $missing_columns) . "\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Database schema error: missing columns in responses table.");
    exit();
}

// Fetch responses
$sql = "SELECT q.id, q.question_text, q.quiz_id, q.correct_option, q.option_1, q.option_2, q.option_3, q.option_4, q.photo_path, 
               a.selected_option, a.answer_text, a.marks, a.feedback 
        FROM academic_questions q 
        LEFT JOIN $answers_table a ON q.id = a.question_id AND a.student_id = ? AND a.quiz_id = q.quiz_id 
        WHERE q.quiz_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_view_results.php: Failed to prepare responses query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Database error while fetching responses.");
    exit();
}
$stmt->bind_param("ii", $attempt['student_id'], $attempt['quiz_id']);
$stmt->execute();
$responses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Close database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - LearnIt</title>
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
        .attempt {
            background: #f7fafc;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        .question {
            background: #edf2f7;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 1rem;
            transition: box-shadow 0.3s ease;
        }
        .question:hover {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .question p {
            font-size: 0.9rem;
            color: #4a5568;
            margin-bottom: 0.5rem;
        }
        .question img {
            max-width: 200px;
            border-radius: 8px;
            margin-bottom: 0.75rem;
        }
        .correct {
            color: #38a169;
            font-weight: 500;
        }
        .incorrect {
            color: #e53e3e;
            font-weight: 500;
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
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div>
            <a href="home.php">Home</a>
            <a href="contact.php">Contact Us</a>
        </div>
        <span class="navbar-title">Quiz Results</span>
        <div>
            <a href="academic_teacher_dashboard.php">Back to Dashboard</a>
            <a href="admin_logout.php">Logout</a>
        </div>
    </div>
    <div class="main-content">
        <div class="content-container">
            <div class="content-header">Results for <?php echo htmlspecialchars($attempt['title']); ?> (<?php echo htmlspecialchars($attempt['first_name'] . ' ' . $attempt['last_name']); ?>)</div>
            <div class="content-box">
                <?php if (!empty($_GET['error'])): ?>
                    <p class="error"><?php echo htmlspecialchars($_GET['error']); ?></p>
                <?php endif; ?>
                <p><strong>Student:</strong> <?php echo htmlspecialchars($attempt['first_name'] . ' ' . $attempt['last_name']); ?></p>
                <p><strong>Total Marks:</strong> <?php echo htmlspecialchars($attempt['total_marks']) . '/' . count($responses); ?></p>
                <p><strong>Submitted At:</strong> <?php echo htmlspecialchars($attempt['submitted_at']); ?></p>
                <h3>Responses</h3>
                <?php if (empty($responses)): ?>
                    <p class="no-data">No responses found for this attempt.</p>
                <?php else: ?>
                    <?php foreach ($responses as $index => $response): ?>
                        <div class="question">
                            <p><strong>Question <?php echo $index + 1; ?>:</strong> <?php echo htmlspecialchars($response['question_text']); ?></p>
                            <?php if ($response['photo_path']): ?>
                                <img src="<?php echo htmlspecialchars($response['photo_path']); ?>" alt="Question Image">
                            <?php endif; ?>
                            <?php if ($attempt['quiz_type'] == 'mcq'): ?>
                                <p><strong>Student's Answer:</strong> 
                                    <?php 
                                    $options = array_filter([$response['option_1'], $response['option_2'], $response['option_3'], $response['option_4']]);
                                    $selected_index = isset($response['selected_option']) ? (int)$response['selected_option'] : null;
                                    echo $selected_index !== null && isset($options[$selected_index]) ? htmlspecialchars($options[$selected_index]) : 'Not answered';
                                    ?>
                                </p>
                                <p><strong>Correct Answer:</strong> 
                                    <?php 
                                    $correct_index = isset($response['correct_option']) ? (int)$response['correct_option'] : null;
                                    echo $correct_index !== null && isset($options[$correct_index]) ? htmlspecialchars($options[$correct_index]) : 'N/A';
                                    ?>
                                </p>
                                <p><strong>Result:</strong> 
                                    <?php 
                                    if ($selected_index !== null && $selected_index === $correct_index) {
                                        echo '<span class="correct">Correct</span>';
                                    } else {
                                        echo '<span class="incorrect">Incorrect</span>';
                                    }
                                    ?>
                                </p>
                            <?php else: ?>
                                <p><strong>Student's Answer:</strong> <?php echo htmlspecialchars($response['answer_text'] ?? 'No response'); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>