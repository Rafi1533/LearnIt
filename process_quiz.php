<?php
include 'db_connection.php';

// Simulate a student ID (replace with session student ID in real use)
$student_id = 1; 

$responses = $_POST['responses'];
$score = [];

// Save responses and calculate scores
foreach ($responses as $question_id => $response) {
    $stmt = $conn->prepare("INSERT INTO student_answers (student_id, question_id, response) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $student_id, $question_id, $response);
    $stmt->execute();

    // Get intelligence type of the question
    $q = $conn->query("SELECT intelligence_type FROM quiz_questions WHERE question_id=$question_id")->fetch_assoc();
    $score[$q['intelligence_type']] = ($score[$q['intelligence_type']] ?? 0) + $response;
}

// Determine the highest intelligence score
arsort($score);
$top_intelligence_id = array_keys($score)[0];

// Fetch the intelligence type name
$result = $conn->query("SELECT type_name FROM intelligence_types WHERE type_id=$top_intelligence_id")->fetch_assoc();
$message = "Your dominant intelligence type is: " . htmlspecialchars($result['type_name']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Result</title>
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
            background: #000; /* Minimalistic black background */
            overflow-y: auto; /* Enable page scrollbar */
        }

        /* Background Video */
        video {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -1;
            filter: brightness(1) contrast(1.2); /* Futuristic contrast */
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

        /* Result Container */
        .result-container {
            max-width: 600px; /* Match quizLS.html */
            margin: 80px auto 20px; /* Space for fixed navbar */
            padding: 20px;
            background: rgba(255, 255, 255, 0.56); /* Glass effect */
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: box-shadow 0.3s ease;
            position: relative;
            overflow: hidden; /* For hover effect */
        }

        .result-container:hover {
            box-shadow: 0 6px 16px rgba(138, 43, 226, 0.5);
            border-color: #ec407a; /* Pink border on hover */
        }

        .result-container::before {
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

        .result-container:hover::before {
            left: 100%; /* Sweeping light effect */
        }

        h2 {
            font-size: 1.8rem;
            color: #000; /* Black text to match quizLS.html */
            margin-bottom: 20px;
            font-weight: 400;
            letter-spacing: 1px;
            text-align: center;
        }

        .result-message {
            font-size: 1.2rem;
            color: #000; /* Black text */
            font-weight: 400;
            text-align: center;
            margin: 20px 0;
        }

        .back-button {
            display: inline-block;
            background: linear-gradient(90deg, #8b008b, #b22222); /* Violet to pink */
            color: white;
            padding: 10px 20px;
            font-size: 1rem;
            font-weight: 400;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            text-align: center;
            transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            margin-top: 20px;
        }

        .back-button:hover {
            background: linear-gradient(90deg, #b22222, #8b008b); /* Reversed gradient */
            transform: translateY(-2px);
            box-shadow: 0 0 12px rgba(138, 43, 226, 0.6);
        }

        .back-button:active {
            transform: translateY(1px);
            box-shadow: none;
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .result-container {
                width: 100%;
                padding: 15px;
                margin-top: 70px;
            }

            h2 {
                font-size: 1.6rem;
            }

            .result-message {
                font-size: 1rem;
            }

            .back-button {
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
        }
    </style>
</head>
<body>
    <!-- Background Video -->
    <video autoplay muted loop>
        <source src="quiz.mp4" type="video/mp4">
    </video>

    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-logo">
            <img src="logo.png" alt="LearnIt Logo">
            <h1>LearnIt</h1>
        </div>
        <div>
            <a href="home.php">Home</a>
            <a href="contact.php">Contact Us</a>
            <a href="student-dashboard.php">Dashboard</a>
        </div>
    </div>

    <div class="result-container">
        <h2>Quiz Result</h2>
        <p class="result-message"><?php echo $message; ?></p>
        <a href="student-dashboard.php" class="back-button">Back to Dashboard</a>
    </div>
</body>
</html>