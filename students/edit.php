<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

include_once '../config/database.php';
include_once '../classes/Student.php';

$database = new Database();
$db = $database->getConnection();
$student = new Student($db);

$message = "";

// Check if id parameter exists
if(!isset($_GET['id'])) {
    header("Location: list.php");
    exit;
}

$student->id = $_GET['id'];
$stmt = $student->readOne();

if($stmt->rowCount() == 0) {
    header("Location: list.php");
    exit;
}

$row = $stmt->fetch(PDO::FETCH_ASSOC);
$student->roll_number = $row['roll_number'];
$student->name = $row['name'];
$student->class = $row['class'];

if($_POST) {
    $student->roll_number = $_POST['roll_number'];
    $student->name = $_POST['name'];
    $student->class = $_POST['class'];

    if($student->update()) {
        $message = '<div class="alert alert-success">Student was updated successfully.</div>';
        // Redirect to list.php after successful update
        header("Location: list.php?message=updated");
        exit;
    } else {
        $message = '<div class="alert alert-danger">Unable to update student.</div>';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Student - Result Management System</title>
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
                        <h3>Edit Student</h3>
                    </div>
                    <div class="card-body">
                        <?php echo $message; ?>
                        
                        <form method="post">
                            <div class="mb-3">
                                <label for="roll_number" class="form-label">Roll Number</label>
                                <input type="text" class="form-control" id="roll_number" name="roll_number" value="<?php echo htmlspecialchars($student->roll_number); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="name" class="form-label">Student Name</label>
                                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($student->name); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="class" class="form-label">Class</label>
                                <input type="text" class="form-control" id="class" name="class" value="<?php echo htmlspecialchars($student->class); ?>" required>
                            </div>

                            <button type="submit" class="btn btn-primary">Update Student</button>
                            <a href="list.php" class="btn btn-secondary">Back to List</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 