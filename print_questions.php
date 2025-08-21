<?php
include 'db_connection.php';
$questions = $conn->query("SELECT q.question_text, i.type_name, i.type_id 
                           FROM quiz_questions q 
                           JOIN intelligence_types i ON q.intelligence_type = i.type_id 
                           ORDER BY i.type_id, q.question_id");

$grouped_questions = [];

while ($row = $questions->fetch_assoc()) {
    $type_id = $row['type_id'];
    $grouped_questions[$type_id]['type_name'] = $row['type_name'];
    $grouped_questions[$type_id]['questions'][] = $row['question_text'];
}

// Define colors for each intelligence type
$colors = [
    1 => '#e74c3c', // red
    2 => '#3498db', // blue
    3 => '#2ecc71', // green
    4 => '#f39c12', // orange
    5 => '#9b59b6', // purple
    6 => '#1abc9c', // turquoise
    7 => '#e67e22', // pumpkin
    8 => '#34495e'  // dark gray-blue
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Color-Coded Quiz</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background:rgba(174, 0, 255, 0.18);
            padding: 30px 15px;
            color: #333;
        }

        h2 {
            text-align: center;
            font-size: 32px;
            color: #2c3e50;
            margin-bottom: 40px;
        }

        .intelligence-card {
            background: white;
            margin: 30px auto;
            padding: 25px;
            max-width: 900px;
            border-left: 10px solid;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.07);
        }

        .intelligence-name {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 18px;
        }

        .question-block {
            margin-bottom: 20px;
            padding: 15px;
            background:rgba(116, 3, 255, 0.3);
            border-radius: 6px;
            border: 1px solid #ddd;
        }

        .question-text {
            font-size: 17px;
            margin-bottom: 8px;
        }

        .options label {
            margin-right: 20px;
            font-size: 16px;
        }

        input[type="radio"] {
            transform: scale(1.2);
            margin-right: 6px;
        }

        .print-btn {
            display: block;
            margin: 50px auto 0;
            padding: 14px 28px;
            font-size: 18px;
            border: none;
            border-radius: 8px;
            background-color: #2c3e50;
            color: white;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .print-btn:hover {
            background-color: #1a242f;
        }

        @media print {
            .print-btn {
                display: none;
            }

            body {
                background: white;
                padding: 0;
            }

            .intelligence-card {
                box-shadow: none;
                border-left: 6px solid #000;
            }
        }
    </style>
</head>
<body>

<h2>Color-Coded Intelligence Quiz</h2>

<?php foreach ($grouped_questions as $type_id => $type): ?>
    <?php $color = $colors[$type_id] ?? '#333'; ?>
    <div class="intelligence-card" style="border-left-color: <?php echo $color; ?>;">
        <div class="intelligence-name" style="color: <?php echo $color; ?>;">
            <?php echo htmlspecialchars($type['type_name']); ?>
        </div>
        <?php foreach ($type['questions'] as $index => $question): ?>
            <div class="question-block">
                <div class="question-text"><?php echo ($index + 1) . ". " . htmlspecialchars($question); ?></div>
                <div class="options">
                    <label><input type="radio" name="q_<?php echo md5($question); ?>" value="1"> Agree</label>
                    <label><input type="radio" name="q_<?php echo md5($question); ?>" value="0"> Disagree</label>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<button class="print-btn" onclick="window.print()">🖨️ Print</button>

</body>
</html>
