<?php
require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $concern = $_POST['concern'];
    $message = $_POST['message'];

    $stmt = $conn->prepare("INSERT INTO queries (concern, message) VALUES (?, ?)");
    $stmt->bind_param("ss", $concern, $message);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Query submitted successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to submit query.']);
    }

    $stmt->close();
    $conn->close();
}
?>
