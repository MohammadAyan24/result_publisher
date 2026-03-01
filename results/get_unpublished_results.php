<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    exit('Unauthorized');
}

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

if(!isset($_GET['student_id'])) {
    exit('Student ID required');
}

$student_id = $_GET['student_id'];

// Get student info
$student_query = "SELECT * FROM students WHERE id = :student_id";
$student_stmt = $db->prepare($student_query);
$student_stmt->bindParam(":student_id", $student_id);
$student_stmt->execute();
$student = $student_stmt->fetch(PDO::FETCH_ASSOC);

// Get unpublished results
$query = "SELECT r.*, s.name as subject_name, s.code as subject_code 
          FROM results r
          JOIN subjects s ON r.subject_id = s.id
          WHERE r.student_id = :student_id 
          AND r.published = false
          ORDER BY r.exam_date DESC, s.name";

$stmt = $db->prepare($query);
$stmt->bindParam(":student_id", $student_id);
$stmt->execute();

if($stmt->rowCount() > 0) {
    echo '<div class="card student-card">';
    echo '<div class="card-header bg-info text-white">';
    echo '<h5 class="mb-0">Unpublished Results for: ' . htmlspecialchars($student['name']) . 
         ' (Roll No: ' . htmlspecialchars($student['roll_number']) . ')</h5>';
    echo '</div>';
    echo '<div class="card-body">';
    
    $current_exam_date = null;
    while($result = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if($current_exam_date != $result['exam_date']) {
            if($current_exam_date !== null) {
                echo '</tbody></table></div>';
            }
            $current_exam_date = $result['exam_date'];
            echo '<div class="subject-list">';
            echo '<h6>Exam Date: ' . date('d M Y', strtotime($result['exam_date'])) . '</h6>';
            echo '<table class="table table-bordered">';
            echo '<thead><tr>';
            echo '<th width="50px"><input type="checkbox" class="select-date" data-date="' . $result['exam_date'] . '"></th>';
            echo '<th>Subject</th>';
            echo '<th>Marks</th>';
            echo '</tr></thead><tbody>';
        }
        
        echo '<tr>';
        echo '<td><input type="checkbox" name="results[]" value="' . $result['id'] . '" 
                class="result-checkbox date-' . date('Y-m-d', strtotime($result['exam_date'])) . '" 
                onchange="updatePublishButton()"></td>';
        echo '<td>' . htmlspecialchars($result['subject_name']) . ' (' . htmlspecialchars($result['subject_code']) . ')</td>';
        echo '<td>' . htmlspecialchars($result['marks']) . '</td>';
        echo '</tr>';
    }
    
    if($current_exam_date !== null) {
        echo '</tbody></table></div>';
    }
    
    echo '</div></div>';
} else {
    echo '<div class="alert alert-info">No unpublished results found for this student.</div>';
} 