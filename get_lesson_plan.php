<?php
header('Content-Type: application/json');
include 'db_connection.php';

$plan_id = isset($_GET['plan_id']) ? intval($_GET['plan_id']) : 0;
$username = isset($_GET['username']) ? $conn->real_escape_string($_GET['username']) : '';

if ($plan_id === 0 || !$username) {
  echo json_encode(['error' => 'Invalid plan ID or username']);
  exit;
}

$query = "SELECT content FROM lesson_plans WHERE plan_id = ? AND username = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('is', $plan_id, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
  $row = $result->fetch_assoc();
  echo json_encode(['content' => $row['content']]);
} else {
  echo json_encode(['error' => 'Lesson plan not found']);
}

$stmt->close();
$conn->close();
?>