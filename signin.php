<?php
require 'db_connect.php'; // Database connection file
session_start(); // Start session

$login_error = ''; // To store any login errors
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id']);
    $password = trim($_POST['password']);

    // Check if the user exists
    $sql = "SELECT * FROM users WHERE StudentID = :student_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':student_id', $student_id, PDO::PARAM_STR);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['Password'])) {
        $_SESSION['user_id'] = $user['StudentID'];
        $_SESSION['role'] = $user['Role'];
        
        // Check for /view condition in the URL
        if (isset($_GET['view']) && $_GET['view'] === 'true') {
            header("Location: adminviewonly.php"); // Redirect to adminviewonly.php
        } else {
            // Redirect based on the user's role
            header("Location: " . ($_SESSION['role'] == 'admin' ? 'admin.php' : 'student.php'));
        }
        exit();
    } else {
        $login_error = "Invalid credentials."; // If login fails
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign In</title>
</head>
<body>
    <form action="index.php" method="POST">
        <input type="text" name="student_id" placeholder="Student ID" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Sign In</button>
    </form>
    <?php if ($login_error): ?>
        <p><?php echo $login_error; ?></p>
    <?php endif; ?>
</body>
</html>
