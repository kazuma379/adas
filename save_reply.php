<?php
// Include database connection
require 'student_connect.php';

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get data from POST request
    $concern_id = isset($_POST['concern_id']) ? intval($_POST['concern_id']) : 0;
    $reply_text = isset($_POST['reply_text']) ? $_POST['reply_text'] : '';
    
    // Validate input
    if ($concern_id <= 0 || empty($reply_text)) {
        echo json_encode(['success' => false, 'error' => 'Invalid input data']);
        exit();
    }
    
    // Database connection
    $host = 'localhost';
    $username = 'root';
    $password = '';
    $database = 'concern';

    $conn = new mysqli($host, $username, $password, $database);

    // Check connection
    if ($conn->connect_error) {
        echo json_encode(['success' => false, 'error' => 'Database connection failed']);
        exit();
    }
    
    // Get department and student_id from concern table
    $query = "SELECT department, student_id FROM concern WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $concern_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $department = $row['department'];
        $student_id = $row['student_id'];
        
        // Insert into replies table
        $insert = $conn->prepare("INSERT INTO replies (concern_id, reply_text, department, student_id, reply_date) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)");
        $insert->bind_param("isss", $concern_id, $reply_text, $department, $student_id);
        
        if ($insert->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to save reply']);
        }
        
        $insert->close();
    } else {
        echo json_encode(['success' => false, 'error' => 'Concern not found']);
    }
    
    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?>
