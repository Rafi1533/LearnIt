<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include the database connection
include('db_connection.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form data and sanitize it
    $firstname = trim($_POST['first_name']);
    $lastname = trim($_POST['last_name']);
    $email = trim($_POST['email']); // NEW EMAIL FIELD
    $school = trim($_POST['school']);
    $class = $_POST['class'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Check if any field is empty
    if (empty($firstname) || empty($lastname) || empty($email) || empty($school) || empty($class) || empty($password) || empty($confirm_password)) {
        echo "All fields are required!";
        exit;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Invalid email format!";
        exit;
    }

    // Check if passwords match
    if ($password !== $confirm_password) {
        echo "Passwords do not match!";
        exit;
    }

    // Hash the password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Check if email already exists
    $email_check = $conn->prepare("SELECT id FROM students WHERE email = ?");
    $email_check->bind_param("s", $email);
    $email_check->execute();
    $email_check->store_result();
    
    if ($email_check->num_rows > 0) {
        echo "This email is already registered!";
        exit;
    }
    
    $email_check->close();

    // Prepare SQL query using prepared statements
    $stmt = $conn->prepare("INSERT INTO students (first_name, last_name, email, school, class, password) 
                            VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssis", $firstname, $lastname, $email, $school, $class, $hashed_password);

    // Execute the query and check for success
    if ($stmt->execute()) {
        echo "<div style='text-align:center; margin-top: 50px;'>
                <h2>Sign Up Successful!</h2>
                <p>Welcome, you have successfully registered. You can now log in.</p>
                <a href='student-login.html' style='text-decoration: none; padding: 10px 20px; background-color: #2575fc; color: white; border-radius: 5px;'>Login</a>
              </div>";
    } else {
        echo "<div style='text-align:center; margin-top: 50px; color: red;'>
                <h2>Error: " . $stmt->error . "</h2>
              </div>";
    }

    // Close the statement
    $stmt->close();
} else {
    echo "<div style='text-align:center; margin-top: 50px; color: red;'>
            <h2>Invalid request method.</h2>
          </div>";
}

// Close the database connection
$conn->close();
?>
