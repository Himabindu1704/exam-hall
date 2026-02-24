<?php
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Handle student activation/deactivation
if (isset($_GET['toggle_status'])) {
    $student_id = sanitizeInput($_GET['toggle_status']);
    
    // Get current status
    $status_query = "SELECT is_active FROM students WHERE student_id = ?";
    $stmt = $conn->prepare($status_query);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $student = $result->fetch_assoc();
        $new_status = $student['is_active'] ? 0 : 1;
        
        // Update status
        $update_query = "UPDATE students SET is_active = ? WHERE student_id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("ii", $new_status, $student_id);
        
        if ($stmt->execute()) {
            $success = "Student status updated successfully!";
        } else {
            $error = "Failed to update student status.";
        }
    } else {
        $error = "Student not found.";
    }
}

// Handle student deletion
if (isset($_GET['delete'])) {
    $student_id = sanitizeInput($_GET['delete']);
    
    // Check if student has any exam registrations
    $check_query = "SELECT COUNT(*) FROM exam_registrations WHERE student_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_row()[0];
    
    if ($count > 0) {
        $error = "Cannot delete student. There are exam registrations associated with this student.";
    } else {
        $delete_query = "DELETE FROM students WHERE student_id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $student_id);
        
        if ($stmt->execute()) {
            $success = "Student deleted successfully!";
        } else {
            $error = "Failed to delete student.";
        }
    }
}

// Search functionality
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$branch_filter = isset($_GET['branch']) ? sanitizeInput($_GET['branch']) : '';
$year_filter = isset($_GET['year']) ? sanitizeInput($_GET['year']) : '';

// Build query with filters
$query = "SELECT * FROM students WHERE 1=1";
$params = array();
$types = '';

if (!empty($search)) {
    $query .= " AND (roll_number LIKE ? OR full_name LIKE ? OR email LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= 'sss';
}

if (!empty($branch_filter)) {
    $query .= " AND branch = ?";
    $params[] = $branch_filter;
    $types .= 's';
}

if (!empty($year_filter)) {
    $query .= " AND year = ?";
    $params[] = $year_filter;
    $types .= 'i';
}

$query .= " ORDER BY roll_number ASC";

// Prepare and execute query
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$students_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'admin_sidebar.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Manage Students</h1>
            
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header">
                <h5>Search & Filter</h5>
            </div>
            <div class="card-body">
                <form action="" method="GET">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Roll number, name or email">
                        </div>
                        <div class="col-md-3">
                            <label for="branch" class="form-label">Branch</label>
                            <select class="form-select" id="branch" name="branch">
                                <option value="">All Branches</option>
                                <option value="CSE" <?php echo $branch_filter == 'CSE' ? 'selected' : ''; ?>>Computer Science</option>
                                <option value="ECE" <?php echo $branch_filter == 'ECE' ? 'selected' : ''; ?>>Electronics</option>
                                <option value="ME" <?php echo $branch_filter == 'ME' ? 'selected' : ''; ?>>Mechanical</option>
                                <option value="CE" <?php echo $branch_filter == 'CE' ? 'selected' : ''; ?>>Civil</option>
                                <option value="EE" <?php echo $branch_filter == 'EE' ? 'selected' : ''; ?>>Electrical</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="year" class="form-label">Year</label>
                            <select class="form-select" id="year" name="year">
                                <option value="">All Years</option>
                                <option value="1" <?php echo $year_filter == '1' ? 'selected' : ''; ?>>1st Year</option>
                                <option value="2" <?php echo $year_filter == '2' ? 'selected' : ''; ?>>2nd Year</option>
                                <option value="3" <?php echo $year_filter == '3' ? 'selected' : ''; ?>>3rd Year</option>
                                <option value="4" <?php echo $year_filter == '4' ? 'selected' : ''; ?>>4th Year</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search me-1"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5>Student List</h5>
            </div>
            <div class="card-body">
                <?php if ($students_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Roll No.</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Branch</th>
                                    <th>Year/Sem</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($student = $students_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo htmlspecialchars($student['branch']); ?></td>
                                        <td><?php echo $student['year'] . '/' . $student['semester']; ?></td>
                                        <td>
                                            <span class="badge <?php echo $student['is_active'] ? 'bg-success' : 'bg-secondary'; ?>">
                                                <?php echo $student['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="edit_student.php?id=<?php echo $student['student_id']; ?>" 
                                                   class="btn btn-sm btn-warning" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="manage_students.php?toggle_status=<?php echo $student['student_id']; ?>" 
                                                   class="btn btn-sm <?php echo $student['is_active'] ? 'btn-secondary' : 'btn-success'; ?>" 
                                                   title="<?php echo $student['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                    <i class="bi bi-power"></i>
                                                </a>
                                                <a href="manage_students.php?delete=<?php echo $student['student_id']; ?>" 
                                                   class="btn btn-sm btn-danger" title="Delete"
                                                   onclick="return confirm('Are you sure you want to delete this student?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">No students found matching your criteria.</div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>