<?php
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Client') {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$client_id = (int)$_SESSION['client_id'];
$msg = "";
$err = "";

// ১. নতুন অর্ডার প্লেস করা (ACID Transaction: Order + OrderItem + Coupon + Invoice + History + AuditLog)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $package_id = (int)$_POST['package_id'];
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));
    $requirements = trim($_POST['requirements'] ?? '');
    $coupon_code = strtoupper(trim($_POST['coupon_code'] ?? ''));

    $conn->begin_transaction();
    try {
        $pStmt = $conn->prepare("SELECT sp.price, sp.package_name, s.title FROM ServicePackage sp JOIN Service s ON sp.service_id = s.service_id WHERE sp.package_id = ?");
        $pStmt->bind_param("i", $package_id);
        $pStmt->execute();
        $pkg = $pStmt->get_result()->fetch_assoc();
        if (!$pkg) {
            throw new Exception("Selected package not found.");
        }

        $subtotal = (float)$pkg['price'] * $quantity;
        $discount_amount = 0.00;
        $coupon_id = null;

        if ($coupon_code !== '') {
            $cStmt = $conn->prepare("SELECT * FROM Coupon WHERE UPPER(code) = ? AND is_active = 1 AND expiry_date >= CURDATE() AND used_count < usage_limit FOR UPDATE");
            $cStmt->bind_param("s", $coupon_code);
            $cStmt->execute();
            $coupon = $cStmt->get_result()->fetch_assoc();

            if (!$coupon) {
                throw new Exception("Coupon '$coupon_code' is invalid, expired, or reached its usage limit!");
            }

            $coupon_id = (int)$coupon['coupon_id'];
            if ($coupon['discount_type'] === 'Percentage') {
                $discount_amount = round($subtotal * ((float)$coupon['discount_value'] / 100), 2);
            } else {
                $discount_amount = min($subtotal, (float)$coupon['discount_value']);
            }

            $uCoupon = $conn->prepare("UPDATE Coupon SET used_count = used_count + 1 WHERE coupon_id = ?");
            $uCoupon->bind_param("i", $coupon_id);
            $uCoupon->execute();
        }

        $final_total = max(0, $subtotal - $discount_amount);

        $oStmt = $conn->prepare("INSERT INTO ServiceOrder (client_id, coupon_id, total_amount, discount_amount, status) VALUES (?, ?, ?, ?, 'Pending')");
        $oStmt->bind_param("iidd", $client_id, $coupon_id, $final_total, $discount_amount);
        $oStmt->execute();
        $order_id = $conn->insert_id;

        $iStmt = $conn->prepare("INSERT INTO OrderItem (order_id, package_id, quantity, price, requirements) VALUES (?, ?, ?, ?, ?)");
        $iStmt->bind_param("iiids", $order_id, $package_id, $quantity, $pkg['price'], $requirements);
        $iStmt->execute();

        $hStmt = $conn->prepare("INSERT INTO OrderStatusHistory (order_id, old_status, new_status, changed_by, remark) VALUES (?, NULL, 'Pending', ?, 'Order placed by client')");
        $hStmt->bind_param("ii", $order_id, $user_id);
        $hStmt->execute();

        $inv_no = 'INV-' . date('Y') . '-' . (1000 + $order_id);
        $invStmt = $conn->prepare("INSERT INTO Invoice (order_id, invoice_number, subtotal, tax_amount, total_amount) VALUES (?, ?, ?, 0.00, ?)");
        $invStmt->bind_param("isdd", $order_id, $inv_no, $subtotal, $final_total);
        $invStmt->execute();

        $aDetails = "Client placed Order #$order_id ({$pkg['title']} - {$pkg['package_name']})";
        $aStmt = $conn->prepare("INSERT INTO AuditLog (user_id, action_type, table_name, record_id, details) VALUES (?, 'CREATE_ORDER', 'ServiceOrder', ?, ?)");
        $aStmt->bind_param("iis", $user_id, $order_id, $aDetails);
        $aStmt->execute();

        $conn->commit();
        $msg = "Order #$order_id placed successfully! Invoice $inv_no generated. Please submit payment below.";
    } catch (Exception $e) {
        $conn->rollback();
        $err = $e->getMessage();
    }
}

// ২. পেমেন্ট সাবমিট করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_payment'])) {
    $order_id = (int)$_POST['order_id'];
    $method_id = (int)$_POST['method_id'];
    $trx_id = trim($_POST['transaction_id'] ?? '');

    try {
        $chk = $conn->prepare("SELECT total_amount FROM ServiceOrder WHERE order_id = ? AND client_id = ?");
        $chk->bind_param("ii", $order_id, $client_id);
        $chk->execute();
        $ord = $chk->get_result()->fetch_assoc();

        if (!$ord) {
            throw new Exception("Order not found.");
        }

        $pIns = $conn->prepare("INSERT INTO Payment (order_id, method_id, amount, transaction_id, payment_status) VALUES (?, ?, ?, ?, 'Pending')");
        $pIns->bind_param("iids", $order_id, $method_id, $ord['total_amount'], $trx_id);
        $pIns->execute();

        $msg = "Payment submitted (TrxID: $trx_id). Waiting for Admin verification.";
    } catch (mysqli_sql_exception $e) {
        $err = ($e->getCode() == 1062) ? "This Transaction ID has already been used!" : $e->getMessage();
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

// ৩. রিভিউ ও রেটিং সাবমিট করা (শুধুমাত্র Completed অর্ডারের জন্য)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $order_id = (int)$_POST['order_id'];
    $service_id = (int)$_POST['service_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment'] ?? '');

    $chk = $conn->prepare("SELECT order_id FROM ServiceOrder WHERE order_id = ? AND client_id = ? AND status = 'Completed'");
    $chk->bind_param("ii", $order_id, $client_id);
    $chk->execute();
    if ($chk->get_result()->num_rows === 0) {
        $err = "You can only review Completed orders.";
    } else {
        $dup = $conn->prepare("SELECT review_id FROM Review WHERE order_id = ? AND client_id = ?");
        $dup->bind_param("ii", $order_id, $client_id);
        $dup->execute();
        if ($dup->get_result()->num_rows > 0) {
            $err = "You already submitted a review for Order #$order_id.";
        } else {
            $rStmt = $conn->prepare("INSERT INTO Review (order_id, client_id, service_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
            $rStmt->bind_param("iiiis", $order_id, $client_id, $service_id, $rating, $comment);
            $rStmt->execute();
            $msg = "Thank you! Your review for Order #$order_id has been published.";
        }
    }
}

// ৪. নোটিফিকেশন Read মার্ক করা
if (isset($_GET['read_notifications'])) {
    $nUpd = $conn->prepare("UPDATE Notification SET is_read = 1 WHERE user_id = ?");
    $nUpd->bind_param("i", $user_id);
    $nUpd->execute();
    header("Location: client_dashboard.php");
    exit;
}

// ৫. ক্লায়েন্ট প্রোফাইল আপডেট
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $company = trim($_POST['company_name'] ?? '');
    $btype = trim($_POST['business_type'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $website = trim($_POST['website_url'] ?? '');

    $uProf = $conn->prepare("UPDATE ClientProfile SET company_name = ?, business_type = ?, address = ?, website_url = ? WHERE client_id = ?");
    $uProf->bind_param("ssssi", $company, $btype, $address, $website, $client_id);
    $uProf->execute();
    $msg = "Business profile updated successfully.";
}

// ---------------- ডেটা ফেচ করা ----------------
$profile = $conn->query("SELECT * FROM ClientProfile WHERE client_id = $client_id")->fetch_assoc();
$categories = $conn->query("SELECT * FROM ServiceCategory ORDER BY category_name")->fetch_all(MYSQLI_ASSOC);

$selected_cat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$svcSql = "SELECT s.*, sc.category_name, COALESCE(ROUND(AVG(r.rating), 1), 0) AS avg_rating, COUNT(DISTINCT r.review_id) AS review_count
           FROM Service s
           JOIN ServiceCategory sc ON s.category_id = sc.category_id
           LEFT JOIN Review r ON s.service_id = r.service_id
           WHERE s.status = 'Active'";
if ($selected_cat > 0) {
    $svcSql .= " AND s.category_id = $selected_cat";
}
$svcSql .= " GROUP BY s.service_id ORDER BY s.service_id";
$services = $conn->query($svcSql)->fetch_all(MYSQLI_ASSOC);

$packagesByService = [];
$pkgRes = $conn->query("SELECT * FROM ServicePackage ORDER BY price ASC");
while ($row = $pkgRes->fetch_assoc()) {
    $packagesByService[$row['service_id']][] = $row;
}

$paymentMethods = $conn->query("SELECT * FROM PaymentMethod WHERE is_active = 1")->fetch_all(MYSQLI_ASSOC);

$ordersSql = "SELECT so.*, oi.item_id, oi.quantity, oi.price AS unit_price, oi.requirements,
                     sp.package_name, sp.duration_days, s.service_id, s.title AS service_title,
                     inv.invoice_number, inv.subtotal, inv.issued_at,
                     c.code AS coupon_code,
                     (SELECT payment_status FROM Payment WHERE order_id = so.order_id ORDER BY payment_id DESC LIMIT 1) AS latest_pay_status,
                     (SELECT transaction_id FROM Payment WHERE order_id = so.order_id ORDER BY payment_id DESC LIMIT 1) AS latest_trx,
                     (SELECT review_id FROM Review WHERE order_id = so.order_id LIMIT 1) AS review_id
              FROM ServiceOrder so
              JOIN OrderItem oi ON so.order_id = oi.order_id
              JOIN ServicePackage sp ON oi.package_id = sp.package_id
              JOIN Service s ON sp.service_id = s.service_id
              LEFT JOIN Invoice inv ON so.order_id = inv.order_id
              LEFT JOIN Coupon c ON so.coupon_id = c.coupon_id
              WHERE so.client_id = $client_id
              ORDER BY so.order_id DESC";
$orders = $conn->query($ordersSql)->fetch_all(MYSQLI_ASSOC);

$notifications = $conn->query("SELECT * FROM Notification WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
$unreadCount = 0;
foreach ($notifications as $n) { if (!$n['is_read']) $unreadCount++; }

function statusBadge($st) {
    return match($st) {
        'Pending' => 'bg-warning text-dark',
        'Confirmed' => 'bg-info text-dark',
        'In Progress' => 'bg-primary',
        'Completed' => 'bg-success',
        'Cancelled' => 'bg-danger',
        default => 'bg-secondary'
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Dashboard - ODMSMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="client_dashboard.php">ODMSMS Client Portal</a>
        <div class="d-flex align-items-center gap-3 text-white">
            <span class="small d-none d-md-inline">Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> (<?= htmlspecialchars($profile['company_name'] ?? 'Client') ?>)</span>
            <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($err) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded-3 shadow-sm" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-services">Browse Services & Order</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-orders">My Orders & Payments (<?= count($orders) ?>)</button></li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-notifs">
                Notifications <?php if ($unreadCount > 0): ?><span class="badge bg-danger"><?= $unreadCount ?></span><?php endif; ?>
            </button>
        </li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-profile">Business Profile</button></li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: SERVICES & PACKAGES -->
        <div class="tab-pane fade show active" id="tab-services">
            <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
                <span class="small fw-bold text-muted">Filter Category:</span>
                <a href="client_dashboard.php" class="btn btn-sm <?= $selected_cat === 0 ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="?cat=<?= $cat['category_id'] ?>" class="btn btn-sm <?= $selected_cat === (int)$cat['category_id'] ? 'btn-primary' : 'btn-outline-primary' ?>">
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </a>
                <?php endforeach; ?>
                <span class="ms-auto badge bg-success-subtle text-success border border-success-subtle p-2">Active Coupons: WELCOME10 (10% off) | FLAT500 (৳500 off)</span>
            </div>

            <div class="row g-4">
                <?php foreach ($services as $svc): ?>
                    <div class="col-md-6">
                        <div class="card h-100 border-0 shadow-sm rounded-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars($svc['category_name']) ?></span>
                                    <span class="small text-warning fw-bold">★ <?= $svc['avg_rating'] ?> (<?= $svc['review_count'] ?> reviews)</span>
                                </div>
                                <h5 class="fw-bold"><?= htmlspecialchars($svc['title']) ?></h5>
                                <p class="text-muted small"><?= htmlspecialchars($svc['description']) ?></p>

                                <?php $pkgs = $packagesByService[$svc['service_id']] ?? []; ?>
                                <?php if ($pkgs): ?>
                                    <div class="list-group list-group-flush mb-3">
                                        <?php foreach ($pkgs as $pk): ?>
                                            <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                                <div>
                                                    <span class="badge bg-dark"><?= htmlspecialchars($pk['package_name']) ?></span>
                                                    <span class="small text-muted ms-1">(<?= $pk['duration_days'] ?> days)</span>
                                                    <div class="small text-muted mt-1"><?= htmlspecialchars($pk['features']) ?></div>
                                                </div>
                                                <div class="text-end ms-2">
                                                    <div class="fw-bold text-primary">৳<?= number_format($pk['price'], 0) ?></div>
                                                    <button class="btn btn-sm btn-outline-primary mt-1"
                                                            data-bs-toggle="modal" data-bs-target="#orderModal"
                                                            onclick="fillOrderModal(<?= $pk['package_id'] ?>, '<?= htmlspecialchars(addslashes($svc['title'] . ' - ' . $pk['package_name'])) ?>', <?= $pk['price'] ?>)">
                                                        Order
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- TAB 2: MY ORDERS, PAYMENTS, TIMELINE, DELIVERABLES & REVIEWS -->
        <div class="tab-pane fade" id="tab-orders">
            <?php if (!$orders): ?>
                <div class="alert alert-info">No orders placed yet. Browse services to place your first order!</div>
            <?php else: ?>
                <?php foreach ($orders as $ord): ?>
                    <?php
                    $oid = (int)$ord['order_id'];
                    $iid = (int)$ord['item_id'];
                    $history = $conn->query("SELECT h.*, u.full_name FROM OrderStatusHistory h JOIN UserAccount u ON h.changed_by = u.user_id WHERE h.order_id = $oid ORDER BY h.changed_at ASC")->fetch_all(MYSQLI_ASSOC);
                    $delivs = $conn->query("SELECT * FROM Deliverable WHERE item_id = $iid ORDER BY uploaded_at DESC")->fetch_all(MYSQLI_ASSOC);
                    ?>
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center py-3">
                            <div>
                                <span class="fw-bold fs-6">Order #<?= $oid ?></span>
                                <span class="text-muted small ms-2"><?= htmlspecialchars($ord['service_title']) ?> (<?= htmlspecialchars($ord['package_name']) ?> x<?= $ord['quantity'] ?>)</span>
                            </div>
                            <div class="d-flex gap-2 align-items-center">
                                <span class="badge <?= statusBadge($ord['status']) ?>"><?= $ord['status'] ?></span>
                                <span class="badge bg-light text-dark border">Invoice: <?= htmlspecialchars($ord['invoice_number'] ?? 'N/A') ?></span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <h6 class="fw-bold small text-uppercase text-muted">Billing & Requirements</h6>
                                    <p class="small mb-1">Subtotal: <strong>৳<?= number_format($ord['subtotal'] ?? $ord['total_amount'], 2) ?></strong></p>
                                    <p class="small mb-1">Discount <?= $ord['coupon_code'] ? "({$ord['coupon_code']})" : "" ?>: <strong class="text-success">-৳<?= number_format($ord['discount_amount'], 2) ?></strong></p>
                                    <p class="small mb-2">Net Total: <strong class="text-primary fs-6">৳<?= number_format($ord['total_amount'], 2) ?></strong></p>
                                    <p class="small text-muted mb-2"><strong>Notes:</strong> <?= htmlspecialchars($ord['requirements'] ?: 'None') ?></p>

                                    <div class="p-2 bg-light rounded-3 border">
                                        <div class="small fw-bold mb-1">Payment Status:
                                            <?php if (!$ord['latest_pay_status']): ?>
                                                <span class="text-danger">Not Submitted</span>
                                            <?php elseif ($ord['latest_pay_status'] === 'Pending'): ?>
                                                <span class="text-warning">Pending Verification (<?= htmlspecialchars($ord['latest_trx']) ?>)</span>
                                            <?php elseif ($ord['latest_pay_status'] === 'Verified'): ?>
                                                <span class="text-success">Verified (<?= htmlspecialchars($ord['latest_trx']) ?>)</span>
                                            <?php else: ?>
                                                <span class="text-danger">Failed - Please Resubmit</span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if (!$ord['latest_pay_status'] || $ord['latest_pay_status'] === 'Failed'): ?>
                                            <form method="POST" class="mt-2">
                                                <input type="hidden" name="order_id" value="<?= $oid ?>">
                                                <select name="method_id" class="form-select form-select-sm mb-2" required>
                                                    <option value="">Select Payment Method...</option>
                                                    <?php foreach ($paymentMethods as $pm): ?>
                                                        <option value="<?= $pm['method_id'] ?>"><?= htmlspecialchars($pm['method_name'] . ' - ' . $pm['account_details']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <input type="text" name="transaction_id" class="form-control form-control-sm mb-2" placeholder="Enter Transaction ID (e.g. BKX12345)" required>
                                                <button type="submit" name="submit_payment" class="btn btn-sm btn-success w-100">Submit Payment</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <h6 class="fw-bold small text-uppercase text-muted">Status Timeline (Trigger History)</h6>
                                    <ul class="list-group list-group-flush small">
                                        <?php foreach ($history as $h): ?>
                                            <li class="list-group-item px-0 py-1">
                                                <span class="badge bg-secondary"><?= htmlspecialchars($h['new_status']) ?></span>
                                                <span class="text-muted ms-1"><?= date('d M, h:i A', strtotime($h['changed_at'])) ?></span>
                                                <div class="text-muted"><?= htmlspecialchars($h['remark']) ?> <em>(by <?= htmlspecialchars($h['full_name']) ?>)</em></div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>

                                <div class="col-md-4">
                                    <h6 class="fw-bold small text-uppercase text-muted">Deliverables & Reports</h6>
                                    <?php if ($delivs): ?>
                                        <ul class="list-unstyled small mb-3">
                                            <?php foreach ($delivs as $d): ?>
                                                <li class="mb-1">
                                                    <a href="<?= htmlspecialchars($d['file_url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary w-100 text-start">
                                                        Download: <?= htmlspecialchars($d['file_title']) ?>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p class="small text-muted">No files uploaded yet.</p>
                                    <?php endif; ?>

                                    <?php if ($ord['status'] === 'Completed'): ?>
                                        <hr class="my-2">
                                        <?php if ($ord['review_id']): ?>
                                            <span class="badge bg-success-subtle text-success">Review Submitted</span>
                                        <?php else: ?>
                                            <h6 class="fw-bold small text-muted">Leave a Service Review</h6>
                                            <form method="POST">
                                                <input type="hidden" name="order_id" value="<?= $oid ?>">
                                                <input type="hidden" name="service_id" value="<?= $ord['service_id'] ?>">
                                                <select name="rating" class="form-select form-select-sm mb-2" required>
                                                    <option value="5">★★★★★ (5 - Excellent)</option>
                                                    <option value="4">★★★★ (4 - Good)</option>
                                                    <option value="3">★★★ (3 - Average)</option>
                                                    <option value="2">★★ (2 - Poor)</option>
                                                    <option value="1">★ (1 - Very Poor)</option>
                                                </select>
                                                <textarea name="comment" class="form-control form-control-sm mb-2" rows="2" placeholder="Write your feedback..." required></textarea>
                                                <button type="submit" name="submit_review" class="btn btn-sm btn-primary w-100">Submit Review</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- TAB 3: NOTIFICATIONS -->
        <div class="tab-pane fade" id="tab-notifs">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Recent Notifications</h6>
                    <?php if ($unreadCount > 0): ?>
                        <a href="?read_notifications=1" class="btn btn-sm btn-outline-primary">Mark All as Read</a>
                    <?php endif; ?>
                </div>
                <ul class="list-group list-group-flush">
                    <?php if (!$notifications): ?>
                        <li class="list-group-item text-muted small">No notifications yet.</li>
                    <?php else: ?>
                        <?php foreach ($notifications as $n): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center <?= !$n['is_read'] ? 'bg-primary-subtle' : '' ?>">
                                <span class="small"><?= htmlspecialchars($n['message']) ?></span>
                                <span class="small text-muted"><?= date('d M, h:i A', strtotime($n['created_at'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <!-- TAB 4: PROFILE -->
        <div class="tab-pane fade" id="tab-profile">
            <div class="card border-0 shadow-sm rounded-4 col-md-7">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Update Business Profile</h6>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Company / Shop Name</label>
                            <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($profile['company_name'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Business Type</label>
                            <input type="text" name="business_type" class="form-control" value="<?= htmlspecialchars($profile['business_type'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Address</label>
                            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($profile['address'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Website / Page URL</label>
                            <input type="text" name="website_url" class="form-control" value="<?= htmlspecialchars($profile['website_url'] ?? '') ?>">
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Placement Modal -->
<div class="modal fade" id="orderModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Place Service Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="package_id" id="modal_pkg_id">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Selected Package</label>
                    <input type="text" id="modal_pkg_name" class="form-control bg-light" readonly>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Unit Price (৳)</label>
                        <input type="text" id="modal_pkg_price" class="form-control bg-light" readonly>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Quantity</label>
                        <input type="number" name="quantity" class="form-control" value="1" min="1" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Coupon Code (Optional)</label>
                    <input type="text" name="coupon_code" class="form-control" placeholder="e.g., WELCOME10 or FLAT500">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Campaign / Project Requirements *</label>
                    <textarea name="requirements" class="form-control" rows="3" placeholder="Share your page link, target audience, or design notes..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="place_order" class="btn btn-primary">Confirm Order (ACID Transaction)</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function fillOrderModal(id, name, price) {
    document.getElementById('modal_pkg_id').value = id;
    document.getElementById('modal_pkg_name').value = name;
    document.getElementById('modal_pkg_price').value = price;
}
</script>
</body>
</html>