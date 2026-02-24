<?php
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Get admin details
$admin_query = "SELECT * FROM admins WHERE admin_id = ?";
$stmt = $conn->prepare($admin_query);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin_result = $stmt->get_result();
$admin = $admin_result->fetch_assoc();

// Counts for dashboard
$student_count = $conn->query("SELECT COUNT(*) FROM students")->fetch_row()[0];
$exam_count = $conn->query("SELECT COUNT(*) FROM exams")->fetch_row()[0];
$room_count = $conn->query("SELECT COUNT(*) FROM rooms")->fetch_row()[0];
$pending_registrations = $conn->query("SELECT COUNT(*) FROM exam_registrations WHERE is_approved = FALSE")->fetch_row()[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white">Exam Seat Allocation</h4>
                        <hr class="bg-light">
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="admin_dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_students.php">
                                <i class="bi bi-people me-2"></i>Manage Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_exams.php">
                                <i class="bi bi-journal-text me-2"></i>Manage Exams
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_rooms.php">
                                <i class="bi bi-building me-2"></i>Manage Rooms
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="exam_registrations.php">
                                <i class="bi bi-list-check me-2"></i>Exam Registrations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="seat_allocation.php">
                                <i class="bi bi-grid-3x3-gap me-2"></i>Seat Allocation
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="bi bi-file-earmark-text me-2"></i>Reports
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="admin_logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i><?php echo $admin['full_name']; ?>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="admin_profile.php">Profile</a></li>
                                <li><a class="dropdown-item" href="admin_logout.php">Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Dashboard cards -->
                <div class="row">
                    <div class="col-md-3 mb-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Students</h6>
                                        <h2 class="mb-0"><?php echo $student_count; ?></h2>
                                    </div>
                                    <i class="bi bi-people fs-1"></i>
                                </div>
                            </div>
                            <div class="card-footer bg-primary-light">
                                <a href="manage_students.php" class="text-white stretched-link">View Details</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Exams</h6>
                                        <h2 class="mb-0"><?php echo $exam_count; ?></h2>
                                    </div>
                                    <i class="bi bi-journal-text fs-1"></i>
                                </div>
                            </div>
                            <div class="card-footer bg-success-light">
                                <a href="manage_exams.php" class="text-white stretched-link">View Details</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Rooms</h6>
                                        <h2 class="mb-0"><?php echo $room_count; ?></h2>
                                    </div>
                                    <i class="bi bi-building fs-1"></i>
                                </div>
                            </div>
                            <div class="card-footer bg-info-light">
                                <a href="manage_rooms.php" class="text-white stretched-link">View Details</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card bg-warning text-dark">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Pending Registrations</h6>
                                        <h2 class="mb-0"><?php echo $pending_registrations; ?></h2>
                                    </div>
                                    <i class="bi bi-list-check fs-1"></i>
                                </div>
                            </div>
                            <div class="card-footer bg-warning-light">
                                <a href="exam_registrations.php" class="text-dark stretched-link">View Details</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Exams -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Recent Exams</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Exam Name</th>
                                        <th>Subject</th>
                                        <th>Branch</th>
                                        <th>Year/Sem</th>
                                        <th>Date</th>
                                        <th>Reg. Period</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $exam_query = "SELECT * FROM exams ORDER BY exam_date DESC LIMIT 5";
                                    $exam_result = $conn->query($exam_query);
                                    
                                    while ($exam = $exam_result->fetch_assoc()) {
                                        $status = (date('Y-m-d') > $exam['registration_end']) ? 'Closed' : 'Open';
                                        $status_class = ($status == 'Open') ? 'badge bg-success' : 'badge bg-secondary';
                                        
                                        echo "<tr>
                                            <td>{$exam['exam_name']}</td>
                                            <td>{$exam['subject_code']} - {$exam['subject_name']}</td>
                                            <td>{$exam['branch']}</td>
                                            <td>{$exam['year']}/{$exam['semester']}</td>
                                            <td>{$exam['exam_date']}</td>
                                            <td>{$exam['registration_start']} to {$exam['registration_end']}</td>
                                            <td><span class='$status_class'>$status</span></td>
                                        </tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>