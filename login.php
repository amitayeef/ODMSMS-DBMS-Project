<?php
require_once 'db_connect.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT user_id, full_name, email, password_hash, role, status FROM UserAccount WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    $validPass = $user && (
        password_verify($password, $user['password_hash']) ||
        hash('sha256', $password) === $user['password_hash']
    );

    if ($validPass) {
        if ($user['status'] !== 'Active') {
            $error = "Your account is currently suspended. Contact admin.";
        } else {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'Admin') {
                $p = $conn->prepare("SELECT admin_id FROM AdminProfile WHERE user_id = ?");
                $p->bind_param("i", $user['user_id']);
                $p->execute();
                $_SESSION['admin_id'] = $p->get_result()->fetch_assoc()['admin_id'] ?? null;
            } else {
                $p = $conn->prepare("SELECT client_id FROM ClientProfile WHERE user_id = ?");
                $p->bind_param("i", $user['user_id']);
                $p->execute();
                $_SESSION['client_id'] = $p->get_result()->fetch_assoc()['client_id'] ?? null;
            }

            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $log = $conn->prepare("INSERT INTO AccessLog (user_id, ip_address) VALUES (?, ?)");
            $log->bind_param("is", $user['user_id'], $ip);
            $log->execute();
            $_SESSION['access_log_id'] = $conn->insert_id;

            header("Location: index.php");
            exit;
        }
    } else {
        $error = "Invalid email or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ODMSMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <h4 class="fw-bold text-center text-primary mb-1">ODMSMS Portal</h4>
                    <p class="text-muted text-center small mb-4">Online Digital Marketing Service Management System</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <?php if (isset($_GET['registered'])): ?>
                        <div class="alert alert-success py-2 small">Registration successful! Please login.</div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control" required placeholder="Enter your email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control" required placeholder="Enter password">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">Sign In</button>
                    </form>

                    <div class="text-center mt-3 small">
                        New client? <a href="register.php" class="text-decoration-none fw-semibold">Create an account</a>
                    </div>

                    <hr class="my-3">
                    <div class="bg-light p-2 rounded small text-muted">
                        <strong>Demo Accounts (Password: <code>123456</code>):</strong><br>
                        Admin: <code>admin@odmsms.com</code><br>
                        Client: <code>client@odmsms.com</code>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>