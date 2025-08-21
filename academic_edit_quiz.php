<?php
session_start();
require 'db_connection.php';

// Debug: Log session variables
file_put_contents('session_debug.log', "academic_edit_quiz.php: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for session conflict (student session active)
if (isset($_SESSION['student_id'])) {
    unset($_SESSION['student_id']);
    unset($_SESSION['student_name']);
    unset($_SESSION['email']);
    unset($_SESSION['class']);
    file_put_contents('session_debug.log', "academic_edit_quiz.php: Cleared student session variables\n", FILE_APPEND);
}

// Check if admin session is active
if (!isset($_SESSION['admin'])) {
    file_put_contents('session_debug.log', "academic_edit_quiz.php: Admin session not set, redirecting to admin_login.php\n", FILE_APPEND);
    header("Location: admin_login.php");
    exit();
}

// Fetch quiz details
$quiz_id = $_GET['id'] ?? 0;
$sql = "SELECT * FROM academic_quizzes WHERE id = ? AND admin_id = (SELECT id FROM admins WHERE username = ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $quiz_id, $_SESSION['admin']);
$stmt->execute();
$quiz = $stmt->get_result()->fetch_assoc();

if (!$quiz) {
    header("Location: academic_teacher_dashboard.php");
    exit();
}

// Fetch questions
$sql = "SELECT * FROM academic_questions WHERE quiz_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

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
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $sql = "UPDATE academic_quizzes SET title = ?, class = ?, learning_style = ?, subject = ?, chapter = ?, quiz_type = ? WHERE id = ? AND admin_id = (SELECT id FROM admins WHERE username = ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssis", $title, $class, $learning_style, $subject, $chapter, $quiz_type, $quiz_id, $_SESSION['admin']);
            if ($stmt->execute()) {
                $sql = "DELETE FROM academic_questions WHERE quiz_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $quiz_id);
                $stmt->execute();
                foreach ($questions as $index => $q) {
                    $question_text = trim($q['text']);
                    $photo_path = $q['existing_photo'] ?? null;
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
                    $success = "Quiz updated successfully!";
                }
            } else {
                $error = "Failed to update quiz: " . $conn->error;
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
    <title>Edit Quiz - LearnIt</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background: #f7f8fa;
            overflow-x: hidden;
        }
        .navbar {
            width: 100%;
            background: #1a202c;
            padding: 1rem;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: background-color 0.3s ease;
        }
        .navbar:hover {
            background-color: #2d3748;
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
            background-color: #4299e1;
            transition: width 0.3s ease;
        }
        .navbar a:hover::after {
            width: 100%;
        }
        .navbar a:hover {
            color: #4299e1;
        }
        .main-content {
            padding: 2rem;
            flex-grow: 1;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            overflow-y: auto;
        }
        .form-container {
            background: #ffffff;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 800px;
        }
        .form-header {
            font-size: 1.75rem;
            font-weight: 600;
            color: #1a202c;
            margin-bottom: 1rem;
        }
        .form-box {
            font-size: 1.125rem;
            color: #4a5568;
        }
        .form-box input, .form-box select, .form-box textarea, .form-box input[type="file"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }
        .form-box input[type="radio"] {
            width: auto;
            margin-right: 5px;
        }
        .form-box button {
            background: #4299e1;
            color: #ffffff;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 10px 5px;
        }
        .form-box button:hover {
            background: #2b6cb0;
        }
        .form-box .delete-btn {
            background: #e53e3e;
        }
        .form-box .delete-btn:hover {
            background: #c53030;
        }
        .error, .success {
            margin: 10px 0;
            font-size: 1rem;
        }
        .error { color: red; }
        .success { color: green; }
        .question {
            margin-bottom: 20px;
            padding: 10px;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }
        .option {
            margin-left: 20px;
            display: flex;
            align-items: center;
        }
        .correct-option {
            margin-top: 10px;
            margin-left: 20px;
        }
        .photo-preview {
            max-width: 200px;
            margin-bottom: 10px;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            .form-container {
                width: 90%;
            }
        }
    </style>
    <script>
        let questionCount = <?php echo count($questions); ?>;

        function addQuestion() {
            const quizType = document.querySelector('select[name="quiz_type"]').value;
            const questionsDiv = document.getElementById('questions');
            const questionDiv = document.createElement('div');
            questionDiv.className = 'question';
            questionDiv.innerHTML = `
                <h3>Question ${questionCount + 1}</h3>
                <textarea name="questions[${questionCount}][text]" placeholder="Question Text" required></textarea>
                <input type="file" name="questions[${questionCount}][photo]" accept="image/*">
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
                const existingPhoto = q.querySelector('input[name$="[existing_photo]"]');
                textarea.name = `questions[${index}][text]`;
                fileInput.name = `questions[${index}][photo]`;
                if (existingPhoto) {
                    existingPhoto.name = `questions[${index}][existing_photo]`;
                }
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
                button.style.display = questions.length > 1 ? 'inline-block' : 'none';
            });
        }

        function updateForm() {
            const quizType = document.querySelector('select[name="quiz_type"]').value;
            const questionsDiv = document.getElementById('questions');
            questionsDiv.innerHTML = `
                <div class="question">
                    <h3>Question 1</h3>
                    <textarea name="questions[0][text]" placeholder="Question Text" required></textarea>
                    <input type="file" name="questions[0][photo]" accept="image/*">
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
        Edit Quiz
        <div>
            <a href="academic_teacher_dashboard.php">Back to Teacher Dashboard</a>
            <a href="admin_logout.php">Logout</a>
        </div>
    </div>
    <div class="main-content">
        <div class="form-container">
            <div class="form-header">Edit Quiz</div>
            <div class="form-box">
                <?php if (!empty($error)): ?>
                    <p class="error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                <?php if (!empty($success)): ?>
                    <p class="success"><?php echo htmlspecialchars($success); ?></p>
                <?php endif; ?>
                <form action="" method="POST" enctype="multipart/form-data">
                    <input type="text" name="title" placeholder="Quiz Title" value="<?php echo htmlspecialchars($quiz['title']); ?>" required>
                    <input type="text" name="class" placeholder="Class (e.g., 10)" value="<?php echo htmlspecialchars($quiz['class']); ?>" required>
                    <select name="learning_style" required>
                        <option value="">Select Learning Style</option>
                        <option value="visual" <?php echo $quiz['learning_style'] == 'visual' ? 'selected' : ''; ?>>Visual</option>
                        <option value="auditory" <?php echo $quiz['learning_style'] == 'auditory' ? 'selected' : ''; ?>>Auditory</option>
                        <option value="kinesthetic" <?php echo $quiz['learning_style'] == 'kinesthetic' ? 'selected' : ''; ?>>Kinesthetic</option>
                    </select>
                    <input type="text" name="subject" placeholder="Subject" value="<?php echo htmlspecialchars($quiz['subject']); ?>" required>
                    <input type="text" name="chapter" placeholder="Chapter" value="<?php echo htmlspecialchars($quiz['chapter']); ?>" required>
                    <select name="quiz_type" onchange="updateForm()" required>
                        <option value="">Select Quiz Type</option>
                        <option value="broad" <?php echo $quiz['quiz_type'] == 'broad' ? 'selected' : ''; ?>>Broad</option>
                        <option value="subjective" <?php echo $quiz['quiz_type'] == 'subjective' ? 'selected' : ''; ?>>Subjective</option>
                        <option value="mcq" <?php echo $quiz['quiz_type'] == 'mcq' ? 'selected' : ''; ?>>MCQ</option>
                    </select>
                    <div id="questions">
                        <?php foreach ($questions as $index => $q): ?>
                            <div class="question">
                                <h3>Question <?php echo $index + 1; ?></h3>
                                <textarea name="questions[<?php echo $index; ?>][text]" placeholder="Question Text" required><?php echo htmlspecialchars($q['question_text']); ?></textarea>
                                <?php if ($q['photo_path']): ?>
                                    <img src="<?php echo htmlspecialchars($q['photo_path']); ?>" class="photo-preview" alt="Question Photo">
                                    <input type="hidden" name="questions[<?php echo $index; ?>][existing_photo]" value="<?php echo htmlspecialchars($q['photo_path']); ?>">
                                <?php endif; ?>
                                <input type="file" name="questions[<?php echo $index; ?>][photo]" accept="image/*">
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
                                            <div class="option">
                                                <input type="text" name="questions[<?php echo $index; ?>][options][]" placeholder="Option <?php echo $opt_index + 1; ?>" value="<?php echo htmlspecialchars($option); ?>" required>
                                                <input type="radio" name="questions[<?php echo $index; ?>][correct_option]" value="<?php echo $opt_index; ?>" <?php echo $q['correct_option'] == $opt_index ? 'checked' : ''; ?> required>
                                            </div>
                                        <?php endforeach; ?>
                                        <button type="button" onclick="addOption(this)">Add Option</button>
                                    </div>
                                <?php endif; ?>
                                <button type="button" class="delete-btn" onclick="deleteQuestion(this)">Delete Question</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" onclick="addQuestion()">Add Question</button>
                    <button type="submit">Update Quiz</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>