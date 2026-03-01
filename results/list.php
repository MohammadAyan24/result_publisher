<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

include_once '../config/database.php';
include_once '../classes/Result.php';

$database = new Database();
$db = $database->getConnection();
$result = new Result($db);

// Get all results grouped by student
$query = "SELECT 
            s.id as student_id,
            s.name as student_name, 
            s.roll_number,
            s.class,
            r.exam_date,
            GROUP_CONCAT(
                CONCAT(sub.name, ': ', r.marks) 
                ORDER BY sub.name 
                SEPARATOR '|'
            ) as subject_marks,
            r.published
          FROM students s
          LEFT JOIN results r ON s.id = r.student_id
          LEFT JOIN subjects sub ON r.subject_id = sub.id
          WHERE r.id IS NOT NULL
          GROUP BY s.id, r.exam_date
          ORDER BY r.exam_date DESC, s.name";

$stmt = $db->prepare($query);
$stmt->execute();

$message = "";
if(isset($_GET['message'])) {
    if($_GET['message'] == 'published') {
        $message = '<div class="alert alert-success">Results published successfully!</div>';
    } else if($_GET['message'] == 'created') {
        $message = '<div class="alert alert-success">Result added successfully!</div>';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Results List - Result Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .subject-marks {
            margin-bottom: 5px;
            padding: 5px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../admin/dashboard.php">Admin Dashboard</a>
            <div class="navbar-nav ms-auto">
                <a href="../admin/logout.php" class="nav-link">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row mb-3">
            <div class="col-md-6">
                <h2>Results List</h2>
            </div>
            <div class="col-md-6 text-end">
                <a href="create.php" class="btn btn-primary">Add New Results</a>
                <a href="../admin/dashboard.php" class="btn btn-dark ms-2">
                    <i class="fa fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <?php if($message) echo $message; ?>

        <div class="card">
            <div class="card-body">
                <?php
                if($stmt->rowCount() > 0) {
                    $current_student = null;
                    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        if($current_student != $row['student_id']) {
                            if($current_student !== null) {
                                echo "</div></div>"; // Close previous student's card
                            }
                            // Start new student card
                            echo '<div class="card mb-3">';
                            echo '<div class="card-header">';
                            echo '<h5>' . htmlspecialchars($row['student_name']) . 
                                 ' (Roll No: ' . htmlspecialchars($row['roll_number']) . 
                                 ', Class: ' . htmlspecialchars($row['class']) . ')</h5>';
                            echo '</div>';
                            echo '<div class="card-body">';
                            $current_student = $row['student_id'];
                        }

                        // Display exam date
                        echo '<h6 class="mt-3">Exam Date: ' . date('d M Y', strtotime($row['exam_date'])) . '</h6>';
                        
                        // Display subject marks
                        $subject_marks = explode('|', $row['subject_marks']);
                        foreach($subject_marks as $mark) {
                            echo '<div class="subject-marks">' . htmlspecialchars($mark) . '</div>';
                        }

                        // Display status
                        echo '<div class="mt-2">';
                        echo 'Status: ' . ($row['published'] ? 
                             '<span class="badge bg-success">Published</span>' : 
                             '<span class="badge bg-warning">Pending</span>');
                        echo '</div>';
                    }
                    echo "</div></div>"; // Close last student's card
                } else {
                    echo '<div class="alert alert-info">No results found.</div>';
                }
                ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 