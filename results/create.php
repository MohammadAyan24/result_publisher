<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

include_once '../config/database.php';
include_once '../classes/Student.php';
include_once '../classes/Result.php';

$database = new Database();
$db = $database->getConnection();

$student = new Student($db);
$result = new Result($db);

$message = "";

// Get all unique classes
$class_query = "SELECT DISTINCT class FROM students ORDER BY class";
$class_stmt = $db->prepare($class_query);
$class_stmt->execute();
$classes = $class_stmt->fetchAll(PDO::FETCH_COLUMN);

// Handle form submission
if($_POST) {
    $student_id = $_POST['student_id'];
    $exam_date = $_POST['exam_date'];
    $marks = $_POST['marks'];
    
    $success = true;
    $db->beginTransaction();
    
    try {
        foreach($marks as $subject_id => $mark) {
            if($mark !== '') { // Only process subjects where marks are entered
                // Check if result already exists
                $check_query = "SELECT id FROM results WHERE student_id = :student_id AND subject_id = :subject_id";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->bindParam(":student_id", $student_id);
                $check_stmt->bindParam(":subject_id", $subject_id);
                $check_stmt->execute();
                
                if($check_stmt->rowCount() > 0) {
                    throw new Exception("Result already exists for some subjects!");
                }
                
                $result->student_id = $student_id;
                $result->subject_id = $subject_id;
                $result->marks = $mark;
                $result->exam_date = $exam_date;
                
                if(!$result->create()) {
                    throw new Exception("Failed to save result for one or more subjects!");
                }
            }
        }
        
        $db->commit();
        header("Location: list.php?message=created");
        exit;
        
    } catch(Exception $e) {
        $db->rollBack();
        $message = '<div class="alert alert-danger">' . $e->getMessage() . '</div>';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Results - Result Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header">
                        <h3>Add Results for Student</h3>
                    </div>
                    <div class="card-body">
                        <?php echo $message; ?>
                        
                        <form method="post" id="resultForm">
                            <div class="mb-3">
                                <label for="selected_class" class="form-label">Select Class</label>
                                <select class="form-control" id="selected_class" name="selected_class" required>
                                    <option value="">Select Class</option>
                                    <?php foreach($classes as $class): ?>
                                        <option value="<?php echo htmlspecialchars($class); ?>">
                                            <?php echo htmlspecialchars($class); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div id="studentSection" style="display: none;">
                                <div class="mb-3">
                                    <label for="student_id" class="form-label">Select Student</label>
                                    <select class="form-control" id="student_id" name="student_id" required>
                                        <option value="">Select Student</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="exam_date" class="form-label">Exam Date</label>
                                    <input type="date" class="form-control" id="exam_date" name="exam_date" required>
                                </div>

                                <div id="subjectsSection">
                                    <!-- Subjects will be loaded here -->
                                </div>

                                <button type="submit" class="btn btn-primary">Save All Results</button>
                            </div>
                            <a href="list.php" class="btn btn-secondary me-2">Back to List</a>
                            <a href="../admin/dashboard.php" class="btn btn-dark">Back to Dashboard</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Display existing results for selected student -->
        <div class="row mt-4" id="existingResults" style="display: none;">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header">
                        <h4>Existing Results</h4>
                    </div>
                    <div class="card-body" id="resultsContent">
                        <!-- Results will be loaded here via JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('selected_class').addEventListener('change', function() {
            const selectedClass = this.value;
            if(selectedClass) {
                // Load students for selected class
                fetch('get_students_by_class.php?class=' + selectedClass)
                    .then(response => response.json())
                    .then(data => {
                        const studentSelect = document.getElementById('student_id');
                        studentSelect.innerHTML = '<option value="">Select Student</option>';
                        data.forEach(student => {
                            studentSelect.innerHTML += `<option value="${student.id}">
                                ${student.name} (Roll No: ${student.roll_number})
                            </option>`;
                        });
                        document.getElementById('studentSection').style.display = 'block';
                    });

                // Load subjects for selected class
                fetch('get_subjects_by_class.php?class=' + selectedClass)
                    .then(response => response.json())
                    .then(data => {
                        const subjectsSection = document.getElementById('subjectsSection');
                        subjectsSection.innerHTML = '<label class="form-label">Enter Marks for Each Subject</label>';
                        data.forEach(subject => {
                            subjectsSection.innerHTML += `
                                <div class="mb-3">
                                    <label class="form-label">${subject.name} (${subject.code})</label>
                                    <input type="number" class="form-control" 
                                           name="marks[${subject.id}]" 
                                           min="0" max="100" step="0.01"
                                           placeholder="Enter marks for ${subject.name}">
                                </div>`;
                        });
                    });
            } else {
                document.getElementById('studentSection').style.display = 'none';
            }
        });

        // Show existing results when student is selected
        document.getElementById('student_id').addEventListener('change', function() {
            const studentId = this.value;
            if(studentId) {
                fetch('get_student_results.php?student_id=' + studentId)
                    .then(response => response.text())
                    .then(data => {
                        document.getElementById('resultsContent').innerHTML = data;
                        document.getElementById('existingResults').style.display = 'block';
                    });
            } else {
                document.getElementById('existingResults').style.display = 'none';
            }
        });
    </script>
</body>
</html> 