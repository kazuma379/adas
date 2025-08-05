<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$name = $_POST['name'];
$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

try {
    // Get current user data
    $sql = "SELECT * FROM users WHERE StudentID = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$student_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        throw new Exception("User not found");
    }

    // Initialize update array
    $updates = ["Name = ?"];
    $params = [$name];

    // Check if password should be updated
    if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
        if (!password_verify($current_password, $user['Password'])) {
            $_SESSION['profile_error'] = "Current password is incorrect";
            header("Location: student.php");
            exit();
        }
        
        if ($new_password !== $confirm_password) {
            $_SESSION['profile_error'] = "New passwords do not match";
            header("Location: student.php");
            exit();
        }
        
        $updates[] = "Password = ?";
        $params[] = password_hash($new_password, PASSWORD_BCRYPT);
    }

    $params[] = $student_id;
    $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE StudentID = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $_SESSION['profile_success'] = "Profile updated successfully";
    header("Location: student.php");
    exit();

} catch (PDOException $e) {
    $_SESSION['profile_error'] = "Database error: " . $e->getMessage();
    header("Location: student.php");
    exit();
} catch (Exception $e) {
    $_SESSION['profile_error'] = $e->getMessage();
    header("Location: student.php");
    exit();
}
?>