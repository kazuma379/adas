<?php
require 'student_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get student information from form
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $student_name = mysqli_real_escape_string($conn, $_POST['student_name']);
    $queryText = mysqli_real_escape_string($conn, $_POST['query_text']);
    $department = mysqli_real_escape_string($conn, $_POST['department']);
    
    $concernImage = null;
    if (isset($_FILES['concern_image']) && $_FILES['concern_image']['error'] == 0) {
        $fileTmpPath = $_FILES['concern_image']['tmp_name'];
        $fileName = $_FILES['concern_image']['name'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        $uploadFileDir = './uploads/';
        if (!file_exists($uploadFileDir)) {
            mkdir($uploadFileDir, 0777, true);
        }
        
        $newFileName = uniqid() . '.' . $fileExtension;
        $destFilePath = $uploadFileDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destFilePath)) {
            $concernImage = $newFileName;
        } else {
            echo "Error uploading file";
            exit();
        }
    }

    // Modified SQL query to include student information
    $query = "INSERT INTO concern (student_id, student_name, query_text, department, concern_image, submission_date) 
              VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)";
              
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssss", $student_id, $student_name, $queryText, $department, $concernImage);
    
    if ($stmt->execute()) {
        echo "<script>
                alert('Query submitted successfully!');
                window.location.href = 'student.php';
              </script>";
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}
$conn->close();
?>