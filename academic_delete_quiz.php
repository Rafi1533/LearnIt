<?php
session_start();
require 'db_connection.php';

// Debug: Log session variables
file_put_contents('session_debug.log', "academic_delete_quiz.php: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check if admin session is active
if (!isset($_SESSION['admin'])) {
    file_put_contents('session_debug.log', "academic_delete_quiz.php: Admin session not set, redirecting to admin_login.php\n", FILE_APPEND);
    header("Location: admin_login.php?error=Session expired. Please log in again.");
    exit();
}

// Verify quiz_id is provided
$quiz_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($quiz_id <= 0) {
    file_put_contents('session_debug.log', "academic_delete_quiz.php: Invalid quiz_id provided\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Invalid quiz ID.");
    exit();
}

// Verify the quiz belongs to the logged-in admin
$sql = "SELECT id FROM academic_quizzes WHERE id = ? AND admin_id = (SELECT id FROM admins WHERE username = ?)";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_delete_quiz.php: Failed to prepare quiz verification query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Database error. Please try again.");
    exit();
}
$stmt->bind_param("is", $quiz_id, $_SESSION['admin']);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    $stmt->close();
    file_put_contents('session_debug.log', "academic_delete_quiz.php: Quiz not found or unauthorized\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Quiz not found or you are not authorized to delete it.");
    exit();
}
$stmt->close();

// Function to check if a table exists
function tableExists($conn, $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    return $result->num_rows > 0;
}

// Function to check if a column exists in a table
function columnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    return $result->num_rows > 0;
}

// Begin transaction
$conn->begin_transaction();

try {
    // Delete from academic_quiz_attempts
    if (tableExists($conn, 'academic_quiz_attempts')) {
        $sql = "DELETE FROM academic_quiz_attempts WHERE quiz_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Failed to prepare delete attempts query: " . $conn->error);
        }
        $stmt->bind_param("i", $quiz_id);
        $stmt->execute();
        $stmt->close();
    }

    // Delete from academic_questions (if exists and has quiz_id)
    if (tableExists($conn, 'academic_questions') && columnExists($conn, 'academic_questions', 'quiz_id')) {
        $sql = "DELETE FROM academic_questions WHERE quiz_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Failed to prepare delete questions query: " . $conn->error);
        }
        $stmt->bind_param("i", $quiz_id);
        $stmt->execute();
        $stmt->close();
    }

    // Delete from academic_answers (if exists and has question_id, delete via questions)
    if (tableExists($conn, 'academic_answers') && columnExists($conn, 'academic_answers', 'question_id')) {
        $sql = "DELETE FROM academic_answers WHERE question_id IN (SELECT id FROM academic_questions WHERE quiz_id = ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            file_put_contents('session_debug.log', "academic_delete_quiz.php: Failed to prepare delete answers query: " . $conn->error . "\n", FILE_APPEND);
        } else {
            $stmt->bind_param("i", $quiz_id);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Delete from academic_student_responses (if exists and has question_id, delete via questions)
    if (tableExists($conn, 'academic_student_responses') && columnExists($conn, 'academic_student_responses', 'question_id')) {
        $sql = "DELETE FROM academic_student_responses WHERE question_id IN (SELECT id FROM academic_questions WHERE quiz_id = ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            file_put_contents('session_debug.log', "academic_delete_quiz.php: Failed to prepare delete student responses query: " . $conn->error . "\n", FILE_APPEND);
        } else {
            $stmt->bind_param("i", $quiz_id);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Delete from academic_quizzes
    $sql = "DELETE FROM academic_quizzes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Failed to prepare delete quiz query: " . $conn->error);
    }
    $stmt->bind_param("i", $quiz_id);
    $stmt->execute();
    $stmt->close();

    // Commit transaction
    $conn->commit();
    file_put_contents('session_debug.log', "academic_delete_quiz.php: Quiz ID $quiz_id deleted successfully\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?success=Quiz deleted successfully.");
    exit();
} catch (Exception $e) {
    // Roll back transaction
    $conn->rollback();
    file_put_contents('session_debug.log', "academic_delete_quiz.php: Error deleting quiz ID $quiz_id: " . $e->getMessage() . "\n", FILE_APPEND);
    header("Location: academic_teacher_dashboard.php?error=Failed to delete quiz: " . htmlspecialchars($e->getMessage()));
    exit();
} finally {
    $conn->close();
}
?>