<?php
session_start();
require 'db_connection.php';

// Debug: Log session variables
file_put_contents('session_debug.log', "academic_take_quiz.php: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for session conflict (admin session active)
if (isset($_SESSION['admin'])) {
    unset($_SESSION['admin']);
    file_put_contents('session_debug.log', "academic_take_quiz.php: Cleared admin session variable\n", FILE_APPEND);
}

// Verify student session
$student_id = $_SESSION['student_id'] ?? null;
if ($student_id) {
    $query = "SELECT id, first_name, last_name, email, class, school FROM students WHERE id = ?";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        file_put_contents('session_debug.log', "academic_take_quiz.php: Failed to prepare student query: " . $conn->error . "\n", FILE_APPEND);
        header("Location: student-login.html");
        exit();
    }
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $first_name, $last_name, $email, $class, $school);
        $stmt->fetch();
        $_SESSION['student_id'] = $id;
        $_SESSION['student_name'] = $first_name . ' ' . $last_name;
        $_SESSION['email'] = $email;
        $_SESSION['class'] = $class;
        $_SESSION['school'] = $school;
    } else {
        unset($_SESSION['student_id'], $_SESSION['student_name'], $_SESSION['email'], $_SESSION['class'], $_SESSION['school']);
        file_put_contents('session_debug.log', "academic_take_quiz.php: Invalid student_id, redirecting to student-login.html\n", FILE_APPEND);
        header("Location: student-login.html");
        exit();
    }
    $stmt->close();
} else {
    file_put_contents('session_debug.log', "academic_take_quiz.php: Student session not set, redirecting to student-login.html\n", FILE_APPEND);
    header("Location: student-login.html");
    exit();
}

// Fetch quiz details
$quiz_id = $_GET['quiz_id'] ?? 0;
$sql = "SELECT * FROM academic_quizzes WHERE id = ? AND class = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_take_quiz.php: Failed to prepare quiz query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: academic_student_dashboard.php");
    exit();
}
$stmt->bind_param("is", $quiz_id, $class);
$stmt->execute();
$quiz = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$quiz) {
    header("Location: academic_student_dashboard.php");
    exit();
}

// Check if quiz already attempted
$sql = "SELECT id FROM academic_quiz_attempts WHERE quiz_id = ? AND student_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_take_quiz.php: Failed to prepare attempt check query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: academic_student_dashboard.php");
    exit();
}
$stmt->bind_param("ii", $quiz_id, $student_id);
$stmt->execute();
if ($stmt->get_result()->fetch_assoc()) {
    header("Location: academic_student_dashboard.php");
    exit();
}
$stmt->close();

// Fetch questions
$sql = "SELECT * FROM academic_questions WHERE quiz_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_take_quiz.php: Failed to prepare questions query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: academic_student_dashboard.php");
    exit();
}
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $answers = $_POST['answers'] ?? [];
    if (empty($answers) || count($answers) != count($questions)) {
        $error = "Please answer all questions!";
    } else {
        $total_marks = 0;
        foreach ($answers as $question_id => $answer) {
            if ($quiz['quiz_type'] == 'mcq') {
                if (!isset($answer['selected_option']) || !is_numeric($answer['selected_option'])) {
                    $error = "Please select an option for all MCQ questions!";
                    break;
                }
                // Check if selected option is correct
                $sql = "SELECT correct_option FROM academic_questions WHERE id = ?";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    $error = "Failed to check correct option: " . $conn->error;
                    file_put_contents('session_debug.log', "academic_take_quiz.php: Failed to prepare correct option query: " . $conn->error . "\n", FILE_APPEND);
                    break;
                }
                $stmt->bind_param("i", $question_id);
                $stmt->execute();
                $correct_option = $stmt->get_result()->fetch_assoc()['correct_option'];
                $stmt->close();
                if ($answer['selected_option'] == $correct_option) {
                    $total_marks += 1;
                }
                $sql = "INSERT INTO academic_answers (student_id, quiz_id, question_id, selected_option, submitted_at) VALUES (?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    $error = "Failed to prepare answer insert: " . $conn->error;
                    file_put_contents('session_debug.log', "academic_take_quiz.php: Failed to prepare answer insert query: " . $conn->error . "\n", FILE_APPEND);
                    break;
                }
                $stmt->bind_param("iiii", $student_id, $quiz_id, $question_id, $answer['selected_option']);
            } else {
                $answer_text = trim($answer['text'] ?? '');
                if (empty($answer_text)) {
                    $error = "Please provide an answer for all questions!";
                    break;
                }
                $sql = "INSERT INTO academic_answers (student_id, quiz_id, question_id, answer_text, submitted_at) VALUES (?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    $error = "Failed to prepare answer insert: " . $conn->error;
                    file_put_contents('session_debug.log', "academic_take_quiz.php: Failed to prepare answer insert query: " . $conn->error . "\n", FILE_APPEND);
                    break;
                }
                $stmt->bind_param("iiss", $student_id, $quiz_id, $question_id, $answer_text);
            }
            if (!$stmt->execute()) {
                $error = "Failed to submit answer: " . $conn->error;
                file_put_contents('session_debug.log', "academic_take_quiz.php: Failed to execute answer insert: " . $conn->error . "\n", FILE_APPEND);
                break;
            }
            $stmt->close();
        }
        if (empty($error)) {
            // Record quiz attempt
            $sql = "INSERT INTO academic_quiz_attempts (student_id, quiz_id, total_marks, submitted_at) VALUES (?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                $error = "Failed to prepare attempt insert: " . $conn->error;
                file_put_contents('session_debug.log', "academic_take_quiz.php: Failed to prepare attempt insert query: " . $conn->error . "\n", FILE_APPEND);
            } else {
                $stmt->bind_param("iii", $student_id, $quiz_id, $total_marks);
                if ($stmt->execute()) {
                    $attempt_id = $conn->insert_id; // Capture the new attempt ID
                    $success = "Quiz submitted successfully! Your score: $total_marks/" . count($questions);
                    header("Location: academic_view_student_results.php?attempt_id=$attempt_id"); // Redirect to results page
                    exit();
                } else {
                    $error = "Failed to record quiz attempt: " . $conn->error;
                    file_put_contents('session_debug.log', "academic_take_quiz.php: Failed to execute attempt insert: " . $conn->error . "\n", FILE_APPEND);
                }
                $stmt->close();
            }
        }
    }
}

// Close database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Quiz - LearnIt</title>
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

        /* Quiz Container */
        .quiz-container {
            max-width: 720px; /* Match original width */
            margin: 80px auto 20px; /* Space for fixed navbar */
            padding: 20px;
            background: rgba(255, 255, 255, 0.05); /* Glass effect */
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: box-shadow 0.3s ease, transform 0.3s ease;
            position: relative;
            overflow: hidden; /* For hover effect */
        }

        .quiz-container:hover {
            box-shadow: 0 6px 16px rgba(138, 43, 226, 0.5);
            border-color: #ec407a; /* Pink border on hover */
            transform: translateY(-4px); /* Lift effect */
        }

        .quiz-container::before {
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

        .quiz-container:hover::before {
            left: 100%; /* Sweeping light effect */
        }

        .quiz-header {
            font-size: 1.8rem;
            color: #000; /* Black text to match quizLS.html */
            margin-bottom: 20px;
            font-weight: 400;
            letter-spacing: 1px;
            text-align: center;
            text-transform: uppercase;
        }

        .quiz-box {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .quiz-info {
            font-size: 1rem;
            color: #000; /* Black text */
            margin-bottom: 1rem;
            background: rgba(255, 255, 255, 0.1); /* Glass effect */
            padding: 1rem;
            border-radius: 6px;
            border: 1px solid rgba(138, 43, 226, 0.5); /* Purple border */
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .quiz-info:hover {
            border-color: #ec407a; /* Pink border on hover */
            box-shadow: 0 2px 8px rgba(138, 43, 226, 0.3);
        }

        .question {
            background: rgba(255, 255, 255, 0.1); /* Glass effect */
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

        .question img {
            max-width: 200px;
            border-radius: 8px;
            margin-bottom: 0.75rem;
            border: 1px solid rgba(138, 43, 226, 0.5);
            transition: border-color 0.3s ease;
        }

        .question img:hover {
            border-color: #ec407a;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-group label {
            font-size: 0.9rem;
            font-weight: 400;
            color: #000; /* Black text */
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid rgba(138, 43, 226, 0.5); /* Purple border */
            border-radius: 6px;
            font-size: 1rem;
            color: #000;
            background: rgba(255, 255, 255, 0.1); /* Glass effect */
            resize: vertical;
            transition: border-color 0.3s ease, box-shadow 0.3s ease, transform 0.2s ease;
        }

        .form-group textarea:focus {
            border-color: #ec407a; /* Pink border */
            box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.2);
            transform: scale(1.02);
        }

        .form-group input[type="radio"] {
            width: auto;
            margin-right: 0.5rem;
            accent-color: #ec407a; /* Pink radio buttons */
        }

        .options {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-top: 0.75rem;
        }

        .error, .success {
            font-size: 1rem;
            text-align: center;
            font-weight: 400;
            text-shadow: 0 0 5px rgba(0, 0, 0, 0.5);
        }

        .error {
            color: #ff4d4d; /* Red for errors */
        }

        .success {
            color: #2ecc71; /* Green for success */
        }

        .submit-btn {
            padding: 0.5rem 1rem; /* Minimalistic size */
            background: linear-gradient(90deg, #8b008b, #b22222); /* Violet to pink */
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 400;
            cursor: pointer;
            align-self: flex-end;
            transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
        }

        .submit-btn:hover {
            background: linear-gradient(90deg, #b22222, #8b008b); /* Reversed gradient */
            transform: translateY(-2px);
            box-shadow: 0 0 12px rgba(138, 43, 226, 0.6);
        }

        .submit-btn:active {
            transform: translateY(1px);
            box-shadow: none;
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .quiz-container {
                width: 100%;
                padding: 15px;
                margin-top: 70px;
            }

            .quiz-header {
                font-size: 1.6rem;
            }

            .quiz-info, .question-text, .form-group label, .error, .success {
                font-size: 0.9rem;
            }

            .question h3 {
                font-size: 1rem;
            }

            .question img {
                max-width: 150px;
            }

            .submit-btn {
                width: 100%;
                text-align: center;
                font-size: 0.9rem;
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
        <source src="backround.mp4" type="video/mp4">
    </video>

    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-logo">
            <img src="logo.png" alt="LearnIt Logo">
            <h1>LearnIt</h1>
        </div>
        <span class="navbar-title">Take Quiz</span>
        <div class="navbar-links">
            <a href="home.php">Home</a>
            <a href="contact.php">Contact</a>
            <a href="academic_student_dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="quiz-container">
        <div class="quiz-header"><?php echo htmlspecialchars($quiz['title']); ?></div>
        <div class="quiz-box">
            <div class="quiz-info">
                <p><strong>Class:</strong> <?php echo htmlspecialchars($quiz['class']); ?></p>
                <p><strong>Subject:</strong> <?php echo htmlspecialchars($quiz['subject']); ?></p>
                <p><strong>Chapter:</strong> <?php echo htmlspecialchars($quiz['chapter']); ?></p>
                <p><strong>Type:</strong> <?php echo ucfirst(htmlspecialchars($quiz['quiz_type'])); ?></p>
            </div>
            <?php if (!empty($error)): ?>
                <p class="error"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <p class="success"><?php echo htmlspecialchars($success); ?></p>
            <?php endif; ?>
            <form action="" method="POST">
                <?php foreach ($questions as $index => $q): ?>
                    <div class="question">
                        <h3>Question <?php echo $index + 1; ?></h3>
                        <div class="question-text"><?php echo htmlspecialchars($q['question_text']); ?></div>
                        <?php if ($q['photo_path']): ?>
                            <img src="<?php echo htmlspecialchars($q['photo_path']); ?>" alt="Question Photo">
                        <?php endif; ?>
                        <div class="form-group">
                            <?php if ($quiz['quiz_type'] == 'mcq'): ?>
                                <div class="options">
                                    <?php
                                    $options = array_filter([
                                        $q['option_1'],
                                        $q['option_2'],
                                        $q['option_3'],
                                        $q['option_4']
                                    ], function($opt) { return !empty($opt); });
                                    foreach ($options as $opt_index => $option): ?>
                                        <label>
                                            <input type="radio" name="answers[<?php echo $q['id']; ?>][selected_option]" value="<?php echo $opt_index; ?>" required>
                                            <?php echo htmlspecialchars($option); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <textarea name="answers[<?php echo $q['id']; ?>][text]" placeholder="Enter your answer" required></textarea>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <button type="submit" class="submit-btn">Submit</button>
            </form>
        </div>
    </div>
</body>
</html>