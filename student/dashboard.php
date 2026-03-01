<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get all subjects for this student's class
$subject_query = "SELECT DISTINCT s.* 
                 FROM subjects s
                 WHERE s.class = :class
                 ORDER BY s.name";
$subject_stmt = $db->prepare($subject_query);
$subject_stmt->bindParam(":class", $_SESSION['student_class']);
$subject_stmt->execute();
$subjects = $subject_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get student's results grouped by exam date
$query = "SELECT r.*, s.name as subject_name, s.code as subject_code 
          FROM results r
          JOIN subjects s ON r.subject_id = s.id
          WHERE r.student_id = :student_id 
          AND r.published = true
          ORDER BY r.exam_date DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(":student_id", $_SESSION['student_id']);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize results by exam date
$organized_results = [];
foreach($results as $result) {
    $exam_date = $result['exam_date'];
    if(!isset($organized_results[$exam_date])) {
        $organized_results[$exam_date] = [];
    }
    $organized_results[$exam_date][$result['subject_id']] = $result;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard - Result Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        .grade { 
            font-weight: bold;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
            min-width: 35px;
            text-align: center;
        }
        .grade-ap { background-color: #28a745; color: white; }
        .grade-a { background-color: #5cb85c; color: white; }
        .grade-b { background-color: #17a2b8; color: white; }
        .grade-c { background-color: #ffc107; color: black; }
        .grade-d { background-color: #fd7e14; color: white; }
        .grade-f { background-color: #dc3545; color: white; }
        
        .marks {
            font-size: 1.1em;
            font-weight: 500;
        }
        .exam-date {
            background-color: #f8f9fa;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            font-weight: bold;
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fa fa-graduation-cap"></i> Student Dashboard
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-link text-light">
                    <i class="fa fa-user"></i> 
                    <?php echo htmlspecialchars($_SESSION['student_name']); ?> 
                    (<?php echo htmlspecialchars($_SESSION['student_roll']); ?>)
                </span>
                <a href="logout.php" class="nav-link">
                    <i class="fa fa-sign-out"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="text-end mb-3">
                    <a href="generate_pdf.php" class="btn btn-primary">
                        <i class="fa fa-download"></i> Export as PDF
                    </a>
                </div>
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fa fa-user-circle"></i> Student Information</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['student_name']); ?></p>
                            </div>
                            <div class="col-md-4">
                                <p><strong>Class:</strong> <?php echo htmlspecialchars($_SESSION['student_class']); ?></p>
                            </div>
                            <div class="col-md-4">
                                <p><strong>Roll Number:</strong> <?php echo htmlspecialchars($_SESSION['student_roll']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if($organized_results): ?>
                    <?php foreach($organized_results as $exam_date => $exam_results): ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <div class="exam-date">
                                    <i class="fa fa-calendar"></i> 
                                    Exam Date: <?php echo date('d M Y', strtotime($exam_date)); ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Subject</th>
                                                <th>Code</th>
                                                <th class="text-center">Marks</th>
                                                <th class="text-center">Grade</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            $total_marks = 0;
                                            $subject_count = 0;
                                            foreach($subjects as $subject): 
                                                if(isset($exam_results[$subject['id']])):
                                                    $result = $exam_results[$subject['id']];
                                                    $total_marks += $result['marks'];
                                                    $subject_count++;
                                                    
                                                    // Calculate grade
                                                    if($result['marks'] >= 90) {
                                                        $grade = 'A+';
                                                        $grade_class = 'grade-ap';
                                                    } elseif($result['marks'] >= 80) {
                                                        $grade = 'A';
                                                        $grade_class = 'grade-a';
                                                    } elseif($result['marks'] >= 70) {
                                                        $grade = 'B';
                                                        $grade_class = 'grade-b';
                                                    } elseif($result['marks'] >= 60) {
                                                        $grade = 'C';
                                                        $grade_class = 'grade-c';
                                                    } elseif($result['marks'] >= 50) {
                                                        $grade = 'D';
                                                        $grade_class = 'grade-d';
                                                    } else {
                                                        $grade = 'F';
                                                        $grade_class = 'grade-f';
                                                    }
                                            ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($subject['code']); ?></td>
                                                    <td class="text-center marks">
                                                        <?php echo htmlspecialchars($result['marks']); ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="grade <?php echo $grade_class; ?>">
                                                            <?php echo $grade; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if($result['marks'] >= 50): ?>
                                                            <span class="text-success">
                                                                <i class="fa fa-check-circle"></i> Pass
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-danger">
                                                                <i class="fa fa-times-circle"></i> Fail
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php 
                                                endif;
                                            endforeach; 
                                            
                                            $average = $subject_count > 0 ? $total_marks / $subject_count : 0;
                                            ?>
                                            <tr class="table-secondary">
                                                <td colspan="2"><strong>Average</strong></td>
                                                <td class="text-center marks">
                                                    <strong><?php echo number_format($average, 2); ?></strong>
                                                </td>
                                                <td colspan="2"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> No published results found.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 