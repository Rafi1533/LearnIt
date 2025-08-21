<?php
session_start();
require 'db_connection.php';

// Debug: Log session variables
file_put_contents('session_debug.log', "academic_student_dashboard.php: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for session conflict (admin session active)
if (isset($_SESSION['admin'])) {
    unset($_SESSION['admin']);
    file_put_contents('session_debug.log', "academic_student_dashboard.php: Cleared admin session variable\n", FILE_APPEND);
}

// Verify student session
$student_id = $_SESSION['student_id'] ?? null;
if ($student_id) {
    $query = "SELECT id, first_name, last_name, email, class, school FROM students WHERE id = ?";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        file_put_contents('session_debug.log', "academic_student_dashboard.php: Failed to prepare student query: " . $conn->error . "\n", FILE_APPEND);
        header("Location: student-login.html?error=Database error. Please try again.");
        exit();
    }
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $first_name, $last_name, $email, $class, $school);
        $stmt->fetch();
        $_SESSION['student_id'] = $id;
        $_SESSION['student_name'] = $first_name . ' ' . $last_name;
        $_SESSION['email'] = $email;
        $_SESSION['class'] = $class;
        $_SESSION['school'] = $school;
    } else {
        unset($_SESSION['student_id'], $_SESSION['student_name'], $_SESSION['email'], $_SESSION['class'], $_SESSION['school']);
        file_put_contents('session_debug.log', "academic_student_dashboard.php: Invalid student_id, redirecting to student-login.html\n", FILE_APPEND);
        header("Location: student-login.html?error=Invalid session. Please log in again.");
        exit();
    }
    $stmt->close();
} else {
    file_put_contents('session_debug.log', "academic_student_dashboard.php: Student session not set, redirecting to student-login.html\n", FILE_APPEND);
    header("Location: academic_student_login.php?error=Session expired. Please log in again.");
    exit();
}

// Fetch distinct subjects, chapters, and learning styles for filters
$subjects_query = "SELECT DISTINCT subject FROM academic_quizzes WHERE class = ?";
$stmt = $conn->prepare($subjects_query);
$stmt->bind_param("s", $class);
$stmt->execute();
$subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$chapters_query = "SELECT DISTINCT chapter FROM academic_quizzes WHERE class = ?";
$stmt = $conn->prepare($chapters_query);
$stmt->bind_param("s", $class);
$stmt->execute();
$chapters = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$learning_styles_query = "SELECT DISTINCT learning_style FROM academic_quizzes WHERE class = ?";
$stmt = $conn->prepare($learning_styles_query);
$stmt->bind_param("s", $class);
$stmt->execute();
$learning_styles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch available quizzes with filters
$sql = "SELECT id, title, subject, chapter, learning_style FROM academic_quizzes WHERE class = ?";
$params = [$class];
$types = "s";

if (!empty($_GET['subject'])) {
    $sql .= " AND subject = ?";
    $params[] = $_GET['subject'];
    $types .= "s";
}
if (!empty($_GET['chapter'])) {
    $sql .= " AND chapter = ?";
    $params[] = $_GET['chapter'];
    $types .= "s";
}
if (!empty($_GET['learning_style'])) {
    $sql .= " AND learning_style = ?";
    $params[] = $_GET['learning_style'];
    $types .= "s";
}

$stmt = $conn->prepare($sql);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_student_dashboard.php: Failed to prepare quiz query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: student-login.html?error=Database error. Please try again.");
    exit();
}
$stmt->bind_param($types, ...$params);
$stmt->execute();
$quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch attempted quizzes
$sql = "SELECT a.id, q.title, a.total_marks, a.submitted_at 
        FROM academic_quiz_attempts a 
        JOIN academic_quizzes q ON a.quiz_id = q.id 
        WHERE a.student_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    file_put_contents('session_debug.log', "academic_student_dashboard.php: Failed to prepare attempted quizzes query: " . $conn->error . "\n", FILE_APPEND);
    header("Location: student-login.html?error=Database error. Please try again.");
    exit();
}
$stmt->bind_param("i", $student_id);
$stmt->execute();
$attempted_quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - LearnIt</title>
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
            justify-content: space-between;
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

        .navbar-links {
            display: flex;
            align-items: center;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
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

        .navbar-title {
            font-size: 1.25rem;
            font-weight: 400;
            text-transform: uppercase;
            text-shadow: 0 0 8px rgba(138, 43, 226, 0.6);
        }

        /* Content Container */
        .content-container {
            max-width: 800px; /* Match original width */
            margin: 80px auto 20px; /* Space for fixed navbar */
            padding: 20px;
            background: rgba(255, 255, 255, 0.61); /* Glass effect */
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: box-shadow 0.3s ease, transform 0.3s ease;
            position: relative;
            overflow: hidden; /* For hover effect */
        }

        .content-container:hover {
            box-shadow: 0 6px 16px rgba(138, 43, 226, 0.5);
            border-color: #ec407a; /* Pink border on hover */
            transform: translateY(-4px); /* Lift effect */
        }

        .content-container::before {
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

        .content-container:hover::before {
            left: 100%; /* Sweeping light effect */
        }

        .content-header {
            font-size: 1.8rem;
            color: #000; /* Black text to match quizLS.html */
            margin-bottom: 20px;
            font-weight: 400;
            letter-spacing: 1px;
            text-align: center;
            text-transform: uppercase;
        }

        .content-box {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .content-box h2 {
            font-size: 1.3rem;
            font-weight: 400;
            color: #000; /* Black text */
        }

        .content-box h3 {
            font-size: 1.1rem;
            font-weight: 400;
            color: #000; /* Black text */
            margin-bottom: 0.75rem;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
            background: rgba(255, 255, 255, 0.55); /* Glass effect */
            border-radius: 6px;
            border: 1px solid rgba(138, 43, 226, 0.5); /* Purple border */
        }

        th, td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            color: black;
        }

        th {
            background: linear-gradient(90deg, #8b008b, #b22222); /* Violet to pink */
            color: white;
            font-weight: 400;
        }

        tr:nth-child(odd) {
            background: rgba(138, 43, 226, 0.05); /* Light purple for odd rows */
        }

        tr:nth-child(even) {
            background: rgba(236, 64, 122, 0.05); /* Light pink for even rows */
        }

        tr:hover {
            background: rgba(138, 43, 226, 0.2); /* Slightly darker purple on hover */
        }

        td a {
            color: #ec407a; /* Pink links */
            text-decoration: none;
            font-weight: 400;
            transition: color 0.3s ease, transform 0.2s ease;
        }

        td a:hover {
            color: #b22222; /* Darker pink */
            transform: scale(1.05);
        }

        .no-data, .error {
            font-size: 1rem;
            color: #ff4d4d; /* Red for errors/no-data */
            text-align: center;
            padding: 1rem;
            font-weight: 400;
            text-shadow: 0 0 5px rgba(0, 0, 0, 0.5);
        }

        .filter-container {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .filter-container select {
            padding: 0.5rem;
            border: 1px solid rgba(138, 43, 226, 0.5); /* Purple border */
            border-radius: 6px;
            font-size: 0.9rem;
            color: #000;
            background: rgba(255, 255, 255, 0.1); /* Glass effect */
            transition: border-color 0.3s ease, box-shadow 0.3s ease, transform 0.2s ease;
        }

        .filter-container select:focus {
            outline: none;
            border-color: #ec407a; /* Pink border */
            box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.2);
            transform: scale(1.02);
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .content-container {
                width: 100%;
                padding: 15px;
                margin-top: 70px;
            }

            .content-header {
                font-size: 1.6rem;
            }

            .content-box h2, .content-box h3, .no-data, .error {
                font-size: 0.9rem;
            }

            table {
                font-size: 0.8rem;
            }

            th, td {
                padding: 0.5rem;
            }

            .filter-container {
                flex-direction: column;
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
        <source src="homechildbg.mp4" type="video/mp4">
    </video>

    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-logo">
            <img src="logo.png" alt="LearnIt Logo">
            <h1>LearnIt</h1>
        </div>
        <span class="navbar-title">Student Academic Quiz Dashboard</span>
        <div class="navbar-links">
            <a href="home.php">Home</a>
            <a href="contact.php">Contact</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="content-container">
        <div class="content-box">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['student_name']); ?>!</h2>
            <?php if (!empty($_GET['error'])): ?>
                <p class="error"><?php echo htmlspecialchars($_GET['error']); ?></p>
            <?php endif; ?>
            <h3>Available Quizzes (Class <?php echo htmlspecialchars($class); ?>)</h3>
            <div class="filter-container">
                <select id="subject-filter" name="subject" onchange="filterQuizzes()">
                    <option value="">All Subjects</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?php echo htmlspecialchars($subject['subject']); ?>" <?php echo isset($_GET['subject']) && $_GET['subject'] === $subject['subject'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subject['subject']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select id="chapter-filter" name="chapter" onchange="filterQuizzes()">
                    <option value="">All Chapters</option>
                    <?php foreach ($chapters as $chapter): ?>
                        <option value="<?php echo htmlspecialchars($chapter['chapter']); ?>" <?php echo isset($_GET['chapter']) && $_GET['chapter'] === $chapter['chapter'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($chapter['chapter']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select id="learning-style-filter" name="learning_style" onchange="filterQuizzes()">
                    <option value="">All Learning Styles</option>
                    <?php foreach ($learning_styles as $style): ?>
                        <option value="<?php echo htmlspecialchars($style['learning_style']); ?>" <?php echo isset($_GET['learning_style']) && $_GET['learning_style'] === $style['learning_style'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($style['learning_style']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (empty($quizzes)): ?>
                <p class="no-data">No quizzes available.</p>
            <?php else: ?>
                <div class="table-container">
                    <table id="quiz-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Subject</th>
                                <th>Chapter</th>
                                <th>Learning Style</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quizzes as $quiz): ?>
                                <tr data-subject="<?php echo htmlspecialchars($quiz['subject']); ?>" 
                                    data-chapter="<?php echo htmlspecialchars($quiz['chapter']); ?>" 
                                    data-learning-style="<?php echo htmlspecialchars($quiz['learning_style']); ?>">
                                    <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                                    <td><?php echo htmlspecialchars($quiz['subject']); ?></td>
                                    <td><?php echo htmlspecialchars($quiz['chapter']); ?></td>
                                    <td><?php echo htmlspecialchars($quiz['learning_style']); ?></td>
                                    <td>
                                        <?php
                                        $sql = "SELECT id FROM academic_quiz_attempts WHERE quiz_id = ? AND student_id = ?";
                                        $stmt = $conn->prepare($sql);
                                        if (!$stmt) {
                                            echo "Error checking attempt";
                                            file_put_contents('session_debug.log', "academic_student_dashboard.php: Failed to prepare attempt check query: " . $conn->error . "\n", FILE_APPEND);
                                            continue;
                                        }
                                        $stmt->bind_param("ii", $quiz['id'], $student_id);
                                        $stmt->execute();
                                        if ($stmt->get_result()->fetch_assoc()) {
                                            echo "Attempted";
                                        } else {
                                            echo '<a href="academic_take_quiz.php?quiz_id=' . $quiz['id'] . '">Take Quiz</a>';
                                        }
                                        $stmt->close();
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <h3>Attempted Quizzes</h3>
            <?php if (empty($attempted_quizzes)): ?>
                <p class="no-data">No quizzes attempted yet.</p>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Marks</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attempted_quizzes as $attempt): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($attempt['title']); ?></td>
                                    <td><?php echo htmlspecialchars($attempt['total_marks']); ?></td>
                                    <td><?php echo htmlspecialchars($attempt['submitted_at']); ?></td>
                                    <td>
                                        <a href="academic_view_student_results.php?attempt_id=<?php echo $attempt['id']; ?>">View Results</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        function filterQuizzes() {
            const subjectFilter = document.getElementById('subject-filter').value.toLowerCase();
            const chapterFilter = document.getElementById('chapter-filter').value.toLowerCase();
            const learningStyleFilter = document.getElementById('learning-style-filter').value.toLowerCase();
            const rows = document.querySelectorAll('#quiz-table tbody tr');

            rows.forEach(row => {
                const subject = row.getAttribute('data-subject').toLowerCase();
                const chapter = row.getAttribute('data-chapter').toLowerCase();
                const learningStyle = row.getAttribute('data-learning-style').toLowerCase();

                const matchesSubject = !subjectFilter || subject === subjectFilter;
                const matchesChapter = !chapterFilter || chapter === chapterFilter;
                const matchesLearningStyle = !learningStyleFilter || learningStyle === learningStyleFilter;

                row.style.display = matchesSubject && matchesChapter && matchesLearningStyle ? '' : 'none';
            });

            // Update URL with filter parameters
            const params = new URLSearchParams();
            if (subjectFilter) params.set('subject', subjectFilter);
            if (chapterFilter) params.set('chapter', chapterFilter);
            if (learningStyleFilter) params.set('learning_style', learningStyleFilter);
            window.history.replaceState({}, '', `${window.location.pathname}?${params.toString()}`);
        }

        // Apply filters on page load
        window.onload = filterQuizzes;
    </script>
    <?php
    // Close database connection
    $conn->close();
    ?>
</body>
</html>