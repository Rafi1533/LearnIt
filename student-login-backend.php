<?php
// Start session
session_start();

// Include database connection
include('db_connection.php');

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get the email and password from POST data
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Sanitize inputs (optional for better security)
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    $password = trim($password);

    // Check if email and password are provided
    if (empty($email) || empty($password)) {
        echo "Email and password are required!";
        exit();
    }

    // Query to check if the student exists with the provided email
    $query = "SELECT id, first_name, last_name, email, password, class FROM students WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();

    // Check if a record with the email exists
    if ($stmt->num_rows > 0) {
        // Bind result variables
        $stmt->bind_result($student_id, $first_name, $last_name, $db_email, $db_password, $student_class);

        // Fetch the result
        $stmt->fetch();

        // Verify the password
        if (password_verify($password, $db_password)) {
            // Start session and store student data
            $_SESSION['student_id'] = $student_id;
            $_SESSION['student_name'] = $first_name . ' ' . $last_name;
            $_SESSION['email'] = $db_email;
            $_SESSION['class'] = $student_class;

            // Redirect to the student dashboard
            header("Location: student-dashboard.php");
            exit();
        } else {
            echo "Incorrect password!";
        }
    } else {
        echo "No account found with that email!";
    }

    // Close the prepared statement
    $stmt->close();
}

// Close database connection
$conn->close();
?>
