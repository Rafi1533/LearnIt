<?php
include 'db_connection.php';

// Get filter and search input
$search = isset($_GET['search']) ? $_GET['search'] : '';
$intelligence_filter = isset($_GET['intelligence']) ? $_GET['intelligence'] : '';
$class_filter = isset($_GET['class']) ? $_GET['class'] : '';

// Build SQL query
$sql = "SELECT * FROM content WHERE 1";

if ($search) {
    $sql .= " AND (title LIKE '%$search%' OR description LIKE '%$search%')";
}
if ($intelligence_filter) {
    $sql .= " AND learning_intelligence = '$intelligence_filter'";
}
if ($class_filter) {
    $sql .= " AND class = '$class_filter'";
}

$sql .= " ORDER BY uploaded_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Content Display - LearnIT</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #1e1b4b, #0d1b2a, #9c27b0);
            color: #e0e7ff;
            line-height: 1.6;
            overflow-x: hidden;
            scroll-behavior: smooth;
            position: relative;
            min-height: 100vh;
        }

        /* Subtle Background Animation */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(123, 31, 162, 0.2), transparent);
            opacity: 0.4;
            animation: pulse 15s infinite ease-in-out;
            z-index: -1;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.3; }
            50% { transform: scale(1.2); opacity: 0.5; }
        }

        /* Glass Effect */
        .glass {
            background: rgba(30, 27, 75, 0.2);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            border-radius: 16px;
        }

        /* Menu Bar */
        .menu-bar {
            background: linear-gradient(135deg, #6a1b9a, #ec407a);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            display: flex;
            justify-content: center;
            align-items: center;
            transition: background 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 2px 10px rgba(123, 31, 162, 0.4);
        }

        .menu-bar.scrolled {
            background: linear-gradient(135deg, rgba(106, 27, 154, 0.95), rgba(236, 64, 122, 0.95));
            box-shadow: 0 4px 15px rgba(123, 31, 162, 0.6);
        }

        .menu-bar a {
            color: #ffffff;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            transition: background 0.3s ease, transform 0.3s ease, color 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .menu-bar a::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, #ec407a, #ffffff);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }

        .menu-bar a:hover::before {
            transform: scaleX(1);
        }

        .menu-bar a:hover {
            background: rgba(236, 64, 122, 0.2);
            color: #e0e7ff;
            transform: scale(1.05);
        }

        /* Filter Container */
        .filter-container {
            margin: 2rem auto;
            padding: 1.5rem;
            max-width: 800px;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .filter-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(123, 31, 162, 0.4);
        }

        .filter-container form {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 1rem;
        }

        .filter-container input,
        .filter-container select {
            padding: 0.75rem;
            font-size: 1rem;
            border: none;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            color: #e0e7ff;
            width: 200px;
            transition: background 0.3s ease, box-shadow 0.3s ease;
        }

        .filter-container input:focus,
        .filter-container select:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 8px rgba(123, 31, 162, 0.5);
        }

        .filter-container input::placeholder {
            color: #bbdefb;
        }

        .filter-container button {
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 500;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #7b1fa2, #d81b60);
            color: #ffffff;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .filter-container button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.4s ease;
        }

        .filter-container button:hover::before {
            left: 100%;
        }

        .filter-container button:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(123, 31, 162, 0.4);
        }

        /* Content Container */
        .content-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            padding: 1.5rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Content Box */
        .content-div {
            padding: 1.5rem;
            border-radius: 12px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            text-align: center;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .content-div:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(123, 31, 162, 0.4);
        }

        .content-div h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.25rem;
            font-weight: 600;
            color: #ffffff;
            margin: 0.5rem 0;
            transition: color 0.3s ease;
        }

        .content-div h3:hover {
            color: #ec407a;
        }

        .content-div h4 {
            font-size: 1rem;
            font-weight: 500;
            color: #bbdefb;
            margin-bottom: 0.5rem;
        }

        .content-div p {
            font-size: 0.9rem;
            color: #90caf9;
            margin-bottom: 1rem;
            flex-grow: 1;
        }

        /* Media Preview */
        .content-div .file-preview {
            margin-bottom: 1rem;
        }

        .content-div img,
        .content-div video,
        .content-div audio {
            width: 100%;
            height: 160px;
            border-radius: 8px;
            object-fit: cover;
            transition: transform 0.3s ease, opacity 0.3s ease;
        }

        .content-div:hover img,
        .content-div:hover video {
            transform: scale(1.05);
            opacity: 0.9;
        }

        .content-div audio {
            width: 100%;
            height: auto;
        }

        /* Learning Style Tag */
        .learning-style {
            font-size: 0.85rem;
            font-weight: 500;
            color: #ffffff;
            background: rgba(123, 31, 162, 0.3);
            padding: 0.5rem;
            border-radius: 8px;
            display: inline-block;
            margin-top: 0.5rem;
        }

        /* No Content Message */
        .no-content {
            text-align: center;
            font-size: 1rem;
            color: #bbdefb;
            padding: 2rem;
            width: 100%;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .filter-container {
                width: 90%;
            }

            .filter-container form {
                flex-direction: column;
                align-items: center;
            }

            .filter-container input,
            .filter-container select,
            .filter-container button {
                width: 100%;
                max-width: 300px;
            }

            .content-container {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                padding: 1rem;
            }

            .content-div img,
            .content-div video {
                height: 140px;
            }
        }

        @media (max-width: 480px) {
            .menu-bar a {
                font-size: 0.9rem;
                padding: 0.5rem;
            }

            .content-div {
                padding: 1rem;
            }

            .content-div h3 {
                font-size: 1.1rem;
            }

            .content-div h4 {
                font-size: 0.9rem;
            }

            .content-div p {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>

    <div class="menu-bar">
        <a href="admin_dashboard.php">Dashboard</a>
    </div>

    <div class="filter-container glass">
        <form method="GET" action="">
            <input type="text" name="search" placeholder="Search by title or description..." value="<?php echo htmlspecialchars($search); ?>">
            <select name="intelligence">
                <option value="">Filter by Intelligence</option>
                <option value="Linguistic" <?php if ($intelligence_filter == 'Linguistic') echo 'selected'; ?>>Linguistic</option>
                <option value="Logical-Mathematical" <?php if ($intelligence_filter == 'Logical-Mathematical') echo 'selected'; ?>>Logical-Mathematical</option>
                <option value="Spatial" <?php if ($intelligence_filter == 'Spatial') echo 'selected'; ?>>Spatial</option>
                <option value="Musical" <?php if ($intelligence_filter == 'Musical') echo 'selected'; ?>>Musical</option>
                <option value="Bodily-Kinesthetic" <?php if ($intelligence_filter == 'Bodily-Kinesthetic') echo 'selected'; ?>>Bodily-Kinesthetic</option>
                <option value="Interpersonal" <?php if ($intelligence_filter == 'Interpersonal') echo 'selected'; ?>>Interpersonal</option>
                <option value="Intrapersonal" <?php if ($intelligence_filter == 'Intrapersonal') echo 'selected'; ?>>Intrapersonal</option>
                <option value="Naturalistic" <?php if ($intelligence_filter == 'Naturalistic') echo 'selected'; ?>>Naturalistic</option>
                <option value="Existential" <?php if ($intelligence_filter == 'Existential') echo 'selected'; ?>>Existential</option>
            </select>
            <select name="class">
                <option value="">Filter by Class</option>
                <option value="1" <?php if ($class_filter == '1') echo 'selected'; ?>>Class 1</option>
                <option value="2" <?php if ($class_filter == '2') echo 'selected'; ?>>Class 2</option>
                <option value="3" <?php if ($class_filter == '3') echo 'selected'; ?>>Class 3</option>
                <option value="4" <?php if ($class_filter == '4') echo 'selected'; ?>>Class 4</option>
                <option value="5" <?php if ($class_filter == '5') echo 'selected'; ?>>Class 5</option>
            </select>
            <button type="submit">Apply Filters</button>
        </form>
    </div>

    <div class="content-container">
        <?php
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $id = $row['id'];
                $learning_intelligence = $row['learning_intelligence'];
                $file_path = $row['file_path'];
                ?>
                <div class="content-div glass" onclick="openContent(<?php echo $id; ?>)">
                    <div class="file-preview">
                        <?php if (strpos($file_path, 'video') !== false) { ?>
                            <video controls>
                                <source src="<?php echo htmlspecialchars($file_path); ?>" type="video/mp4">
                                Your browser does not support the video tag.
                            </video>
                        <?php } elseif (strpos($file_path, 'audio') !== false) { ?>
                            <audio controls>
                                <source src="<?php echo htmlspecialchars($file_path); ?>" type="audio/mp3">
                                Your browser does not support the audio element.
                            </audio>
                        <?php } else { ?>
                            <img src="<?php echo htmlspecialchars($file_path); ?>" alt="Content Image">
                        <?php } ?>
                    </div>
                    <h3><?php echo htmlspecialchars(ucfirst($learning_intelligence)); ?> Content</h3>
                    <h4><?php echo htmlspecialchars($row['title']); ?></h4>
                    <p><?php echo htmlspecialchars(substr($row['description'], 0, 60)) . '...'; ?></p>
                    <span class="learning-style"><?php echo htmlspecialchars($learning_intelligence); ?></span>
                </div>
                <?php
            }
        } else {
            ?>
            <p class="no-content">No content found based on your filter criteria.</p>
            <?php
        }
        ?>
    </div>

    <script>
        function openContent(id) {
            window.location.href = 'content_view.php?id=' + id;
        }

        // Menu bar scroll effect
        window.addEventListener('scroll', () => {
            const menuBar = document.querySelector('.menu-bar');
            menuBar.classList.toggle('scrolled', window.scrollY > 0);
        });
    </script>
</body>
</html>