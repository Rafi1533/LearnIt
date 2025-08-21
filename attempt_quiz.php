<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

include('db_connection.php');

$student_id = $_SESSION['student_id'];

if (!isset($_GET['quiz_id'])) {
    echo "Quiz ID not specified.";
    exit();
}

$quiz_id = intval($_GET['quiz_id']);

// Fetch quiz info
$qryQuiz = $conn->prepare("SELECT * FROM quizzes WHERE id = ?");
$qryQuiz->bind_param("i", $quiz_id);
$qryQuiz->execute();
$quizResult = $qryQuiz->get_result();

if ($quizResult->num_rows === 0) {
    echo "Quiz not found.";
    exit();
}
$quiz = $quizResult->fetch_assoc();

// Fetch questions for this quiz
$qryQuestions = $conn->prepare("SELECT * FROM questions WHERE quiz_id = ?");
$qryQuestions->bind_param("i", $quiz_id);
$qryQuestions->execute();
$questionsResult = $qryQuestions->get_result();

$questions = [];
while ($row = $questionsResult->fetch_assoc()) {
    $options = json_decode($row['options'], true);
    if (!is_array($options)) $options = [];
    $questions[] = [
        'id' => $row['id'],
        'question_text' => $row['question_text'],
        'question_type' => $row['question_type'],
        'options' => $options,
        'correct_option' => $row['correct_option'],
        'media' => $row['media']
    ];
}

$score = null;  // To show immediate result after submission

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Insert into quiz_results
    $insertResult = $conn->prepare("INSERT INTO quiz_results (student_id, quiz_id) VALUES (?, ?)");
    $insertResult->bind_param("ii", $student_id, $quiz_id);
    $insertResult->execute();
    $result_id = $insertResult->insert_id;

    $correct_count = 0;

    foreach ($questions as $q) {
        $q_id = $q['id'];
        $answer_given = null;
        if ($q['question_type'] === 'mcq') {
            if (isset($_POST['question_' . $q_id])) {
                $selected_option_index = intval($_POST['question_' . $q_id]);
                // Store 1-based option id (since DB correct_option is probably 1-based)
                $selected_option_id = $selected_option_index + 1;

                // Save response
                $insertResponse = $conn->prepare("INSERT INTO quiz_responses (student_id, quiz_id, question_id, selected_option_id) VALUES (?, ?, ?, ?)");
                $insertResponse->bind_param("iiii", $student_id, $quiz_id, $q_id, $selected_option_id);
                $insertResponse->execute();

                // Check correctness
                if ($selected_option_id === intval($q['correct_option'])) {
                    $correct_count++;
                }
            }
        } elseif ($q['question_type'] === 'text') {
            // Save text answers - assuming quiz_responses table has a 'text_response' column for this
            if (isset($_POST['question_' . $q_id]) && trim($_POST['question_' . $q_id]) !== '') {
                $text_answer = trim($_POST['question_' . $q_id]);

                // Insert with selected_option_id = 0 (or NULL) and text_response filled
                $insertResponse = $conn->prepare("INSERT INTO quiz_responses (student_id, quiz_id, question_id, selected_option_id, text_response) VALUES (?, ?, ?, 0, ?)");
                $insertResponse->bind_param("iiis", $student_id, $quiz_id, $q_id, $text_answer);
                $insertResponse->execute();

                // For text questions, correctness can be judged manually later, so no scoring here
            }
        }
    }

    // Calculate score percentage for MCQ only
    $total_mcq = 0;
    foreach ($questions as $q) {
        if ($q['question_type'] === 'mcq') $total_mcq++;
    }
    $score = $total_mcq > 0 ? round(($correct_count / $total_mcq) * 100, 2) : null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Attempt Quiz: <?= htmlspecialchars($quiz['subject']) ?> - <?= htmlspecialchars($quiz['chapter']) ?></title>
<style>
    body {
        font-family: Arial, sans-serif;
        background: #f0f4f8;
        margin: 0; padding: 20px;
    }
    .container {
        max-width: 700px;
        margin: 0 auto;
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 0 12px rgba(0,0,0,0.1);
    }
    h1, h2 {
        color: #2c3e50;
        text-align: center;
    }
    .question {
        margin-bottom: 25px;
    }
    .question h3 {
        margin-bottom: 10px;
        color: #34495e;
    }
    label {
        display: block;
        margin-bottom: 8px;
        cursor: pointer;
        font-size: 16px;
        color: #2c3e50;
        transition: color 0.3s;
    }
    input[type="radio"] {
        margin-right: 10px;
        cursor: pointer;
    }
    label:hover {
        color: #1abc9c;
    }
    textarea {
        width: 100%;
        height: 80px;
        font-size: 16px;
        padding: 8px;
        border-radius: 6px;
        border: 1px solid #ccc;
        resize: vertical;
    }
    button {
        display: block;
        background: #1abc9c;
        color: white;
        border: none;
        padding: 12px 20px;
        font-size: 18px;
        border-radius: 6px;
        cursor: pointer;
        margin: 30px auto 0;
        transition: background-color 0.3s;
    }
    button:hover {
        background: #16a085;
    }
    .result {
        background: #dff0d8;
        color: #3c763d;
        border-radius: 8px;
        padding: 15px 20px;
        text-align: center;
        margin-bottom: 20px;
        font-size: 20px;
        font-weight: bold;
    }
</style>
</head>
<body>

<div class="container">
    <h1>Attempt Quiz</h1>
    <h2><?= htmlspecialchars($quiz['subject']) ?> - <?= htmlspecialchars($quiz['chapter']) ?></h2>

    <?php if ($score !== null): ?>
        <div class="result">
            Your Score: <?= $score ?>% (<?= $correct_count ?>/<?= $total_mcq ?> correct MCQ questions)
        </div>
        <p><a href="student_dashboard.php">Back to Dashboard</a></p>
    <?php else: ?>
        <form method="POST">
            <?php foreach ($questions as $index => $q): ?>
                <div class="question">
                    <h3><?= ($index + 1) . ". " . htmlspecialchars($q['question_text']) ?></h3>

                    <?php if ($q['question_type'] === 'mcq'): ?>
                        <?php foreach ($q['options'] as $optIndex => $optionText): ?>
                            <label>
                                <input type="radio" name="question_<?= $q['id'] ?>" value="<?= $optIndex ?>" required>
                                <?= htmlspecialchars($optionText) ?>
                            </label>
                        <?php endforeach; ?>
                    <?php elseif ($q['question_type'] === 'text'): ?>
                        <textarea name="question_<?= $q['id'] ?>" placeholder="Type your answer here..." required></textarea>
                    <?php else: ?>
                        <em>Unknown question type: <?= htmlspecialchars($q['question_type']) ?></em>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <button type="submit">Submit Quiz</button>
        </form>
    <?php endif; ?>
</div>

</body>
</html>
