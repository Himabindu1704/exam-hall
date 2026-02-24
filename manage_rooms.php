<?php
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Add new room
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_room'])) {
    $room_number = sanitizeInput($_POST['room_number']);
    $building_name = sanitizeInput($_POST['building_name']);
    $capacity = sanitizeInput($_POST['capacity']);

    // Check if room already exists
    $check_query = "SELECT * FROM rooms WHERE room_number = ? AND building_name = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ss", $room_number, $building_name);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $error = "Room with this number already exists in the specified building.";
    } else {
        $insert_query = "INSERT INTO rooms (room_number, building_name, capacity, created_by) 
                         VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("ssii", $room_number, $building_name, $capacity, $admin_id);
        
        if ($stmt->execute()) {
            $success = "Room added successfully!";
        } else {
            $error = "Failed to add room. Please try again.";
        }
    }
}

// Delete room
if (isset($_GET['delete'])) {
    $room_id = sanitizeInput($_GET['delete']);
    
    // Check if room has any allocations
    $check_query = "SELECT COUNT(*) FROM seat_allocations WHERE room_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_row()[0];
    
    if ($count > 0) {
        $error = "Cannot delete room. There are seat allocations associated with this room.";
    } else {
        $delete_query = "DELETE FROM rooms WHERE room_id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $room_id);
        
        if ($stmt->execute()) {
            $success = "Room deleted successfully!";
        } else {
            $error = "Failed to delete room.";
        }
    }
}

// Get all rooms
$rooms_query = "SELECT r.*, a.full_name as created_by 
               FROM rooms r
               JOIN admins a ON r.created_by = a.admin_id
               ORDER BY building_name, room_number";
$rooms_result = $conn->query($rooms_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rooms</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .room-card {
            transition: all 0.3s ease;
        }
        .room-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .capacity-badge {
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <?php include 'admin_sidebar.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Manage Rooms</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRoomModal">
                <i class="bi bi-plus-circle me-1"></i>Add Room
            </button>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5>Room List</h5>
            </div>
            <div class="card-body">
                <?php if ($rooms_result->num_rows > 0): ?>
                    <div class="row">
                        <?php while ($room = $rooms_result->fetch_assoc()): ?>
                            <div class="col-md-4 mb-4">
                                <div class="card room-card h-100">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0"><?php echo htmlspecialchars($room['building_name']); ?></h5>
                                        <span class="badge bg-primary capacity-badge">
                                            Capacity: <?php echo $room['capacity']; ?>
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <h6 class="card-title">Room <?php echo htmlspecialchars($room['room_number']); ?></h6>
                                        <p class="card-text text-muted small">
                                            Added by: <?php echo htmlspecialchars($room['created_by']); ?><br>
                                            Created: <?php echo date('M j, Y', strtotime($room['created_at'])); ?>
                                        </p>
                                    </div>
                                    <div class="card-footer bg-transparent">
                                        <div class="d-flex justify-content-end gap-2">
                                            <a href="edit_room.php?id=<?php echo $room['room_id']; ?>" 
                                               class="btn btn-sm btn-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="manage_rooms.php?delete=<?php echo $room['room_id']; ?>" 
                                               class="btn btn-sm btn-danger" title="Delete"
                                               onclick="return confirm('Are you sure you want to delete this room?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">No rooms found. Please add rooms to get started.</div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add Room Modal -->
    <div class="modal fade" id="addRoomModal" tabindex="-1" aria-labelledby="addRoomModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addRoomModalLabel">Add New Room</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="building_name" class="form-label">Building Name</label>
                            <input type="text" class="form-control" id="building_name" name="building_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="room_number" class="form-label">Room Number</label>
                            <input type="text" class="form-control" id="room_number" name="room_number" required>
                        </div>
                        <div class="mb-3">
                            <label for="capacity" class="form-label">Capacity</label>
                            <input type="number" class="form-control" id="capacity" name="capacity" min="1" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_room" class="btn btn-primary">Add Room</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const roomForm = document.querySelector('#addRoomModal form');
            
            roomForm.addEventListener('submit', function(e) {
                const capacity = document.getElementById('capacity').value;
                
                if (capacity < 1) {
                    alert('Capacity must be at least 1');
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>