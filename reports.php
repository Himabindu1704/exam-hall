<?php
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Set default timezone
date_default_timezone_set('UTC');

// Get report parameters
$report_type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : 'registrations';
$start_date = isset($_GET['start_date']) ? sanitizeInput($_GET['start_date']) : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? sanitizeInput($_GET['end_date']) : date('Y-m-t');
$branch_filter = isset($_GET['branch']) ? sanitizeInput($_GET['branch']) : '';

// Validate dates
if (!strtotime($start_date) || !strtotime($end_date)) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
}

// Generate reports based on type
switch ($report_type) {
    case 'registrations':
        $title = "Exam Registrations Report";
        $data = get_registrations_report($conn, $start_date, $end_date, $branch_filter);
        $columns = ['Exam', 'Date', 'Branch', 'Year/Sem', 'Total', 'Approved', 'Pending'];
        break;
    
    case 'allocations':
        $title = "Seat Allocations Report";
        $data = get_allocations_report($conn, $start_date, $end_date, $branch_filter);
        $columns = ['Exam', 'Date', 'Room', 'Capacity', 'Allocated', 'Utilization'];
        break;
        
    case 'rooms':
        $title = "Room Utilization Report";
        $data = get_rooms_report($conn, $start_date, $end_date);
        $columns = ['Building', 'Room', 'Capacity', 'Exams Held', 'Total Allocations', 'Last Used'];
        break;
        
    default:
        $report_type = 'registrations';
        $title = "Exam Registrations Report";
        $data = get_registrations_report($conn, $start_date, $end_date, $branch_filter);
        $columns = ['Exam', 'Date', 'Branch', 'Year/Sem', 'Total', 'Approved', 'Pending'];
}

// Export functionality
if (isset($_GET['export'])) {
    export_report($data, $columns, $title, $start_date, $end_date, $_GET['export']);
    exit();
}

// Report generation functions
function get_registrations_report($conn, $start_date, $end_date, $branch_filter) {
    $query = "SELECT e.exam_name, e.exam_date, e.branch, e.year, e.semester,
                     COUNT(er.registration_id) AS total,
                     SUM(CASE WHEN er.is_approved = 1 THEN 1 ELSE 0 END) AS approved,
                     SUM(CASE WHEN er.is_approved = 0 THEN 1 ELSE 0 END) AS pending
              FROM exams e
              LEFT JOIN exam_registrations er ON e.exam_id = er.exam_id
              WHERE e.exam_date BETWEEN ? AND ?";
    
    $params = [$start_date, $end_date];
    $types = "ss";
    
    if (!empty($branch_filter)) {
        $query .= " AND e.branch = ?";
        $params[] = $branch_filter;
        $types .= "s";
    }
    
    $query .= " GROUP BY e.exam_id ORDER BY e.exam_date DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function get_allocations_report($conn, $start_date, $end_date, $branch_filter) {
    $query = "SELECT e.exam_name, e.exam_date, e.branch,
                     CONCAT(r.building_name, ' - ', r.room_number) AS room,
                     r.capacity, COUNT(sa.allocation_id) AS allocated,
                     ROUND(COUNT(sa.allocation_id)/r.capacity*100, 2) AS utilization
              FROM seat_allocations sa
              JOIN exams e ON sa.exam_id = e.exam_id
              JOIN rooms r ON sa.room_id = r.room_id
              WHERE e.exam_date BETWEEN ? AND ?";
    
    $params = [$start_date, $end_date];
    $types = "ss";
    
    if (!empty($branch_filter)) {
        $query .= " AND e.branch = ?";
        $params[] = $branch_filter;
        $types .= "s";
    }
    
    $query .= " GROUP BY sa.exam_id, sa.room_id ORDER BY e.exam_date DESC, r.building_name, r.room_number";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function get_rooms_report($conn, $start_date, $end_date) {
    $query = "SELECT r.building_name, r.room_number, r.capacity,
                     COUNT(DISTINCT sa.exam_id) AS exams_held,
                     COUNT(sa.allocation_id) AS total_allocations,
                     MAX(e.exam_date) AS last_used
              FROM rooms r
              LEFT JOIN seat_allocations sa ON r.room_id = sa.room_id
              LEFT JOIN exams e ON sa.exam_id = e.exam_id
              GROUP BY r.room_id
              ORDER BY r.building_name, r.room_number";
    
    $result = $conn->query($query);
    return $result->fetch_all(MYSQLI_ASSOC);
}

function export_report($data, $columns, $title, $start_date, $end_date, $format) {
    if ($format === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="'.strtolower(str_replace(' ', '_', $title)).'_'.date('Ymd').'.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, [$title]);
        fputcsv($output, ['Date Range: '.date('M j, Y', strtotime($start_date)).' to '.date('M j, Y', strtotime($end_date))]);
        fputcsv($output, []);
        fputcsv($output, $columns);
        
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
    } elseif ($format === 'pdf') {
        // In a real implementation, use a PDF library like TCPDF or DomPDF
        // This is just a placeholder
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="'.strtolower(str_replace(' ', '_', $title)).'_'.date('Ymd').'.pdf"');
        echo "PDF export would be generated here with a proper PDF library";
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reports - Exam Seat Allocation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .report-card {
            transition: all 0.2s;
            border-left: 4px solid #0d6efd;
        }
        .report-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .utilization-high { color: #28a745; font-weight: bold; }
        .utilization-medium { color: #ffc107; font-weight: bold; }
        .utilization-low { color: #dc3545; font-weight: bold; }
        .nav-pills .nav-link.active { background-color: #0d6efd; }
        .filter-section { background-color: #f8f9fa; border-radius: 8px; }
    </style>
</head>
<body>
    <?php include 'admin_sidebar.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Reports Dashboard</h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group me-2">
                    <a href="reports.php?type=<?= $report_type ?>&export=csv&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&branch=<?= $branch_filter ?>" 
                       class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-file-earmark-excel me-1"></i> Export CSV
                    </a>
                    <a href="reports.php?type=<?= $report_type ?>&export=pdf&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&branch=<?= $branch_filter ?>" 
                       class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                    </a>
                </div>
            </div>
        </div>

        <div class="card filter-section mb-4">
            <div class="card-body">
                <form action="" method="GET">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Report Type</label>
                            <select class="form-select" name="type" onchange="this.form.submit()">
                                <option value="registrations" <?= $report_type === 'registrations' ? 'selected' : '' ?>>Exam Registrations</option>
                                <option value="allocations" <?= $report_type === 'allocations' ? 'selected' : '' ?>>Seat Allocations</option>
                                <option value="rooms" <?= $report_type === 'rooms' ? 'selected' : '' ?>>Room Utilization</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" name="start_date" value="<?= $start_date ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">End Date</label>
                            <input type="date" class="form-control" name="end_date" value="<?= $end_date ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Branch Filter</label>
                            <select class="form-select" name="branch">
                                <option value="">All Branches</option>
                                <option value="CSE" <?= $branch_filter === 'CSE' ? 'selected' : '' ?>>Computer Science</option>
                                <option value="ECE" <?= $branch_filter === 'ECE' ? 'selected' : '' ?>>Electronics</option>
                                <option value="ME" <?= $branch_filter === 'ME' ? 'selected' : '' ?>>Mechanical</option>
                                <option value="CE" <?= $branch_filter === 'CE' ? 'selected' : '' ?>>Civil</option>
                                <option value="EE" <?= $branch_filter === 'EE' ? 'selected' : '' ?>>Electrical</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-funnel me-1"></i> Apply Filters
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5><?= $title ?></h5>
                <p class="mb-0 text-muted">
                    <?= date('M j, Y', strtotime($start_date)) ?> to <?= date('M j, Y', strtotime($end_date)) ?>
                    <?= !empty($branch_filter) ? " | Branch: $branch_filter" : '' ?>
                </p>
            </div>
            <div class="card-body">
                <?php if (!empty($data)): ?>
                    <?php if ($report_type === 'rooms'): ?>
                        <div class="row">
                            <?php foreach ($data as $room): ?>
                                <div class="col-md-4 mb-4">
                                    <div class="card report-card h-100">
                                        <div class="card-header">
                                            <h6 class="mb-0"><?= htmlspecialchars($room['building_name']) ?> - Room <?= $room['room_number'] ?></h6>
                                        </div>
                                        <div class="card-body">
                                            <p><strong>Capacity:</strong> <?= $room['capacity'] ?></p>
                                            <p><strong>Exams Held:</strong> <?= $room['exams_held'] ?></p>
                                            <p><strong>Total Allocations:</strong> <?= $room['total_allocations'] ?></p>
                                            <p><strong>Last Used:</strong> <?= $room['last_used'] ? date('M j, Y', strtotime($room['last_used'])) : 'Never' ?></p>
                                        </div>
                                        <div class="card-footer">
                                            <?php
                                            $utilization = $room['capacity'] > 0 ? 
                                                round($room['total_allocations'] / ($room['capacity'] * max(1, $room['exams_held'])) * 100, 2) : 0;
                                            $util_class = $utilization >= 80 ? 'utilization-high' : 
                                                         ($utilization >= 50 ? 'utilization-medium' : 'utilization-low');
                                            ?>
                                            <small>Utilization: <span class="<?= $util_class ?>"><?= $utilization ?>%</span></small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <?php foreach ($columns as $col): ?>
                                            <th><?= $col ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data as $row): ?>
                                        <tr>
                                            <?php foreach ($row as $key => $value): ?>
                                                <td>
                                                    <?php if ($key === 'utilization'): ?>
                                                        <?php
                                                        $util_class = $value >= 80 ? 'utilization-high' : 
                                                                     ($value >= 50 ? 'utilization-medium' : 'utilization-low');
                                                        ?>
                                                        <span class="<?= $util_class ?>"><?= $value ?>%</span>
                                                    <?php elseif ($key === 'exam_date' || $key === 'last_used'): ?>
                                                        <?= date('M j, Y', strtotime($value)) ?>
                                                    <?php else: ?>
                                                        <?= htmlspecialchars($value) ?>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i> No data found for the selected criteria
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>