<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$student_id = $_SESSION['user_id'];

try {
    // Connect to school_db to get student's inbox messages
    $school_db = new PDO("mysql:host=localhost;dbname=school_db", "root", "");
    $school_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Connect to concern database to get replies
    $concern_db = new PDO("mysql:host=localhost;dbname=concern", "root", "");
    $concern_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get all replies for this student's concerns
    $sql = "SELECT r.* 
            FROM replies r
            JOIN concern c ON r.concern_id = c.id
            WHERE c.student_id = ?
            ORDER BY r.reply_date DESC";
    
    $stmt = $concern_db->prepare($sql);
    $stmt->execute([$student_id]);
    $replies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Insert these replies into the inbox table in school_db
    $insert_sql = "INSERT INTO inbox (sender_id, recipient_id, subject, message, sent_at) 
                   VALUES (:sender_id, :recipient_id, :subject, :message, :sent_at)";
    $insert_stmt = $school_db->prepare($insert_sql);

    foreach ($replies as $reply) {
        $insert_stmt->execute([
            ':sender_id' => 'admin',
            ':recipient_id' => $student_id,
            ':subject' => 'Reply to Concern #' . $reply['concern_id'],
            ':message' => $reply['reply_text'],
            ':sent_at' => $reply['reply_date']
        ]);
    }

    // Now fetch all messages for this student from inbox
    $inbox_sql = "SELECT * FROM inbox 
                  WHERE recipient_id = ? 
                  ORDER BY sent_at DESC";
    $inbox_stmt = $school_db->prepare($inbox_sql);
    $inbox_stmt->execute([$student_id]);
    $messages = $inbox_stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'messages' => $messages
    ]);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage(),
        'trace' => $e->getTrace()
    ]);
}
?>