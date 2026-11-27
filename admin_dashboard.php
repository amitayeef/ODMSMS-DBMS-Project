<?php
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$admin_id = (int)$_SESSION['admin_id'];
$msg = "";
$err = "";

// ১. পেমেন্ট ভেরিফাই বা রিজেক্ট করা (ACID Transaction + Trigger)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_payment'])) {
    $payment_id = (int)$_POST['payment_id'];
    $order_id = (int)$_POST['order_id'];
    $decision = $_POST['decision']; // 'Verified' or 'Failed'

    $conn->begin_transaction();
    try {
        $pStmt = $conn->prepare("UPDATE Payment SET payment_status = ?, verified_by = ? WHERE payment_id = ?");
        $pStmt->bind_param("sii", $decision, $admin_id, $payment_id);
        $pStmt->execute();

        // ক্লায়েন্টের user_id বের করা
        $cRes = $conn->query("SELECT cp.user_id FROM ServiceOrder so JOIN ClientProfile cp ON so.client_id = cp.client_id WHERE so.order_id = $order_id")->fetch_assoc();
        $client_uid = (int)$cRes['user_id'];

        if ($decision === 'Verified') {
            // অর্ডার স্ট্যাটাস Confirmed করলে trg_order_status_history অটোমেটিক History, AuditLog ও Notification দেবে
            $oStmt = $conn->prepare("UPDATE ServiceOrder SET status = 'Confirmed' WHERE order_id = ? AND status = 'Pending'");
            $oStmt->bind_param("i", $order_id);
            $oStmt->execute();
            $msg = "Payment #$payment_id verified and Order #$order_id confirmed!";
        } else {
            $nMsg = "Payment #$payment_id for Order #$order_id failed verification. Please resubmit valid Transaction ID.";
            $nStmt = $conn->prepare("INSERT INTO Notification (user_id, message) VALUES (?, ?)");
            $nStmt->bind_param("is", $client_uid, $nMsg);
            $nStmt->execute();
            $msg = "Payment #$payment_id marked as Failed and client notified.";
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        $err = "Payment update error: " . $e->getMessage();
    }
}

// ২. অর্ডার স্ট্যাটাস পরিবর্তন (Trigger অটোমেটিক History, AuditLog ও Notification লিখবে)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];
    $allowed = ['Pending', 'Confirmed', 'In Progress', 'Completed', 'Cancelled'];

    if (in_array($new_status, $allowed, true)) {
        try {
            $stmt = $conn->prepare("UPDATE ServiceOrder SET status = ? WHERE order_id = ?");
            $stmt->bind_param("si", $new_status, $order_id);
            $stmt->execute();
            $msg = "Order #$order_id status updated to '$new_status' (Trigger logged history & notified client).";
        } catch (Exception $e) {
            $err = $e->getMessage();
        }
    }
}

// ৩. ডেলিভারেবল / রিপোর্ট লিংক আপলোড
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_deliverable'])) {
    $item_id = (int)$_POST['item_id'];
    $order_id = (int)$_POST['order_id'];
    $file_title = trim($_POST['file_title'] ?? '');
    $file_url = trim($_POST['file_url'] ?? '');

    try {
        $dStmt = $conn->prepare("INSERT INTO Deliverable (item_id, uploaded_by, file_title, file_url) VALUES (?, ?, ?, ?)");
        $dStmt->bind_param("iiss", $item_id, $admin_id, $file_title, $file_url);
        $dStmt->execute();

        // ক্লায়েন্টকে নোটিফিকেশন ও AuditLog
        $cRes = $conn->query("SELECT cp.user_id FROM ServiceOrder so JOIN ClientProfile cp ON so.client_id = cp.client_id WHERE so.order_id = $order_id")->fetch_assoc();
        if ($cRes) {
            $nMsg = "New deliverable '$file_title' uploaded for your Order #$order_id.";
            $nStmt = $conn->prepare("INSERT INTO Notification (user_id, message) VALUES (?, ?)");
            $nStmt->bind_param("is", $cRes['user_id'], $nMsg);
            $nStmt->execute();
        }

        $aDetails = "Uploaded deliverable '$file_title' for Order #$order_id";
        $aStmt = $conn->prepare("INSERT INTO AuditLog (user_id, action_type, table_name, record_id, details) VALUES (?, 'UPLOAD_DELIVERABLE', 'Deliverable', ?, ?)");
        $aStmt->bind_param("iis", $user_id, $conn->insert_id, $aDetails);
        $aStmt->execute();

        $msg = "Deliverable '$file_title' attached to Order #$order_id.";
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

// ৪. নতুন সার্ভিস যোগ করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_service'])) {
    $category_id = (int)$_POST['category_id'];
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $base_price = (float)$_POST['base_price'];

    try {
        $sStmt = $conn->prepare("INSERT INTO Service (category_id, admin_id, title, description, base_price) VALUES (?, ?, ?, ?, ?)");
        $sStmt->bind_param("iissd", $category_id, $admin_id, $title, $description, $base_price);
        $sStmt->execute();
        $sid = $conn->insert_id;

        $det = "Added new service: $title";
        $aStmt = $conn->prepare("INSERT INTO AuditLog (user_id, action_type, table_name, record_id, details) VALUES (?, 'CREATE_SERVICE', 'Service', ?, ?)");
        $aStmt->bind_param("iis", $user_id, $sid, $det);
        $aStmt->execute();

        $msg = "Service '$title' created! Now add packages to it below.";
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

// ৫. সার্ভিস Active/Inactive টগল করা
if (isset($_GET['toggle_service'])) {
    $sid = (int)$_GET['toggle_service'];
    $conn->query("UPDATE Service SET status = IF(status='Active', 'Inactive', 'Active') WHERE service_id = $sid");
    header("Location: admin_dashboard.php?msg=" . urlencode("Service #$sid status toggled."));
    exit;
}

// ৬. নতুন প্যাকেজ যোগ করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_package'])) {
    $service_id = (int)$_POST['service_id'];
    $pkg_name = $_POST['package_name'];
    $price = (float)$_POST['price'];
    $duration = (int)$_POST['duration_days'];
    $features = trim($_POST['features'] ?? '');

    try {
        $pkStmt = $conn->prepare("INSERT INTO ServicePackage (service_id, package_name, price, duration_days, features) VALUES (?, ?, ?, ?, ?)");
        $pkStmt->bind_param("isdis", $service_id, $pkg_name, $price, $duration, $features);
        $pkStmt->execute();
        $msg = "$pkg_name package added successfully!";
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

// ৭. নতুন কুপন যোগ করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_coupon'])) {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $dtype = $_POST['discount_type'];
    $dval = (float)$_POST['discount_value'];
    $expiry = $_POST['expiry_date'];
    $limit = (int)$_POST['usage_limit'];

    try {
        $cStmt = $conn->prepare("INSERT INTO Coupon (code, discount_type, discount_value, expiry_date, usage_limit) VALUES (?, ?, ?, ?, ?)");
        $cStmt->bind_param("ssdsi", $code, $dtype, $dval, $expiry, $limit);
        $cStmt->execute();
        $msg = "Coupon '$code' created successfully!";
    } catch (mysqli_sql_exception $e) {
        $err = ($e->getCode() == 1062) ? "Coupon code '$code' already exists!" : $e->getMessage();
    }
}

// ৮. কুপন Active/Inactive টগল
if (isset($_GET['toggle_coupon'])) {
    $cid = (int)$_GET['toggle_coupon'];
    $conn->query("UPDATE Coupon SET is_active = NOT is_active WHERE coupon_id = $cid");
    header("Location: admin_dashboard.php?msg=" . urlencode("Coupon #$cid status updated."));
    exit;
}

// ৯. ক্লায়েন্ট অ্যাকাউন্ট Active/Suspended টগল
if (isset($_GET['toggle_user'])) {
    $uid = (int)$_GET['toggle_user'];
    $conn->query("UPDATE UserAccount SET status = IF(status='Active', 'Suspended', 'Active') WHERE user_id = $uid AND role = 'Client'");
    $det = "Toggled account status for Client user_id #$uid";
    $aStmt = $conn->prepare("INSERT INTO AuditLog (user_id, action_type, table_name, record_id, details) VALUES (?, 'TOGGLE_USER', 'UserAccount', ?, ?)");
    $aStmt->bind_param("iis", $user_id, $uid, $det);
    $aStmt->execute();
    header("Location: admin_dashboard.php?msg=" . urlencode("Client account status updated."));
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
}

// ---------------- ড্যাশবোর্ডের সব ডেটা ফেচ করা ----------------

// KPI Summary
$kpi = $conn->query("SELECT
    (SELECT COALESCE(SUM(total_amount), 0) FROM ServiceOrder WHERE status IN ('Confirmed','In Progress','Completed')) AS total_revenue,
    (SELECT COUNT(*) FROM ServiceOrder) AS total_orders,
    (SELECT COUNT(*) FROM Payment WHERE payment_status = 'Pending') AS pending_payments,
    (SELECT COUNT(*) FROM UserAccount WHERE role = 'Client') AS total_clients,
    (SELECT COUNT(*) FROM Service WHERE status = 'Active') AS active_services
")->fetch_assoc();

// SQL Views থেকে Analytics
$monthlySales = $conn->query("SELECT * FROM vw_sales_analytics ORDER BY order_month DESC")->fetch_all(MYSQLI_ASSOC);
$topServices = $conn->query("SELECT * FROM vw_top_services ORDER BY gross_sales DESC, total_ordered DESC")->fetch_all(MYSQLI_ASSOC);

// সব অর্ডার (Multi-table JOIN)
$allOrders = $conn->query("SELECT so.*, oi.item_id, oi.quantity, oi.requirements,
                                  sp.package_name, s.title AS service_title,
                                  u.full_name AS client_name, u.email AS client_email, cp.company_name,
                                  inv.invoice_number, c.code AS coupon_code
                           FROM ServiceOrder so
                           JOIN ClientProfile cp ON so.client_id = cp.client_id
                           JOIN UserAccount u ON cp.user_id = u.user_id
                           JOIN OrderItem oi ON so.order_id = oi.order_id
                           JOIN ServicePackage sp ON oi.package_id = sp.package_id
                           JOIN Service s ON sp.service_id = s.service_id
                           LEFT JOIN Invoice inv ON so.order_id = inv.order_id
                           LEFT JOIN Coupon c ON so.coupon_id = c.coupon_id
                           ORDER BY so.order_id DESC")->fetch_all(MYSQLI_ASSOC);

// সব পেমেন্ট
$allPayments = $conn->query("SELECT p.*, pm.method_name, so.status AS order_status,
                                    u.full_name AS client_name, cp.company_name
                             FROM Payment p
                             JOIN PaymentMethod pm ON p.method_id = pm.method_id
                             JOIN ServiceOrder so ON p.order_id = so.order_id
                             JOIN ClientProfile cp ON so.client_id = cp.client_id
                             JOIN UserAccount u ON cp.user_id = u.user_id
                             ORDER BY p.payment_id DESC")->fetch_all(MYSQLI_ASSOC);

// ক্যাটাগরি, সার্ভিস, প্যাকেজ, কুপন
$categories = $conn->query("SELECT * FROM ServiceCategory ORDER BY category_name")->fetch_all(MYSQLI_ASSOC);
$services = $conn->query("SELECT s.*, sc.category_name,
                                 (SELECT COUNT(*) FROM ServicePackage WHERE service_id = s.service_id) AS pkg_count
                          FROM Service s
                          JOIN ServiceCategory sc ON s.category_id = sc.category_id
                          ORDER BY s.service_id DESC")->fetch_all(MYSQLI_ASSOC);
$coupons = $conn->query("SELECT * FROM Coupon ORDER BY coupon_id DESC")->fetch_all(MYSQLI_ASSOC);

// ক্লায়েন্ট, রিভিউ, AuditLog ও AccessLog
$clients = $conn->query("SELECT u.user_id, u.full_name, u.email, u.phone, u.status, u.created_at,
                                cp.company_name, cp.business_type,
                                (SELECT COUNT(*) FROM ServiceOrder WHERE client_id = cp.client_id) AS order_count
                         FROM UserAccount u
                         JOIN ClientProfile cp ON u.user_id = cp.user_id
                         ORDER BY u.user_id DESC")->fetch_all(MYSQLI_ASSOC);

$reviews = $conn->query("SELECT r.*, s.title AS service_title, u.full_name AS client_name, cp.company_name
                         FROM Review r
                         JOIN Service s ON r.service_id = s.service_id
                         JOIN ClientProfile cp ON r.client_id = cp.client_id
                         JOIN UserAccount u ON cp.user_id = u.user_id
                         ORDER BY r.created_at DESC")->fetch_all(MYSQLI_ASSOC);

$auditLogs = $conn->query("SELECT a.*, u.full_name, u.role
                           FROM AuditLog a
                           LEFT JOIN UserAccount u ON a.user_id = u.user_id
                           ORDER BY a.audit_id DESC LIMIT 25")->fetch_all(MYSQLI_ASSOC);

$accessLogs = $conn->query("SELECT al.*, u.full_name, u.email, u.role
                            FROM AccessLog al
                            JOIN UserAccount u ON al.user_id = u.user_id
                            ORDER BY al.log_id DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);

function badgeClass($st) {
    return match($st) {
        'Pending' => 'bg-warning text-dark',
        'Confirmed' => 'bg-info text-dark',
        'In Progress' => 'bg-primary',
        'Completed', 'Verified', 'Active' => 'bg-success',
        'Cancelled', 'Failed', 'Suspended', 'Inactive' => 'bg-danger',
        default => 'bg-secondary'
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ODMSMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="admin_dashboard.php">ODMSMS Admin / Engineer Console</a>
        <div class="d-flex align-items-center gap-3 text-white">
            <span class="small d-none d-md-inline">Signed in as <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> (Admin)</span>
            <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">
    <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($err) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm rounded-4 bg-primary text-white">
                <div class="card-body">
                    <div class="small text-uppercase opacity-75">Total Revenue</div>
                    <h3 class="fw-bold mb-0">৳<?= number_format($kpi['total_revenue'], 0) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm rounded-4 bg-white">
                <div class="card-body">
                    <div class="small text-uppercase text-muted">Total Orders</div>
                    <h3 class="fw-bold text-dark mb-0"><?= $kpi['total_orders'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm rounded-4 bg-white">
                <div class="card-body">
                    <div class="small text-uppercase text-muted">Pending Payments</div>
                    <h3 class="fw-bold text-warning mb-0"><?= $kpi['pending_payments'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm rounded-4 bg-white">
                <div class="card-body">
                    <div class="small text-uppercase text-muted">Active Services</div>
                    <h3 class="fw-bold text-success mb-0"><?= $kpi['active_services'] ?></h3>
                </div>
            </div>
        </div>
        <div class="col-12 col-md">
            <div class="card border-0 shadow-sm rounded-4 bg-white">
                <div class="card-body">
                    <div class="small text-uppercase text-muted">Total Clients</div>
                    <h3 class="fw-bold text-info mb-0"><?= $kpi['total_clients'] ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills mb-4 bg-white p-2 rounded-3 shadow-sm" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-orders">Orders & Deliverables (<?= count($allOrders) ?>)</button></li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-payments">
                Payments Verification <?php if ($kpi['pending_payments'] > 0): ?><span class="badge bg-danger"><?= $kpi['pending_payments'] ?></span><?php endif; ?>
            </button>
        </li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-catalog">Services, Packages & Coupons</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-analytics">Sales Analytics (SQL Views)</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-security">Clients, Reviews & Logs</button></li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: ORDERS & DELIVERABLES -->
        <div class="tab-pane fade show active" id="tab-orders">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body table-responsive">
                    <h6 class="fw-bold mb-3">Client Orders Lifecycle Management</h6>
                    <table class="table table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Order / Invoice</th>
                                <th>Client</th>
                                <th>Service & Package</th>
                                <th>Amount</th>
                                <th>Status (Trigger Enabled)</th>
                                <th>Upload Deliverable</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allOrders as $o): ?>
                                <tr>
                                    <td>
                                        <strong>#<?= $o['order_id'] ?></strong><br>
                                        <span class="text-muted"><?= htmlspecialchars($o['invoice_number'] ?? '-') ?></span><br>
                                        <span class="text-muted"><?= date('d M Y', strtotime($o['order_date'])) ?></span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($o['client_name']) ?></strong><br>
                                        <span class="text-muted"><?= htmlspecialchars($o['company_name']) ?></span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($o['service_title']) ?></strong>
                                        <span class="badge bg-dark"><?= htmlspecialchars($o['package_name']) ?> x<?= $o['quantity'] ?></span>
                                        <div class="text-muted mt-1"><em>Req: <?= htmlspecialchars($o['requirements']) ?></em></div>
                                    </td>
                                    <td>
                                        <strong>৳<?= number_format($o['total_amount'], 0) ?></strong>
                                        <?php if ($o['discount_amount'] > 0): ?>
                                            <div class="text-success">Disc: -৳<?= number_format($o['discount_amount'], 0) ?> (<?= htmlspecialchars($o['coupon_code']) ?>)</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= badgeClass($o['status']) ?> mb-1"><?= $o['status'] ?></span>
                                        <form method="POST" class="d-flex gap-1">
                                            <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                            <select name="new_status" class="form-select form-select-sm" style="width:130px;">
                                                <?php foreach (['Pending', 'Confirmed', 'In Progress', 'Completed', 'Cancelled'] as $st): ?>
                                                    <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" name="update_order_status" class="btn btn-sm btn-primary">Save</button>
                                        </form>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-flex flex-column gap-1" style="min-width:190px;">
                                            <input type="hidden" name="item_id" value="<?= $o['item_id'] ?>">
                                            <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                            <input type="text" name="file_title" class="form-control form-control-sm" placeholder="Report / File Title" required>
                                            <input type="url" name="file_url" class="form-control form-control-sm" placeholder="https://drive.google.com/..." required>
                                            <button type="submit" name="upload_deliverable" class="btn btn-sm btn-outline-success">Attach File</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: PAYMENT VERIFICATION -->
        <div class="tab-pane fade" id="tab-payments">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body table-responsive">
                    <h6 class="fw-bold mb-3">Payment Verification Workflow</h6>
                    <table class="table table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Pay ID</th>
                                <th>Order & Client</th>
                                <th>Method & TrxID</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allPayments as $p): ?>
                                <tr>
                                    <td>#<?= $p['payment_id'] ?></td>
                                    <td>
                                        Order <strong>#<?= $p['order_id'] ?></strong> (<?= $p['order_status'] ?>)<br>
                                        <?= htmlspecialchars($p['client_name']) ?> - <span class="text-muted"><?= htmlspecialchars($p['company_name']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($p['method_name']) ?></span><br>
                                        <code><?= htmlspecialchars($p['transaction_id']) ?></code>
                                    </td>
                                    <td class="fw-bold">৳<?= number_format($p['amount'], 2) ?></td>
                                    <td><span class="badge <?= badgeClass($p['payment_status']) ?>"><?= $p['payment_status'] ?></span></td>
                                    <td>
                                        <?php if ($p['payment_status'] === 'Pending'): ?>
                                            <form method="POST" class="d-flex gap-1">
                                                <input type="hidden" name="payment_id" value="<?= $p['payment_id'] ?>">
                                                <input type="hidden" name="order_id" value="<?= $p['order_id'] ?>">
                                                <button type="submit" name="verify_payment" value="1" onclick="this.form.decision.value='Verified'" class="btn btn-sm btn-success">Verify</button>
                                                <button type="submit" name="verify_payment" value="1" onclick="this.form.decision.value='Failed'" class="btn btn-sm btn-danger">Reject</button>
                                                <input type="hidden" name="decision" value="Verified">
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">Processed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: SERVICE CATALOG, PACKAGES & COUPONS -->
        <div class="tab-pane fade" id="tab-catalog">
            <div class="row g-4">
                <!-- Add Service -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3">+ Add New Service</h6>
                            <form method="POST">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Category</label>
                                    <select name="category_id" class="form-select form-select-sm" required>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Service Title</label>
                                    <input type="text" name="title" class="form-control form-control-sm" required placeholder="e.g., YouTube Video SEO">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Base Price (৳)</label>
                                    <input type="number" step="0.01" name="base_price" class="form-control form-control-sm" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Description</label>
                                    <textarea name="description" class="form-control form-control-sm" rows="2" required></textarea>
                                </div>
                                <button type="submit" name="add_service" class="btn btn-sm btn-primary w-100">Create Service</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Add Package -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3">+ Add Package to Service</h6>
                            <form method="POST">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Select Service</label>
                                    <select name="service_id" class="form-select form-select-sm" required>
                                        <?php foreach ($services as $s): ?>
                                            <option value="<?= $s['service_id'] ?>"><?= htmlspecialchars($s['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Tier</label>
                                        <select name="package_name" class="form-select form-select-sm">
                                            <option value="Basic">Basic</option>
                                            <option value="Standard">Standard</option>
                                            <option value="Premium">Premium</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Duration (Days)</label>
                                        <input type="number" name="duration_days" class="form-control form-control-sm" value="7" min="1" required>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Package Price (৳)</label>
                                    <input type="number" step="0.01" name="price" class="form-control form-control-sm" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Features</label>
                                    <textarea name="features" class="form-control form-control-sm" rows="2" required placeholder="List included deliverables..."></textarea>
                                </div>
                                <button type="submit" name="add_package" class="btn btn-sm btn-success w-100">Add Package</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Add Coupon -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3">+ Create Discount Coupon</h6>
                            <form method="POST">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Coupon Code</label>
                                    <input type="text" name="code" class="form-control form-control-sm" required placeholder="e.g., EID20">
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Type</label>
                                        <select name="discount_type" class="form-select form-select-sm">
                                            <option value="Percentage">Percentage (%)</option>
                                            <option value="Fixed">Fixed (৳)</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Value</label>
                                        <input type="number" step="0.01" name="discount_value" class="form-control form-control-sm" required>
                                    </div>
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Expiry Date</label>
                                        <input type="date" name="expiry_date" class="form-control form-control-sm" value="2027-12-31" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Usage Limit</label>
                                        <input type="number" name="usage_limit" class="form-control form-control-sm" value="50" min="1" required>
                                    </div>
                                </div>
                                <button type="submit" name="add_coupon" class="btn btn-sm btn-dark w-100">Save Coupon</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Existing Services & Coupons Lists -->
                <div class="col-md-7">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body table-responsive">
                            <h6 class="fw-bold mb-2">Published Services</h6>
                            <table class="table table-sm align-middle small">
                                <thead class="table-light"><tr><th>Title</th><th>Category</th><th>Packages</th><th>Status</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($services as $s): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($s['title']) ?></strong></td>
                                            <td><?= htmlspecialchars($s['category_name']) ?></td>
                                            <td><?= $s['pkg_count'] ?></td>
                                            <td><span class="badge <?= badgeClass($s['status']) ?>"><?= $s['status'] ?></span></td>
                                            <td><a href="?toggle_service=<?= $s['service_id'] ?>" class="btn btn-xs btn-outline-secondary py-0 px-2 small">Toggle</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body table-responsive">
                            <h6 class="fw-bold mb-2">Active & Expired Coupons</h6>
                            <table class="table table-sm align-middle small">
                                <thead class="table-light"><tr><th>Code</th><th>Discount</th><th>Used</th><th>Expiry</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($coupons as $c): ?>
                                        <tr>
                                            <td><code><?= htmlspecialchars($c['code']) ?></code></td>
                                            <td><?= $c['discount_type'] === 'Percentage' ? $c['discount_value'].'%' : '৳'.$c['discount_value'] ?></td>
                                            <td><?= $c['used_count'] ?>/<?= $c['usage_limit'] ?></td>
                                            <td><?= $c['expiry_date'] ?></td>
                                            <td>
                                                <a href="?toggle_coupon=<?= $c['coupon_id'] ?>" class="badge text-decoration-none <?= $c['is_active'] ? 'bg-success' : 'bg-danger' ?>">
                                                    <?= $c['is_active'] ? 'Active' : 'Off' ?>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 4: SALES ANALYTICS (SQL VIEWS) -->
        <div class="tab-pane fade" id="tab-analytics">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body table-responsive">
                            <h6 class="fw-bold mb-3">Monthly Sales Summary (<code>vw_sales_analytics</code>)</h6>
                            <table class="table table-sm small">
                                <thead class="table-light"><tr><th>Month</th><th>Total Orders</th><th>Verified Revenue</th><th>Discounts Given</th></tr></thead>
                                <tbody>
                                    <?php foreach ($monthlySales as $ms): ?>
                                        <tr>
                                            <td class="fw-bold"><?= htmlspecialchars($ms['order_month']) ?></td>
                                            <td><?= $ms['total_orders'] ?></td>
                                            <td class="text-success fw-bold">৳<?= number_format($ms['total_revenue'], 2) ?></td>
                                            <td class="text-danger">৳<?= number_format($ms['total_discounts'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body table-responsive">
                            <h6 class="fw-bold mb-3">Top Performing Services (<code>vw_top_services</code>)</h6>
                            <table class="table table-sm small">
                                <thead class="table-light"><tr><th>Service</th><th>Category</th><th>Orders</th><th>Gross Sales</th><th>Rating</th></tr></thead>
                                <tbody>
                                    <?php foreach ($topServices as $ts): ?>
                                        <tr>
                                            <td class="fw-bold"><?= htmlspecialchars($ts['service_title']) ?></td>
                                            <td><?= htmlspecialchars($ts['category_name']) ?></td>
                                            <td><?= $ts['total_ordered'] ?></td>
                                            <td class="fw-bold">৳<?= number_format($ts['gross_sales'], 0) ?></td>
                                            <td class="text-warning fw-bold">★ <?= $ts['avg_rating'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 5: CLIENTS, REVIEWS, AUDIT LOG & ACCESS LOG -->
        <div class="tab-pane fade" id="tab-security">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body table-responsive">
                            <h6 class="fw-bold mb-2">Client Accounts</h6>
                            <table class="table table-sm small align-middle">
                                <thead class="table-light"><tr><th>Client / Company</th><th>Orders</th><th>Status</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($clients as $cl): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($cl['full_name']) ?></strong> (<?= htmlspecialchars($cl['company_name']) ?>)<br><span class="text-muted"><?= htmlspecialchars($cl['email']) ?></span></td>
                                            <td><?= $cl['order_count'] ?></td>
                                            <td><span class="badge <?= badgeClass($cl['status']) ?>"><?= $cl['status'] ?></span></td>
                                            <td><a href="?toggle_user=<?= $cl['user_id'] ?>" class="btn btn-sm btn-outline-warning py-0">Toggle</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body">
                            <h6 class="fw-bold mb-2">Client Reviews</h6>
                            <?php foreach ($reviews as $rv): ?>
                                <div class="border-bottom pb-2 mb-2 small">
                                    <strong><?= htmlspecialchars($rv['service_title']) ?></strong>
                                    <span class="text-warning fw-bold ms-2"><?= str_repeat('★', (int)$rv['rating']) ?></span>
                                    <div class="text-muted">"<?= htmlspecialchars($rv['comment']) ?>" — <em><?= htmlspecialchars($rv['client_name']) ?> (<?= htmlspecialchars($rv['company_name']) ?>)</em></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body table-responsive">
                            <h6 class="fw-bold mb-2">Automated System Audit Logs (<code>AuditLog</code>)</h6>
                            <table class="table table-sm small">
                                <thead class="table-light"><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
                                <tbody>
                                    <?php foreach ($auditLogs as $al): ?>
                                        <tr>
                                            <td class="text-muted"><?= date('d M H:i', strtotime($al['created_at'])) ?></td>
                                            <td><?= htmlspecialchars($al['full_name'] ?? 'System') ?></td>
                                            <td><span class="badge bg-dark"><?= htmlspecialchars($al['action_type']) ?></span></td>
                                            <td><?= htmlspecialchars($al['details']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body table-responsive">
                            <h6 class="fw-bold mb-2">Login Activity (<code>AccessLog</code>)</h6>
                            <table class="table table-sm small">
                                <thead class="table-light"><tr><th>User</th><th>Login</th><th>Logout</th><th>IP</th></tr></thead>
                                <tbody>
                                    <?php foreach ($accessLogs as $acl): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($acl['full_name']) ?> <span class="badge bg-secondary"><?= $acl['role'] ?></span></td>
                                            <td><?= date('d M H:i', strtotime($acl['login_time'])) ?></td>
                                            <td><?= $acl['logout_time'] ? date('H:i', strtotime($acl['logout_time'])) : '<span class="text-success">Active</span>' ?></td>
                                            <td><code><?= htmlspecialchars($acl['ip_address']) ?></code></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>