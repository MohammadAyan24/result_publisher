<?php
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$message = "";
$results = null;
$student_info = null;

// Get all classes for dropdown
$class_query = "SELECT DISTINCT class FROM students ORDER BY class";
$class_stmt = $db->prepare($class_query);
$class_stmt->execute();
$classes = $class_stmt->fetchAll(PDO::FETCH_COLUMN);

if(isset($_POST['roll_number']) && isset($_POST['class'])) {
    $roll_number = $_POST['roll_number'];
    $class = $_POST['class'];
    
    // First get student info with both roll number and class
    $query = "SELECT * FROM students WHERE roll_number = :roll_number AND class = :class";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":roll_number", $roll_number);
    $stmt->bindParam(":class", $class);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        $student_info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get results for this student
        $query = "SELECT r.*, s.name as subject_name, s.code as subject_code 
                 FROM results r
                 JOIN subjects s ON r.subject_id = s.id
                 WHERE r.student_id = :student_id 
                 AND r.published = true
                 ORDER BY r.exam_date DESC, s.name";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":student_id", $student_info['id']);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $message = '<div class="alert alert-info">No published results found.</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Invalid Roll Number or Class!</div>';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Result - Result Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        .result-card {
            margin-bottom: 20px;
        }
        .grade {
            font-weight: bold;
            font-size: 1.2em;
        }
        .student-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .search-form {
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php">Result Management System</a>
            <div class="navbar-nav ms-auto">
                <a href="../admin/login.php" class="nav-link">
                    <i class="fa fa-lock"></i> Admin Login
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0"><i class="fa fa-search"></i> View Your Result</h3>
                    </div>
                    <div class="card-body">
                        <form method="post" class="search-form mb-4">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="class" class="form-label">Select Class</label>
                                        <select class="form-control" id="class" name="class" required>
                                            <option value="">Select Class</option>
                                            <?php foreach($classes as $class): ?>
                                                <option value="<?php echo htmlspecialchars($class); ?>"
                                                    <?php echo (isset($_POST['class']) && $_POST['class'] == $class) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($class); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="roll_number" class="form-label">Enter Roll Number</label>
                                        <input type="text" class="form-control" id="roll_number" name="roll_number" 
                                               value="<?php echo isset($_POST['roll_number']) ? htmlspecialchars($_POST['roll_number']) : ''; ?>"
                                               required placeholder="Enter your roll number">
                                    </div>
                                </div>
                            </div>
                            <div class="text-center">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> View Result
                                </button>
                                <a href="../index.php" class="btn btn-secondary">
                                    <i class="fa fa-arrow-left"></i> Back to Home
                                </a>
                            </div>
                        </form>

                        <?php 
                        if($message) {
                            echo $message;
                        }
                        
                        if($student_info) { 
                        ?>
                            <div class="student-info">
                                <h4>Student Information</h4>
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($student_info['name']); ?></p>
                                <p><strong>Roll Number:</strong> <?php echo htmlspecialchars($student_info['roll_number']); ?></p>
                                <p><strong>Class:</strong> <?php echo htmlspecialchars($student_info['class']); ?></p>
                            </div>
                            
                            <?php if($results) { 
                                $current_exam_date = null;
                                foreach($results as $result) {
                                    if($current_exam_date != $result['exam_date']) {
                                        if($current_exam_date !== null) {
                                            echo "</tbody></table></div></div>"; // Close previous card
                                        }
                                        $current_exam_date = $result['exam_date'];
                                        ?>
                                        <div class="card result-card">
                                            <div class="card-header">
                                                <h5>Exam Date: <?php echo date('d M Y', strtotime($result['exam_date'])); ?></h5>
                                            </div>
                                            <div class="card-body">
                                                <table class="table">
                                                    <thead>
                                                        <tr>
                                                            <th>Subject</th>
                                                            <th>Marks</th>
                                                            <th>Grade</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                    <?php
                                    }
                                    // Calculate grade
                                    $grade = '';
                                    if($result['marks'] >= 90) $grade = 'A+';
                                    elseif($result['marks'] >= 80) $grade = 'A';
                                    elseif($result['marks'] >= 70) $grade = 'B';
                                    elseif($result['marks'] >= 60) $grade = 'C';
                                    elseif($result['marks'] >= 50) $grade = 'D';
                                    else $grade = 'F';
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($result['subject_name']); ?> 
                                            (<?php echo htmlspecialchars($result['subject_code']); ?>)</td>
                                        <td><?php echo htmlspecialchars($result['marks']); ?></td>
                                        <td class="grade"><?php echo $grade; ?></td>
                                    </tr>
                                <?php
                                }
                                if($results) {
                                    echo "</tbody></table></div></div>"; // Close last card
                                }
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 