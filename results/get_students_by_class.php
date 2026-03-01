<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    exit('Unauthorized');
}

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

if(!isset($_GET['class'])) {
    exit('Class parameter required');
}

$query = "SELECT id, name, roll_number FROM students WHERE class = :class ORDER BY name";
$stmt = $db->prepare($query);
$stmt->bindParam(':class', $_GET['class']);
$stmt->execute();

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
header('Content-Type: application/json');
echo json_encode($students); 