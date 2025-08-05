<?php
require 'db_connect.php';

// Get concerns with student information
$stmt = $pdo->query("SELECT c.id, c.query_text, c.department, c.concern_image, c.submission_date, 
                     c.student_id as StudentID, c.student_name as Name 
                     FROM concern c 
                     ORDER BY c.submission_date DESC");

$concerns = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($concerns);
?>