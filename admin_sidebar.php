<?php
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}
?>

<!-- Sidebar Navigation -->
<nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
    <div class="position-sticky pt-3">
        <div class="text-center mb-4">
            <h4 class="text-white">Exam Seat Allocation</h4>
            <hr class="bg-light">
        </div>
        
        <ul class="nav flex-column">
            <!-- Dashboard -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : ''; ?>" 
                   href="admin_dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
            </li>
            
            <!-- Student Management -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_students.php' || 
                                      basename($_SERVER['PHP_SELF']) == 'add_student.php' || 
                                      basename($_SERVER['PHP_SELF']) == 'edit_student.php' ? 'active' : ''; ?>" 
                   href="manage_students.php">
                    <i class="bi bi-people me-2"></i>Manage Students
                </a>
            </li>
            
            <!-- Exam Management -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_exams.php' || 
                                      basename($_SERVER['PHP_SELF']) == 'add_exam.php' || 
                                      basename($_SERVER['PHP_SELF']) == 'edit_exam.php' ? 'active' : ''; ?>" 
                   href="manage_exams.php">
                    <i class="bi bi-journal-text me-2"></i>Manage Exams
                </a>
            </li>
            
            <!-- Room Management -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_rooms.php' || 
                                      basename($_SERVER['PHP_SELF']) == 'add_room.php' || 
                                      basename($_SERVER['PHP_SELF']) == 'edit_room.php' ? 'active' : ''; ?>" 
                   href="manage_rooms.php">
                    <i class="bi bi-building me-2"></i>Manage Rooms
                </a>
            </li>
            
            <!-- Exam Registrations -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'exam_registrations.php' ? 'active' : ''; ?>" 
                   href="exam_registrations.php">
                    <i class="bi bi-list-check me-2"></i>Exam Registrations
                </a>
            </li>
            
            <!-- Seat Allocation -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'seat_allocation.php' || 
                                      basename($_SERVER['PHP_SELF']) == 'view_allocation.php' ? 'active' : ''; ?>" 
                   href="seat_allocation.php">
                    <i class="bi bi-grid-3x3-gap me-2"></i>Seat Allocation
                </a>
            </li>
            
            <!-- Reports -->
                       
            <!-- Admin Management (only for super admin) -->
                      
            <!-- Settings -->
                     
            <!-- Profile -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin_profile.php' ? 'active' : ''; ?>" 
                   href="admin_profile.php">
                    <i class="bi bi-person-circle me-2"></i>Profile
                </a>
            </li>
            
            <!-- Logout -->
            <li class="nav-item mt-3">
                <a class="nav-link" href="admin_logout.php">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                </a>
            </li>
        </ul>
    </div>
</nav>

<!-- Toggle Button for Mobile -->
<button class="navbar-toggler position-fixed d-md-none collapsed" type="button" 
        data-bs-toggle="collapse" data-bs-target="#sidebar" 
        aria-controls="sidebar" aria-expanded="false" aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
</button>

<style>
    /* Sidebar Styles */
    #sidebar {
        min-height: 100vh;
        background: #343a40;
        color: #fff;
        transition: all 0.3s;
    }
    
    #sidebar .nav-link {
        color: rgba(255, 255, 255, 0.8);
        border-radius: 5px;
        margin-bottom: 5px;
        transition: all 0.2s;
    }
    
    #sidebar .nav-link:hover {
        color: #fff;
        background: rgba(255, 255, 255, 0.1);
    }
    
    #sidebar .nav-link.active {
        color: #fff;
        background: #0d6efd;
    }
    
    #sidebar .nav-link i {
        width: 20px;
        text-align: center;
    }
    
    /* Mobile toggle button */
    .navbar-toggler {
        left: 10px;
        top: 10px;
        z-index: 1000;
        background: rgba(0,0,0,0.2);
    }
    
    @media (min-width: 768px) {
        .navbar-toggler {
            display: none;
        }
    }
</style>

<script>
    // Auto-collapse sidebar on mobile when clicking a link
    document.querySelectorAll('#sidebar .nav-link').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth < 768) {
                const sidebar = document.getElementById('sidebar');
                const bsCollapse = new bootstrap.Collapse(sidebar, {toggle: false});
                bsCollapse.hide();
            }
        });
    });
</script>