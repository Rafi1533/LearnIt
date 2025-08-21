<?php
header('Content-Type: application/json');
include 'db_connection.php';

$plan_id = isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0;
$username = isset($_POST['username']) ? $conn->real_escape_string($_POST['username']) : '';
$content = isset($_POST['content']) ? $conn->real_escape_string($_POST['content']) : '';

if ($plan_id === 0 || !$username || !$content) {
  echo json_encode(['error' => 'Missing required fields']);
  exit;
}

$query = "UPDATE lesson_plans SET content = ? WHERE plan_id = ? AND username = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('sis', $content, $plan_id, $username);

if ($stmt->execute()) {
  if ($stmt->affected_rows > 0) {
    echo json_encode(['success' => true]);
  } else {
    echo json_encode(['error' => 'No lesson plan found with this ID for this user']);
  }
} else {
  echo json_encode(['error' => 'Failed to update lesson plan: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>