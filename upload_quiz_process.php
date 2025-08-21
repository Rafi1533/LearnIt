<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

require 'db_connection.php';  // Your DB connection here

// Basic validation
$class = $_POST['class'] ?? null;
$subject = $_POST['subject'] ?? null;
$chapter = $_POST['chapter'] ?? null;
$learning_style = $_POST['learning_style'] ?? null;

if (!$class || !$subject || !$chapter || !$learning_style) {
    die("Please fill all required fields.");
}

// Insert quiz metadata
$stmt = $conn->prepare("INSERT INTO quizzes (class, subject, chapter, learning_style) VALUES (?, ?, ?, ?)");
$stmt->bind_param("isss", $class, $subject, $chapter, $learning_style);
$stmt->execute();
$quiz_id = $stmt->insert_id;
$stmt->close();

$questions = $_POST['questions'] ?? [];
$media_files = $_FILES['media_files'] ?? [];

// Same initial code, then:

foreach ($questions as $index => $q) {
    $text = $conn->real_escape_string($q['text']);
    $type = 'mcq';  // fixed

    $options_json = null;
    if (isset($q['options'])) {
        $opts = array_filter(array_map('trim', $q['options']));
        if (count($opts) < 2) {
            die("Each MCQ must have at least 2 options.");
        }
        $options_json = json_encode(array_values($opts));
    } else {
        die("Options missing for question " . ($index + 1));
    }

    $correct_option = isset($q['correct_option']) ? intval($q['correct_option']) : -1;
    if ($correct_option < 0 || $correct_option >= count($opts)) {
        die("Please select a valid correct option for question " . ($index + 1));
    }

    // Handle media upload (same as before)
    $media_path = null;
    if (isset($media_files['name'][$index]) && $media_files['name'][$index] != '') {
        // ... same media handling code ...
    }

    $stmt = $conn->prepare("INSERT INTO questions (quiz_id, question_text, question_type, options, correct_option, media) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssis", $quiz_id, $text, $type, $options_json, $correct_option, $media_path);
    $stmt->execute();
    $stmt->close();
}

header("Location: upload_quiz.php?success=1");
exit();
?>
