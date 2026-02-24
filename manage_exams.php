<?php
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Add new exam
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_exam'])) {
    $exam_name = sanitizeInput($_POST['exam_name']);
    $exam_date = sanitizeInput($_POST['exam_date']);
    $branch = sanitizeInput($_POST['branch']);
    $year = sanitizeInput($_POST['year']);
    $semester = sanitizeInput($_POST['semester']);
    $subject_code = sanitizeInput($_POST['subject_code']);
    $subject_name = sanitizeInput($_POST['subject_name']);
    $registration_start = sanitizeInput($_POST['registration_start']);
    $registration_end = sanitizeInput($_POST['registration_end']);

    $insert_query = "INSERT INTO exams (exam_name, exam_date, branch, year, semester, subject_code, subject_name, registration_start, registration_end, created_by) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("sssiissssi", $exam_name, $exam_date, $branch, $year, $semester, $subject_code, $subject_name, $registration_start, $registration_end, $admin_id);
    
    if ($stmt->execute()) {
        $success = "Exam added successfully!";
    } else {
        $error = "Failed to add exam. Please try again.";
    }
}

// Delete exam
if (isset($_GET['delete'])) {
    $exam_id = sanitizeInput($_GET['delete']);
    
    // Check if there are any registrations or allocations for this exam
    $check_query = "SELECT COUNT(*) FROM exam_registrations WHERE exam_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_row()[0];
    
    if ($count > 0) {
        $error = "Cannot delete exam. There are registered students for this exam.";
    } else {
        $delete_query = "DELETE FROM exams WHERE exam_id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $exam_id);
        
        if ($stmt->execute()) {
            $success = "Exam deleted successfully!";
        } else {
            $error = "Failed to delete exam. Please try again.";
        }
    }
}

// Get all exams
$exams_query = "SELECT * FROM exams ORDER BY exam_date DESC";
$exams_result = $conn->query($exams_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Exams</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'admin_sidebar.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Manage Exams</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addExamModal">
                <i class="bi bi-plus-circle me-1"></i>Add Exam
            </button>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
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
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($exam = $exams_result->fetch_assoc()): ?>
                                <?php
                                $status = (date('Y-m-d') > $exam['registration_end']) ? 'Closed' : 'Open';
                                $status_class = ($status == 'Open') ? 'badge bg-success' : 'badge bg-secondary';
                                ?>
                                <tr>
                                    <td><?php echo $exam['exam_name']; ?></td>
                                    <td><?php echo $exam['subject_code'] . ' - ' . $exam['subject_name']; ?></td>
                                    <td><?php echo $exam['branch']; ?></td>
                                    <td><?php echo $exam['year'] . '/' . $exam['semester']; ?></td>
                                    <td><?php echo $exam['exam_date']; ?></td>
                                    <td><?php echo $exam['registration_start'] . ' to ' . $exam['registration_end']; ?></td>
                                    <td><span class="<?php echo $status_class; ?>"><?php echo $status; ?></span></td>
                                    <td>
                                        <a href="view_exam.php?id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-info" title="View">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="edit_exam.php?id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="manage_exams.php?delete=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this exam?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Add Exam Modal -->
    <div class="modal fade" id="addExamModal" tabindex="-1" aria-labelledby="addExamModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addExamModalLabel">Add New Exam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="exam_name" class="form-label">Exam Name</label>
                                <input type="text" class="form-control" id="exam_name" name="exam_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="exam_date" class="form-label">Exam Date</label>
                                <input type="date" class="form-control" id="exam_date" name="exam_date" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="branch" class="form-label">Branch</label>
                                <select class="form-select" id="branch" name="branch" required>
                                    <option value="">Select Branch</option>
                                    <option value="CSE">Computer Science</option>
                                    <option value="ECE">Electronics</option>
                                    <option value="ME">Mechanical</option>
                                    <option value="CE">Civil</option>
                                    <option value="EE">Electrical</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="year" class="form-label">Year</label>
                                <select class="form-select" id="year" name="year" required>
                                    <option value="1">1</option>
                                    <option value="2">2</option>
                                    <option value="3">3</option>
                                    <option value="4">4</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="semester" class="form-label">Semester</label>
                                <select class="form-select" id="semester" name="semester" required>
                                    <option value="1">1</option>
                                    <option value="2">2</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="subject_code" class="form-label">Subject Code</label>
                                <input type="text" class="form-control" id="subject_code" name="subject_code" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="subject_name" class="form-label">Subject Name</label>
                                <input type="text" class="form-control" id="subject_name" name="subject_name" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="registration_start" class="form-label">Registration Start Date</label>
                                <input type="date" class="form-control" id="registration_start" name="registration_start" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="registration_end" class="form-label">Registration End Date</label>
                                <input type="date" class="form-control" id="registration_end" name="registration_end" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_exam" class="btn btn-primary">Add Exam</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>