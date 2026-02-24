<?php
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Allocate seats
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['allocate_seats'])) {
    $exam_id = sanitizeInput($_POST['exam_id']);
    
    // Get all approved registrations for this exam
    $registrations_query = "SELECT er.student_id, s.roll_number, s.full_name 
                           FROM exam_registrations er
                           JOIN students s ON er.student_id = s.student_id
                           WHERE er.exam_id = ? AND er.is_approved = TRUE
                           ORDER BY s.roll_number";
    $stmt = $conn->prepare($registrations_query);
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $registrations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get all available rooms with capacity
    $rooms_query = "SELECT room_id, room_number, capacity FROM rooms ORDER BY room_number";
    $rooms_result = $conn->query($rooms_query);
    $rooms = $rooms_result->fetch_all(MYSQLI_ASSOC);
    
    // Delete previous allocations for this exam
    $delete_query = "DELETE FROM seat_allocations WHERE exam_id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    
    // Allocate seats
    $seat_number = 1;
    $current_room_index = 0;
    $current_room = $rooms[$current_room_index];
    $current_room_capacity_used = 0;
    
    foreach ($registrations as $student) {
        if ($current_room_capacity_used >= $current_room['capacity']) {
            $current_room_index++;
            if ($current_room_index >= count($rooms)) {
                // No more rooms available
                $error = "Not enough rooms to allocate all students!";
                break;
            }
            $current_room = $rooms[$current_room_index];
            $current_room_capacity_used = 0;
            $seat_number = 1;
        }
        
        $insert_query = "INSERT INTO seat_allocations (exam_id, student_id, room_id, seat_number, allocated_by) 
                         VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("iiiis", $exam_id, $student['student_id'], $current_room['room_id'], $seat_number, $admin_id);
        
        if (!$stmt->execute()) {
            $error = "Failed to allocate seat for student {$student['roll_number']}";
            break;
        }
        
        $current_room_capacity_used++;
        $seat_number++;
    }
    
    if (!isset($error)) {
        $success = "Seats allocated successfully!";
    }
}

// Get all exams
$exams_query = "SELECT exam_id, exam_name, exam_date FROM exams ORDER BY exam_date DESC";
$exams_result = $conn->query($exams_query);

// Get allocation statistics
$allocation_stats_query = "SELECT e.exam_id, e.exam_name, COUNT(sa.allocation_id) as allocated_students
                          FROM exams e
                          LEFT JOIN seat_allocations sa ON e.exam_id = sa.exam_id
                          GROUP BY e.exam_id
                          ORDER BY e.exam_date DESC";
$allocation_stats_result = $conn->query($allocation_stats_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seat Allocation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'admin_sidebar.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Seat Allocation</h1>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header">
                <h5>Allocate Seats for Exam</h5>
            </div>
            <div class="card-body">
                <form action="" method="POST">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="exam_id" class="form-label">Select Exam</label>
                            <select class="form-select" id="exam_id" name="exam_id" required>
                                <option value="">Select Exam</option>
                                <?php while ($exam = $exams_result->fetch_assoc()): ?>
                                    <option value="<?php echo $exam['exam_id']; ?>">
                                        <?php echo $exam['exam_name'] . ' (' . $exam['exam_date'] . ')'; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3 d-flex align-items-end">
                            <button type="submit" name="allocate_seats" class="btn btn-primary w-100">
                                <i class="bi bi-gear me-1"></i>Allocate Seats
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5>Allocation Statistics</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Exam Name</th>
                                <th>Allocated Students</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($stat = $allocation_stats_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $stat['exam_name']; ?></td>
                                    <td><?php echo $stat['allocated_students']; ?></td>
                                    <td>
                                        <a href="view_allocation.php?exam_id=<?php echo $stat['exam_id']; ?>" class="btn btn-sm btn-info">
                                            <i class="bi bi-eye me-1"></i>View Allocation
                                        </a>
                                        <a href="print_allocation.php?exam_id=<?php echo $stat['exam_id']; ?>" class="btn btn-sm btn-primary" target="_blank">
                                            <i class="bi bi-printer me-1"></i>Print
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>