<?php
require 'db_connect.php';

$sql = "SELECT query_text, concern, file_path FROM queries ORDER BY id DESC";
$result = $conn->query($sql);

$queries = [];
while ($row = $result->fetch_assoc()) {
    $queries[] = $row;
}

echo json_encode($queries);
$conn->close();
?>
