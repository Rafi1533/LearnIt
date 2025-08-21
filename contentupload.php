<?php
// Include database connection file
session_start();
include('db_connection.php');

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Verify admin exists in the database
$sql = "SELECT username FROM admins WHERE username = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Error preparing query: " . $conn->error);
}
$stmt->bind_param("s", $_SESSION['admin']);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
if (!$admin) {
    session_destroy();
    header("Location: admin_login.php");
    exit();
}
$stmt->close();

// Handle form submission for updating content
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_content'])) {
    $content_id = $_POST['content_id'];
    $learning_intelligence = $_POST['intelligence'];
    $class = $_POST['class'];
    $title = $_POST['title'];
    $description = $_POST['description'];

    // Handle file upload if a new file is provided
    if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
        $file = $_FILES['file'];
        $upload_dir = "Uploads/";
        $file_name = basename($file['name']);
        $file_path = $upload_dir . $file_name;

        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            // Update content with new file
            $stmt = $conn->prepare("UPDATE content SET learning_intelligence = ?, class = ?, title = ?, description = ?, file_path = ? WHERE id = ?");
            if (!$stmt) {
                echo "<script>alert('Error preparing update query: " . addslashes($conn->error) . "');</script>";
            } else {
                $stmt->bind_param("sisssi", $learning_intelligence, $class, $title, $description, $file_path, $content_id);
                if ($stmt->execute()) {
                    echo "<script>alert('Content updated successfully!');</script>";
                } else {
                    echo "<script>alert('Error updating content: " . addslashes($stmt->error) . "');</script>";
                }
                $stmt->close();
            }
        } else {
            echo "<script>alert('File upload failed.');</script>";
        }
    } else {
        // Update content without changing the file
        $stmt = $conn->prepare("UPDATE content SET learning_intelligence = ?, class = ?, title = ?, description = ? WHERE id = ?");
        if (!$stmt) {
            echo "<script>alert('Error preparing update query: " . addslashes($conn->error) . "');</script>";
        } else {
            $stmt->bind_param("sissi", $learning_intelligence, $class, $title, $description, $content_id);
            if ($stmt->execute()) {
                echo "<script>alert('Content updated successfully!');</script>";
            } else {
                echo "<script>alert('Error updating content: " . addslashes($stmt->error) . "');</script>";
            }
            $stmt->close();
        }
    }
}

// Handle content deletion
if (isset($_GET['delete_id'])) {
    $content_id = $_GET['delete_id'];
    $stmt = $conn->prepare("SELECT file_path FROM content WHERE id = ?");
    if (!$stmt) {
        echo "<script>alert('Error preparing delete query: " . addslashes($conn->error) . "');</script>";
    } else {
        $stmt->bind_param("i", $content_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $file_path = $row['file_path'];
            if (file_exists($file_path)) {
                unlink($file_path); // Delete the file from server
            }
            $stmt = $conn->prepare("DELETE FROM content WHERE id = ?");
            if (!$stmt) {
                echo "<script>alert('Error preparing delete query: " . addslashes($conn->error) . "');</script>";
            } else {
                $stmt->bind_param("i", $content_id);
                if ($stmt->execute()) {
                    echo "<script>alert('Content deleted successfully!');</script>";
                } else {
                    echo "<script>alert('Error deleting content: " . addslashes($stmt->error) . "');</script>";
                }
            }
        }
        $stmt->close();
    }
}

// Handle form submission for uploading new content
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['update_content'])) {
    $learning_intelligence = $_POST['intelligence'];
    $class = $_POST['class'];
    $title = $_POST['title'];
    $description = $_POST['description'];

    if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
        $file = $_FILES['file'];
        $upload_dir = "Uploads/";
        $file_name = basename($file['name']);
        $file_path = $upload_dir . $file_name;

        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            $stmt = $conn->prepare("INSERT INTO content (learning_intelligence, class, title, description, file_path) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt) {
                echo "<script>alert('Error preparing insert query: " . addslashes($conn->error) . "');</script>";
            } else {
                $stmt->bind_param("sisss", $learning_intelligence, $class, $title, $description, $file_path);
                if ($stmt->execute()) {
                    echo "<script>alert('Content uploaded successfully!');</script>";
                } else {
                    echo "<script>alert('Error uploading content: " . addslashes($stmt->error) . "');</script>";
                }
                $stmt->close();
            }
        } else {
            echo "<script>alert('File upload failed.');</script>";
        }
    } else {
        echo "<script>alert('Please select a file to upload.');</script>";
    }
}

// Fetch all content (no admin_id filter)
$stmt = $conn->prepare("SELECT * FROM content");
if (!$stmt) {
    echo "<script>alert('Error preparing select query: " . addslashes($conn->error) . "');</script>";
    $contents = [];
} else {
    $stmt->execute();
    $result = $stmt->get_result();
    $contents = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Content Management - LearnIT</title>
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
            z-index: -2;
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
            z-index: 10;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1.5rem;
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
            font-weight: 500;
            font-size: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            transition: background 0.3s ease, transform 0.3s ease;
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
            transform: scale(1.05);
        }

        /* Sections */
        .upload-section, .edit-section {
            margin: 2rem auto;
            padding: 2rem;
            max-width: 600px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .upload-section:hover, .edit-section:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(123, 31, 162, 0.4);
        }

        .upload-section h2, .edit-section h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.75rem;
            font-weight: 600;
            color: #ffffff;
            text-align: center;
            margin-bottom: 1.5rem;
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            font-size: 1rem;
            font-weight: 500;
            color: #bbdefb;
            display: block;
            margin-bottom: 0.5rem;
        }

        .form-group select,
        .form-group input[type="text"],
        .form-group textarea,
        .form-group input[type="file"] {
            width: 100%;
            padding: 0.75rem;
            border: none;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            color: #e0e7ff;
            font-size: 1rem;
            transition: background 0.3s ease, box-shadow 0.3s ease;
        }

        .form-group select:focus,
        .form-group input[type="text"]:focus,
        .form-group textarea:focus,
        .form-group input[type="file"]:focus {
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 8px rgba(123, 31, 162, 0.5);
background-color: rgba(123, 31, 162, 0.5);;
border-radius:20px;
             
        }

        .form-group textarea {
            height: 100px;
            resize: vertical;
        }

        /* Buttons */
        .form-group button {
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 500;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
            margin-right: 1rem;
        }

        .upload-btn {
            background: linear-gradient(135deg, #7b1fa2, #d81b60);
            color: #ffffff;
        }

        .preview-btn {
            background: linear-gradient(135deg, #2196f3, #1976d2);
            color: #ffffff;
        }

        button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.4s ease;
        }

        button:hover::before {
            left: 100%;
        }

        button:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(123, 31, 162, 0.4);
        }

        /* Preview Container */
        .preview-container {
            margin-top: 1rem;
            text-align: center;
        }

        .preview-container img,
        .preview-container video,
        .preview-container audio {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(123, 31, 162, 0.3);
            transition: transform 0.3s ease;
        }

        .preview-container img:hover,
        .preview-container video:hover {
            transform: scale(1.05);
        }

        /* Content List */
        .content-list {
            margin-top: 2rem;
        }

        .content-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .content-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(123, 31, 162, 0.3);
        }

        .content-info {
            flex-grow: 1;
        }

        .content-info h3 {
            font-size: 1.25rem;
            color: #ffffff;
            margin-bottom: 0.5rem;
        }

        .content-info p {
            font-size: 0.9rem;
            color: #90caf9;
            margin-bottom: 0.25rem;
        }

        /* Content Actions */
        .content-actions {
            display: flex;
            gap: 1rem;
        }

        .edit-btn,
        .delete-btn {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
            font-weight: 500;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .edit-btn {
            background: linear-gradient(135deg, #7b1fa2, #d81b60);
            color: #ffffff;
        }

        .delete-btn {
            background: linear-gradient(135deg, #d81b60, #b71c1c);
            color: #ffffff;
        }

        .edit-btn::before,
        .delete-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.4s ease;
        }

        .edit-btn:hover::before,
        .delete-btn:hover::before {
            left: 100%;
        }

        .edit-btn:hover,
        .delete-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(123, 31, 162, 0.4);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .upload-section,
            .edit-section {
                max-width: 90%;
                padding: 1.5rem;
            }

            .form-group button {
                width: 100%;
                margin-bottom: 1rem;
            }

            .content-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .content-actions {
                width: 100%;
                justify-content: space-between;
            }
        }

        @media (max-width: 480px) {
            .menu-bar {
                flex-wrap: wrap;
                gap: 0.5rem;
                padding: 0.5rem;
            }

            .menu-bar a {
                font-size: 0.9rem;
                padding: 0.5rem;
            }

            .upload-section h2,
            .edit-section h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="menu-bar">
        <a href="home.php">Home</a>
        <a href="#">Upload</a>
        <a href="#">Profile</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="upload-section glass">
        <h2>Upload Content</h2>
        <form id="upload-form" action="" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="intelligence">Select Intelligence:</label>
                <select id="intelligence" name="intelligence">
                    <option value="linguistic">Linguistic Intelligence</option>
                    <option value="logical">Logical Intelligence</option>
                    <option value="spatial">Spatial Intelligence</option>
                    <option value="musical">Musical Intelligence</option>
                    <option value="bodily">Bodily-Kinesthetic Intelligence</option>
                    <option value="interpersonal">Interpersonal Intelligence</option>
                    <option value="intrapersonal">Intrapersonal Intelligence</option>
                    <option value="naturalistic">Naturalistic Intelligence</option>
                    <option value="existential">Existential Intelligence</option>
                </select>
            </div>

            <div class="form-group">
                <label for="class">Select Class (1-5):</label>
                <select id="class" name="class">
                    <option value="1">Class 1</option>
                    <option value="2">Class 2</option>
                    <option value="3">Class 3</option>
                    <option value="4">Class 4</option>
                    <option value="5">Class 5</option>
                </select>
            </div>

            <div class="form-group">
                <label for="title">Content Title:</label>
                <input type="text" id="title" name="title" placeholder="Enter the content title" required>
            </div>

            <div class="form-group">
                <label for="description">Content Description:</label>
                <textarea id="description" name="description" placeholder="Enter the subject name and chapter name" required></textarea>
            </div>

            <div class="form-group">
                <label for="file">Upload Multimedia Content:</label>
                <input type="file" id="file" name="file" accept="image/*,video/*,audio/*" required>
            </div>

            <div class="form-group">
                <button type="submit" class="upload-btn">Upload Content</button>
                <button type="button" class="preview-btn" onclick="previewContent()">Preview</button>
            </div>
        </form>

        <div class="preview-container" id="preview-container"></div>
    </div>

    <div class="edit-section glass">
        <h2>Manage Your Content</h2>
        <div class="content-list">
            <?php foreach ($contents as $content): ?>
                <div class="content-item glass">
                    <div class="content-info">
                        <h3><?php echo htmlspecialchars($content['title']); ?></h3>
                        <p><?php echo htmlspecialchars($content['description']); ?></p>
                        <p>Intelligence: <?php echo htmlspecialchars($content['learning_intelligence']); ?></p>
                        <p>Class: <?php echo htmlspecialchars($content['class']); ?></p>
                    </div>
                    <div class="content-actions">
                        <button class="edit-btn" onclick="openEditForm(<?php echo $content['id']; ?>, '<?php echo htmlspecialchars($content['learning_intelligence']); ?>', '<?php echo htmlspecialchars($content['class']); ?>', '<?php echo htmlspecialchars($content['title']); ?>', '<?php echo htmlspecialchars($content['description']); ?>')">Edit</button>
                        <a href="?delete_id=<?php echo $content['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this content?')">Delete</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="edit-section glass" id="edit-form" style="display: none;">
        <h2>Edit Content</h2>
        <form id="edit-upload-form" action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="content_id" id="edit_content_id">
            <div class="form-group">
                <label for="edit_intelligence">Select Intelligence:</label>
                <select id="edit_intelligence" name="intelligence">
                    <option value="linguistic">Linguistic Intelligence</option>
                    <option value="logical">Logical Intelligence</option>
                    <option value="spatial">Spatial Intelligence</option>
                    <option value="musical">Musical Intelligence</option>
                    <option value="bodily">Bodily-Kinesthetic Intelligence</option>
                    <option value="interpersonal">Interpersonal Intelligence</option>
                    <option value="intrapersonal">Intrapersonal Intelligence</option>
                    <option value="naturalistic">Naturalistic Intelligence</option>
                    <option value="existential">Existential Intelligence</option>
                </select>
            </div>

            <div class="form-group">
                <label for="edit_class">Select Class (1-5):</label>
                <select id="edit_class" name="class">
                    <option value="1">Class 1</option>
                    <option value="2">Class 2</option>
                    <option value="3">Class 3</option>
                    <option value="4">Class 4</option>
                    <option value="5">Class 5</option>
                </select>
            </div>

            <div class="form-group">
                <label for="edit_title">Content Title:</label>
                <input type="text" id="edit_title" name="title" placeholder="Enter the content title" required>
            </div>

            <div class="form-group">
                <label for="edit_description">Content Description:</label>
                <textarea id="edit_description" name="description" placeholder="Enter the subject name and chapter name" required></textarea>
            </div>

            <div class="form-group">
                <label for="edit_file">Upload New Multimedia Content (Optional):</label>
                <input type="file" id="edit_file" name="file" accept="image/*,video/*,audio/*">
            </div>

            <div class="form-group">
                <button type="submit" class="upload-btn" name="update_content">Update Content</button>
                <button type="button" class="preview-btn" onclick="cancelEdit()">Cancel</button>
            </div>
        </form>
    </div>

    <script>
        function previewContent() {
            const previewContainer = document.getElementById('preview-container');
            const file = document.getElementById('file').files[0];

            if (file) {
                const fileURL = URL.createObjectURL(file);
                let previewElement;

                previewContainer.innerHTML = ""; // Clear previous preview

                if (file.type.startsWith('image/')) {
                    previewElement = document.createElement('img');
                    previewElement.src = fileURL;
                } else if (file.type.startsWith('video/')) {
                    previewElement = document.createElement('video');
                    previewElement.src = fileURL;
                    previewElement.controls = true;
                } else if (file.type.startsWith('audio/')) {
                    previewElement = document.createElement('audio');
                    previewElement.src = fileURL;
                    previewElement.controls = true;
                }

                previewContainer.appendChild(previewElement);
            }
        }

        function openEditForm(id, intelligence, class_num, title, description) {
            document.getElementById('edit-form').style.display = 'block';
            document.getElementById('edit_content_id').value = id;
            document.getElementById('edit_intelligence').value = intelligence;
            document.getElementById('edit_class').value = class_num;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_description').value = description;
        }

        function cancelEdit() {
            document.getElementById('edit-form').style.display = 'none';
            document.getElementById('edit-upload-form').reset();
        }

        // Menu bar scroll effect
        window.addEventListener('scroll', () => {
            const menuBar = document.querySelector('.menu-bar');
            menuBar.classList.toggle('scrolled', window.scrollY > 0);
        });
    </script>
</body>
</html>