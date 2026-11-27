<?php
require_once 'db_connect.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $company = trim($_POST['company_name'] ?? '');
    $btype = trim($_POST['business_type'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $website = trim($_POST['website_url'] ?? '');

    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $conn->begin_transaction();
        try {
            // ১. UserAccount টেবিলে সেভ
            $stmt1 = $conn->prepare("INSERT INTO UserAccount (full_name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'Client')");
            $stmt1->bind_param("ssss", $full_name, $email, $hash, $phone);
            $stmt1->execute();
            $new_user_id = $conn->insert_id;

            // ২. ClientProfile টেবিলে সেভ
            $stmt2 = $conn->prepare("INSERT INTO ClientProfile (user_id, company_name, business_type, address, website_url) VALUES (?, ?, ?, ?, ?)");
            $stmt2->bind_param("issss", $new_user_id, $company, $btype, $address, $website);
            $stmt2->execute();

            // ৩. AuditLog-এ রেকর্ড রাখা
            $details = "New client registered: $email ($company)";
            $stmt3 = $conn->prepare("INSERT INTO AuditLog (user_id, action_type, table_name, record_id, details) VALUES (?, 'REGISTER', 'UserAccount', ?, ?)");
            $stmt3->bind_param("iis", $new_user_id, $new_user_id, $details);
            $stmt3->execute();

            $conn->commit();
            header("Location: login.php?registered=1");
            exit;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if ($e->getCode() == 1062) {
                $error = "This email is already registered!";
            } else {
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Registration - ODMSMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <h4 class="fw-bold text-primary mb-1">Create Client Account</h4>
                    <p class="text-muted small mb-4">Register your business to order digital marketing services</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Phone *</label>
                                <input type="text" name="phone" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email *</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Password (min 6 chars) *</label>
                                <input type="password" name="password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Company / Shop Name *</label>
                                <input type="text" name="company_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Business Type</label>
                                <input type="text" name="business_type" class="form-control" placeholder="e.g., F-Commerce, Startup">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Address</label>
                                <input type="text" name="address" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Website / Facebook Page URL</label>
                                <input type="text" name="website_url" class="form-control" placeholder="https://...">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold mt-4">Register Account</button>
                    </form>
                    <div class="text-center mt-3 small">
                        Already have an account? <a href="login.php" class="text-decoration-none fw-semibold">Sign In</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>