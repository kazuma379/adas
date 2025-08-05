<?php
require 'db_connect.php';

// Check if form data is received
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize input
    $queryText = $conn->real_escape_string($_POST['query_text']);
    $concernType = $conn->real_escape_string($_POST['concern_type']);
    $createdAt = date("Y-m-d H:i:s");  // Current timestamp

    // SQL query to insert the data
    $sql = "INSERT INTO queries1 (query_text, concern_type, created_at) 
            VALUES ('$queryText', '$concernType', '$createdAt')";

    // Execute the query and check for success
    if ($conn->query($sql) === TRUE) {
        echo "New query submitted successfully!";
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }

    // Close connection
    $conn->close();
}
?>
