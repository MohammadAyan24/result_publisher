<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

include_once '../config/database.php';
include_once '../classes/Student.php';
include_once '../classes/Result.php';

$database = new Database();
$db = $database->getConnection();

$student = new Student($db);
$result = new Result($db);

// Get counts for dashboard
$stmt = $student->read();
$total_students = $stmt->rowCount();

$query = "SELECT COUNT(*) as total FROM results WHERE published = true";
$stmt = $db->prepare($query);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$published_results = $row['total'];

// Add these queries after your existing dashboard queries
// Get subject-wise pass percentage
$query = "SELECT 
    s.name as subject_name,
    COUNT(*) as total_students,
    SUM(CASE WHEN r.marks >= 40 THEN 1 ELSE 0 END) as passed_students
FROM results r
JOIN subjects s ON r.subject_id = s.id
WHERE r.published = true
GROUP BY s.name";
$stmt = $db->prepare($query);
$stmt->execute();
$subject_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format data for chart
$subjects = [];
$pass_percentages = [];
foreach($subject_stats as $stat) {
    $subjects[] = $stat['subject_name'];
    $pass_percentages[] = round(($stat['passed_students'] / $stat['total_students']) * 100, 2);
}

// Get grade distribution
$query = "SELECT 
    CASE 
        WHEN marks >= 75 THEN 'Distinction'
        WHEN marks >= 60 THEN 'First Class'
        WHEN marks >= 50 THEN 'Second Class'
        WHEN marks >= 40 THEN 'Pass'
        ELSE 'Fail'
    END as grade,
    COUNT(*) as count
FROM results 
WHERE published = true
GROUP BY 
    CASE 
        WHEN marks >= 75 THEN 'Distinction'
        WHEN marks >= 60 THEN 'First Class'
        WHEN marks >= 50 THEN 'Second Class'
        WHEN marks >= 40 THEN 'Pass'
        ELSE 'Fail'
    END";
$stmt = $db->prepare($query);
$stmt->execute();
$grade_distribution = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly trends
$query = "SELECT 
    DATE_FORMAT(created_at, '%Y-%m') as month,
    AVG(marks) as average_score
FROM results
WHERE published = true
GROUP BY month
ORDER BY month DESC
LIMIT 6";
$stmt = $db->prepare($query);
$stmt->execute();
$monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Result Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Add Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">Admin Dashboard</a>
            <div class="navbar-nav ms-auto">
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <h2>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h2>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Students</h5>
                        <h2 class="card-text"><?php echo $total_students; ?></h2>
                        <a href="../students/list.php" class="btn btn-light">View Students</a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h5 class="card-title">Subjects</h5>
                        <a href="../subjects/list.php" class="btn btn-light mb-2">Manage Subjects</a>
                        <a href="../subjects/create.php" class="btn btn-light">Add Subject</a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Published Results</h5>
                        <h2 class="card-text"><?php echo $published_results; ?></h2>
                        <a href="../results/list.php" class="btn btn-light">View Results</a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Quick Actions</h5>
                        <a href="../students/create.php" class="btn btn-light mb-2">Add Student</a>
                        <a href="../results/create.php" class="btn btn-light">Add Result</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Admin Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="change-password.php" class="btn btn-warning">Change Password</a>
                        <a href="../results/publish.php" class="btn btn-success">Publish Results</a>
                        <a href="backup.php" class="btn btn-secondary">Backup Database</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add new row for graphs -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Subject-wise Performance Analysis</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="resultChart" style="width: 100%; height: 400px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add another graph for overall statistics -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Results Distribution</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="distributionChart" style="width: 100%; height: 300px;"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Monthly Result Trends</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="trendChart" style="width: 100%; height: 300px;"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Subject-wise Performance Chart
        const ctx = document.getElementById('resultChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($subjects); ?>,
                datasets: [{
                    label: 'Pass Percentage by Subject',
                    data: <?php echo json_encode($pass_percentages); ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Pass Percentage'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Subjects'
                        }
                    }
                },
                plugins: {
                    title: {
                        display: true,
                        text: 'Subject-wise Pass Percentage Analysis'
                    }
                }
            }
        });

        // Results Distribution Chart
        const distCtx = document.getElementById('distributionChart').getContext('2d');
        new Chart(distCtx, {
            type: 'pie',
            data: {
                labels: ['Distinction (75%+)', 'First Class (60-75%)', 'Second Class (50-60%)', 'Pass (40-50%)', 'Fail (<40%)'],
                datasets: [{
                    data: [30, 25, 20, 15, 10], // Replace with actual data from database
                    backgroundColor: [
                        'rgba(75, 192, 192, 0.5)',
                        'rgba(54, 162, 235, 0.5)',
                        'rgba(255, 206, 86, 0.5)',
                        'rgba(255, 159, 64, 0.5)',
                        'rgba(255, 99, 132, 0.5)'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Grade Distribution'
                    }
                }
            }
        });

        // Monthly Trend Chart
        const trendCtx = document.getElementById('trendChart').getContext('2d');
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Average Score',
                    data: [65, 70, 62, 75, 68, 72], // Replace with actual data
                    borderColor: 'rgba(75, 192, 192, 1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                },
                plugins: {
                    title: {
                        display: true,
                        text: 'Monthly Performance Trend'
                    }
                }
            }
        });
    </script>
</body>
</html> 