<?php
require 'student_connect.php';

// Enable detailed error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

$conn = new mysqli('localhost', 'root', '', 'concern');
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'error' => "Connection failed: " . $conn->connect_error]));
}

try {
    if (!isset($_POST['action'], $_POST['concern_id'])) {
        throw new Exception('Missing parameters');
    }

    $action = $_POST['action'];
    $concern_id = (int)$_POST['concern_id'];
    $response = ['success' => false];

    $conn->begin_transaction();

    switch ($action) {
        case 'mark_done':
            // 1. Verify concern exists
            $stmt = $conn->prepare("SELECT * FROM concern WHERE id = ? FOR UPDATE");
            $stmt->bind_param("i", $concern_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                throw new Exception("Concern not found");
            }
            
            $concern = $result->fetch_assoc();
            
            // 2. Insert into archive
            $insert = $conn->prepare("INSERT INTO archive (
                concern_id, student_id, student_name, department, 
                query_text, concern_image, submission_date, resolved_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            
            $insert->bind_param(
                "issssss",
                $concern['id'],
                $concern['student_id'],
                $concern['student_name'],
                $concern['department'],
                $concern['query_text'],
                $concern['concern_image'],
                $concern['submission_date']
            );
            
            if (!$insert->execute()) {
                throw new Exception("Archive insert failed: " . $conn->error);
            }
            
            // 3. Delete from concern table
            $delete = $conn->prepare("DELETE FROM concern WHERE id = ?");
            $delete->bind_param("i", $concern_id);
            
            if (!$delete->execute()) {
                throw new Exception("Delete failed: " . $conn->error);
            }
            
            $response['success'] = true;
            break;

        case 'delete':
            // Regular delete from concern table
            $delete = $conn->prepare("DELETE FROM concern WHERE id = ?");
            $delete->bind_param("i", $concern_id);
            
            if (!$delete->execute()) {
                throw new Exception("Delete failed: " . $conn->error);
            }
            
            $response['success'] = true;
            break;

        case 'delete_from_archive':
            // Special deletion from archive table
            $delete = $conn->prepare("DELETE FROM archive WHERE concern_id = ?");
            $delete->bind_param("i", $concern_id);
            
            if (!$delete->execute()) {
                throw new Exception("Archive deletion failed: " . $conn->error);
            }
            
            $response['success'] = true;
            break;

        case 'restore':
            // 1. Verify archived concern exists
            $stmt = $conn->prepare("SELECT * FROM archive WHERE concern_id = ? FOR UPDATE");
            $stmt->bind_param("i", $concern_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                throw new Exception("Archived concern not found");
            }
            
            $archived = $result->fetch_assoc();
            
            // 2. Check if concern already exists in main table
            $check = $conn->prepare("SELECT id FROM concern WHERE id = ?");
            $check->bind_param("i", $concern_id);
            $check->execute();
            
            if ($check->get_result()->num_rows > 0) {
                throw new Exception("Concern already exists in main table");
            }
            
            // 3. Insert back into concern table
            $insert = $conn->prepare("INSERT INTO concern (
                id, student_id, student_name, department, 
                query_text, concern_image, submission_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            $insert->bind_param(
                "issssss",
                $archived['concern_id'],
                $archived['student_id'],
                $archived['student_name'],
                $archived['department'],
                $archived['query_text'],
                $archived['concern_image'],
                $archived['submission_date']
            );
            
            if (!$insert->execute()) {
                throw new Exception("Restore failed: " . $conn->error);
            }
            
            // 4. Delete from archive table
            $delete = $conn->prepare("DELETE FROM archive WHERE concern_id = ?");
            $delete->bind_param("i", $concern_id);
            
            if (!$delete->execute()) {
                throw new Exception("Archive cleanup failed: " . $conn->error);
            }
            
            $response['success'] = true;
            break;

        default:
            throw new Exception("Invalid action");
    }

    $conn->commit();
    echo json_encode($response);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    
    // Log detailed error
    error_log("Archive Concern Error: " . $e->getMessage());
    error_log("Action: $action, Concern ID: $concern_id");
} finally {
    $conn->close();
}