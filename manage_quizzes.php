<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

include 'db_connection.php'; // Your DB connection file

// Delete quiz if requested
if (isset($_GET['delete'])) {
    $quiz_id = intval($_GET['delete']);
    // Delete quiz, questions, options cascade manually or via FK with ON DELETE CASCADE
    // For safety, delete in order:
    $conn->begin_transaction();

    try {
        $conn->query("DELETE FROM options WHERE question_id IN (SELECT id FROM questions WHERE quiz_id = $quiz_id)");
        $conn->query("DELETE FROM questions WHERE quiz_id = $quiz_id");
        $conn->query("DELETE FROM student_answers WHERE question_id IN (SELECT id FROM questions WHERE quiz_id = $quiz_id)");
        $conn->query("DELETE FROM student_attempts WHERE quiz_id = $quiz_id");
        $conn->query("DELETE FROM quizzes WHERE id = $quiz_id");
        $conn->commit();
        $message = "Quiz deleted successfully.";
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Failed to delete quiz: " . $e->getMessage();
    }
}

// Fetch quizzes
$result = $conn->query("SELECT * FROM quizzes ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Manage Quizzes</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet" />
<style>
  body { font-family: 'Poppins', sans-serif; background:#f9f9f9; margin:0; padding:0;}
  .navbar { background:#2c3e50; padding:15px; text-align:center; }
  .navbar a { color:#fff; margin: 0 20px; text-decoration:none; font-weight:600; }
  .container { max-width: 900px; margin: 40px auto; background:#fff; padding: 30px; border-radius:8px; box-shadow: 0 0 8px #ccc; }
  h2 { margin-bottom: 20px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { padding: 12px 10px; border: 1px solid #ddd; text-align: left; }
  th { background: #2980b9; color: white; }
  a.btn {
    background: #2980b9;
    color: white;
    padding: 7px 12px;
    border-radius: 5px;
    text-decoration: none;
    font-weight: 600;
  }
  a.btn.delete {
    background: #c0392b;
  }
  a.btn:hover {
    opacity: 0.9;
  }
  .message {
    margin-bottom: 20px;
    padding: 12px;
    background: #27ae60;
    color: white;
    border-radius: 5px;
  }
</style>
</head>
<body>
<div class="navbar">
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="upload_quiz.php">Upload Quiz</a>
    <a href="manage_quizzes.php">Manage Quizzes</a>
    <a href="view_results.php">View Results</a>
    <a href="logout.php">Logout</a>
</div>

<div class="container">
    <h2>Manage Quizzes</h2>

    <?php if (!empty($message)) : ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Class</th>
                <th>Subject</th>
                <th>Chapter</th>
                <th>Learning Style</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($quiz = $result->fetch_assoc()) : ?>
            <tr>
                <td><?= $quiz['id'] ?></td>
                <td><?= htmlspecialchars($quiz['class']) ?></td>
                <td><?= htmlspecialchars($quiz['subject']) ?></td>
                <td><?= htmlspecialchars($quiz['chapter']) ?></td>
                <td><?= htmlspecialchars($quiz['learning_style']) ?></td>
                
                <td>
                    <a class="btn delete" href="manage_quizzes.php?delete=<?= $quiz['id'] ?>" onclick="return confirm('Are you sure you want to delete this quiz?')">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($result->num_rows == 0) : ?>
            <tr><td colspan="7" style="text-align:center;">No quizzes found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
