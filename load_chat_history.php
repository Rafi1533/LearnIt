<?php
include 'db_connection.php';
session_start();

if (!isset($_SESSION['student_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$student_id = $_SESSION['student_id'];

$query = "SELECT DISTINCT chat_id, 
                 LEFT(user_message, 50) AS title, 
                 MIN(created_at) AS created_at 
          FROM chats 
          WHERE student_id = ? 
          GROUP BY chat_id 
          ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$chat_list = [];
while ($row = $result->fetch_assoc()) {
    $chat_list[] = [
        'chat_id' => $row['chat_id'],
        'title' => $row['title'],
        'created_at' => $row['created_at']
    ];
}

echo json_encode($chat_list);

$stmt->close();
$conn->close();
?>
