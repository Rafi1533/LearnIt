<?php
include 'db_connection.php';

// Get content ID from URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Check if the content ID is valid
if ($id == 0) {
    die("Invalid content ID.");
}

// Query the content table to fetch content details
$sql = "SELECT * FROM content WHERE id = $id";
$result = $conn->query($sql);

// Check if the content is found
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $title = $row['title'];
    $description = $row['description'];
    $file_path = $row['file_path'];
} else {
    die("Content not found.");
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comment'])) {
    $comment = $conn->real_escape_string($_POST['comment']);
    $user_id = 1; // Assuming user_id is 1 for now (this should be dynamic based on logged-in user)
    $sql = "INSERT INTO comments (content_id, user_id, comment) VALUES ($id, $user_id, '$comment')";
    $conn->query($sql);
}

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reply']) && isset($_POST['comment_id'])) {
    $reply = $conn->real_escape_string($_POST['reply']);
    $comment_id = intval($_POST['comment_id']);
    $user_id = 1; // Assuming user_id is 1 for now
    $sql = "INSERT INTO replies (comment_id, user_id, reply) VALUES ($comment_id, $user_id, '$reply')";
    $conn->query($sql);
}

// Handle comment and reply deletion
if (isset($_GET['delete_comment_id'])) {
    $delete_comment_id = intval($_GET['delete_comment_id']);
    $sql = "DELETE FROM comments WHERE id = $delete_comment_id AND user_id = 1"; // Assuming user_id = 1 for now
    $conn->query($sql);
}

if (isset($_GET['delete_reply_id'])) {
    $delete_reply_id = intval($_GET['delete_reply_id']);
    $sql = "DELETE FROM replies WHERE id = $delete_reply_id AND user_id = 1"; // Assuming user_id = 1 for now
    $conn->query($sql);
}

// Fetch comments and replies
$comments_sql = "SELECT comments.*, students.first_name, students.last_name FROM comments LEFT JOIN students ON comments.user_id = students.id WHERE content_id = $id ORDER BY comments.created_at DESC";
$comments_result = $conn->query($comments_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            position: relative;
            min-height: 100vh;
            background: linear-gradient(135deg, rgba(224, 231, 255, 0.8), rgba(249, 250, 251, 0.8)); /* Blue gradient overlay */
            color: #1e293b;
            padding-top: 80px; /* Space for navbar */
            overflow-x: hidden;
        }

        /* Background Video */
        video#bgVideo {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -1;
            opacity: 0.5; /* Subtle visibility */
        }

        /* Navbar */
        .navbar {
            width: 100%;
            background: linear-gradient(90deg, #1e3a8a, #3b82f6);
            padding: 12px 24px;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
            backdrop-filter: blur(8px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .navbar a {
            color: #ffffff;
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
            transition: background 0.3s ease, color 0.3s ease;
            z-index: 1010;
        }

        .navbar a:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #f0f6ff;
        }

        /* Container */
        .container {
            width: 90%;
            max-width: 1000px;
            margin: 2rem auto;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(203, 213, 225, 0.3);
            z-index: 800;
        }

        /* Video/Image/Audio Container */
        .video-container {
            max-width: 100%;
            margin: 1.5rem auto;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid rgba(203, 213, 225, 0.3);
            transition: border-color 0.3s ease;
            z-index: 810;
        }

        .video-container:hover {
            border-color: #3b82f6;
        }

        video, audio, img {
            width: 100%;
            max-height: 500px;
            border-radius: 12px;
            display: block;
        }

        audio {
            max-height: none;
        }

        /* Title and Description */
        .title {
            font-size: 1.75rem;
            font-weight: 600;
            color: #1e3a8a;
            margin: 1.5rem 0 0.5rem;
            text-align: left;
            z-index: 820;
        }

        .description {
            font-size: 1rem;
            color: #4a5568;
            line-height: 1.6;
            text-align: left;
            margin-bottom: 1.5rem;
            z-index: 830;
        }

        /* Buttons */
        .btn {
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            margin: 1rem 0.5rem 0 0;
            display: inline-block;
            transition: background 0.3s ease;
            z-index: 840;
        }

        .btn:hover {
            background: linear-gradient(135deg, #1e3a8a, #2563eb);
        }

        /* Comments Section */
        .comments-section {
            margin-top: 2rem;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(203, 213, 225, 0.3);
            backdrop-filter: blur(8px);
            text-align: left;
            z-index: 850;
        }

        .comments-section h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1e3a8a;
            margin-bottom: 1.5rem;
            z-index: 860;
        }

        .comment-box, .reply-box {
            margin-bottom: 1.5rem;
            z-index: 870;
        }

        .comment {
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe); /* Soft blue for comments */
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #3b82f6;
            transition: background 0.3s ease;
            position: relative;
            z-index: 880;
        }

        .comment:hover {
            background: linear-gradient(135deg, #c7d2fe, #e0e7ff);
        }

        .reply {
            background: linear-gradient(135deg, #e6ffed, #c6f6d5); /* Soft green for replies */
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            margin-left: 2rem;
            border-left: 4px solid #48bb78;
            transition: background 0.3s ease;
            position: relative;
            z-index: 890;
        }

        .reply:hover {
            background: linear-gradient(135deg, #c6f6d5, #e6ffed);
        }

        .comment-box textarea, .reply-box textarea {
            width: 100%;
            padding: 0.75rem;
            border-radius: 8px;
            border: 1px solid rgba(203, 213, 225, 0.5);
            background: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            color: #1e293b;
            resize: vertical;
            min-height: 100px; /* Increased for spacing */
            margin-bottom: 0.75rem;
            transition: border-color 0.3s ease;
            z-index: 900;
        }

        .comment-box textarea:focus, .reply-box textarea:focus {
            border-color: #3b82f6;
            background: rgba(255, 255, 255, 1);
        }

        .submit-btn {
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 0.05rem;
            transition: background 0.3s ease;
            z-index: 910;
        }

        .submit-btn:hover {
            background: linear-gradient(135deg, #1e3a8a, #2563eb);
        }

        .delete-btn {
            background: linear-gradient(135deg, #e53e3e, #c53030);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 0.05rem;
            transition: background 0.3s ease;
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            z-index: 920;
        }

        .delete-btn:hover {
            background: linear-gradient(135deg, #c53030, #e53e3e);
        }

        .comment-actions {
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            z-index: 930;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            body {
                padding-top: 100px;
            }

            .container {
                width: 95%;
                padding: 1.5rem;
            }

            .title {
                font-size: 1.5rem;
            }

            .description {
                font-size: 0.9rem;
            }

            .btn, .submit-btn {
                font-size: 0.875rem;
                padding: 0.5rem 1rem;
            }

            .delete-btn {
                font-size: 0.75rem;
                padding: 0.25rem 0.75rem;
            }

            .comment, .reply {
                font-size: 0.875rem;
                padding: 0.75rem;
            }

            .reply {
                margin-left: 1.5rem;
            }

            video, img {
                max-height: 400px;
            }

            audio {
                max-height: none;
            }

            .navbar {
                padding: 10px 16px;
            }

            .navbar a {
                font-size: 0.85rem;
                padding: 6px 12px;
            }
        }

        @media (max-width: 480px) {
            .title {
                font-size: 1.25rem;
            }

            .description {
                font-size: 0.85rem;
            }

            .btn, .submit-btn {
                font-size: 0.8rem;
                padding: 0.5rem 0.75rem;
            }

            .delete-btn {
                font-size: 0.7rem;
                padding: 0.2rem 0.5rem;
            }

            .comment-box textarea, .reply-box textarea {
                font-size: 0.85rem;
                min-height: 80px;
            }
        }
    </style>
</head>
<body>
    <!-- Background Video -->
    <video id="bgVideo" autoplay loop muted playsinline>
        <source src="bgbg.mp4" type="video/mp4">
        Your browser does not support the video tag.
    </video>

    <!-- Navbar -->
    <div class="navbar">
        <a href="home.html">Home</a>
        <a href="stdlogout.php">Logout</a>
    </div>

    <div class="container">
        <div class="video-container">
            <?php if (strpos($file_path, '.mp4') !== false || strpos($file_path, '.webm') !== false) { ?>
                <video id="videoPlayer" controls>
                    <source src="<?php echo htmlspecialchars($file_path); ?>" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            <?php } elseif (strpos($file_path, '.mp3') !== false) { ?>
                <audio controls>
                    <source src="<?php echo htmlspecialchars($file_path); ?>" type="audio/mp3">
                    Your browser does not support the audio tag.
                </audio>
            <?php } else { ?>
                <img id="imageContent" src="<?php echo htmlspecialchars($file_path); ?>" alt="Content Image">
            <?php } ?>
        </div>

        <div class="title"><?php echo htmlspecialchars($title); ?></div>
        <div class="description"><?php echo htmlspecialchars($description); ?></div>

        <button class="btn" onclick="goFullscreen()">Full Screen</button>
        <a href="<?php echo htmlspecialchars($file_path); ?>" download class="btn">Download Content</a>

        <!-- Comment Section -->
        <div class="comments-section">
            <h3>Comments</h3>

            <form method="POST" class="comment-box">
                <textarea name="comment" rows="3" placeholder="Add a comment..."></textarea>
                <button type="submit" class="submit-btn">Post Comment</button>
            </form>

            <?php while ($comment = $comments_result->fetch_assoc()) { ?>
                <div class="comment">
                    <strong><?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?>:</strong>
                    <p><?php echo htmlspecialchars($comment['comment']); ?></p>
                    <div class="comment-actions">
                        <a href="?id=<?php echo $id; ?>&delete_comment_id=<?php echo $comment['id']; ?>" class="delete-btn">Delete</a>
                    </div>

                    <!-- Reply Form -->
                    <form method="POST" class="reply-box">
                        <textarea name="reply" rows="2" placeholder="Reply..."></textarea>
                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                        <button type="submit" class="submit-btn">Reply</button>
                    </form>

                    <!-- Replies -->
                    <?php 
                    $replies_sql = "SELECT replies.*, students.first_name, students.last_name FROM replies LEFT JOIN students ON replies.user_id = students.id WHERE comment_id = " . $comment['id'] . " ORDER BY replies.created_at DESC";
                    $replies_result = $conn->query($replies_sql);
                    while ($reply = $replies_result->fetch_assoc()) { ?>
                        <div class="reply">
                            <strong><?php echo htmlspecialchars($reply['first_name'] . ' ' . $reply['last_name']); ?>:</strong>
                            <p><?php echo htmlspecialchars($reply['reply']); ?></p>
                            <div class="comment-actions">
                                <a href="?id=<?php echo $id; ?>&delete_reply_id=<?php echo $reply['id']; ?>" class="delete-btn">Delete</a>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </div>

    <script>
        function goFullscreen() {
            // Try to get the video or image element
            let element = document.getElementById('videoPlayer') || document.getElementById('imageContent');
            
            if (element) {
                if (element.requestFullscreen) {
                    element.requestFullscreen();
                } else if (element.mozRequestFullScreen) {
                    element.mozRequestFullScreen();
                } else if (element.webkitRequestFullscreen) {
                    element.webkitRequestFullscreen();
                } else if (element.msRequestFullscreen) {
                    element.msRequestFullscreen();
                }
            } else {
                console.warn('No video or image element found for fullscreen.');
            }
        }
    </script>
</body>
</html>