<?php
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Get admin details
$admin_query = "SELECT * FROM admins WHERE admin_id = ?";
$stmt = $conn->prepare($admin_query);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin_result = $stmt->get_result();
$admin = $admin_result->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $errors = [];

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    // Check if email already exists (excluding current admin)
    $email_check = "SELECT admin_id FROM admins WHERE email = ? AND admin_id != ?";
    $stmt = $conn->prepare($email_check);
    $stmt->bind_param("si", $email, $admin_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Email already in use by another admin";
    }

    // Password change validation
    $password_changed = false;
    if (!empty($new_password)) {
        if (!password_verify($current_password, $admin['password'])) {
            $errors[] = "Current password is incorrect";
        } elseif (strlen($new_password) < 8) {
            $errors[] = "New password must be at least 8 characters";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match";
        } else {
            $password_changed = true;
        }
    }

    if (empty($errors)) {
        if ($password_changed) {
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $update_query = "UPDATE admins SET full_name = ?, email = ?, password = ? WHERE admin_id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("sssi", $full_name, $email, $hashed_password, $admin_id);
        } else {
            $update_query = "UPDATE admins SET full_name = ?, email = ? WHERE admin_id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("ssi", $full_name, $email, $admin_id);
        }

        if ($stmt->execute()) {
            $success = "Profile updated successfully!";
            // Refresh admin data
            $stmt = $conn->prepare($admin_query);
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            $admin_result = $stmt->get_result();
            $admin = $admin_result->fetch_assoc();
        } else {
            $error = "Failed to update profile. Please try again.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            font-size: 3rem;
            background-color: #0d6efd;
        }
        .password-section {
            background-color: #f8f9fa;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <?php include 'admin_sidebar.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Admin Profile</h1>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="card profile-card mb-4">
                    <div class="card-body text-center">
                        <div class="profile-avatar rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 text-white">
                            <?php echo strtoupper(substr($admin['full_name'], 0, 1)); ?>
                        </div>
                        <h4><?php echo htmlspecialchars($admin['full_name']); ?></h4>
                        <p class="text-muted mb-1"><?php echo htmlspecialchars($admin['username']); ?></p>
                        <p class="text-muted"><?php echo htmlspecialchars($admin['email']); ?></p>
                        <p class="small text-muted">
                            Member since <?php echo date('M Y', strtotime($admin['created_at'])); ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card profile-card">
                    <div class="card-header">
                        <h5 class="mb-0">Profile Information</h5>
                    </div>
                    <div class="card-body">
                        <form action="" method="POST">
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" 
                                       value="<?php echo htmlspecialchars($admin['username']); ?>" disabled>
                                <small class="text-muted">Username cannot be changed</small>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="password-section p-4 mb-4">
                                <h6 class="mb-3">Change Password</h6>
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">Current Password</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password">
                                    <small class="text-muted">Leave blank to keep current password</small>
                                </div>
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password">
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                </div>
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Save Changes
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Client-side password validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const currentPass = document.getElementById('current_password').value;
            const newPass = document.getElementById('new_password').value;
            const confirmPass = document.getElementById('confirm_password').value;
            
            // Only validate if trying to change password
            if (newPass || confirmPass) {
                if (!currentPass) {
                    alert('Please enter your current password to change it');
                    e.preventDefault();
                    return;
                }
                
                if (newPass.length < 8) {
                    alert('New password must be at least 8 characters');
                    e.preventDefault();
                    return;
                }
                
                if (newPass !== confirmPass) {
                    alert('New passwords do not match');
                    e.preventDefault();
                }
            }
        });
    </script>
</body>
</html>