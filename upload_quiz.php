<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Upload Quiz</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet" />
<style>
    body {
        font-family: 'Poppins', sans-serif;
        padding: 20px;
        background: #f4f4f4;
    }
    .navbar {
        background: #1a73e8;
        padding: 10px;
        text-align: center;
    }
    .navbar a {
        color: white;
        margin: 0 15px;
        text-decoration: none;
        font-weight: 600;
    }
    .container {
        background: white;
        padding: 20px;
        border-radius: 8px;
        max-width: 1000px;
        margin: 30px auto;
        box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }
    h2 {
        color: #1a73e8;
    }
    label {
        font-weight: 600;
        display: block;
        margin-top: 15px;
    }
    input, select, textarea {
        width: 100%;
        padding: 8px;
        margin-top: 5px;
        border: 1.5px solid #ccc;
        border-radius: 5px;
        font-size: 1rem;
        resize: vertical;
    }
    textarea {
        min-height: 60px;
    }
    .add-btn {
        background: #1a73e8;
        color: white;
        padding: 10px 18px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        margin-top: 10px;
        font-size: 1rem;
        font-weight: 600;
    }
    .remove-btn {
        background: #e84545;
        color: white;
        padding: 4px 10px;
        border: none;
        border-radius: 3px;
        cursor: pointer;
        float: right;
        margin-top: -10px;
    }
    .question-block {
        border: 1px solid #ddd;
        margin: 20px 0;
        padding: 15px;
        border-radius: 6px;
        background: #f9faff;
        position: relative;
    }
    .success-message {
        background: #d4edda;
        color: #155724;
        padding: 12px 18px;
        border-radius: 6px;
        margin-bottom: 20px;
        border: 1px solid #c3e6cb;
        font-weight: 600;
    }
</style>
</head>
<body>

<div class="navbar">
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="upload_quiz.php">Upload Quiz</a>
    <a href="manage_quizzes.php">Manage Quizzes</a>
    <a href="logout.php">Logout</a>
</div>

<div class="container">
    <h2>Upload New Quiz</h2>

    <?php if (isset($_GET['success'])): ?>
        <div class="success-message">Quiz uploaded successfully!</div>
    <?php endif; ?>

    <form action="upload_quiz_process.php" method="POST" enctype="multipart/form-data" id="quizForm">
        <label>Class</label>
        <input type="number" name="class" required min="1" max="10" />

        <label>Subject</label>
        <input type="text" name="subject" required />

        <label>Chapter</label>
        <input type="text" name="chapter" required />

        <label>Learning Style</label>
        <select name="learning_style" required>
            <option value="">Select Style</option>
            <option value="Visual">Visual</option>
            <option value="Auditory">Auditory</option>
            <option value="Reading/Writing">Reading/Writing</option>
            <option value="Kinesthetic">Kinesthetic</option>
            <option value="Logical">Logical</option>
            <option value="Social">Social</option>
            <option value="Solitary">Solitary</option>
            <option value="Musical">Musical</option>
            <option value="Naturalistic">Naturalistic</option>
        </select>

        <div id="questions-container"></div>

        <button type="button" class="add-btn" onclick="addQuestion()">+ Add Question</button><br /><br />
        <input type="submit" value="Upload Quiz" class="add-btn" />
    </form>
</div>

<!-- Keep everything same above -->

<script>
let questionCount = 0;

function addQuestion() {
    const container = document.getElementById('questions-container');
    const qBlock = document.createElement('div');
    qBlock.className = 'question-block';
    qBlock.innerHTML = `
        <button type="button" class="remove-btn" onclick="this.parentNode.remove()">Remove</button>

        <label>Question Text</label>
        <textarea name="questions[${questionCount}][text]" required></textarea>

        <label>Multimedia (optional)</label>
        <input type="file" name="media_files[${questionCount}]" accept="image/*,video/*,audio/*" />

        <label>Options (Select the correct one)</label>
        <div id="option-list-${questionCount}">
            <div>
                <input type="radio" name="questions[${questionCount}][correct_option]" value="0" required />
                <input type="text" name="questions[${questionCount}][options][]" placeholder="Option 1" required />
            </div>
        </div>
        <button type="button" class="add-btn" onclick="addOption(${questionCount})">+ Add Option</button>
    `;
    container.appendChild(qBlock);
    questionCount++;
}

function addOption(qIndex) {
    const list = document.getElementById(`option-list-${qIndex}`);
    const optionCount = list.children.length;

    const div = document.createElement('div');

    div.innerHTML = `
        <input type="radio" name="questions[${qIndex}][correct_option]" value="${optionCount}" required />
        <input type="text" name="questions[${qIndex}][options][]" placeholder="Option ${optionCount + 1}" required />
    `;
    list.appendChild(div);
}
</script>


</body>
</html>
