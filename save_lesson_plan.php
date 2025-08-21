<?php
header('Content-Type: application/json');
include 'db_connection.php';

$plan_id = isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0;
$username = isset($_POST['username']) ? $conn->real_escape_string($_POST['username']) : '';
$school_name = isset($_POST['school_name']) ? $conn->real_escape_string($_POST['school_name']) : '';
$class = isset($_POST['class']) ? $conn->real_escape_string($_POST['class']) : '';
$age = isset($_POST['age']) ? intval($_POST['age']) : 0;
$num_students = isset($_POST['num_students']) ? intval($_POST['num_students']) : 0;
$subject = isset($_POST['subject']) ? $conn->real_escape_string($_POST['subject']) : '';
$chapter = isset($_POST['chapter']) ? $conn->real_escape_string($_POST['chapter']) : '';
$topic = isset($_POST['topic']) ? $conn->real_escape_string($_POST['topic']) : '';
$plan_date = isset($_POST['plan_date']) ? $conn->real_escape_string($_POST['plan_date']) : '';
$start_time = isset($_POST['start_time']) ? $conn->real_escape_string($_POST['start_time']) : '';
$duration = isset($_POST['duration']) ? intval($_POST['duration']) : 0;
$day = isset($_POST['day']) ? $conn->real_escape_string($_POST['day']) : '';
$content = isset($_POST['content']) ? $conn->real_escape_string($_POST['content']) : '';

if ($plan_id === 0 || !$username || !$school_name || !$class || !$age || !$num_students || !$subject || !$chapter || !$topic || !$plan_date || !$start_time || !$duration || !$day || !$content) {
  echo json_encode(['error' => 'Missing required fields']);
  exit;
}

$checkQuery = "SELECT id FROM lesson_plans WHERE plan_id = ? AND username = ?";
$stmt = $conn->prepare($checkQuery);
$stmt->bind_param('is', $plan_id, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
  echo json_encode(['error' => 'Lesson plan with this ID already exists for this user']);
  $stmt->close();
  $conn->close();
  exit;
}
$stmt->close();

$query = "INSERT INTO lesson_plans (plan_id, username, school_name, class, age, num_students, subject, chapter, topic, plan_date, start_time, duration, day, content) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($query);
$stmt->bind_param('issiisssssiss', $plan_id, $username, $school_name, $class, $age, $num_students, $subject, $chapter, $topic, $plan_date, $start_time, $duration, $day, $content);

if ($stmt->execute()) {
  echo json_encode(['success' => true]);
} else {
  echo json_encode(['error' => 'Failed to save lesson plan: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>