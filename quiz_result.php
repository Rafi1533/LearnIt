<?php
// Include your database connection file
include('db_connection.php');

// Check if the form is submitted via POST method
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Collect form data from POST with checks to avoid undefined array key warnings
    $linguistic1 = isset($_POST['linguistic1']) ? $_POST['linguistic1'] : '';
    $linguistic2 = isset($_POST['linguistic2']) ? $_POST['linguistic2'] : '';
    $logical1 = isset($_POST['logical1']) ? $_POST['logical1'] : '';
    $logical2 = isset($_POST['logical2']) ? $_POST['logical2'] : '';
    $spatial1 = isset($_POST['spatial1']) ? $_POST['spatial1'] : '';
    $spatial2 = isset($_POST['spatial2']) ? $_POST['spatial2'] : '';
    $musical1 = isset($_POST['musical1']) ? $_POST['musical1'] : '';
    $musical2 = isset($_POST['musical2']) ? $_POST['musical2'] : '';
    $bodily1 = isset($_POST['bodily1']) ? $_POST['bodily1'] : '';
    $bodily2 = isset($_POST['bodily2']) ? $_POST['bodily2'] : '';
    $interpersonal1 = isset($_POST['interpersonal1']) ? $_POST['interpersonal1'] : '';
    $interpersonal2 = isset($_POST['interpersonal2']) ? $_POST['interpersonal2'] : '';
    $intrapersonal1 = isset($_POST['intrapersonal1']) ? $_POST['intrapersonal1'] : '';
    $intrapersonal2 = isset($_POST['intrapersonal2']) ? $_POST['intrapersonal2'] : '';
    $naturalistic1 = isset($_POST['naturalistic1']) ? $_POST['naturalistic1'] : '';
    $naturalistic2 = isset($_POST['naturalistic2']) ? $_POST['naturalistic2'] : '';
    $existential1 = isset($_POST['existential1']) ? $_POST['existential1'] : '';
    $existential2 = isset($_POST['existential2']) ? $_POST['existential2'] : '';

    // Array of all answers for easy checking
    $all_answers = [
        $linguistic1, $linguistic2, $logical1, $logical2, $spatial1, $spatial2,
        $musical1, $musical2, $bodily1, $bodily2, $interpersonal1, $interpersonal2,
        $intrapersonal1, $intrapersonal2, $naturalistic1, $naturalistic2,
        $existential1, $existential2
    ];

    // Check if all answers are "yes" (Multi-Learner)
    $all_yes = !in_array('no', $all_answers, true) && array_filter($all_answers, fn($answer) => $answer !== '') === $all_answers;
    // Check if all answers are "no"
    $all_no = !in_array('yes', $all_answers, true) && array_filter($all_answers, fn($answer) => $answer !== '') === $all_answers;

    // Calculate the score for each intelligence based on the answers
    $intelligences = [
        'Linguistic' => ($linguistic1 == 'yes' ? 1 : 0) + ($linguistic2 == 'yes' ? 1 : 0),
        'Logical' => ($logical1 == 'yes' ? 1 : 0) + ($logical2 == 'yes' ? 1 : 0),
        'Spatial' => ($spatial1 == 'yes' ? 1 : 0) + ($spatial2 == 'yes' ? 1 : 0),
        'Musical' => ($musical1 == 'yes' ? 1 : 0) + ($musical2 == 'yes' ? 1 : 0),
        'Bodily' => ($bodily1 == 'yes' ? 1 : 0) + ($bodily2 == 'yes' ? 1 : 0),
        'Interpersonal' => ($interpersonal1 == 'yes' ? 1 : 0) + ($interpersonal2 == 'yes' ? 1 : 0),
        'Intrapersonal' => ($intrapersonal1 == 'yes' ? 1 : 0) + ($intrapersonal2 == 'yes' ? 1 : 0),
        'Naturalistic' => ($naturalistic1 == 'yes' ? 1 : 0) + ($naturalistic2 == 'yes' ? 1 : 0),
        'Existential' => ($existential1 == 'yes' ? 1 : 0) + ($existential2 == 'yes' ? 1 : 0)
    ];

    // Determine dominant intelligence
    if ($all_yes) {
        $dominant_intelligence = "Multi-Learner";
    } elseif ($all_no) {
        echo "Please give the quiz properly.";
        exit();
    } else {
        // Sort intelligences by score in descending order
        arsort($intelligences);
        // Get the top score
        $max_score = reset($intelligences);
        // Filter intelligences with the maximum score
        $dominant_intelligences = array_keys($intelligences, $max_score);
        // If there are ties, select up to the top 3; otherwise, take the single highest
        if (count($dominant_intelligences) > 1) {
            // If more than 3 are tied, randomly select 3
            if (count($dominant_intelligences) > 3) {
                shuffle($dominant_intelligences);
                $dominant_intelligences = array_slice($dominant_intelligences, 0, 3);
            }
            $dominant_intelligence = implode(", ", $dominant_intelligences);
        } else {
            // Single dominant intelligence
            $dominant_intelligence = $dominant_intelligences[0];
        }
    }

    // Prepare the SQL query to insert the results into the database
    $sql = "INSERT INTO quiz_results (
        linguistic1, linguistic2, logical1, logical2, spatial1, spatial2, 
        musical1, musical2, bodily1, bodily2, interpersonal1, interpersonal2, 
        intrapersonal1, intrapersonal2, naturalistic1, naturalistic2, 
        existential1, existential2, dominant_intelligence
    ) VALUES (
        '$linguistic1', '$linguistic2', '$logical1', '$logical2', 
        '$spatial1', '$spatial2', '$musical1', '$musical2', 
        '$bodily1', '$bodily2', '$interpersonal1', '$interpersonal2', 
        '$intrapersonal1', '$intrapersonal2', '$naturalistic1', '$naturalistic2', 
        '$existential1', '$existential2', '$dominant_intelligence'
    )";

    // Execute the SQL query
    if ($conn->query($sql) === TRUE) {
        // Store the dominant intelligence in the session
        session_start();
        $_SESSION['dominant_intelligence'] = $dominant_intelligence;

        // Redirect to the result page
        header("Location: result.php?dominant_intelligence=" . urlencode($dominant_intelligence));
        exit();
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }

    // Close the database connection
    $conn->close();
} else {
    // Handle the case if the form is not submitted via POST method
    echo "Please submit the form first.";
}
?>