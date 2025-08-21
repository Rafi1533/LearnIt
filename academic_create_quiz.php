<?php
session_start();
require 'db_connection.php';

// Debug: Log session variables
file_put_contents('session_debug.log', "academic_create_quiz.php: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for session conflict (student session active)
if (isset($_SESSION['student_id'])) {
    unset($_SESSION['student_id']);
    unset($_SESSION['student_name']);
    unset($_SESSION['email']);
    unset($_SESSION['class']);
    file_put_contents('session_debug.log', "academic_create_quiz.php: Cleared student session variables\n", FILE_APPEND);
}

// Check if admin session is active
if (!isset($_SESSION['admin'])) {
    file_put_contents('session_debug.log', "academic_create_quiz.php: Admin session not set, redirecting to admin_login.php\n", FILE_APPEND);
    header("Location: admin_login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $class = trim($_POST['class']);
    $learning_style = trim($_POST['learning_style']);
    $subject = trim($_POST['subject']);
    $chapter = trim($_POST['chapter']);
    $quiz_type = trim($_POST['quiz_type']);
    $questions = $_POST['questions'] ?? [];

    if (empty($title) || empty($class) || empty($learning_style) || empty($subject) || empty($chapter) || empty($quiz_type) || empty($questions)) {
        $error = "All fields are required!";
    } else {
        // Validate quiz type
        if (!in_array($quiz_type, ['broad', 'subjective', 'mcq'])) {
            $error = "Invalid quiz type!";
        } else {
            // Handle file uploads
            $upload_dir = 'Uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $sql = "INSERT INTO academic_quizzes (admin_id, title, class, learning_style, subject, chapter, quiz_type, created_at) VALUES ((SELECT id FROM admins WHERE username = ?), ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssss", $_SESSION['admin'], $title, $class, $learning_style, $subject, $chapter, $quiz_type);
            if ($stmt->execute()) {
                $quiz_id = $conn->insert_id;
                foreach ($questions as $index => $q) {
                    $question_text = trim($q['text']);
                    $photo_path = null;
                    if (!empty($_FILES['questions']['name'][$index]['photo'])) {
                        $photo = $_FILES['questions']['name'][$index]['photo'];
                        $photo_tmp = $_FILES['questions']['tmp_name'][$index]['photo'];
                        $photo_path = $upload_dir . uniqid() . '_' . basename($photo);
                        move_uploaded_file($photo_tmp, $photo_path);
                    }
                    if ($quiz_type == 'mcq') {
                        $options = array_map('trim', $q['options'] ?? []);
                        $correct_option = isset($q['correct_option']) ? trim($q['correct_option']) : null;
                        if (count($options) < 2 || !isset($correct_option) || !is_numeric($correct_option) || $correct_option < 0 || $correct_option >= count($options)) {
                            $error = "MCQ questions require at least 2 options and a valid correct option!";
                            break;
                        }
                        $sql = "INSERT INTO academic_questions (quiz_id, question_text, option_1, option_2, option_3, option_4, correct_option, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                        $stmt = $conn->prepare($sql);
                        $option_1 = $options[0] ?? null;
                        $option_2 = $options[1] ?? null;
                        $option_3 = $options[2] ?? null;
                        $option_4 = $options[3] ?? null;
                        $stmt->bind_param("isssssss", $quiz_id, $question_text, $option_1, $option_2, $option_3, $option_4, $correct_option, $photo_path);
                    } else {
                        $sql = "INSERT INTO academic_questions (quiz_id, question_text, photo_path) VALUES (?, ?, ?)";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("iss", $quiz_id, $question_text, $photo_path);
                    }
                    if (!$stmt->execute()) {
                        $error = "Failed to add question: " . $conn->error;
                        break;
                    }
                }
                if (empty($error)) {
                    $success = "Quiz created successfully!";
                }
            } else {
                $error = "Failed to create quiz: " . $conn->error;
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Quiz - LearnIt</title>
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
            width: 100%;
            background: linear-gradient(135deg, rgba(106, 27, 154, 0.8), rgba(236, 64, 122, 0.8)); /* Violet to pink gradient */
            padding: 1rem 2rem;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .navbar:hover {
            background: linear-gradient(135deg, rgba(138, 43, 226, 0.9), rgba(236, 64, 122, 0.9));
        }

        .navbar a {
            color: #e2e8f0;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 500;
            margin: 0 1rem;
            position: relative;
            transition: color 0.3s ease;
        }

        .navbar a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -4px;
            left: 0;
            background-color: #ec407a;
            transition: width 0.3s ease;
        }

        .navbar a:hover::after {
            width: 100%;
        }

        .navbar a:hover {
            color: #ec407a;
        }

        .navbar span {
            font-size: 1.25rem;
            font-weight: 400;
            text-transform: uppercase;
            text-shadow: 0 0 8px rgba(138, 43, 226, 0.6);
        }

        /* Form Container */
        .form-container {
            max-width: 800px;
            margin: 100px auto 40px; /* Increased margin-top for navbar */
            padding: 2rem;
            background: rgba(255, 255, 255, 0.61);
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            z-index: 10;
            transition: border-color 0.3s ease;
        }

        .form-container:hover {
            border-color: #ec407a;
        }

        .form-header {
            font-size: 1.8rem;
            color: #000;
            margin-bottom: 2rem;
            font-weight: 400;
            text-align: center;
        }

        .form-box {
            display: flex;
            flex-direction: column;
            gap: 2rem; /* Increased for more separation */
            z-index: 20;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            z-index: 30;
        }

        .form-group label {
            font-size: 0.9rem;
            color: #000;
            font-weight: 400;
        }

        .form-box input,
        .form-box select,
        .form-box textarea,
        .form-box input[type="file"] {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid rgba(138, 43, 226, 0.5);
            border-radius: 6px;
            font-size: 1rem;
            color: #000;
            background: rgba(255, 255, 255, 0.15);
            transition: border-color 0.3s ease;
            z-index: 40;
        }

        .form-box input:focus,
        .form-box select:focus,
        .form-box textarea:focus {
            border-color: #ec407a;
            outline: none;
        }

        .form-box input[type="radio"] {
            width: auto;
            margin-right: 0.75rem;
            accent-color: #ec407a;
            z-index: 50;
        }

        .form-box textarea {
            resize: vertical;
            min-height: 140px; /* Increased for more space */
        }

        .form-box button {
            padding: 0.75rem 1.5rem;
            background: linear-gradient(90deg, #8b008b, #b22222);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 400;
            cursor: pointer;
            transition: background 0.3s ease;
            z-index: 60;
        }

        .form-box button:hover {
            background: linear-gradient(90deg, #b22222, #8b008b);
        }

        .form-box .delete-btn {
            background: linear-gradient(90deg, #e53e3e, #b22222);
        }

        .form-box .delete-btn:hover {
            background: linear-gradient(90deg, #b22222, #e53e3e);
        }

        .error,
        .success {
            font-size: 1rem;
            text-align: center;
            font-weight: 400;
            padding: 0.75rem;
            margin-bottom: 1rem;
            z-index: 70;
        }

        .error {
            color: #ff4d4d;
        }

        .success {
            color: #2ecc71;
        }

        .question {
            background: rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
            border: 1px solid rgba(138, 43, 226, 0.5);
            border-radius: 6px;
            margin-bottom: 2rem; /* Increased for separation */
            transition: border-color 0.3s ease;
            z-index: 80;
        }

        .question:hover {
            border-color: #ec407a;
        }

        .question h3 {
            font-size: 1.1rem;
            font-weight: 400;
            color: #000;
            margin-bottom: 1.25rem;
            z-index: 90;
        }

        .options {
            display: flex;
            flex-direction: column;
            gap: 1rem; /* Increased for more space */
            margin-top: 1rem;
            z-index: 100;
        }

        .option {
            display: flex;
            align-items: center;
            gap: 1rem; /* Increased for separation */
            margin-bottom: 0.75rem;
            z-index: 110;
        }

        .option input[type="text"] {
            flex: 1;
        }

        .form-buttons {
            display: flex;
            gap: 1.5rem; /* Increased for button separation */
            justify-content: flex-start;
            z-index: 120;
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .form-container {
                width: 100%;
                padding: 1.5rem;
                margin-top: 80px;
            }

            .form-header {
                font-size: 1.6rem;
            }

            .form-box {
                gap: 1.5rem;
            }

            .form-box input,
            .form-box select,
            .form-box textarea,
            .form-box button,
            .error,
            .success {
                font-size: 0.9rem;
            }

            .form-box button {
                padding: 0.5rem 1rem;
            }

            .question {
                padding: 1rem;
                margin-bottom: 1.5rem;
            }

            .question h3 {
                font-size: 1rem;
            }

            .options {
                gap: 0.75rem;
            }

            .option {
                gap: 0.75rem;
            }

            .form-buttons {
                gap: 1rem;
            }

            .navbar {
                font-size: 0.9rem;
                padding: 0.8rem 1rem;
            }

            .navbar a {
                margin: 0 0.5rem;
            }
        }
    </style>
    <script>
        let questionCount = 1;

        function addQuestion() {
            const quizType = document.querySelector('select[name="quiz_type"]').value;
            const questionsDiv = document.getElementById('questions');
            const questionDiv = document.createElement('div');
            questionDiv.className = 'question';
            questionDiv.innerHTML = `
                <h3>Question ${questionCount + 1}</h3>
                <div class="form-group">
                    <label for="question-${questionCount}-text">Question Text</label>
                    <textarea name="questions[${questionCount}][text]" id="question-${questionCount}-text" placeholder="Enter question text" required></textarea>
                </div>
                <div class="form-group">
                    <label for="question-${questionCount}-photo">Upload Photo (Optional)</label>
                    <input type="file" name="questions[${questionCount}][photo]" id="question-${questionCount}-photo" accept="image/*">
                </div>
                ${quizType === 'mcq' ? `
                    <div class="options">
                        <div class="option">
                            <input type="text" name="questions[${questionCount}][options][]" placeholder="Option 1" required>
                            <input type="radio" name="questions[${questionCount}][correct_option]" value="0" required>
                        </div>
                        <div class="option">
                            <input type="text" name="questions[${questionCount}][options][]" placeholder="Option 2" required>
                            <input type="radio" name="questions[${questionCount}][correct_option]" value="1" required>
                        </div>
                        <button type="button" onclick="addOption(this)">Add Option</button>
                    </div>
                ` : ''}
                <button type="button" class="delete-btn" onclick="deleteQuestion(this)">Delete Question</button>
            `;
            questionsDiv.appendChild(questionDiv);
            questionCount++;
            updateDeleteButtons();
        }

        function addOption(button) {
            const optionsDiv = button.parentElement;
            const questionIndex = optionsDiv.parentElement.querySelector('textarea').name.match(/\[(\d+)\]/)[1];
            const optionCount = optionsDiv.querySelectorAll('.option').length;
            const optionDiv = document.createElement('div');
            optionDiv.className = 'option';
            optionDiv.innerHTML = `
                <input type="text" name="questions[${questionIndex}][options][]" placeholder="Option ${optionCount + 1}" required>
                <input type="radio" name="questions[${questionIndex}][correct_option]" value="${optionCount}" required>
            `;
            optionsDiv.insertBefore(optionDiv, button);
        }

        function deleteQuestion(button) {
            const questions = document.querySelectorAll('.question');
            if (questions.length > 1) {
                button.parentElement.remove();
                questionCount--;
                updateQuestionNumbers();
            } else {
                alert('At least one question is required!');
            }
        }

        function updateQuestionNumbers() {
            const questions = document.querySelectorAll('.question');
            questions.forEach((q, index) => {
                const h3 = q.querySelector('h3');
                h3.textContent = `Question ${index + 1}`;
                const textarea = q.querySelector('textarea');
                const fileInput = q.querySelector('input[type="file"]');
                const options = q.querySelectorAll('.option input[type="text"]');
                const radios = q.querySelectorAll('.option input[type="radio"]');
                textarea.name = `questions[${index}][text]`;
                textarea.id = `question-${index}-text`;
                fileInput.name = `questions[${index}][photo]`;
                fileInput.id = `question-${index}-photo`;
                if (options.length > 0) {
                    options.forEach((opt, optIndex) => {
                        opt.name = `questions[${index}][options][${optIndex}]`;
                    });
                    radios.forEach((radio, radioIndex) => {
                        radio.name = `questions[${index}][correct_option]`;
                        radio.value = radioIndex;
                    });
                }
            });
        }

        function updateDeleteButtons() {
            const questions = document.querySelectorAll('.question');
            const deleteButtons = document.querySelectorAll('.delete-btn');
            deleteButtons.forEach(button => {
                button.style.display = questions.length > 1 ? 'block' : 'none'; /* Changed to block for spacing */
            });
        }

        function updateForm() {
            const quizType = document.querySelector('select[name="quiz_type"]').value;
            const questionsDiv = document.getElementById('questions');
            questionsDiv.innerHTML = `
                <div class="question">
                    <h3>Question 1</h3>
                    <div class="form-group">
                        <label for="question-0-text">Question Text</label>
                        <textarea name="questions[0][text]" id="question-0-text" placeholder="Enter question text" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="question-0-photo">Upload Photo (Optional)</label>
                        <input type="file" name="questions[0][photo]" id="question-0-photo" accept="image/*">
                    </div>
                    ${quizType === 'mcq' ? `
                        <div class="options">
                            <div class="option">
                                <input type="text" name="questions[0][options][]" placeholder="Option 1" required>
                                <input type="radio" name="questions[0][correct_option]" value="0" required>
                            </div>
                            <div class="option">
                                <input type="text" name="questions[0][options][]" placeholder="Option 2" required>
                                <input type="radio" name="questions[0][correct_option]" value="1" required>
                            </div>
                            <button type="button" onclick="addOption(this)">Add Option</button>
                        </div>
                    ` : ''}
                    <button type="button" class="delete-btn" onclick="deleteQuestion(this)" style="display: none;">Delete Question</button>
                </div>
            `;
            questionCount = 1;
            updateDeleteButtons();
        }

        window.onload = updateDeleteButtons;
    </script>
</head>
<body>
    <div class="navbar">
        <div>
            <a href="home.php">Home</a>
            <a href="contact.php">Contact Us</a>
        </div>
        <span>Create Quiz</span>
        <div>
            <a href="academic_teacher_dashboard.php">Back to Teacher Dashboard</a>
            <a href="admin_logout.php">Logout</a>
        </div>
    </div>
    <div class="main-content">
        <div class="form-container">
            <div class="form-header">Create New Quiz</div>
            <div class="form-box">
                <?php if (!empty($error)): ?>
                    <p class="error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                <?php if (!empty($success)): ?>
                    <p class="success"><?php echo htmlspecialchars($success); ?></p>
                <?php endif; ?>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="title">Quiz Title</label>
                        <input type="text" name="title" id="title" placeholder="Enter quiz title" required>
                    </div>
                    <div class="form-group">
                        <label for="class">Class</label>
                        <input type="text" name="class" id="class" placeholder="e.g., 10" required>
                    </div>
                    <div class="form-group">
                        <label for="learning_style">Learning Style</label>
                        <select name="learning_style" id="learning_style" required>
                            <option value="">Select Learning Style</option>
                            <option value="visual">Visual</option>
                            <option value="auditory">Auditory</option>
                            <option value="kinesthetic">Kinesthetic</option>
                            <option value="reading_writing">Reading/Writing</option>
                            <option value="logical">Logical</option>
                            <option value="social">Social</option>
                            <option value="solitary">Solitary</option>
                            <option value="naturalist">Naturalist</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" name="subject" id="subject" placeholder="Enter subject" required>
                    </div>
                    <div class="form-group">
                        <label for="chapter">Chapter</label>
                        <input type="text" name="chapter" id="chapter" placeholder="Enter chapter" required>
                    </div>
                    <div class="form-group">
                        <label for="quiz_type">Quiz Type</label>
                        <select name="quiz_type" id="quiz_type" onchange="updateForm()" required>
                            <option value="">Select Quiz Type</option>
                            <option value="mcq">MCQ</option>
                        </select>
                    </div>
                    <div id="questions">
                        <div class="question">
                            <h3>Question 1</h3>
                            <div class="form-group">
                                <label for="question-0-text">Question Text</label>
                                <textarea name="questions[0][text]" id="question-0-text" placeholder="Enter question text" required></textarea>
                            </div>
                            <div class="form-group">
                                <label for="question-0-photo">Upload Photo (Optional)</label>
                                <input type="file" name="questions[0][photo]" id="question-0-photo" accept="image/*">
                            </div>
                            <button type="button" class="delete-btn" onclick="deleteQuestion(this)" style="display: none;">Delete Question</button>
                        </div>
                    </div>
                    <div class="form-group form-buttons">
                        <button type="button" onclick="addQuestion()">Add Question</button>
                        <button type="submit">Create Quiz</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>