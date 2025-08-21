<?php
// load_chat.php
include 'db_connection.php';
session_start();

if (!isset($_SESSION['student_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$student_id = $_SESSION['student_id'];
$chat_id = $_GET['chat_id'] ?? '';

if (!$chat_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing chat ID']);
    exit();
}

$stmt = $conn->prepare("SELECT user_message, bot_response FROM chats WHERE student_id = ? AND chat_id = ? ORDER BY created_at ASC");
$stmt->bind_param("is", $student_id, $chat_id);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

echo json_encode($messages);

$stmt->close();
$conn->close();

?>
