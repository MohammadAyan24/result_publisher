<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Delete subject if requested
if(isset($_GET['delete']) && isset($_GET['id'])) {
    // Check if subject is used in any results
    $check_query = "SELECT id FROM results WHERE subject_id = :id LIMIT 1";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(":id", $_GET['id']);
    $check_stmt->execute();
    
    if($check_stmt->rowCount() > 0) {
        $message = '<div class="alert alert-danger">Cannot delete subject as it is used in results.</div>';
    } else {
        $query = "DELETE FROM subjects WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $_GET['id']);
        
        if($stmt->execute()) {
            $message = '<div class="alert alert-success">Subject deleted successfully.</div>';
        } else {
            $message = '<div class="alert alert-danger">Unable to delete subject.</div>';
        }
    }
}

// Get all unique classes
$class_query = "SELECT DISTINCT class FROM subjects ORDER BY class";
$class_stmt = $db->prepare($class_query);
$class_stmt->execute();
$classes = $class_stmt->fetchAll(PDO::FETCH_COLUMN);

// Handle messages
if(isset($_GET['message'])) {
    if($_GET['message'] == 'created') {
        $message = '<div class="alert alert-success">Subject created successfully.</div>';
    } else if($_GET['message'] == 'updated') {
        $message = '<div class="alert alert-success">Subject updated successfully.</div>';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Subjects List - Result Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        .class-card { margin-bottom: 20px; }
        .subject-row:hover { background-color: #f8f9fa; }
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
                <h2><i class="fa fa-book"></i> Subjects List</h2>
            </div>
            <div class="col-md-6 text-end">
                <a href="create.php" class="btn btn-primary">
                    <i class="fa fa-plus"></i> Add New Subject
                </a>
                <a href="../admin/dashboard.php" class="btn btn-dark ms-2">
                    <i class="fa fa-dashboard"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <?php 
        if(isset($message)) {
            echo $message;
        }
        ?>

        <?php foreach($classes as $class): ?>
        <div class="card class-card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Class: <?php echo htmlspecialchars($class); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Subject Name</th>
                                <th>Subject Code</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Get subjects for this class
                            $query = "SELECT * FROM subjects WHERE class = :class ORDER BY name";
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(":class", $class);
                            $stmt->execute();
                            
                            if($stmt->rowCount() > 0) {
                                while($subject = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<tr class='subject-row'>";
                                    echo "<td>" . htmlspecialchars($subject['name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($subject['code']) . "</td>";
                                    echo "<td>";
                                    echo "<a href='edit.php?id={$subject['id']}' class='btn btn-sm btn-info me-2'>";
                                    echo "<i class='fa fa-edit'></i> Edit</a>";
                                    echo "<a href='list.php?delete=true&id={$subject['id']}' class='btn btn-sm btn-danger' ";
                                    echo "onclick='return confirm(\"Are you sure you want to delete this subject?\")'>";
                                    echo "<i class='fa fa-trash'></i> Delete</a>";
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='3' class='text-center'>No subjects found for this class.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 