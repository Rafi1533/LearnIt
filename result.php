<?php
// result.php

// Start the session to manage user login state (if applicable)
session_start();

// Get the dominant intelligence passed via URL
if (isset($_GET['dominant_intelligence'])) {
    $dominant_intelligence = $_GET['dominant_intelligence'];
} else {
    // Redirect to quiz if dominant_intelligence is not set
    header("Location: quiz_form.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Learning Style</title>
    <style>
    body {
        font-family: 'Arial', sans-serif;
        margin: 0;
        padding: 20px;
        color: #fff;
        box-sizing: border-box;
        min-height: 100vh;
        background: #000; /* Minimalistic black background for futuristic vibe */
        overflow-y: auto; /* Enable vertical scrollbar on the right */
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
        filter: brightness(1) contrast(1.2); /* Match quiz page's futuristic feel */
    }

    /* Header Menu Bar */
    .header-menu {
        background: linear-gradient(135deg, rgba(106, 27, 154, 0.8), rgba(236, 64, 122, 0.8)); /* Violet and pink gradient */
        padding: 10px 20px;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        position: fixed;
        top: 0;
        width: 100%;
        z-index: 10;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        backdrop-filter: blur(12px); /* Strong glass effect */
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }

    .header-menu a {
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

    .header-menu a:hover {
        transform: scale(1.05);
        box-shadow: 0 0 10px rgba(138, 43, 226, 0.5);
    }

    .header-menu a::after {
        content: '';
        position: absolute;
        width: 0;
        height: 2px;
        bottom: -2px;
        left: 0;
        background-color: #ec407a; /* Pink underline */
        transition: width 0.3s ease;
    }

    .header-menu a:hover::after {
        width: 100%;
    }

    /* Main Container */
    .result-container {
        max-width: 600px;
        margin: 80px auto 20px; /* Adjusted for fixed header */
        background: rgba(255, 255, 255, 0.42); /* Transparent glass effect */
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        backdrop-filter: blur(15px); /* Strong glass effect */
        -webkit-backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: box-shadow 0.3s ease;
    }

    .result-container:hover {
        box-shadow: 0 6px 16px rgba(138, 43, 226, 0.5);
    }

    h1 {
        font-size: 1.8rem;
        color: #000; /* Black text to match quiz page */
        margin-bottom: 20px;
        font-weight: 400;
        letter-spacing: 1px;
        text-align: center;
    }

    /* Intelligence Div */
    .intelligence-div {
        background: rgba(255, 255, 255, 0.71); /* Transparent glass effect */
        border: 1px solid rgba(138, 43, 226, 0.5); /* Futuristic purple border */
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        width: 280px;
        padding: 15px;
        margin: 20px auto;
        cursor: pointer;
        transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease, background 0.3s ease;
        text-align: center;
        position: relative;
        overflow: hidden; /* For hover effect */
    }

    .intelligence-div:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 12px rgba(138, 43, 226, 0.5);
        border-color: #ec407a; /* Pink border on hover */
        background: rgba(255, 255, 255, 0.1);
    }

    .intelligence-div::before {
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

    .intelligence-div:hover::before {
        left: 100%; /* Sweeping light effect on hover */
    }

    .intelligence-div h3 {
        font-size: 1.6rem;
        margin: 0 0 10px 0;
        color: #000; /* Black text for consistency */
        font-weight: 400;
    }

    .intelligence-div p {
        font-size: 1rem;
        color: #000; /* Black text */
        margin: 0 0 15px 0;
        font-weight: 400;
    }

    /* Button */
    .button {
        background: linear-gradient(90deg, #8b008b, #b22222); /* Violet to pink gradient */
        color: white;
        padding: 10px 20px;
        font-size: 1rem;
        font-weight: 400;
        border: none;
        cursor: pointer;
        border-radius: 6px;
        text-decoration: none;
        display: inline-block;
        transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
    }

    .button:hover {
        background: linear-gradient(90deg, #b22222, #8b008b); /* Reversed gradient */
        transform: translateY(-2px);
        box-shadow: 0 0 12px rgba(138, 43, 226, 0.6);
    }

    .button:active {
        transform: translateY(1px);
        box-shadow: none;
    }

    /* Error Message */
    .error-message {
        font-size: 1rem;
        color: #000; /* Black text */
        font-weight: 400;
        text-align: center;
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

        h1 {
            font-size: 1.6rem;
        }

        .intelligence-div {
            width: 100%;
            max-width: 300px;
            padding: 12px;
            margin: 15px auto;
        }

        .intelligence-div h3 {
            font-size: 1.4rem;
        }

        .intelligence-div p {
            font-size: 0.9rem;
        }

        .button {
            font-size: 0.9rem;
            padding: 8px 18px;
        }

        .header-menu {
            font-size: 0.9rem;
            padding: 8px 15px;
        }

        .header-menu a {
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

    <!-- Header Menu Bar -->
    <div class="header-menu">
        <div class="navbar-logo">
            <img src="logo.png" alt="LearnIt Logo" style="width: 36px; height: 36px; margin-right: 8px; transition: transform 0.3s ease, filter 0.3s ease;">
        </div>
        <div class="navbar-links">
            <a href="student-dashboard.php">Dashboard</a>
            <a href="contentdisplay.php">Content</a>
            <a href="stdlogout.php">Logout</a>
        </div>
    </div>

    <div class="result-container">
        <h1>Your Dominant Learning Style: <?php echo htmlspecialchars($dominant_intelligence); ?></h1>

        <!-- Show only the dominant intelligence -->
        <?php
        // Define all possible learning styles
        $learning_styles = [
            'Linguistic' => 'Great with words? You might be a Linguistic learner!',
            'Logical' => 'Love solving problems? Explore Logical learning!',
            'Spatial' => 'Visual thinker? Check out Spatial learning methods!',
            'Musical' => 'Musically inclined? Find content for Musical learners!',
            'Bodily' => 'Love movement? Bodily learners should try this!',
            'Interpersonal' => 'Great with people? Check out Interpersonal learning content!',
            'Intrapersonal' => 'Self-reflective? Try Intrapersonal learning methods!',
            'Naturalistic' => 'Love nature? Explore Naturalistic learning content!',
            'Existential' => 'Philosophical thinker? Check out Existential learning content!',
        ];

        // Check if the dominant intelligence is in the list
        if (array_key_exists($dominant_intelligence, $learning_styles)) {
            echo "
                <div class='intelligence-div' onclick=\"window.location.href='content.php?learning_style=$dominant_intelligence'\">
                    <h3>$dominant_intelligence</h3>
                    <p>" . $learning_styles[$dominant_intelligence] . "</p>
                    <a href='contentdisplay.php?learning_style=$dominant_intelligence' class='button'>View Content</a>
                </div>
            ";
        } else {
            echo "<p class='error-message'>Visit The Content Page.</p>";
        }
        ?>
    </div>
</body>
</html>