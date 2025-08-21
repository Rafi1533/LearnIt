<?php
include 'db_connection.php';
$questions = $conn->query("SELECT * FROM quiz_questions");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Quiz</title>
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

        /* Quiz Container */
        .quiz-container {
            max-width: 600px; /* Match quizLS.html */
            margin: 80px auto 20px; /* Space for fixed navbar */
            padding: 20px;
            background: rgba(255, 255, 255, 0.05); /* Glass effect */
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: box-shadow 0.3s ease;
        }

        .quiz-container:hover {
            box-shadow: 0 6px 16px rgba(138, 43, 226, 0.5);
        }

        h2 {
            font-size: 1.8rem;
            color: #000; /* Black text to match quizLS.html */
            margin-bottom: 20px;
            font-weight: 400;
            letter-spacing: 1px;
            text-align: center;
        }

        .question-card {
            margin-bottom: 15px;
            padding: 12px;
            border: 1px solid rgba(138, 43, 226, 0.5); /* Purple border */
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.75); /* Glass effect */
            position: relative;
            overflow: hidden; /* For hover effect */
            transition: transform 0.3s ease, border-color 0.3s ease, background 0.3s ease, box-shadow 0.3s ease;
        }

        .question-card:hover {
            border-color: #ec407a; /* Pink border on hover */
            background: rgba(255, 255, 255, 0.52);
            box-shadow: 0 2px 8px rgba(138, 43, 226, 0.3);
            transform: translateY(-3px); /* Lift effect */
        }

        .question-card::before {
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

        .question-card:hover::before {
            left: 100%; /* Sweeping light effect */
        }

        .question-text {
            font-size: 1rem;
            font-weight: 400;
            color: #000; /* Black text */
            margin-bottom: 8px;
        }

        .radio-buttons label {
            display: inline-block;
            font-size: 0.9rem;
            margin: 6px 10px 6px 0;
            color: #000; /* Black text */
            font-weight: 400;
            padding: 8px 16px;
            background: rgba(255, 0, 187, 0.28);
            border-radius: 6px;
            cursor: pointer;
            transition: color 0.2s ease, transform 0.2s ease, background 0.3s ease;
        }

        .radio-buttons input[type="radio"] {
            display: none;
        }

        .radio-buttons input[type="radio"]:checked + label {
            background: linear-gradient(90deg, #8b008b, #b22222); /* Violet to pink */
            color: white;
            transform: scale(1.05);
            font-weight: 400;
        }

        .radio-buttons label:hover {
            color: #ec407a; /* Pink text on hover */
            transform: translateX(3px);
            background: rgba(255, 255, 255, 0.2);
        }

        input[type="submit"] {
            width: 100%;
            padding: 10px;
            background: linear-gradient(90deg, #8b008b, #b22222); /* Violet to pink */
            color: white;
            font-size: 1rem;
            font-weight: 400;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
        }

        input[type="submit"]:hover {
            background: linear-gradient(90deg, #b22222, #8b008b); /* Reversed gradient */
            transform: translateY(-2px);
            box-shadow: 0 0 12px rgba(138, 43, 226, 0.6);
        }

        input[type="submit"]:active {
            transform: translateY(1px);
            box-shadow: none;
        }

        .success-message {
            text-align: center;
            font-size: 1rem;
            color: #2ecc71;
            margin-top: 20px;
            font-weight: 400;
        }

        .error-message {
            text-align: center;
            font-size: 1rem;
            color: #ff4d4d;
            margin-top: 20px;
            font-weight: 400;
            display: none;
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .quiz-container {
                width: 100%;
                padding: 15px;
                margin-top: 70px;
            }

            h2 {
                font-size: 1.6rem;
            }

            .question-text {
                font-size: 0.9rem;
            }

            .radio-buttons label {
                display: block;
                margin: 6px 0;
                padding: 8px 12px;
            }

            input[type="submit"] {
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
        <source src="homekid.mp4" type="video/mp4">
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

    <div class="quiz-container">
        <h2>Personalized Intelligence Quiz By Your Teacher</h2>
        <form method="post" action="process_quiz.php" id="quizForm">
            <?php while ($row = $questions->fetch_assoc()) { ?>
                <div class="question-card">
                    <div class="question-text">
                        <?php echo htmlspecialchars($row['question_text']); ?>
                    </div>
                    <div class="radio-buttons">
                        <input type="radio" name="responses[<?php echo $row['question_id']; ?>]" id="agree<?php echo $row['question_id']; ?>" value="1">
                        <label for="agree<?php echo $row['question_id']; ?>">Agree</label>

                        <input type="radio" name="responses[<?php echo $row['question_id']; ?>]" id="disagree<?php echo $row['question_id']; ?>" value="0">
                        <label for="disagree<?php echo $row['question_id']; ?>">Disagree</label>
                    </div>
                </div>
            <?php } ?>
            <input type="submit" value="Submit Quiz">
        </form>
        <div class="success-message"></div>
        <div class="error-message" id="errorMessage">Please answer all questions before submitting.</div>
    </div>

    <script>
        document.getElementById('quizForm').addEventListener('submit', function(event) {
            const radioGroups = document.querySelectorAll('.radio-buttons');
            let allAnswered = true;

            radioGroups.forEach(group => {
                const radios = group.querySelectorAll('input[type="radio"]');
                const isChecked = Array.from(radios).some(radio => radio.checked);
                if (!isChecked) {
                    allAnswered = false;
                }
            });

            if (!allAnswered) {
                event.preventDefault();
                document.getElementById('errorMessage').style.display = 'block';
            } else {
                document.getElementById('errorMessage').style.display = 'none';
            }
        });
    </script>
</body>
</html>