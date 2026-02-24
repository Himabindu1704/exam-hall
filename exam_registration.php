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

// Register for exam
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_exam'])) {
    $exam_id = sanitizeInput($_POST['exam_id']);
    
    // Check if registration is already done
    $check_query = "SELECT * FROM exam_registrations WHERE exam_id = ? AND student_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ii", $exam_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $error = "You have already registered for this exam!";
    } else {
        $insert_query = "INSERT INTO exam_registrations (exam_id, student_id) VALUES (?, ?)";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("ii", $exam_id, $student_id);
        
        if ($stmt->execute()) {
            $success = "Registration successful! Waiting for admin approval.";
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
}

// Get exams available for registration (for student's branch, year, semester and within registration period)
$current_date = date('Y-m-d');
$exams_query = "SELECT * FROM exams 
                WHERE branch = ? AND year = ? AND semester = ? 
                AND registration_start <= ? AND registration_end >= ?
                AND exam_id NOT IN (
                    SELECT exam_id FROM exam_registrations 
                    WHERE student_id = ?
                )
                ORDER BY exam_date ASC";
$stmt = $conn->prepare($exams_query);
$stmt->bind_param("siisii", $student['branch'], $student['year'], $student['semester'], $current_date, $current_date, $student_id);
$stmt->execute();
$exams_result = $stmt->get_result();

// If specific exam is requested via GET parameter
if (isset($_GET['exam_id'])) {
    $exam_id = sanitizeInput($_GET['exam_id']);
    
    $exam_query = "SELECT * FROM exams WHERE exam_id = ?";
    $stmt = $conn->prepare($exam_query);
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $exam_result = $stmt->get_result();
    $exam = $exam_result->fetch_assoc();
    
    // Verify if student can register for this exam
    if ($exam && $exam['branch'] == $student['branch'] && $exam['year'] == $student['year'] && 
        $exam['semester'] == $student['semester'] && $current_date >= $exam['registration_start'] && 
        $current_date <= $exam['registration_end']) {
        $show_single_exam = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'student_navbar.php'; ?>

    <div class="container mt-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Exam Registration</h4>
            </div>
            <div class="card-body">
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if(isset($show_single_exam) && $show_single_exam): ?>
                    <div class="exam-details mb-4">
                        <h5>Exam Details</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="30%">Exam Name</th>
                                    <td><?php echo $exam['exam_name']; ?></td>
                                </tr>
                                <tr>
                                    <th>Subject</th>
                                    <td><?php echo $exam['subject_code'] . ' - ' . $exam['subject_name']; ?></td>
                                </tr>
                                <tr>
                                    <th>Exam Date</th>
                                    <td><?php echo $exam['exam_date']; ?></td>
                                </tr>
                                <tr>
                                    <th>Branch/Year/Semester</th>
                                    <td><?php echo $exam['branch'] . ' / ' . $exam['year'] . ' / ' . $exam['semester']; ?></td>
                                </tr>
                            </table>
                        </div>
                        
                        <form action="" method="POST">
                            <input type="hidden" name="exam_id" value="<?php echo $exam['exam_id']; ?>">
                            <div class="d-grid gap-2">
                                <button type="submit" name="register_exam" class="btn btn-primary btn-lg">
                                    <i class="bi bi-check-circle me-1"></i> Confirm Registration
                                </button>
                                <a href="exam_registration.php" class="btn btn-secondary btn-lg">
                                    <i class="bi bi-arrow-left me-1"></i> Back to Exams List
                                </a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <?php if ($exams_result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Exam Name</th>
                                        <th>Subject</th>
                                        <th>Date</th>
                                        <th>Reg. Deadline</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($exam = $exams_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $exam['exam_name']; ?></td>
                                            <td><?php echo $exam['subject_code'] . ' - ' . $exam['subject_name']; ?></td>
                                            <td><?php echo $exam['exam_date']; ?></td>
                                            <td><?php echo $exam['registration_end']; ?></td>
                                            <td>
                                                <a href="exam_registration.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-pencil-square me-1"></i> Register
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No exams available for registration at this time.</div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>