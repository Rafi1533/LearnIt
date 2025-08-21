<?php
session_start();

// Check if the student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: student-login.html");
    exit();
}

// Get the class from the session
$student_class = $_SESSION['class'];

// Check if the dominant intelligence is set in the session
$dominant_intelligence = isset($_SESSION['dominant_intelligence']) ? $_SESSION['dominant_intelligence'] : 'Not Available';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <style>
    body {
        font-family: 'Arial', sans-serif;
        margin: 0;
        padding: 0;
        color: #fff;
        box-sizing: border-box;
        display: flex;
        height: 100vh;
        overflow: hidden;
        position: relative;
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
        filter: brightness(0.7); /* Slight dim for readability */
    }

    /* Sidebar */
    .sidebar {
        background: linear-gradient(135deg, #6a1b9a, #ec407a);
        width: 250px;
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        padding-top: 40px;
        text-align: center;
        animation: slideIn 0.5s ease-in-out;
        backdrop-filter: blur(10px); /* Glass effect */
        -webkit-backdrop-filter: blur(10px);
        border-right: 1px solid rgba(255, 255, 255, 0.2);
        transition: width 0.3s ease;
    }

    .sidebar.collapsed {
        width: 60px;
    }

    .sidebar h2 {
        color: #fff;
        margin-bottom: 30px;
        font-size: 1.8rem;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        text-shadow: 0 0 10px rgba(138, 43, 226, 0.8);
        display: block;
    }

    .sidebar.collapsed h2 {
        display: none;
    }

    .sidebar a {
        color: #fff;
        display: flex;
        align-items: center;
        padding: 12px 20px;
        text-decoration: none;
        font-size: 1.1rem;
        margin: 10px 0;
        border-radius: 5px;
        transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
    }

    .sidebar.collapsed a {
        justify-content: center;
        padding: 12px;
    }

    .sidebar a:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: scale(1.05);
        box-shadow: 0 0 15px rgba(138, 43, 226, 0.5);
    }

    .sidebar a .link-text {
        display: inline;
    }

    .sidebar.collapsed a .link-text {
        display: none;
    }

    .sidebar a .icon {
        display: none;
        font-size: 1.5rem;
    }

    .sidebar.collapsed a .icon {
        display: inline;
    }

    /* Toggle Button */
    .toggle-btn {
        position: absolute;
        top: 10px;
        right: 10px;
        background: linear-gradient(90deg, #8b008b, #b22222);
        color: white;
        border: none;
        padding: 8px 12px;
        border-radius: 5px;
        cursor: pointer;
        transition: background 0.3s ease, box-shadow 0.3s ease;
    }

    .toggle-btn:hover {
        background: linear-gradient(90deg, #b22222, #8b008b);
        box-shadow: 0 0 15px rgba(138, 43, 226, 0.7);
    }

    /* Main Content */
    .main-content {
        margin-left: 270px;
        padding: 40px 20px;
        flex-grow: 1;
        animation: fadeIn 1s ease-in-out;
        overflow-y: auto;
        background: transparent;
        transition: margin-left 0.3s ease;
    }

    .main-content.collapsed {
        margin-left: 80px;
    }

    /* Header */
    header {
        background: linear-gradient(135deg, #6a1b9a, #ec407a);
        color: #fff;
        padding: 20px;
        text-align: center;
        margin-bottom: 40px;
        border-radius: 10px;
        animation: slideIn 1s ease-in-out;
        backdrop-filter: blur(8px); /* Glass effect */
        -webkit-backdrop-filter: blur(8px);
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.3);
    }

    header h1 {
        font-size: 2.5rem;
        margin-bottom: 10px;
        text-shadow: 0 0 10px rgba(138, 43, 226, 0.8);
    }

    header p {
        font-size: 1.2rem;
    }

    /* Logout Button */
    .logout-btn {
        padding: 12px 25px;
        background: linear-gradient(90deg, #8b008b, #b22222);
        color: white;
        text-decoration: none;
        border-radius: 20px;
        display: inline-block;
        margin-top: 20px;
        transition: background 0.3s ease, box-shadow 0.3s ease;
    }

    .logout-btn:hover {
        background: linear-gradient(90deg, #b22222, #8b008b);
        box-shadow: 0 0 15px rgba(138, 43, 226, 0.7);
    }

    /* Sections */
    .section {
        display: flex;
        justify-content: space-between;
        gap: 20px;
        margin-top: 30px;
        animation: fadeInUp 1.5s ease-out;
        flex-wrap: wrap;
    }

    .section-item {
        background: rgba(255, 255, 255, 0.36); /* Glass effect */
        backdrop-filter: blur(10px); /* Glass effect */
        -webkit-backdrop-filter: blur(10px);
        color: #000; /* Black text for section items */
        padding: 30px;
        border-radius: 10px;
        text-align: center;
        flex: 1 1 32%;
        max-width: 32%;
        box-sizing: border-box;
        margin-bottom: 20px;
        height: 320px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
        border: 1px solid rgba(255, 255, 255, 0.3);
        overflow: hidden;
    }

    .section-item:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 40px rgba(138, 43, 226, 0.5);
    }

    .section-item h3 {
        font-size: 1.8rem;
        margin-bottom: 15px;
        text-shadow: none; /* Remove text shadow for clarity with black text */
    }

    .section-item p {
        font-size: 1.1rem;
        line-height: 1.5;
    }

    .section-item a {
        color: #000; /* Black text for links in section items */
        text-decoration: none;
    }

    /* Animations */
    @keyframes fadeIn {
        0% { opacity: 0; }
        100% { opacity: 1; }
    }

    @keyframes slideIn {
        0% { transform: translateX(-250px); }
        100% { transform: translateX(0); }
    }

    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    </style>
</head>
<body>
    <!-- Background Video -->
    <video autoplay muted loop>
        <source src="bgbg.mp4" type="video/mp4">
    </video>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <button class="toggle-btn" id="toggle-btn">☰</button>
        <h2>Student Dashboard</h2>
        <a href="home.html"><span class="icon">🏠</span><span class="link-text">Home</span></a>
        <a href="quizLS.html"><span class="icon">🧠</span><span class="link-text">Learning Style</span></a>
        <a href="contentdisplay.php"><span class="icon">📚</span><span class="link-text">Contents</span></a>
        <a href="quiz.php"><span class="icon">❓</span><span class="link-text">Personalizes LS Quiz</span></a>
        <a href="stdlogout.php" class="logout-btn"><span class="icon">🚪</span><span class="link-text">Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="main-content">
        <header>
            <h1>Welcome, <?php echo $_SESSION['student_name']; ?>!</h1>
            <p>Your Class: <?php echo $student_class; ?></p>
        </header>

        <!-- Dashboard content based on class -->
        <div class="class-dashboard">
            <?php
            // Display content based on the student's class
            if ($student_class == 1) {
                echo "<h2>Dashboard</h2><p>Explore materials for Class 1.</p>";
            } elseif ($student_class == 2) {
                echo "<h2>Dashboard</h2><p>Explore materials for Class 2.</p>";
            } elseif ($student_class == 3) {
                echo "<h2>Dashboard</h2><p>Explore materials for Class 3.</p>";
            } elseif ($student_class == 4) {
                echo "<h2>Dashboard</h2><p>Explore materials for Class 4.</p>";
            } elseif ($student_class == 5) {
                echo "<h2>Dashboard</h2><p>Explore materials for Class 5.</p>";
            } elseif ($student_class == 6) {
                echo "<h2>Dashboard</h2><p>Explore materials for Class 6.</p>";
            } elseif ($student_class == 7) {
                echo "<h2>Dashboard</h2><p>Explore materials for Class 7.</p>";
            } elseif ($student_class == 8) {
                echo "<h2>Dashboard</h2><p>Explore materials for Class 8.</p>";
            } elseif ($student_class == 9) {
                echo "<h2>Dashboard</h2><p>Explore materials for Class 9.</p>";
            } elseif ($student_class == 10) {
                echo "<h2>Dashboard</h2><p>Explore materials for Class 10.</p>";
            }
            ?>
        </div>

        <!-- Sections -->
        <div class="section">
            <!-- Learning Style Section -->
            <div class="section-item">
                <a href="quizLS.html">
                    <h3>Let's Find Out Your Learning Style</h3>
                    <p>Identify your best learning method and optimize your study routine!</p>
                </a>
            </div>

            <!-- Contents Section -->
            <div class="section-item">
                <a href="contentdisplay.php">
                    <h3>Contents</h3>
                    <p>Access all the resources and materials for your class here.</p>
                </a>
            </div>

            <!-- AR App Section -->
            <div class="section-item">
                <h3>Chat For Help</h3>
                <a href="chatbot.html" class="logout-btn" style="color: white">Chat Now</a>
            </div>
            <div class="section-item">
                <h3>Academic Quiz Section</h3>
                <a href="academic_student_dashboard.php" class="logout-btn" style="color: white">Quiz Section</a>
            </div>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('main-content');
        const toggleBtn = document.getElementById('toggle-btn');

        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('collapsed');
            toggleBtn.textContent = sidebar.classList.contains('collapsed') ? '☰' : '✕';
        });
    </script>
</body>
</html>