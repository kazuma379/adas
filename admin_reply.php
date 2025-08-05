<?php
// Include database connection
require 'student_connect.php';

// Check if the request is a POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the concern ID and reply text
    $concernId = isset($_POST['concern_id']) ? intval($_POST['concern_id']) : 0;
    $replyText = isset($_POST['reply_text']) ? $_POST['reply_text'] : '';
    
    // Validate inputs
    if ($concernId <= 0 || empty($replyText)) {
        echo json_encode(['success' => false, 'error' => 'Invalid input data']);
        exit;
    }
    
    // Prepare and execute SQL statement to insert the reply
    $stmt = $conn->prepare("INSERT INTO replies (concern_id, reply_text) VALUES (?, ?)");
    $stmt->bind_param("is", $concernId, $replyText);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}

$conn->close();
?>