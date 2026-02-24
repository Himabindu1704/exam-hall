<?php
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Handle registration approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve'])) {
        $registration_id = sanitizeInput($_POST['registration_id']);
        $update_query = "UPDATE exam_registrations SET is_approved = TRUE, approved_by = ?, approved_at = NOW() WHERE registration_id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("ii", $admin_id, $registration_id);
        
        if ($stmt->execute()) {
            $success = "Registration approved successfully!";
        } else {
            $error = "Failed to approve registration.";
        }
    } elseif (isset($_POST['reject'])) {
        $registration_id = sanitizeInput($_POST['registration_id']);
        $delete_query = "DELETE FROM exam_registrations WHERE registration_id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $registration_id);
        
        if ($stmt->execute()) {
            $success = "Registration rejected successfully!";
        } else {
            $error = "Failed to reject registration.";
        }
    }
}

// Get filter parameters
$exam_filter = isset($_GET['exam_filter']) ? sanitizeInput($_GET['exam_filter']) : '';
$status_filter = isset($_GET['status_filter']) ? sanitizeInput($_GET['status_filter']) : '';
$branch_filter = isset($_GET['branch_filter']) ? sanitizeInput($_GET['branch_filter']) : '';

// Build base query
$query = "SELECT er.*, 
                 e.exam_name, e.exam_date, e.branch, e.year, e.semester,
                 s.student_id, s.roll_number, s.full_name as student_name,
                 a.full_name as approved_by_name
          FROM exam_registrations er
          JOIN exams e ON er.exam_id = e.exam_id
          JOIN students s ON er.student_id = s.student_id
          LEFT JOIN admins a ON er.approved_by = a.admin_id
          WHERE 1=1";

$params = [];
$types = '';

// Apply filters
if (!empty($exam_filter)) {
    $query .= " AND er.exam_id = ?";
    $params[] = $exam_filter;
    $types .= 'i';
}

if (!empty($status_filter)) {
    if ($status_filter == 'approved') {
        $query .= " AND er.is_approved = TRUE";
    } elseif ($status_filter == 'pending') {
        $query .= " AND er.is_approved = FALSE";
    }
}

if (!empty($branch_filter)) {
    $query .= " AND e.branch = ?";
    $params[] = $branch_filter;
    $types .= 's';
}

$query .= " ORDER BY e.exam_date DESC, er.registered_at DESC";

// Prepare and execute query
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$registrations_result = $stmt->get_result();

// Get exams for filter dropdown
$exams_query = "SELECT exam_id, exam_name FROM exams ORDER BY exam_date DESC";
$exams_result = $conn->query($exams_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Registrations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .status-badge {
            font-size: 0.85rem;
            padding: 0.35em 0.65em;
        }
        .registration-card {
            transition: all 0.2s;
            border-left: 4px solid transparent;
        }
        .registration-card.pending {
            border-left-color: #ffc107;
            background-color: rgba(255, 193, 7, 0.05);
        }
        .registration-card.approved {
            border-left-color: #28a745;
            background-color: rgba(40, 167, 69, 0.05);
        }
        .filter-card {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php include 'admin_sidebar.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Exam Registrations</h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group me-2">
                    <a href="reports.php?type=registrations" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-file-earmark-text me-1"></i> Generate Report
                    </a>
                </div>
            </div>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card filter-card mb-4">
            <div class="card-body">
                <form action="" method="GET">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="exam_filter" class="form-label">Exam</label>
                            <select class="form-select" id="exam_filter" name="exam_filter">
                                <option value="">All Exams</option>
                                <?php while ($exam = $exams_result->fetch_assoc()): ?>
                                    <option value="<?php echo $exam['exam_id']; ?>" 
                                        <?php echo $exam_filter == $exam['exam_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($exam['exam_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="status_filter" class="form-label">Status</label>
                            <select class="form-select" id="status_filter" name="status_filter">
                                <option value="">All Statuses</option>
                                <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="branch_filter" class="form-label">Branch</label>
                            <select class="form-select" id="branch_filter" name="branch_filter">
                                <option value="">All Branches</option>
                                <option value="CSE" <?php echo $branch_filter == 'CSE' ? 'selected' : ''; ?>>Computer Science</option>
                                <option value="ECE" <?php echo $branch_filter == 'ECE' ? 'selected' : ''; ?>>Electronics</option>
                                <option value="ME" <?php echo $branch_filter == 'ME' ? 'selected' : ''; ?>>Mechanical</option>
                                <option value="CE" <?php echo $branch_filter == 'CE' ? 'selected' : ''; ?>>Civil</option>
                                <option value="EE" <?php echo $branch_filter == 'EE' ? 'selected' : ''; ?>>Electrical</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-funnel me-1"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Registration Requests</h5>
            </div>
            <div class="card-body">
                <?php if ($registrations_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Exam</th>
                                    <th>Branch/Year</th>
                                    <th>Registered On</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($reg = $registrations_result->fetch_assoc()): ?>
                                    <tr class="registration-card <?php echo $reg['is_approved'] ? 'approved' : 'pending'; ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($reg['roll_number']); ?></strong><br>
                                            <?php echo htmlspecialchars($reg['student_name']); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($reg['exam_name']); ?><br>
                                            <small class="text-muted"><?php echo date('M j, Y', strtotime($reg['exam_date'])); ?></small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($reg['branch']); ?><br>
                                            <small class="text-muted">Year <?php echo $reg['year']; ?> Sem <?php echo $reg['semester']; ?></small>
                                        </td>
                                        <td>
                                            <?php echo date('M j, Y', strtotime($reg['registered_at'])); ?><br>
                                            <small class="text-muted"><?php echo date('h:i A', strtotime($reg['registered_at'])); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($reg['is_approved']): ?>
                                                <span class="badge bg-success status-badge">
                                                    <i class="bi bi-check-circle me-1"></i>Approved
                                                </span><br>
                                                <small class="text-muted">by <?php echo htmlspecialchars($reg['approved_by_name']); ?></small>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark status-badge">
                                                    <i class="bi bi-hourglass me-1"></i>Pending
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!$reg['is_approved']): ?>
                                                <form action="" method="POST" class="d-inline">
                                                    <input type="hidden" name="registration_id" value="<?php echo $reg['registration_id']; ?>">
                                                    <button type="submit" name="approve" class="btn btn-sm btn-success me-1" title="Approve">
                                                        <i class="bi bi-check-lg"></i>
                                                    </button>
                                                </form>
                                                <form action="" method="POST" class="d-inline">
                                                    <input type="hidden" name="registration_id" value="<?php echo $reg['registration_id']; ?>">
                                                    <button type="submit" name="reject" class="btn btn-sm btn-danger" title="Reject"
                                                            onclick="return confirm('Are you sure you want to reject this registration?')">
                                                        <i class="bi bi-x-lg"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted">Approved</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>No exam registrations found matching your criteria.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-submit filter form when dropdowns change
        document.getElementById('status_filter').addEventListener('change', function() {
            this.form.submit();
        });
        
        document.getElementById('branch_filter').addEventListener('change', function() {
            this.form.submit();
        });
    </script>
</body>
</html>