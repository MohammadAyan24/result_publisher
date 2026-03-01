<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$message = "";

// Get all unique classes
$class_query = "SELECT DISTINCT class FROM students ORDER BY class";
$class_stmt = $db->prepare($class_query);
$class_stmt->execute();
$classes = $class_stmt->fetchAll(PDO::FETCH_COLUMN);

// Handle form submission
if($_POST) {
    try {
        $db->beginTransaction();
        
        if(isset($_POST['results']) && is_array($_POST['results'])) {
            $update_query = "UPDATE results SET published = true 
                           WHERE id = :result_id AND published = false";
            $update_stmt = $db->prepare($update_query);
            
            foreach($_POST['results'] as $result_id) {
                $update_stmt->bindParam(":result_id", $result_id);
                $update_stmt->execute();
            }
        }
        
        $db->commit();
        header("Location: list.php?message=published");
        exit;
        
    } catch(Exception $e) {
        $db->rollBack();
        $message = '<div class="alert alert-danger">Failed to publish results.</div>';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Publish Results - Result Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        .student-card { margin-bottom: 20px; }
        .subject-list {
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
            margin-top: 10px;
        }
        .hidden { display: none; }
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
                <h2><i class="fa fa-check-square-o"></i> Publish Results</h2>
            </div>
            <div class="col-md-6 text-end">
                <a href="list.php" class="btn btn-secondary">
                    <i class="fa fa-list"></i> Back to Results
                </a>
                <a href="../admin/dashboard.php" class="btn btn-dark ms-2">
                    <i class="fa fa-dashboard"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <?php if($message) echo $message; ?>

        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Select Class and Students</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="class_select" class="form-label">Select Class</label>
                            <select class="form-control" id="class_select">
                                <option value="">Select Class</option>
                                <?php foreach($classes as $class): ?>
                                    <option value="<?php echo htmlspecialchars($class); ?>">
                                        <?php echo htmlspecialchars($class); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="student_select" class="form-label">Select Student</label>
                            <select class="form-control" id="student_select" disabled>
                                <option value="">First Select Class</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <form method="post" id="publishForm">
            <div id="results_container">
                <!-- Results will be loaded here -->
            </div>

            <div class="form-group mt-3">
                <button type="submit" class="btn btn-success btn-lg hidden" id="publishButton">
                    <i class="fa fa-check-circle"></i> Publish Selected Results
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('class_select').addEventListener('change', function() {
            const classValue = this.value;
            const studentSelect = document.getElementById('student_select');
            const resultsContainer = document.getElementById('results_container');
            
            if(classValue) {
                // Load students for selected class
                fetch('get_students_by_class.php?class=' + classValue)
                    .then(response => response.json())
                    .then(data => {
                        studentSelect.innerHTML = '<option value="">Select Student</option>';
                        data.forEach(student => {
                            studentSelect.innerHTML += `
                                <option value="${student.id}">
                                    ${student.name} (Roll No: ${student.roll_number})
                                </option>`;
                        });
                        studentSelect.disabled = false;
                    });
            } else {
                studentSelect.innerHTML = '<option value="">First Select Class</option>';
                studentSelect.disabled = true;
                resultsContainer.innerHTML = '';
                document.getElementById('publishButton').classList.add('hidden');
            }
        });

        document.getElementById('student_select').addEventListener('change', function() {
            const studentId = this.value;
            const resultsContainer = document.getElementById('results_container');
            
            if(studentId) {
                // Load unpublished results for selected student
                fetch('get_unpublished_results.php?student_id=' + studentId)
                    .then(response => response.text())
                    .then(data => {
                        resultsContainer.innerHTML = data;
                        updatePublishButton();
                    });
            } else {
                resultsContainer.innerHTML = '';
                document.getElementById('publishButton').classList.add('hidden');
            }
        });

        function updatePublishButton() {
            const anyChecked = document.querySelector('input[name="results[]"]:checked');
            const publishButton = document.getElementById('publishButton');
            if(anyChecked) {
                publishButton.classList.remove('hidden');
            } else {
                publishButton.classList.add('hidden');
            }
        }

        // Form submission validation
        document.getElementById('publishForm').addEventListener('submit', function(e) {
            const checkedBoxes = document.querySelectorAll('input[name="results[]"]:checked');
            if(checkedBoxes.length === 0) {
                e.preventDefault();
                alert('Please select at least one result to publish.');
            }
        });
    </script>
</body>
</html> 