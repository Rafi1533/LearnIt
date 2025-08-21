<?php
session_start();
require 'db_connection.php';

// Debug: Log session variables
file_put_contents('session_debug.log', "academic_view_student_results.php: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for session conflict (admin session active)
if (isset($_SESSION['admin'])) {
    unset($_SESSION['admin']);
    file_put_contents('session_debug.log', "academic_view_student_results.php: Cleared admin session variable\n", FILE_APPEND);
}

// Verify student session
$student_id = $_SESSION['student_id'] ?? null;
if ($student_id) {
    $query = "SELECT id, first_name, last_name, email, class FROM students WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $first_name, $last_name, $email, $class);
        $stmt->fetch();
        $_SESSION['student_id'] = $id;
        $_SESSION['student_name'] = $first_name . ' ' . $last_name;
        $_SESSION['email'] = $email;
        $_SESSION['class'] = $class;
    } else {
        unset($_SESSION['student_id'], $_SESSION['student_name'], $_SESSION['email'], $_SESSION['class']);
        file_put_contents('session_debug.log', "academic_view_student_results.php: Invalid student_id, redirecting to student-login.html\n", FILE_APPEND);
        header("Location: student-login.html");
        exit();
    }
    $stmt->close();
} else {
    file_put_contents('session_debug.log', "academic_view_student_results.php: Student session not set, redirecting to student-login.html\n", FILE_APPEND);
    header("Location: student-login.html");
    exit();
}

// Fetch attempt details
$attempt_id = $_GET['attempt_id'] ?? 0;
$sql = "SELECT q.id AS quiz_id, q.title, q.quiz_type, q.class, q.subject, q.chapter, a.total_marks, a.submitted_at 
        FROM academic_quiz_attempts a 
        JOIN academic_quizzes q ON a.quiz_id = q.id 
        WHERE a.id = ? AND a.student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $attempt_id, $student_id);
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();

if (!$attempt) {
    file_put_contents('session_debug.log', "academic_view_student_results.php: Invalid attempt_id or unauthorized access, redirecting to academic_student_dashboard.php\n", FILE_APPEND);
    $error_message = "Invalid quiz attempt or unauthorized access. Please try again.";
} else {
    // Fetch questions and answers
    $sql = "SELECT q.id, q.question_text, q.option_1, q.option_2, q.option_3, q.option_4, q.correct_option, q.photo_path, a.answer_text, a.selected_option 
            FROM academic_questions q 
            LEFT JOIN academic_answers a ON q.id = a.question_id AND a.student_id = ? 
            WHERE q.quiz_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $student_id, $attempt['quiz_id']);
    $stmt->execute();
    $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results - LearnIt</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            margin: 0;
            padding: 20px;
            color: #fff;
            min-height: 100vh;
            background: #000; /* Minimalistic black background */
            overflow-y: auto; /* Enable page scrollbar */
        }

        /* Background Video */
        video {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -1;
            filter: brightness(1) contrast(1.2); /* Futuristic contrast */
        }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, rgba(106, 27, 154, 0.8), rgba(236, 64, 122, 0.8)); /* Violet to pink gradient */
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

        /* Results Container */
        .results-container {
            max-width: 800px; /* Match original width */
            margin: 80px auto 20px; /* Space for fixed navbar */
            padding: 20px;
            background: rgba(255, 255, 255, 0.34); /* Glass effect */
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: box-shadow 0.3s ease, transform 0.3s ease;
            position: relative;
            overflow: hidden; /* For hover effect */
        }

        .results-container:hover {
            box-shadow: 0 6px 16px rgba(138, 43, 226, 0.5);
            border-color: #ec407a; /* Pink border on hover */
            transform: translateY(-4px); /* Lift effect */
        }

        .results-container::before {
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

        .results-container:hover::before {
            left: 100%; /* Sweeping light effect */
        }

        .results-header {
            font-size: 1.8rem;
            color: #000; /* Black text */
            margin-bottom: 20px;
            font-weight: 400;
            letter-spacing: 1px;
            text-align: center;
            text-transform: uppercase;
        }

        .results-box {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .quiz-info {
            font-size: 1rem;
            color: #000; /* Black text */
            margin-bottom: 1rem;
            background: rgba(255, 255, 255, 0.61); /* Glass effect */
            padding: 1rem;
            border-radius: 6px;
            border: 1px solid rgba(138, 43, 226, 0.5); /* Purple border */
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .quiz-info:hover {
            border-color: #ec407a; /* Pink border on hover */
            box-shadow: 0 2px 8px rgba(138, 43, 226, 0.3);
        }

        .quiz-info p, .quiz-info strong {
            color: #000; /* Black text for all text in quiz-info */
        }

        .question {
            background: rgba(255, 255, 255, 0.57); /* Glass effect */
            padding: 1rem;
            border: 1px solid rgba(138, 43, 226, 0.5); /* Purple border */
            border-radius: 6px;
            margin-bottom: 1rem;
            transition: border-color 0.3s ease, box-shadow 0.3s ease, transform 0.3s ease;
            position: relative;
            overflow: hidden; /* For hover effect */
        }

        .question:hover {
            border-color: #ec407a; /* Pink border */
            box-shadow: 0 2px 8px rgba(138, 43, 226, 0.3);
            transform: translateY(-3px); /* Lift effect */
        }

        .question::before {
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

        .question:hover::before {
            left: 100%; /* Sweeping light effect */
        }

        .question h3 {
            font-size: 1.1rem;
            font-weight: 400;
            color: #000; /* Black text */
            margin-bottom: 0.75rem;
        }

        .question-text {
            font-size: 1rem;
            color: #000; /* Black text */
            margin-bottom: 0.75rem;
        }

        .photo-preview {
            max-width: 100px;
            border-radius: 8px;
            margin-bottom: 0.75rem;
            border: 1px solid rgba(138, 43, 226, 0.5);
            transition: border-color 0.3s ease;
        }

        .photo-preview:hover {
            border-color: #ec407a;
        }

        .answer-text {
            font-size: 0.9rem;
            color: #000; /* Black text */
            margin-bottom: 0.5rem;
        }

        .answer-text strong {
            color: #000; /* Black text for strong tags */
        }

        .correct-answer {
            color: #00863fff; /* Black text, overriding green */
            font-weight: 400;
        }

        .incorrect-answer {
            color: #9b0000ff; /* Black text, overriding red */
            font-weight: 400;
        }

        .no-data, .error-message {
            font-size: 1rem;
            color: #000; /* Black text, overriding red */
            text-align: center;
            padding: 1rem;
            font-weight: 400;
            text-shadow: none; /* Remove text-shadow for consistency with black text */
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .results-container {
                width: 100%;
                padding: 15px;
                margin-top: 70px;
            }

            .results-header {
                font-size: 1.6rem;
            }

            .quiz-info, .question-text, .answer-text, .no-data, .error-message {
                font-size: 0.9rem;
            }

            .question h3 {
                font-size: 1rem;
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
    <!-- Background Video -->
    <video autoplay muted loop>
        <source src="quiz.mp4" type="video/mp4">
    </video>

    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-logo">
            <img src="logo.png" alt="LearnIt Logo">
            <h1>LearnIt</h1>
        </div>
        <span class="navbar-title">Results</span>
        <div class="navbar-links">
            <a href="student-dashboard.php">Home</a>
            <a href="academic_student_dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="results-container">
        <div class="results-header">Results</div>
        <div class="results-box">
            <?php if (isset($error_message)): ?>
                <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
            <?php else: ?>
                <div class="quiz-info">
                    <p><strong>Title:</strong> <?php echo htmlspecialchars($attempt['title']); ?></p>
                    <p><strong>Class:</strong> <?php echo htmlspecialchars($attempt['class']); ?></p>
                    <p><strong>Subject:</strong> <?php echo htmlspecialchars($attempt['subject']); ?></p>
                    <p><strong>Chapter:</strong> <?php echo htmlspecialchars($attempt['chapter']); ?></p>
                    <p><strong>Type:</strong> <?php echo ucfirst(htmlspecialchars($attempt['quiz_type'])); ?></p>
                    <p><strong>Score:</strong> <?php echo htmlspecialchars($attempt['total_marks']); ?> / <?php echo count($questions); ?></p>
                    <p><strong>Submitted At:</strong> <?php echo htmlspecialchars($attempt['submitted_at']); ?></p>
                </div>
                <?php if (empty($questions)): ?>
                    <p class="no-data">No questions available for this quiz.</p>
                <?php else: ?>
                    <h3 style="color:black">Your Answers</h3>
                    <?php foreach ($questions as $index => $q): ?>
                        <div class="question">
                            <h3>Question <?php echo $index + 1; ?></h3>
                            <div class="question-text"><?php echo htmlspecialchars($q['question_text']); ?></div>
                            <?php if ($q['photo_path']): ?>
                                <img src="<?php echo htmlspecialchars($q['photo_path']); ?>" class="photo-preview" alt="Question Photo">
                            <?php endif; ?>
                            <?php if ($attempt['quiz_type'] == 'mcq'): ?>
                                <div class="answer-text">
                                    <strong>Your Answer:</strong> 
                                    <?php 
                                    $options = array_filter([$q['option_1'], $q['option_2'], $q['option_3'], $q['option_4']]);
                                    echo isset($q['selected_option']) && isset($options[$q['selected_option']]) 
                                        ? htmlspecialchars($options[$q['selected_option']]) 
                                        : 'Not answered';
                                    ?>
                                    <?php if (isset($q['selected_option'])): ?>
                                        <span class="<?php echo $q['selected_option'] == $q['correct_option'] ? 'correct-answer' : 'incorrect-answer'; ?>">
                                            (<?php echo $q['selected_option'] == $q['correct_option'] ? 'Correct' : 'Incorrect'; ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="answer-text">
                                    <strong>Correct Answer:</strong> 
                                    <?php echo isset($options[$q['correct_option']]) ? htmlspecialchars($options[$q['correct_option']]) : 'Not specified'; ?>
                                </div>
                            <?php else: ?>
                                <div class="answer-text">
                                    <strong>Your Answer:</strong> 
                                    <?php echo htmlspecialchars($q['answer_text'] ?: 'Not answered'); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>