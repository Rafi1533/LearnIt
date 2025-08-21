<?php
include 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($_POST['questions'] as $intelligence_type => $questions) {
        foreach ($questions as $question) {
            // Only insert non-empty questions
            if (!empty(trim($question))) {
                $stmt = $conn->prepare("INSERT INTO quiz_questions (intelligence_type, question_text) VALUES (?, ?)");
                $stmt->bind_param("is", $intelligence_type, $question);
                $stmt->execute();
            }
        }
    }
    echo "<p class='success'>✅ Questions uploaded successfully!</p>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Quiz Questions</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            margin: 0;
            padding: 20px;
            color: #fff;
            min-height: 100vh;
            background: #f1c8ffff; /* Minimalistic black background */
            overflow-y: auto; /* Enable page scrollbar */
        }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, rgba(106, 27, 154, 0.8), rgba(236, 64, 122, 0.8)); /* Violet to pink gradient */
            padding: 10px 20px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(12px); /* Glass effect */
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .navbar-logo {
            display: flex;
            align-items: center;
            position: absolute;
            left: 20px;
        }

        .navbar-logo img {
            width: 36px;
            height: 36px;
            margin-right: 8px;
            transition: transform 0.3s ease, filter 0.3s ease;
        }

        .navbar-logo img:hover {
            transform: scale(1.1);
            filter: drop-shadow(0 0 8px rgba(138, 43, 226, 0.8));
        }

        .navbar-logo h1 {
            font-size: 1.4rem;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 400;
            text-shadow: 0 0 8px rgba(138, 43, 226, 0.6);
        }

        .navbar a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            margin: 0 12px;
            font-weight: 400;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            transition: transform 0.2s ease, box-shadow 0.3s ease;
        }

        .navbar a:hover {
            transform: scale(1.05);
            box-shadow: 0 0 10px rgba(138, 43, 226, 0.5);
        }

        .navbar a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -2px;
            left: 0;
            background-color: #ec407a; /* Pink underline */
            transition: width 0.3s ease;
        }

        .navbar a:hover::after {
            width: 100%;
        }

        /* Container */
        .container {
            max-width: 900px; /* Match original width */
            margin: 80px auto 20px; /* Space for fixed navbar */
            padding: 20px;
            background: rgba(255, 255, 255, 0.05); /* Glass effect */
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: box-shadow 0.3s ease, transform 0.3s ease;
            position: relative;
            overflow: hidden; /* For hover effect */
        }

        .container:hover {
            box-shadow: 0 6px 16px rgba(138, 43, 226, 0.5);
            border-color: #ec407a; /* Pink border on hover */
            transform: translateY(-4px); /* Lift effect */
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(138, 43, 226, 0.2), transparent);
            transition: left 0.5s ease;
            z-index: -1;
        }

        .container:hover::before {
            left: 100%; /* Sweeping light effect */
        }

        h2 {
            font-size: 1.8rem;
            color: #000; /* Black text to match quizLS.html */
            margin-bottom: 20px;
            font-weight: 400;
            letter-spacing: 1px;
            text-align: center;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            margin-top: 1.5rem;
            border-collapse: collapse;
        }

        th {
            background: linear-gradient(90deg, #8b008b, #b22222); /* Violet to pink */
            color: white;
            padding: 1rem;
            font-size: 1rem;
            font-weight: 400;
            text-align: left;
        }

        td {
            padding: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.3); /* Glass effect border */
            vertical-align: top;
        }

        td strong {
            font-weight: 400;
            color: #000; /* Black text */
        }

        td input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid rgba(138, 43, 226, 0.5); /* Purple border */
            border-radius: 6px;
            font-size: 1rem;
            color: #000;
            background: rgba(255, 255, 255, 0.1); /* Glass effect */
            outline: none;
            transition: border-color 0.3s ease, box-shadow 0.3s ease, transform 0.2s ease;
            resize: vertical;
        }

        td input:focus {
            border-color: #ec407a; /* Pink border on focus */
            box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.2);
            transform: scale(1.02);
        }

        td input.error {
            border-color: #ff4d4d; /* Red border for errors */
        }

        tr:nth-child(odd) td input {
            background: rgba(138, 43, 226, 0.1); /* Light purple for odd rows */
        }

        tr:nth-child(even) td input {
            background: rgba(236, 64, 122, 0.1); /* Light pink for even rows */
        }

        .question-container {
            margin-bottom: 0.75rem;
        }

        button {
            width: 100%;
            padding: 0.75rem;
            background: linear-gradient(90deg, #8b008b, #b22222); /* Violet to pink */
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 400;
            cursor: pointer;
            margin-top: 1rem;
            transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
        }

        button:hover {
            background: linear-gradient(90deg, #b22222, #8b008b); /* Reversed gradient */
            transform: translateY(-2px);
            box-shadow: 0 0 12px rgba(138, 43, 226, 0.6);
        }

        button:active {
            transform: translateY(1px);
            box-shadow: none;
        }

        .btn-print {
            background: linear-gradient(90deg, #6a1b9a, #ec407a); /* Purple to pink */
        }

        .btn-print:hover {
            background: linear-gradient(90deg, #ec407a, #6a1b9a); /* Reversed gradient */
        }

        .success, .error {
            text-align: center;
            font-weight: 400;
            margin-top: 1rem;
            font-size: 1rem;
            text-shadow: 0 0 5px rgba(0, 0, 0, 0.5);
        }

        .success {
            color: #2ecc71; /* Green for success */
        }

        .error {
            color: #ff4d4d; /* Red for error */
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .container {
                width: 100%;
                padding: 15px;
                margin-top: 70px;
            }

            h2 {
                font-size: 1.6rem;
            }

            th, td {
                padding: 0.75rem;
            }

            td input {
                font-size: 0.9rem;
            }

            button {
                font-size: 0.9rem;
                padding: 8px 18px;
            }

            .navbar {
                font-size: 0.9rem;
                padding: 8px 15px;
            }

            .navbar-logo img {
                width: 30px;
                height: 30px;
            }

            .navbar-logo h1 {
                font-size: 1.2rem;
            }

            .navbar a {
                padding: 6px 10px;
                margin: 0 8px;
            }

            .success, .error {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
   

    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-logo">
            <img src="logo.png" alt="LearnIt Logo">
            <h1>LearnIt</h1>
        </div>
       
        <div>
            <a href="home.php">Home</a>
            <a href="admin_dashboard.php">Dashboard</a>
        </div>
    </div>

    <div class="container">
        <h2>Upload Quiz Questions</h2>
        <form method="post" id="quizForm" onsubmit="return validateForm()">
            <table>
                <tr>
                    <th>Intelligence Type</th>
                    <th>Questions</th>
                </tr>
                <?php
                $intelligences = $conn->query("SELECT * FROM intelligence_types");
                while ($row = $intelligences->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td><strong>" . htmlspecialchars($row['type_name']) . "</strong></td>";
                    echo "<td>";
                    for ($i = 0; $i < 3; $i++) {
                        echo "<div class='question-container'>
                                <input type='text' name='questions[" . $row['type_id'] . "][]' placeholder='Enter question'>
                              </div>";
                    }
                    echo "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
            <button type="submit">Upload Questions</button>
            <button type="button" class="btn-print" onclick="openPrintView()">Print Questions</button>
        </form>
        <div id="error-message" class="error"></div>
    </div>

    <script>
    function validateForm() {
        const inputs = document.querySelectorAll('#quizForm input[type="text"]');
        let allFilled = true;
        const errorMessage = document.getElementById('error-message');

        errorMessage.textContent = '';

        inputs.forEach(input => {
            if (!input.value.trim()) {
                allFilled = false;
                input.style.borderColor = '#ff4d4d';
            } else {
                input.style.borderColor = '';
            }
        });

        if (!allFilled) {
            errorMessage.textContent = 'Please fill out all question fields.';
            return false;
        }
        return true;
    }

    function openPrintView() {
        window.open("print_questions.php", "_blank");
    }
    </script>
</body>
</html>