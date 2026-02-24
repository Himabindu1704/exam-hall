<?php
include 'config.php';

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Get student details
$student_query = "SELECT * FROM students WHERE student_id = ?";
$stmt = $conn->prepare($student_query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student_result = $stmt->get_result();
$student = $student_result->fetch_assoc();

// Get upcoming exams for the student's branch, year, and semester
$current_date = date('Y-m-d');
$exams_query = "SELECT * FROM exams 
                WHERE branch = ? AND year = ? AND semester = ? 
                AND exam_date >= ? 
                ORDER BY exam_date ASC";
$stmt = $conn->prepare($exams_query);
$stmt->bind_param("siis", $student['branch'], $student['year'], $student['semester'], $current_date);
$stmt->execute();
$exams_result = $stmt->get_result();

// Get exam registrations
$registrations_query = "SELECT er.*, e.exam_name, e.exam_date 
                       FROM exam_registrations er
                       JOIN exams e ON er.exam_id = e.exam_id
                       WHERE er.student_id = ?
                       ORDER BY e.exam_date DESC";
$stmt = $conn->prepare($registrations_query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$registrations_result = $stmt->get_result();

// Get seat allocations
$allocations_query = "SELECT sa.*, e.exam_name, e.exam_date, r.room_number, r.building_name
                     FROM seat_allocations sa
                     JOIN exams e ON sa.exam_id = e.exam_id
                     JOIN rooms r ON sa.room_id = r.room_id
                     WHERE sa.student_id = ?
                     ORDER BY e.exam_date DESC";
$stmt = $conn->prepare($allocations_query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$allocations_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="student_dashboard.php">Exam Seat Allocation</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="student_dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="exam_registration.php">Register for Exams</a>
                    </li>
                   
                    <li class="nav-item">
                        <a class="nav-link" href="student_logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Student Profile</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <div class="student-avatar bg-secondary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 2rem;">
                                <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                            </div>
                            <h5 class="mt-2"><?php echo $student['full_name']; ?></h5>
                            <p class="text-muted"><?php echo $student['roll_number']; ?></p>
                        </div>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">
                                <strong>Branch:</strong> <?php echo $student['branch']; ?>
                            </li>
                            <li class="list-group-item">
                                <strong>Year/Semester:</strong> <?php echo $student['year'] . '/' . $student['semester']; ?>
                            </li>
                            <li class="list-group-item">
                                <strong>Email:</strong> <?php echo $student['email']; ?>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Upcoming Exams</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($exams_result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Exam Name</th>
                                            <th>Subject</th>
                                            <th>Date</th>
                                            <th>Reg. Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($exam = $exams_result->fetch_assoc()): ?>
                                            <?php
                                            $reg_status = '';
                                            $reg_class = '';
                                            $action = '';
                                            
                                            // Check if registration is open
                                            if ($current_date >= $exam['registration_start'] && $current_date <= $exam['registration_end']) {
                                                // Check if student is already registered
                                                $check_reg_query = "SELECT * FROM exam_registrations 
                                                                   WHERE exam_id = ? AND student_id = ?";
                                                $stmt = $conn->prepare($check_reg_query);
                                                $stmt->bind_param("ii", $exam['exam_id'], $student_id);
                                                $stmt->execute();
                                                $reg_result = $stmt->get_result();
                                                
                                                if ($reg_result->num_rows > 0) {
                                                    $reg = $reg_result->fetch_assoc();
                                                    if ($reg['is_approved']) {
                                                        $reg_status = 'Approved';
                                                        $reg_class = 'badge bg-success';
                                                    } else {
                                                        $reg_status = 'Pending';
                                                        $reg_class = 'badge bg-warning text-dark';
                                                    }
                                                    $action = '<span class="text-success">Registered</span>';
                                                } else {
                                                    $reg_status = 'Open';
                                                    $reg_class = 'badge bg-primary';
                                                    $action = '<a href="exam_registration.php?exam_id='.$exam['exam_id'].'" class="btn btn-sm btn-primary">Register</a>';
                                                }
                                            } elseif ($current_date < $exam['registration_start']) {
                                                $reg_status = 'Not Started';
                                                $reg_class = 'badge bg-secondary';
                                                $action = 'Starts on '.$exam['registration_start'];
                                            } else {
                                                $reg_status = 'Closed';
                                                $reg_class = 'badge bg-danger';
                                                $action = 'Registration Closed';
                                            }
                                            ?>
                                            <tr>
                                                <td><?php echo $exam['exam_name']; ?></td>
                                                <td><?php echo $exam['subject_code'] . ' - ' . $exam['subject_name']; ?></td>
                                                <td><?php echo $exam['exam_date']; ?></td>
                                                <td><span class="<?php echo $reg_class; ?>"><?php echo $reg_status; ?></span></td>
                                                <td><?php echo $action; ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">No upcoming exams found.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Recent Allocations</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($allocations_result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Exam</th>
                                            <th>Date</th>
                                            <th>Room</th>
                                            <th>Seat</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($allocation = $allocations_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $allocation['exam_name']; ?></td>
                                                <td><?php echo $allocation['exam_date']; ?></td>
                                                <td><?php echo $allocation['building_name'] . ' - ' . $allocation['room_number']; ?></td>
                                                <td><?php echo $allocation['seat_number']; ?></td>
                                                <td>
                                                    <a href="view_allocation.php?allocation_id=<?php echo $allocation['allocation_id']; ?>" class="btn btn-sm btn-info">
                                                        <i class="bi bi-eye"></i> View
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">No seat allocations found.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white mt-5">
        <div class="container py-3">
            <div class="text-center">
                <p>&copy; 2023 Exam Seat Allocation System. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap