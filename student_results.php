<?php
session_start();
include('db_connection.php');

if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

if (!isset($_GET['quiz_id'])) {
    echo "Quiz not specified.";
    exit();
}

$quiz_id = intval($_GET['quiz_id']);

// Fetch student answers and question details
$query = "SELECT qr.question_id, qr.selected_option, qr.is_correct, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option
          FROM quiz_responses qr
          JOIN questions q ON qr.question_id = q.id
          WHERE qr.student_id = ? AND qr.quiz_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('ii', $student_id, $quiz_id);
$stmt->execute();
$result = $stmt->get_result();

$responses = [];
while ($row = $result->fetch_assoc()) {
    $responses[] = $row;
}
$stmt->close();

if (count($responses) == 0) {
    echo "No results found for this quiz.";
    exit();
}

$total_questions = count($responses);
$correct_answers = 0;
foreach ($responses as $r) {
    if ($r['is_correct']) {
        $correct_answers++;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Quiz Results</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background:#f7f7f7; }
        .container { max-width: 700px; margin: auto; background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 0 8px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 20px; }
        .summary { margin-bottom: 30px; text-align: center; }
        .question-block { margin-bottom: 20px; }
        .correct { color: green; font-weight: bold; }
        .incorrect { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Quiz Results</h2>
        <div class="summary">
            <p><strong>Total Questions:</strong> <?= $total_questions ?></p>
            <p><strong>Correct Answers:</strong> <?= $correct_answers ?></p>
            <p><strong>Score:</strong> <?= round(($correct_answers / $total_questions) * 100, 2) ?>%</p>
        </div>

        <?php foreach ($responses as $index => $response): ?>
            <div class="question-block">
                <p><strong>Q<?= $index + 1 ?>:</strong> <?= htmlspecialchars($response['question_text']) ?></p>
                <p>Your Answer: <?= htmlspecialchars($response['selected_option']) ?> 
                    <?php if ($response['is_correct']): ?>
                        <span class="correct">(Correct)</span>
                    <?php else: ?>
                        <span class="incorrect">(Incorrect)</span>
                    <?php endif; ?>
                </p>
                <p>Correct Answer: <?= htmlspecialchars($response['correct_option']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
