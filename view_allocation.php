<?php
include 'config.php';

// Check if student or admin is logged in
if (!isset($_SESSION['student_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Get allocation details
if (isset($_GET['allocation_id'])) {
    $allocation_id = sanitizeInput($_GET['allocation_id']);
    
    $query = "SELECT sa.*, s.roll_number, s.full_name as student_name, 
                     e.exam_name, e.exam_date, e.subject_code, e.subject_name,
                     r.room_number, r.building_name, r.capacity,
                     a.full_name as allocated_by
              FROM seat_allocations sa
              JOIN students s ON sa.student_id = s.student_id
              JOIN exams e ON sa.exam_id = e.exam_id
              JOIN rooms r ON sa.room_id = r.room_id
              JOIN admins a ON sa.allocated_by = a.admin_id
              WHERE sa.allocation_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $allocation_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $allocation = $result->fetch_assoc();
} elseif (isset($_GET['exam_id']) && isset($_SESSION['admin_id'])) {
    $exam_id = sanitizeInput($_GET['exam_id']);
    
    // Get exam details
    $exam_query = "SELECT * FROM exams WHERE exam_id = ?";
    $stmt = $conn->prepare($exam_query);
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $exam_result = $stmt->get_result();
    $exam = $exam_result->fetch_assoc();
    
    // Get all allocations for this exam
    $allocations_query = "SELECT sa.*, s.roll_number, s.full_name as student_name, 
                                 r.room_number, r.building_name
                          FROM seat_allocations sa
                          JOIN students s ON sa.student_id = s.student_id
                          JOIN rooms r ON sa.room_id = r.room_id
                          WHERE sa.exam_id = ?
                          ORDER BY r.room_number, sa.seat_number";
    $stmt = $conn->prepare($allocations_query);
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $allocations_result = $stmt->get_result();
    
    // Group allocations by room
    $rooms = [];
    while ($alloc = $allocations_result->fetch_assoc()) {
        $room_key = $alloc['room_id'] . '-' . $alloc['room_number'];
        if (!isset($rooms[$room_key])) {
            $rooms[$room_key] = [
                'room_id' => $alloc['room_id'],
                'room_number' => $alloc['room_number'],
                'building_name' => $alloc['building_name'],
                'allocations' => []
            ];
        }
        $rooms[$room_key]['allocations'][] = $alloc;
    }
} else {
    header("Location: ". (isset($_SESSION['admin_id']) ? 'admin_dashboard.php' : 'student_dashboard.php'));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seat Allocation Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .seat-map {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
        }
        .seat {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
            border-radius: 5px;
        }
        .occupied {
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        .room-card {
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <?php 
    if (isset($_SESSION['admin_id'])) {
        include 'admin_sidebar.php'; 
    } else {
        include 'student_navbar.php';
    }
    ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">
                <?php if(isset($allocation)): ?>
                    Seat Allocation Details
                <?php else: ?>
                    Seat Allocation for <?php echo $exam['exam_name']; ?>
                <?php endif; ?>
            </h1>
            <?php if(isset($_SESSION['admin_id']) && isset($exam)): ?>
                <a href="print_allocation.php?exam_id=<?php echo $exam_id; ?>" class="btn btn-primary" target="_blank">
                    <i class="bi bi-printer me-1"></i> Print Allocation
                </a>
            <?php endif; ?>
        </div>

        <?php if(isset($allocation)): ?>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Allocation Details</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Student Name</th>
                                <td><?php echo $allocation['student_name']; ?></td>
                            </tr>
                            <tr>
                                <th>Roll Number</th>
                                <td><?php echo $allocation['roll_number']; ?></td>
                            </tr>
                            <tr>
                                <th>Exam</th>
                                <td><?php echo $allocation['exam_name']; ?></td>
                            </tr>
                            <tr>
                                <th>Subject</th>
                                <td><?php echo $allocation['subject_code'] . ' - ' . $allocation['subject_name']; ?></td>
                            </tr>
                            <tr>
                                <th>Exam Date</th>
                                <td><?php echo $allocation['exam_date']; ?></td>
                            </tr>
                            <tr>
                                <th>Room</th>
                                <td><?php echo $allocation['building_name'] . ' - Room ' . $allocation['room_number']; ?></td>
                            </tr>
                            <tr>
                                <th>Seat Number</th>
                                <td><?php echo $allocation['seat_number']; ?></td>
                            </tr>
                            <tr>
                                <th>Allocated By</th>
                                <td><?php echo $allocation['allocated_by']; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        <?php elseif(isset($exam) && isset($rooms)): ?>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Exam Details</h5>
                </div>
                <div class="card-body">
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
                                <th>Branch/Year/Semester</th>
                                <td><?php echo $exam['branch'] . ' / ' . $exam['year'] . ' / ' . $exam['semester']; ?></td>
                            </tr>
                            <tr>
                                <th>Exam Date</th>
                                <td><?php echo $exam['exam_date']; ?></td>
                            </tr>
                            <tr>
                                <th>Total Allocated Students</th>
                                <td><?php echo $allocations_result->num_rows; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <h4 class="mb-3">Room-wise Allocation</h4>
            <?php foreach($rooms as $room): ?>
                <div class="card room-card">
                    <div class="card-header">
                        <h5><?php echo $room['building_name'] . ' - Room ' . $room['room_number']; ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="seat-map">
                            <?php 
                            // Display all seats in the room (up to capacity)
                            for ($i = 1; $i <= $room['capacity']; $i++): 
                                $student_info = '';
                                $seat_class = '';
                                
                                // Check if this seat is allocated
                                foreach ($room['allocations'] as $alloc) {
                                    if ($alloc['seat_number'] == $i) {
                                        $student_info = $alloc['roll_number'] . ' - ' . $alloc['student_name'];
                                        $seat_class = 'occupied';
                                        break;
                                    }
                                }
                            ?>
                                <div class="seat <?php echo $seat_class; ?>">
                                    <strong>Seat <?php echo $i; ?></strong>
                                    <?php if($student_info): ?>
                                        <div class="mt-2 small"><?php echo $student_info; ?></div>
                                    <?php else: ?>
                                        <div class="mt-2 small text-muted">Vacant</div>
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-warning">No allocation details found.</div>
        <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>