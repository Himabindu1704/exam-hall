<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Seat Allocation System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">Exam Seat Allocation</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="student_login.php">Student Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_login.php">Admin Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 mx-auto text-center">
                <h1 class="display-4 mb-4">Welcome to Exam Seat Allocation System</h1>
                <p class="lead">A comprehensive platform for managing exam registrations and seat allocations</p>
                <div class="mt-5">
                    <a href="student_register.php" class="btn btn-primary btn-lg me-3">Student Registration</a>
                    <a href="student_login.php" class="btn btn-outline-primary btn-lg">Student Login</a>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white mt-5">
        <div class="container py-4">
            <div class="row">
                <div class="col-md-6">
                    <h5>About System</h5>
                    <p>This system helps educational institutions manage exam registrations and seat allocations efficiently.</p>
                </div>
                <div class="col-md-6 text-end">
                    <h5>Contact</h5>
                    <p>Email: support@examseat.com<br>Phone: +1 234 567 890</p>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p>&copy; 2023 Exam Seat Allocation System. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>