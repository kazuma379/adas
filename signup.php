<?php
require 'db_connect.php'; // Database connection file
session_start(); // Start session

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = $_POST['name'];
    $student_id = $_POST['student_id'];  // StudentID is used as the primary key
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT); // Encrypt password
    $confirm_password = $_POST['confirm_password'];

    // Check if the confirm password matches the password
    if (password_verify($confirm_password, $password)) {
        // Assign the role based on the StudentID
        if (strpos($student_id, '/admin') !== false) { // Check if StudentID contains '/admin'
            $role = 'admin'; // If '/admin' is in StudentID, assign the role as admin
        } else {
            $role = 'student'; // Otherwise, assign the role as student
        }

        // Insert user details into the database with StudentID as the primary key
        $sql = "INSERT INTO users (StudentID, Name, Password, Role) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(1, $student_id);
        $stmt->bindParam(2, $name);
        $stmt->bindParam(3, $password);
        $stmt->bindParam(4, $role);

        if ($stmt->execute()) {
            // Store success message in session
            $_SESSION['success_message'] = "Registration successful! Welcome, $name.";
            
            // Store user details in session
            $_SESSION['user'] = [
                'name' => $name,
                'student_id' => $student_id,
                'role' => $role  // Store the role as well
            ];
            header("Location: index.php"); // Redirect to index.php
            exit();
        } else {
            echo "Error: " . $stmt->errorInfo();
        }
    } else {
        echo "Passwords do not match!";
    }
}
?>
