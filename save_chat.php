<?php
include 'db_connection.php';
session_start();

if (!isset($_SESSION['student_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents("php://input"));
$user_message = $data->user_message;
$bot_response = $data->bot_response;
$chat_id = $data->chat_id ?? uniqid();

$student_id = $_SESSION['student_id'];

$stmt = $conn->prepare("INSERT INTO chats (student_id, chat_id, user_message, bot_response) VALUES (?, ?, ?, ?)");
$stmt->bind_param("isss", $student_id, $chat_id, $user_message, $bot_response);
$stmt->execute();

echo json_encode(['status' => 'success']);
$stmt->close();
$conn->close();
?>
