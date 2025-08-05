<?php
session_start();
header('Content-Type: application/json');

// Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'error' => 'User not authenticated'
    ]);
    exit();
}

// Include existing concern database connection
require 'connect_concern.php';

// Get the logged-in student's ID
$student_id = $_SESSION['user_id'];

try {
    // Fetch replies from adminreplies table
    $sql = "SELECT ar.id AS reply_id, ar.concern_id, ar.admin_id, ar.reply_text, ar.reply_date, ar.department
            FROM adminreplies ar
            WHERE ar.student_id = ?
            ORDER BY ar.reply_date DESC";

    $stmt = $pdoConcern->prepare($sql);
    $stmt->execute([$student_id]);
    $replies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($replies) {
        echo json_encode([
            'success' => true,
            'replies' => $replies
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'replies' => [
                'info' => 'You have no messages in your inbox.'
            ]
        ]);
    }
} catch (PDOException $e) {
    error_log("Fetch error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Error retrieving messages from the database.'
    ]);
}
?>
