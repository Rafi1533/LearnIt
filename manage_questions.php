<?php
include 'db_connection.php';

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    foreach ($_POST['questions'] as $question_id => $text) {
        $stmt = $conn->prepare("UPDATE quiz_questions SET question_text = ? WHERE question_id = ?");
        $stmt->bind_param("si", $text, $question_id);
        $stmt->execute();
    }
    echo "<p class='success'>✅ Questions updated successfully!</p>";
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM quiz_questions WHERE question_id = $id");
    echo "<p class='success'>🗑️ Question deleted successfully!</p>";
}

$questions = $conn->query("SELECT qq.question_id, qq.question_text, it.type_name 
                           FROM quiz_questions qq 
                           JOIN intelligence_types it ON qq.intelligence_type = it.type_id 
                           ORDER BY it.type_name, qq.question_id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Questions</title>
    <style>
        body {
            background: linear-gradient(135deg, #6a11cb, #2575fc);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: white;
            padding: 30px;
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 32px;
            text-transform: uppercase;
        }

        .container {
            background: rgba(0, 0, 0, 0.4);
            padding: 30px;
            border-radius: 15px;
            max-width: 1000px;
            margin: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-align: left;
        }

        th {
            background-color: rgba(0, 0, 0, 0.6);
            font-size: 18px;
        }

        input[type="text"] {
            width: 100%;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 15px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-update {
            background-color: #4CAF50;
            color: white;
        }

        .btn-update:hover {
            background-color: #45a049;
            transform: scale(1.05);
        }

        .btn-delete {
            background-color: #f44336;
            color: white;
        }

        .btn-delete:hover {
            background-color: #d32f2f;
            transform: scale(1.05);
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
        }

        @media (max-width: 768px) {
            th, td {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Manage Quiz Questions</h2>
    <form method="post">
        <table>
            <tr>
                <th>Intelligence Type</th>
                <th>Question</th>
                <th>Action</th>
            </tr>
            <?php while ($row = $questions->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['type_name']); ?></td>
                    <td>
                        <input type="text" name="questions[<?php echo $row['question_id']; ?>]" value="<?php echo htmlspecialchars($row['question_text']); ?>">
                    </td>
                    <td>
                        <a class="btn btn-delete" href="?delete=<?php echo $row['question_id']; ?>" onclick="return confirm('Are you sure you want to delete this question?');">Delete</a>
                    </td>
                </tr>
            <?php } ?>
        </table>
        <br>
        <button type="submit" name="update" class="btn btn-update">Update All</button>
    </form>
</div>

</body>
</html>
