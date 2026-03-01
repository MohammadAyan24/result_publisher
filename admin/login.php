<?php
session_start();
if(isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

include_once '../config/database.php';
include_once '../classes/Admin.php';

$database = new Database();
$db = $database->getConnection();
$admin = new Admin($db);

$message = "";

if($_POST) {
    if(isset($_POST['login_type'])) {
        if($_POST['login_type'] == 'admin') {
            $username = $_POST['username'];
            $password = $_POST['password'];

            if($admin->login($username, $password)) {
                $_SESSION['admin_id'] = $admin->id;
                $_SESSION['admin_username'] = $admin->username;
                header("Location: dashboard.php");
                exit;
            } else {
                $message = '<div class="alert alert-danger">Invalid admin credentials!</div>';
            }
        } else if($_POST['login_type'] == 'student') {
            $class = $_POST['class'];
            $roll_number = $_POST['roll_number'];

            // Verify student
            $query = "SELECT * FROM students WHERE class = :class AND roll_number = :roll_number";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":class", $class);
            $stmt->bindParam(":roll_number", $roll_number);
            $stmt->execute();

            if($stmt->rowCount() > 0) {
                $student = $stmt->fetch(PDO::FETCH_ASSOC);
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_name'] = $student['name'];
                $_SESSION['student_class'] = $student['class'];
                $_SESSION['student_roll'] = $student['roll_number'];
                header("Location: ../student/dashboard.php");
                exit;
            } else {
                $message = '<div class="alert alert-danger">Invalid student credentials!</div>';
            }
        }
    }
}

// Get all classes for student login
$class_query = "SELECT DISTINCT class FROM students ORDER BY class";
$class_stmt = $db->prepare($class_query);
$class_stmt->execute();
$classes = $class_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - Result Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <ul class="nav nav-tabs mb-3" id="loginTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="admin-tab" data-bs-toggle="tab" 
                                data-bs-target="#admin-login" type="button">Admin Login</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="student-tab" data-bs-toggle="tab" 
                                data-bs-target="#student-login" type="button">Student Login</button>
                    </li>
                </ul>

                <?php if($message) echo $message; ?>

                <div class="tab-content" id="loginTabsContent">
                    <!-- Admin Login Form -->
                    <div class="tab-pane fade show active" id="admin-login">
                        <div class="card">
                            <div class="card-header">
                                <h3>Admin Login</h3>
                            </div>
                            <div class="card-body">
                                <form method="post">
                                    <input type="hidden" name="login_type" value="admin">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username</label>
                                        <input type="text" class="form-control" id="username" name="username" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">Login as Admin</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Student Login Form -->
                    <div class="tab-pane fade" id="student-login">
                        <div class="card">
                            <div class="card-header">
                                <h3>Student Login</h3>
                            </div>
                            <div class="card-body">
                                <form method="post">
                                    <input type="hidden" name="login_type" value="student">
                                    <div class="mb-3">
                                        <label for="class" class="form-label">Select Class</label>
                                        <select class="form-control" id="class" name="class" required>
                                            <option value="">Select Class</option>
                                            <?php foreach($classes as $class): ?>
                                                <option value="<?php echo htmlspecialchars($class); ?>">
                                                    <?php echo htmlspecialchars($class); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="roll_number" class="form-label">Roll Number</label>
                                        <input type="text" class="form-control" id="roll_number" 
                                               name="roll_number" required>
                                    </div>
                                    <button type="submit" class="btn btn-success w-100">Login as Student</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <a href="../index.php" class="btn btn-link">Back to Home</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 